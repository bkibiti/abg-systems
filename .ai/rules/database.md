---
paths:
  - 'database/**'
---

# Database

## Existing schema is not migration-managed; new changes are
The `abg` database was not built from migrations, and `database/legacy-migrations` is reference only — never run those against `abg`, and never write a migration that recreates or alters a table those files describe without the user's explicit go-ahead.

Going forward (decided 2026-12-09), schema changes for new work are real migrations in `database/migrations`, applied via `php artisan migrate --force` in `deploy.sh`. Do not fall back to a hand-run `database/sql/*.sql` script for new changes. Still agree the change with the user before writing the migration — this says *how* to ship a schema change once agreed, not that any change is pre-approved.
