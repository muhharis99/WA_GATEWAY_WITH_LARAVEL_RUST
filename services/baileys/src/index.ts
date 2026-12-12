import 'dotenv/config';
import express, { NextFunction, Request, Response } from 'express';
import cors from 'cors';
import pino from 'pino';
import QRCode from 'qrcode';
import path from 'node:path';
import { mkdir, rm } from 'node:fs/promises';
import makeWASocket, { Browsers, DisconnectReason, useMultiFileAuthState, type WASocket } from '@whiskeysockets/baileys';

const logger = pino({ level: process.env.LOG_LEVEL ?? 'info' });
const app = express();
const port = Number(process.env.PORT ?? 3001);
const host = process.env.HOST ?? '0.0.0.0';
const apiKey = process.env.BAILEYS_API_KEY ?? '';
const authDir = process.env.AUTH_DIR ?? path.resolve('data/auth');

type SessionStatus = 'connecting' | 'qr' | 'connected' | 'disconnected' | 'logged_out' | 'error';
type RuntimeSession = { socket?: WASocket; status: SessionStatus; qr?: string; phone?: string; lastError?: string };
const sessions = new Map<string, RuntimeSession>();
const pendingConnections = new Map<string, Promise<RuntimeSession>>();

app.disable('x-powered-by');
app.use(cors({ origin: process.env.CORS_ORIGIN?.split(',') ?? false }));
app.use(express.json({ limit: '32kb' }));

function validSessionId(value: string): boolean { return /^[a-zA-Z0-9_-]{8,80}$/.test(value); }

function requireKey(req: Request, res: Response, next: NextFunction): void {
  if (!apiKey || req.header('x-internal-api-key') !== apiKey) { res.status(401).json({ message: 'Unauthorized' }); return; }
  next();
}

function snapshot(id: string, runtime: RuntimeSession) {
  return { id, status: runtime.status, phone: runtime.phone ?? null, qr: runtime.qr ?? null, error: runtime.lastError ?? null };
}

async function connectSession(id: string): Promise<RuntimeSession> {
  if (!validSessionId(id)) throw new Error('Invalid session identifier');
  const pending = pendingConnections.get(id);
  if (pending) return pending;
  const current = sessions.get(id);
  if (current?.socket && current.status !== 'logged_out') return current;

  const work = (async () => {
    const runtime: RuntimeSession = current ?? { status: 'connecting' };
    runtime.status = 'connecting'; runtime.qr = undefined; runtime.lastError = undefined;
    sessions.set(id, runtime);
    const directory = path.join(authDir, id);
    await mkdir(directory, { recursive: true });
    const { state, saveCreds } = await useMultiFileAuthState(directory);
    const socket = makeWASocket({
      auth: state, logger: logger.child({ session: id }), printQRInTerminal: false,
      browser: Browsers.macOS('WA Gateway'), syncFullHistory: false,
      markOnlineOnConnect: false, generateHighQualityLinkPreview: false,
    });
    runtime.socket = socket;
    socket.ev.on('creds.update', saveCreds);
    socket.ev.on('connection.update', async (update) => {
      if (update.qr) {
        try { runtime.qr = await QRCode.toDataURL(update.qr, { margin: 2, width: 280 }); runtime.status = 'qr'; }
        catch (error) { runtime.status = 'error'; runtime.lastError = 'QR rendering failed'; logger.error({ error, session: id }, 'QR rendering failed'); }
      }
      if (update.connection === 'open') {
        runtime.status = 'connected'; runtime.qr = undefined;
        runtime.phone = socket.user?.id?.split(':')[0]?.split('@')[0]; runtime.lastError = undefined;
        logger.info({ session: id }, 'WhatsApp session connected');
      }
      if (update.connection === 'close') {
        const code = (update.lastDisconnect?.error as { output?: { statusCode?: number } } | undefined)?.output?.statusCode;
        runtime.status = code === DisconnectReason.loggedOut ? 'logged_out' : 'disconnected';
        runtime.socket = undefined; runtime.qr = undefined;
        if (code !== DisconnectReason.loggedOut) runtime.lastError = 'Connection closed; request a reconnect from the dashboard.';
        logger.warn({ session: id, code }, 'WhatsApp session closed');
      }
    });
    for (let attempt = 0; attempt < 20 && runtime.status === 'connecting'; attempt += 1) {
      await new Promise((resolve) => setTimeout(resolve, 500));
    }
    return runtime;
  })();
  pendingConnections.set(id, work);
  try { return await work; } finally { pendingConnections.delete(id); }
}

