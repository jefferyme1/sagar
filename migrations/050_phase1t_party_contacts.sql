-- Phase 1t — Party department contacts (shared shape; SoftLifecycle void)
-- Polymorphic party_type + party_id; legacy flat columns retained as cache.
-- Idempotent.

CREATE TABLE IF NOT EXISTS `party_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `party_type` enum('customer','supplier','contractor') NOT NULL,
  `party_id` int unsigned NOT NULL,
  `department` enum('main','orders','accounts','quality_recall','delivery','emergency','rp','qp','other') NOT NULL DEFAULT 'main',
  `contact_name` varchar(150) DEFAULT NULL,
  `job_title` varchar(120) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(50) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `void_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_party_contacts_party` (`party_type`,`party_id`,`status`),
  KEY `idx_party_contacts_dept` (`party_type`,`party_id`,`department`,`status`),
  KEY `idx_party_contacts_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Backfill customers (skip if party already has any active contact)
INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'main', NULLIF(TRIM(c.main_contact_name),''), NULL, NULLIF(TRIM(c.main_contact_phone),''), 1, 'active', NOW()
FROM customers c
WHERE (NULLIF(TRIM(c.main_contact_name),'') IS NOT NULL OR NULLIF(TRIM(c.main_contact_phone),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id);

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'orders', NULL, NULLIF(TRIM(c.order_email),''), NULL, 0, 'active', NOW()
FROM customers c
WHERE NULLIF(TRIM(c.order_email),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='orders' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'accounts', NULL, NULLIF(TRIM(c.accounts_email),''), NULL, 0, 'active', NOW()
FROM customers c
WHERE NULLIF(TRIM(c.accounts_email),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='accounts' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'quality_recall', NULL, NULLIF(TRIM(c.quality_recall_email),''), NULL, 0, 'active', NOW()
FROM customers c
WHERE NULLIF(TRIM(c.quality_recall_email),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='quality_recall' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'delivery', NULLIF(TRIM(c.delivery_collection_contact),''), NULL, NULL, 0, 'active', NOW()
FROM customers c
WHERE NULLIF(TRIM(c.delivery_collection_contact),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='delivery' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'emergency', NULLIF(TRIM(c.emergency_contact_name),''), NULL, NULLIF(TRIM(c.emergency_contact_phone),''), 0, 'active', NOW()
FROM customers c
WHERE (NULLIF(TRIM(c.emergency_contact_name),'') IS NOT NULL OR NULLIF(TRIM(c.emergency_contact_phone),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='emergency' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'customer', c.id, 'rp', NULLIF(TRIM(c.responsible_person_name),''), NULLIF(TRIM(c.responsible_person_email),''), NULLIF(TRIM(c.responsible_person_phone),''), 0, 'active', NOW()
FROM customers c
WHERE (NULLIF(TRIM(COALESCE(c.responsible_person_name,'')),'') IS NOT NULL
   OR NULLIF(TRIM(COALESCE(c.responsible_person_email,'')),'') IS NOT NULL
   OR NULLIF(TRIM(COALESCE(c.responsible_person_phone,'')),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='customer' AND pc.party_id=c.id AND pc.department='rp' AND pc.status='active');

-- Backfill suppliers
INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'supplier', s.id, 'main', NULLIF(TRIM(s.contact_name),''), NULLIF(TRIM(s.email),''), NULLIF(TRIM(s.phone),''), 1, 'active', NOW()
FROM suppliers s
WHERE (NULLIF(TRIM(s.contact_name),'') IS NOT NULL OR NULLIF(TRIM(s.email),'') IS NOT NULL OR NULLIF(TRIM(s.phone),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='supplier' AND pc.party_id=s.id AND pc.department='main' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'supplier', s.id, 'emergency', NULLIF(TRIM(s.emergency_contact_name),''), NULL, NULLIF(TRIM(s.emergency_contact_phone),''), 0, 'active', NOW()
FROM suppliers s
WHERE (NULLIF(TRIM(s.emergency_contact_name),'') IS NOT NULL OR NULLIF(TRIM(s.emergency_contact_phone),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='supplier' AND pc.party_id=s.id AND pc.department='emergency' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'supplier', s.id, 'rp', NULLIF(TRIM(s.responsible_person_name),''), NULLIF(TRIM(s.responsible_person_email),''), NULLIF(TRIM(s.responsible_person_phone),''), 0, 'active', NOW()
FROM suppliers s
WHERE (NULLIF(TRIM(COALESCE(s.responsible_person_name,'')),'') IS NOT NULL
   OR NULLIF(TRIM(COALESCE(s.responsible_person_email,'')),'') IS NOT NULL
   OR NULLIF(TRIM(COALESCE(s.responsible_person_phone,'')),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='supplier' AND pc.party_id=s.id AND pc.department='rp' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'supplier', s.id, 'qp', NULLIF(TRIM(s.qualified_person_name),''), NULLIF(TRIM(s.qualified_person_email),''), NULL, 0, 'active', NOW()
FROM suppliers s
WHERE (NULLIF(TRIM(COALESCE(s.qualified_person_name,'')),'') IS NOT NULL
   OR NULLIF(TRIM(COALESCE(s.qualified_person_email,'')),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='supplier' AND pc.party_id=s.id AND pc.department='qp' AND pc.status='active');

-- Backfill contractors
INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'contractor', ct.id, 'main', NULLIF(TRIM(ct.main_contact),''), NULLIF(TRIM(ct.email),''), NULLIF(TRIM(ct.phone),''), 1, 'active', NOW()
FROM contractors ct
WHERE (NULLIF(TRIM(ct.main_contact),'') IS NOT NULL OR NULLIF(TRIM(ct.email),'') IS NOT NULL OR NULLIF(TRIM(ct.phone),'') IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='contractor' AND pc.party_id=ct.id AND pc.department='main' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'contractor', ct.id, 'accounts', NULL, NULLIF(TRIM(ct.accounts_email),''), NULL, 0, 'active', NOW()
FROM contractors ct
WHERE NULLIF(TRIM(ct.accounts_email),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='contractor' AND pc.party_id=ct.id AND pc.department='accounts' AND pc.status='active');

INSERT INTO party_contacts (party_type, party_id, department, contact_name, email, phone, is_primary, status, created_at)
SELECT 'contractor', ct.id, 'emergency', NULL, NULL, NULLIF(TRIM(ct.emergency_phone),''), 0, 'active', NOW()
FROM contractors ct
WHERE NULLIF(TRIM(ct.emergency_phone),'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM party_contacts pc WHERE pc.party_type='contractor' AND pc.party_id=ct.id AND pc.department='emergency' AND pc.status='active');

INSERT INTO permissions (user_id, module_slug, can_view, can_create, can_edit, can_delete)
SELECT u.id, 'party_contacts', 1, 1, 1, IF(u.role='rp',1,0)
FROM users u
WHERE u.role IN ('rp','manager') AND u.status='active'
  AND NOT EXISTS (
    SELECT 1 FROM permissions p WHERE p.user_id=u.id AND p.module_slug='party_contacts'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('050_phase1t_party_contacts');
