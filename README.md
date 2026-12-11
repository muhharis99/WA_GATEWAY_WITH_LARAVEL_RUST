# WhatsApp Gateway — Laravel + Rust + Baileys

Self-hosted multi-session WhatsApp Gateway with a Laravel admin/API, a TypeScript Baileys service, a Rust outbound relay, and MySQL.

## Components

- Laravel: administrator login, dashboard, session/message records, Sanctum personal access tokens, validation and audit trail.
- Baileys: WhatsApp Web connections, QR pairing, per-session authentication storage, and text-message delivery.
- Rust relay: authenticated internal boundary for outbound messages. It does not store credentials.
- MySQL: durable application data. Baileys authentication files live in a separate Docker volume.

## Start with Docker

Requirements: Docker Engine and Docker Compose.

1. Copy .env.example to .env.
2. Generate a unique APP_KEY. Run openssl rand -base64 32 and set APP_KEY=base64:<output> in .env.
3. Replace DB_PASSWORD, MYSQL_ROOT_PASSWORD, ADMIN_PASSWORD, BAILEYS_API_KEY, and RUST_RELAY_KEY with unique random values. Internal keys must be at least 32 characters.
4. Start: docker compose up -d --build
5. Run migrations: docker compose exec app php artisan migrate --force
6. Create administrator: docker compose exec app php artisan db:seed --class=AdminUserSeeder
7. Open http://localhost:8000 and sign in with ADMIN_EMAIL / ADMIN_PASSWORD.

The seed command creates an administrator only when ADMIN_PASSWORD is at least 12 characters. Never use example secrets in production.

## Local development

Requirements: PHP 8.3+, Composer, MySQL 8+, Node.js 20+, npm, and Rust stable.

Laravel: composer install; copy .env.example to .env; configure database and service URLs; php artisan key:generate; php artisan migrate --seed; php artisan serve.

Baileys: cd services/baileys; copy .env.example to .env; npm install; npm run build; npm start.

Rust: cd services/rust; set RUST_RELAY_KEY, BAILEYS_API_KEY and BAILEYS_URL; cargo run.

## API

Create a Sanctum token using php artisan gateway:token admin@example.com and send it as Authorization: Bearer YOUR_TOKEN.

Endpoints under /api/v1:
- GET /health
- GET /sessions
- POST /sessions with JSON { "name": "Customer Service" }
- POST /sessions/{id}/connect
- POST /sessions/{id}/logout
- GET /messages
- POST /messages with JSON { "session_id": 1, "to": "081234567890", "message": "Hello" }

Connect responses can contain a QR data URL. Treat it as a temporary login credential: do not share or log it.

## Security and limitations

Serve Laravel behind HTTPS. Keep ports 3001 (Baileys) and 3002 (Rust) private. Use unique long secrets, encrypted backups, restricted admin access, and never commit .env or WhatsApp auth material. Obtain recipient consent and comply with WhatsApp terms; do not send unsolicited bulk messages.

This MVP includes admin login, dashboard, multi-session QR pairing, text sending, message history, REST API tokens, Docker and CI. It does not yet include inbound webhooks, media, campaigns, scheduled sending, role management, distributed queues, or opt-out automation. Baileys is an unofficial WhatsApp Web integration and may break when WhatsApp changes its protocol.

Checks: composer validate; php artisan test; npm install && npm run build in services/baileys; cargo fmt --check && cargo check in services/rust.
