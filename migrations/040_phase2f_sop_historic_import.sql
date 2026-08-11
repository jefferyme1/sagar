-- Phase 2f — Historic SOP CSV import (capability marker)
-- Import creates superseded history rows with content_hash + supersedes chain.
-- Does not call issueNewVersion (no re-sign queue). Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('040_phase2f_sop_historic_import');
