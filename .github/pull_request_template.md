## Summary

Describe the user-visible and technical changes.

## Architecture / modules changed

- [ ] Laravel application/API
- [ ] Rust service(s)
- [ ] Baileys TypeScript service
- [ ] Frontend/dashboard
- [ ] Database migrations
- [ ] Deployment and documentation

## Security review

- [ ] No `.env` or production secrets committed
- [ ] No WhatsApp session/authentication material or active QR codes committed
- [ ] No private keys, access tokens, passwords, or sensitive logs committed
- [ ] No production database dumps or private uploads committed
- [ ] Dependency/build artifacts are excluded

## Validation

Record actual commands and results. Do not mark checks as passed unless they were run.

- [ ] Rust: fmt, check, clippy, tests
- [ ] Node/Baileys: install, typecheck, lint, tests, audit
- [ ] Frontend: typecheck, lint, production build, responsive checks
- [ ] CI checks passed

## Deployment

- [ ] Deployment changes are documented
- [ ] No production deployment is triggered without explicit approval

## Incomplete work / risks

List any incomplete features, skipped checks, known risks, and follow-up work.
