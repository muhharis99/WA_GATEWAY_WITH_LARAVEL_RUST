<?php

namespace App\\Http\\Controllers;

use App\\Models\\MessageLog;
use App\\Models\\WhatsAppSession;
use App\\Services\\BaileysClient;
use Illuminate\\View\\View;
use Throwable;

class DashboardController extends Controller
{
    public function index(BaileysClient $baileys): View
    {
        $this->refreshSessionStatuses($baileys);

        return view('dashboard', [
            'sessionCount' => WhatsAppSession::count(),
            'connectedCount' => WhatsAppSession::where('status', 'connected')->count(),
            'messageCount' => MessageLog::count(),
            'sentCount' => MessageLog::where('status', 'sent')->count(),
            'sessions' => WhatsAppSession::latest()->limit(8)->get(),
            'messages' => MessageLog::with('session')->latest()->limit(8)->get(),
        ]);
    }

    public function sessions(BaileysClient $baileys): View
    {
        $this->refreshSessionStatuses($baileys);

        return view('sessions.index', [
            'sessions' => WhatsAppSession::latest()->get(),
        ]);
    }

    public function messages(): View
    {
        return view('messages.index', [
            'sessions' => WhatsAppSession::orderBy('name')->get(),
            'messages' => MessageLog::with('session')->latest()->paginate(20),
        ]);
    }

    private function refreshSessionStatuses(BaileysClient $baileys): void
    {
        foreach (WhatsAppSession::query()->get() as $session) {
            try {
                $response = $baileys->status($session->session_key);
                $status = data_get($response, 'data.status', $session->status);
                $phone = data_get($response, 'data.phone');

                $session->update([
                    'status' => $status,
                    'phone' => $phone ?: $session->phone,
                    'last_connected_at' => $status === 'connected'
                        ? ($session->last_connected_at ?? now())
                        : $session->last_connected_at,
                    'last_error' => data_get($response, 'data.error'),
                ]);
            } catch (Throwable) {
                // Keep the last known state when the Baileys service is temporarily unreachable.
            }
        }
    }
}
