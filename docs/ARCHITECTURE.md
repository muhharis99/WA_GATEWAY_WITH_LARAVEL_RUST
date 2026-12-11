# Architecture and operations

## Request flow

1. Administrator signs in to Laravel.
2. Laravel creates a session row with a random internal session identifier.
3. Laravel calls the private Baileys service to initialize a socket and obtain a temporary QR data URL.
4. Baileys stores per-session authentication state in its dedicated persistent volume.
5. Laravel validates and records an outbound text message, then calls the Rust relay.
6. Rust authenticates Laravel with RUST_RELAY_KEY and forwards to Baileys using BAILEYS_API_KEY.
7. Baileys checks connection state, normalizes the destination phone number, sends the text, and returns the WhatsApp message identifier.
8. Laravel records success or failure in message_logs.

## Trust boundaries

- Browser to Laravel only.
- Laravel to Rust and Baileys over the private Docker network.
- Rust to Baileys over the private Docker network.
- MySQL stores metadata and message history.
- Baileys auth state is sensitive credential material and lives in a separate named volume.

Do not publish ports 3001 or 3002. In production terminate TLS at a reverse proxy and restrict admin access.

## Session behavior

Session records in MySQL and Baileys auth directories in its volume are durable. After a Baileys container restart, request reconnect for each session from the dashboard to rehydrate a socket from its saved auth directory. A QR is generated when new credentials are needed. QR content is returned transiently and is never stored in MySQL.

The Node service maintains active sockets in memory. Run one Baileys service replica for this MVP; horizontal scaling requires a shared session coordinator and socket ownership strategy.

## API authentication

Create a Sanctum token using:
php artisan gateway:token admin@example.com

Store it in a secrets manager. Revoke exposed tokens in personal_access_tokens.

## Production checklist

- Use long random APP_KEY, DB passwords, BAILEYS_API_KEY, and RUST_RELAY_KEY.
- Set APP_DEBUG=false and serve HTTPS only.
- Limit administrative access and add role-based access control before onboarding more users.
- Use encrypted backups for MySQL and the Baileys auth volume.
- Configure health monitoring, log retention and alerting.
- Add queue-based retries and recipient rate limits before scaling up.
- Add consent and opt-out records before notification or campaign features.
- Treat QR images and Baileys auth state as account credentials.

## MVP boundaries

This version includes admin login, dashboard, multiple WhatsApp sessions, QR pairing, text send, message history, Sanctum API tokens, Docker definitions and CI. It does not yet include inbound webhooks, media attachments, campaigns, scheduled/bulk sending, role management, opt-out automation or distributed queues. Baileys is an unofficial WhatsApp Web integration and can be affected by protocol changes.