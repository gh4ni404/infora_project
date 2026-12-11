---
paths:
  - 'database/migrations/**'
  - 'app/Services/DatabaseBackupService.php'
  - 'app/Models/SystemSetting.php'
---

# Migrations

## Foreign Keys and Reversible Migrations
Define foreign keys using $table->foreignId("column_id")->constrained("table_name") with deliberate deletion behavior. `down(): void` must reverse only changes owned by that migration. Document destructive or irreversible rollback limits and prefer forward repairs for restored or production data.

## Avoid New Database Unique Constraints
Do not add database `unique` constraints on entity text, codes, slugs, setting keys, or composite business/policy columns. Use primary keys, foreign keys, and plain indexes according to the existing schema. Preserve existing constraints unless the user explicitly requests changing them. Keep `schools.npsn` and `system_settings.setting_key` non-unique.

Where application writes must be serialized, use a shared lock for the same logical key. `SystemSetting::setValue()` uses a cache lock per exact `setting_key` around `updateOrCreate()`. All application writers for that key must follow the same path and share the cache store. `updateOrCreate()`, validation, foreign keys, and transactions alone do not prevent concurrent duplicate inserts.

Application locks do not constrain direct SQL or backup imports. Do not require a unique setting index during restore, and never silently delete or merge imported duplicates. Apply schema changes through new migrations and keep deployed migration history unchanged. See [.agents/rules/avoid-unique-constraints-on-entity-attributes.md](../../.agents/rules/avoid-unique-constraints-on-entity-attributes.md).

## MariaDB-First Cross-Engine Compatibility
Target MariaDB (10.6+ LTS / minimum 10.3) with `utf8mb4_unicode_ci` as the primary production database while maintaining compatibility with MySQL 8.0 and SQLite `:memory:` (used by Pest `RefreshDatabase`):
- Use Laravel Schema Builder types (`json()`, `enum()`, `index()`) and standard SQL functions (`REPLACE(...)`) instead of vendor-proprietary DDL or MySQL 8-only collations (`utf8mb4_0900_ai_ci`) or operators.
- Guard any engine-specific raw statements (`PRAGMA ...` vs `SET FOREIGN_KEY_CHECKS=...`) by inspecting the active driver name.
- Keep indexed string columns reasonably bounded (e.g., 20–150 chars on codes/keys in composite indexes) so `utf8mb4` index byte sizes stay well within InnoDB limits.

## Migration History and Restore Safety
- Ordinary migrations must surface unexpected schema conflicts. Do not add blanket `hasTable()` / `hasColumn()` guards: an early return from `up()` is still recorded as a successful migration and its `down()` can later remove imported data.
- A narrowly scoped repair may inspect existing schema when its ownership and rollback behavior are explicit. Table existence alone does not prove that columns, indexes, or constraints match.
- After restoring SQL, verify migration history before applying pending changes. Reject already-existing guarded tables or columns whose creating migration is missing from the history; do not silently adopt them into a new rollback batch.
- Reconcile inconsistent backups only after verifying the complete expected schema and the matching migration history from that backup. Do not bulk mark pending migrations as applied or rename historical files.
- Restore must report migration exceptions and nonzero command exits as failures, and invalidate sidebar cache only after successful synchronization. Do not claim full restore atomicity on engines where DDL commits implicitly.
- Never use `migrate:fresh` on the user's working database to repair a restore. See [.agents/rules/migration-sync-and-backups.md](../../.agents/rules/migration-sync-and-backups.md).

