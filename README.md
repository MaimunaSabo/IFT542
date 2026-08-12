# CampusEnroll — secure PHP demo

Isolated teaching app for authentication hardening and web defences.

## Setup
1. Create the database and app user from `sql/schema.sql`.
2. Copy `.env.example` values into the process environment (or Apache SetEnv).
3. `php sql/seed.php`
4. Serve the folder with PHP/Apache. Do not expose it to the public internet.
5. `php tests/test_security.php`

Demo accounts (local only): change immediately if this host is shared.