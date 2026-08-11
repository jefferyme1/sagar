-- Phase 1n — E-sign on Audit / Risk / MHRA / Falsified / Defective close (capability marker)
-- Extends EsignService gates. Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('043_phase1n_esign_audit_risk_close');
