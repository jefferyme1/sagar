-- Phase 1q — Sync products.current_stock cache from batches + seed pest/fire contractors
-- Idempotent.

-- 1) Align denormalized cache with batch ledger (source of truth remains stock_batches)
UPDATE products p
SET current_stock = COALESCE((
  SELECT SUM(sb.quantity_available)
  FROM stock_batches sb
  WHERE sb.product_id = p.id AND sb.status = 'available'
), 0);

-- 2) Seed pest / fire contractors if missing (by exact name)
INSERT INTO contractors (contractor_name, service_type, main_contact, notes, created_by)
SELECT 'Guardian Pest Control Ltd', 'pest_control', 'Duty Desk', 'Seeded Phase 1q — replace with live contract details', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM contractors WHERE contractor_name = 'Guardian Pest Control Ltd');

INSERT INTO contractors (contractor_name, service_type, main_contact, notes, created_by)
SELECT 'SafeGuard Fire & Safety Ltd', 'fire_safety', 'Duty Desk', 'Seeded Phase 1q — replace with live contract details', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM contractors WHERE contractor_name = 'SafeGuard Fire & Safety Ltd');

-- 3) Assign pest + fire to every active site that lacks a non-void assignment
INSERT INTO site_contractor_assignments
  (site_id, contractor_id, service_type, scope, start_date, insurance_status, approval_status, status, notes, created_by)
SELECT sp.id, c.id, 'pest_control', 'Seeded from Phase 1q', CURDATE(), 'unknown', 'approved', 'active',
       'Auto-assigned pest control — confirm TA/contract', 1
FROM site_profiles sp
CROSS JOIN contractors c
WHERE c.contractor_name = 'Guardian Pest Control Ltd'
  AND sp.status IN ('active', 'under_review')
  AND NOT EXISTS (
    SELECT 1 FROM site_contractor_assignments a
    WHERE a.site_id = sp.id AND a.service_type = 'pest_control' AND a.status <> 'void'
  );

INSERT INTO site_contractor_assignments
  (site_id, contractor_id, service_type, scope, start_date, insurance_status, approval_status, status, notes, created_by)
SELECT sp.id, c.id, 'fire_safety', 'Seeded from Phase 1q', CURDATE(), 'unknown', 'approved', 'active',
       'Auto-assigned fire & safety — confirm TA/contract', 1
FROM site_profiles sp
CROSS JOIN contractors c
WHERE c.contractor_name = 'SafeGuard Fire & Safety Ltd'
  AND sp.status IN ('active', 'under_review')
  AND NOT EXISTS (
    SELECT 1 FROM site_contractor_assignments a
    WHERE a.site_id = sp.id AND a.service_type = 'fire_safety' AND a.status <> 'void'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('047_phase1q_stock_cache_pest_fire_seed');
