-- Phase 1j — E-sign hardening (policy / capability marker)
-- Reusable EsignService: signature profile + phrase + account password.
-- Wired: generic approval form, TE RP dispose, Qualification RP, Production Release RP.
-- Training matrix no longer auto-completes SOP signoffs.
-- Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('039_phase1j_esign_hardening');
