-- Phase 4s / key 243 — SystemHealth floor + SITE_SCOPED expand
-- Runtime: EXPECTED_MIGRATION_FLOOR = 243; SITE_SCOPED adds QMS/premises tables
-- (deviations, capas, change_controls, complaints, recalls, risk_assessments,
-- audits, supplier_audits, mhra_inspections, emergency_contacts,
-- business_continuity_plans, validation_packs). validation_packs company-wide NULL OK.
-- Permission EXPECTED_MODULES remains 87/87.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('243_phase4s_system_health_floor_site_expand');
