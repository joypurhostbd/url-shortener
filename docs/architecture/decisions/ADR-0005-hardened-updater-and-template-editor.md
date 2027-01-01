# ADR-0005: Hardened 1-Click Updater & Safe Template Editor

- **Date:** 2027-01-01
- **Status:** Accepted

## Context
The requested feature set includes both a **1-Click Updater** and a **built-in Template Editor**. Naive implementations of either feature introduce critical Remote Code Execution (RCE) vulnerabilities (executing arbitrary unsigned ZIP archives or evaluating user-edited Blade/PHP templates). Additionally, the product is strictly for JoypurHost's own internal SaaS deployment (no external resale license server required).

## Decision
1. **1-Click Updater (Phase 7):**
   - Pulls releases exclusively from JoypurHost's configured internal release channel.
   - Requires **Ed25519 signature verification** (`sodium_crypto_sign_verify_detached`) and SHA-256 checksum validation before extraction.
   - Disabled unless `UPDATE_PUBLIC_KEY` is configured; restricted to `super-admin` with audit logging.
   - Performs pre-update file backup (`0600`, paired with the encrypted DB backup procedure in `docs/setup/deployment.md`), enters maintenance mode, overlays files atomically, runs migrations, and automatically rolls back both migrations and files on failure.
2. **Template Editor (Phase 6):**
   - Disallows arbitrary Blade directives or PHP execution from the web UI.
   - Scopes edits strictly to **child-theme CSS design tokens (variables), sanitized custom CSS, whitelisted layout component overrides, and sanitized header/footer HTML snippets**.

## Consequences
- Delivers full operational convenience for JoypurHost administrators without introducing RCE vectors.
- Keeps the updater architecture lean by omitting third-party resale licensing infrastructure.
