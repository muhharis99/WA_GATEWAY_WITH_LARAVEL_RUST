# WhatsApp Gateway — Laravel + Rust + Baileys

> Repository initialization only. The application implementation has not yet been imported or generated.

This repository is the target for a WhatsApp Gateway built around:
- Laravel application/API and administrative interface.
- Rust services where the finalized architecture requires them.
- A TypeScript/Node.js Baileys service for WhatsApp Web sessions and messaging.

## Current status

The GitHub repository was empty at the time of initialization. No existing application source, Composer manifest, Cargo workspace, Node.js package manifest, migrations, lockfiles, or test suites were available to integrate.

This initial commit establishes the default branch so that development can proceed on the agreed development branch without rewriting repository history. It is **not** a completed or tested application.

## Development branch

`develop/laravel-rust-baileys-gateway`

## Security baseline

Never commit:
- `.env` files or production configuration.
- WhatsApp authentication/session directories, credentials, QR codes, or keys.
- API tokens, passwords, private keys, or signing secrets.
- Production database dumps, private logs, or temporary uploads.
- Dependency/build output such as `node_modules/` and Rust `target/`.

Use environment variables or a deployment secret manager. Commit only sanitized `.env.example` files.

## Implementation and validation

The following are pending until the actual application structure and source code are present:
- Laravel, Rust, and Baileys implementation.
- Database migrations and frontend.
- Automated tests and lint/type checks.
- GitHub Actions CI and deployment documentation.
- Pull request review and merge.

Do not report a check as passed unless it was executed against the corresponding project code.
