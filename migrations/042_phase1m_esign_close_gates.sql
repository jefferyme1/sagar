-- Phase 1m — E-sign on Deviation / Complaint / Recall close + Document Control approve/effective
-- Capability marker only (logic in controllers + esign_fields partial).
-- Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('042_phase1m_esign_close_gates');
