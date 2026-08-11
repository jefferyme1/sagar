-- Phase 1o — E-sign on Returns close (capability marker)
-- Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('044_phase1o_esign_returns_close');
