-- Phase 4r / key 242 — Settlement handoff marker
-- Docs: GAP_ANALYSIS_MASTER_SPEC next steps + SESSION_HANDOFF rewritten complete
-- except blocked cold-chain live API + install.sql refresh.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('242_phase4r_settlement_handoff_marker');
