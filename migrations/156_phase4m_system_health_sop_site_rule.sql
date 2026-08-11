-- Phase 4k+ — System Health SOP site_id rule (company-wide Both/All may omit site_id)
-- Marker only; logic in SystemHealth::addGdpIntegrityChecks.
INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('156_phase4m_system_health_sop_site_rule');
