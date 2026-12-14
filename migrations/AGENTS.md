# AGENTS — Migrations and seeds

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## SQL files

This project keeps four database scripts:

- `20261208120000_migration.sql`: complete SQLite schema, rebuilt from scratch.
- `20261208120000_migration.mysql.sql`: complete MySQL schema, rebuilt from scratch.
- `20261208120100_seed.sql`: SQLite demo data.
- `20261208120100_seed.mysql.sql`: MySQL demo data.

Migration files must sort before their matching seed files by timestamp. The migration command only applies files ending in `_migration.sql` or `_migration.mysql.sql`. Seeds are separate: import the matching seed file once after its schema migration has completed. Seeds contain demo accounts; the password for each is `password123`.

## Rules

- Keep the SQLite and MySQL schemas paired and update both when the schema changes.
- Keep seed data paired by database driver and update both when demo data changes.
- The migration scripts intentionally drop and recreate application tables. They are for a fresh setup or an intentional full reset; applying them deletes existing application data.
- Do not add separate incremental `ALTER TABLE` migrations; update the complete schema scripts.
