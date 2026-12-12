# WhatsApp Gateway — Laravel + Rust + Baileys

Self-hosted multi-session WhatsApp Gateway with a Laravel admin/API, a TypeScript Baileys service, a Rust outbound relay, and MySQL.

## Components

- Laravel 13: administrator login, dashboard, session/message records, Sanctum personal access tokens, validation and audit trail.
- Baileys (Node.js + TypeScript): WhatsApp Web connections, QR pairing, per-session authentication storage, and text-message delivery.
- Rust relay: authenticated internal boundary for outbound messages. It does not store WhatsApp credentials.
- MySQL: durable application data. Baileys authentication files are stored separately from MySQL.

## Run natively on Windows with Laragon (no Docker)

The repository includes a Laragon-specific environment template, Apache virtual-host example, and setup/start scripts.

1. Install Laragon with PHP 8.4 Thread Safe and MySQL 8.0. The supplied Laragon configuration uses MySQL port **3307**; confirm the port shown in your Laragon window.
2. Install Node.js 20 or newer and Rust stable. On Windows, Rust's MSVC toolchain also needs Visual Studio 2022 Build Tools with the **Desktop development with C++** workload.
3. Clone this repository into \`C:\laragon\www\WA_GATEWAY_WITH_LARAVEL_RUST\`.
4. Open Laragon's Database tool and create a database:
   \`CREATE DATABASE wa_gateway CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\`
5. Open Laragon Terminal in the project directory and run:
   \`powershell -ExecutionPolicy Bypass -File .\scripts\setup-laragon.ps1\`
   The script installs Composer/npm dependencies, generates unique internal keys and an administrator password, builds Baileys, checks Rust, and runs migrations/seeders. The administrator password is printed once at the end; save it.
6. Copy \`laragon\wa-gateway.test.conf.example\` to \`C:\laragon\etc\apache2\sites-enabled\wa-gateway.test.conf\`. If the project is not in the exact directory above, edit both \`DocumentRoot\` and \`Directory\` paths in the copied file.
7. Add \`127.0.0.1 wa-gateway.test\` to \`C:\Windows\System32\drivers\etc\hosts\` if Laragon has not already created the host entry. Ensure Apache's \`mod_rewrite\` is enabled and the virtual host allows \`AllowOverride All\`.
8. In Laragon, reload Apache. Then run \`scripts\start-laragon-services.bat\` from the project directory. It opens Baileys and Rust in separate terminal windows; keep both running.
9. Open \`http://wa-gateway.test\` and sign in with the administrator email/password from \`.env\` and the setup output.

Laragon serves Laravel through Apache's \`public\` directory. Do not point Apache's document root at the repository root. The Rust relay and Baileys service listen only on \`127.0.0.1\` for this native Windows setup.

### Laragon environment files

- Root \`.env.laragon.example\`: PHP/Laravel and MySQL settings. It is configured for \`127.0.0.1:3307\`, matching the screenshot configuration.
- \`services/baileys/.env.example\`: local Node.js service settings; authentication files default to \`services/baileys/data/auth\`.
- \`services/rust/.env.laragon.example\`: local Rust relay settings. Rust loads this service's \`.env\` via dotenvy.
- The setup script copies templates to ignored \`.env\` files. Never commit those generated files or Baileys authentication data.

If your Laragon MySQL uses a different port or password, edit the root \`.env\` before running the setup script. The script preserves an existing \`.env\`, fills missing internal secrets, and synchronizes the matching keys to both services.

### Health checks

- Laravel: \`http://wa-gateway.test/up\`
- Baileys: \`http://127.0.0.1:3001/health\`
- Rust relay: \`http://127.0.0.1:3002/health\`

## Start with Docker

Docker Compose remains available as an alternative. It uses the Docker-specific \`.env.example\` (MySQL service hostname \`mysql\`, port \`3306\`).

1. Copy \`.env.example\` to \`.env\`.
2. Generate a unique APP_KEY. Run \`php artisan key:generate\` after dependencies are available, or set \`APP_KEY=base64:<output>\` using \`openssl rand -base64 32\`.
3. Replace DB_PASSWORD, MYSQL_ROOT_PASSWORD, ADMIN_PASSWORD, BAILEYS_API_KEY, and RUST_RELAY_KEY with unique random values. Internal keys must be at least 32 characters.
4. Start: \`docker compose up -d --build\`.
5. Run migrations: \`docker compose exec app php artisan migrate --force\`.
6. Create administrator: \`docker compose exec app php artisan db:seed --class=AdminUserSeeder\`.
7. Open \`http://localhost:8000\`.

The seed command creates an administrator only when ADMIN_PASSWORD is at least 12 characters. Never use example secrets in production.

## API

Create a Sanctum token using \`php artisan gateway:token admin@example.com\` and send it as \`Authorization: Bearer YOUR_TOKEN\`.

Endpoints under \`/api/v1\`:
- GET \`/health\`
- GET \`/sessions\`
- POST \`/sessions\` with JSON \`{ "name": "Customer Service" }\`
- POST \`/sessions/{id}/connect\`
- POST \`/sessions/{id}/logout\`
- GET \`/messages\`
- POST \`/messages\` with JSON \`{ "session_id": 1, "to": "081234567890", "message": "Hello" }\`

Connect responses can contain a QR data URL. Treat it as a temporary login credential: do not share or log it.

## Security and limitations

Serve production Laravel behind HTTPS. Keep internal ports 3001 and 3002 private. Use unique long secrets, encrypted backups, restricted admin access, and never commit .env or WhatsApp auth material. Obtain recipient consent and comply with WhatsApp terms; do not send unsolicited bulk messages.

This MVP includes admin login, dashboard, multi-session QR pairing, text sending, message history, REST API tokens, Docker definitions, native Laragon scripts, and CI. It does not yet include inbound webhooks, media, campaigns, scheduled sending, role management, distributed queues, or opt-out automation. Baileys is an unofficial WhatsApp Web integration and may break when WhatsApp changes its protocol.

Checks: composer validate; php artisan test; npm install && npm run build in services/baileys; cargo fmt --check && cargo check in services/rust.
