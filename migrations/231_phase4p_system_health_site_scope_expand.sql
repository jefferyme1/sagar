-- Phase 4p — System Health SITE_SCOPED_TABLES expand + orphan checks (capability marker)
-- Runtime: SystemHealth checks site_id on returns, sales_orders, purchase_requests,
-- temperature_logs/mappings, falsified/defective, document_controls, forms_templates,
-- qualifications, technical_agreements, gdp_gap_analyses, workflow_tasks, production_releases
-- (only when column exists). EXPECTED_MIGRATION_FLOOR raised to settlement max.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('231_phase4p_system_health_site_scope_expand');
