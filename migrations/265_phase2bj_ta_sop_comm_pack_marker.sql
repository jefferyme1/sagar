-- Phase 2bj — Floor marker for TA bidirectional + SOP acknowledge/change pack + Communications UX
-- Docs: see GAP_ANALYSIS_MASTER_SPEC.md / MODULE_REGISTRY brief. Idempotent.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('265_phase2bj_ta_sop_comm_pack_marker');
