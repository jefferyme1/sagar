-- Phase 1k — E-sign on Validation Pack / CAPA / Change Control (capability marker)
-- Extends EsignService gates beyond TE/Qual/Production Release.
-- Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('041_phase1k_esign_qms_gates');
