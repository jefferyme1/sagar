-- Phase 1bj — Marker: Customer/Supplier verification pack UI
-- Routes: /customer/{id}/verification-pack, /supplier/{id}/verification-pack
-- Generate pack (print CSS) + upload signed copy + RP approve. Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('281_phase1bj_party_verification_pack_ui');