function normalizeRecipient(input: string): string {
  let digits = input.replace(/[^0-9]/g, '');
  if (digits.startsWith('0')) digits = '62' + digits.slice(1);
  else if (digits.startsWith('8')) digits = '62' + digits;
  if (digits.length < 8 || digits.length > 15) throw new Error('Recipient must be a valid international phone number');
  return digits + '@s.whatsapp.net';
}

app.get('/health', (_req, res) => res.json({ status: 'ok', service: 'baileys' }));
app.use('/v1', requireKey);

app.get('/v1/sessions', (_req, res) => {
  res.json({ data: Array.from(sessions.entries()).map(([id, runtime]) => snapshot(id, runtime)) });
});

app.post('/v1/sessions/:id/connect', async (req, res) => {
  try { const runtime = await connectSession(req.params.id); res.json({ data: snapshot(req.params.id, runtime) }); }
  catch (error) { logger.error({ error }, 'Could not connect session'); res.status(400).json({ message: error instanceof Error ? error.message : 'Unable to connect session' }); }
});

app.get('/v1/sessions/:id', (req, res) => {
  const runtime = sessions.get(req.params.id);
  res.json({ data: runtime ? snapshot(req.params.id, runtime) : { id: req.params.id, status: 'disconnected', phone: null, qr: null } });
});

app.post('/v1/sessions/:id/logout', async (req, res) => {
  const id = req.params.id;
  if (!validSessionId(id)) { res.status(400).json({ message: 'Invalid session identifier' }); return; }
  const runtime = sessions.get(id);
  if (runtime?.socket) {
    try { await runtime.socket.logout(); runtime.socket.end(undefined); }
    catch (error) { logger.warn({ error, session: id }, 'Session logout returned an error'); }
  }
  await rm(path.join(authDir, id), { recursive: true, force: true });
  sessions.set(id, { status: 'logged_out' });
  res.json({ data: snapshot(id, sessions.get(id)!) });
});

app.post('/v1/messages/send', async (req, res) => {
  const { session_id, to, message } = req.body as { session_id?: string; to?: string; message?: string };
  if (!session_id || !validSessionId(session_id) || typeof to !== 'string' || typeof message !== 'string' || !message.trim() || message.length > 4096) {
    res.status(422).json({ message: 'session_id, to, and a message of 1–4096 characters are required.' }); return;
  }
  const runtime = sessions.get(session_id);
  if (!runtime?.socket || runtime.status !== 'connected') { res.status(409).json({ message: 'WhatsApp session is not connected.' }); return; }
  try {
    const jid = normalizeRecipient(to);
    const result = await runtime.socket.sendMessage(jid, { text: message });
    res.json({ data: { message_id: result?.key?.id ?? null, recipient: jid, status: 'sent' } });
  } catch (error) {
    logger.error({ error, session_id }, 'Message send failed');
    res.status(502).json({ message: error instanceof Error ? error.message : 'Message send failed' });
  }
});

app.use((error: unknown, _req: Request, res: Response, _next: NextFunction) => {
  logger.error({ error }, 'Unhandled request error'); res.status(500).json({ message: 'Internal service error' });
});

async function shutdown(): Promise<void> { for (const runtime of sessions.values()) runtime.socket?.end(undefined); process.exit(0); }
process.on('SIGINT', shutdown); process.on('SIGTERM', shutdown);
if (apiKey.length < 32) throw new Error('BAILEYS_API_KEY must contain at least 32 characters.');
await mkdir(authDir, { recursive: true });
app.listen(port, host, () => logger.info({ host, port }, 'Baileys service listening'));