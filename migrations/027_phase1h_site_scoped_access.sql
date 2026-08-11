-- Phase 1h — Site-scoped access foundation (membership visibility)
-- Schema for user_site_assignments already exists (020). This migration backfills
-- a primary site for users with no active assignment, and records the slice.

-- Ensure every active user has at least one active site assignment (first site profile).
INSERT INTO user_site_assignments (user_id, site_id, role_at_site, is_primary, status, notes, created_by)
SELECT u.id,
       (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1),
       CASE WHEN u.role IN ('admin','rp','manager','staff') THEN u.role ELSE 'staff' END,
       1,
       'active',
       'Backfilled by migration 027 (site-scoped access).',
       u.id
FROM users u
WHERE COALESCE(u.status,'active') = 'active'
  AND (SELECT id FROM site_profiles ORDER BY id ASC LIMIT 1) IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM user_site_assignments a
    WHERE a.user_id = u.id AND a.status = 'active'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('027_phase1h_site_scoped_access');
