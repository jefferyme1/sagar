-- Customer ↔ Supplier field parity + shared partner categories
-- Applied by start-portal.sh when missing.

-- Icon on shared party categories (match supplier category UI)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='party_categories' AND COLUMN_NAME='icon');
SET @s := IF(@c=0, 'ALTER TABLE `party_categories` ADD COLUMN `icon` varchar(50) NOT NULL DEFAULT ''tag'' AFTER `color`', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Expand customers to match supplier master data
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='trading_name');
SET @s := IF(@c=0, 'ALTER TABLE `customers`
  ADD COLUMN `trading_name` varchar(200) DEFAULT NULL AFTER `customer_name`,
  ADD COLUMN `company_reg_number` varchar(50) DEFAULT NULL AFTER `trading_name`,
  ADD COLUMN `vat_number` varchar(30) DEFAULT NULL AFTER `company_reg_number`,
  ADD COLUMN `currency` varchar(10) NOT NULL DEFAULT ''GBP'' AFTER `country`,
  ADD COLUMN `registered_address` text AFTER `address`,
  ADD COLUMN `trading_address` text AFTER `registered_address`,
  ADD COLUMN `emergency_contact_email` varchar(150) DEFAULT NULL AFTER `emergency_contact_phone`,
  ADD COLUMN `responsible_person_name` varchar(150) DEFAULT NULL AFTER `quality_recall_email`,
  ADD COLUMN `responsible_person_email` varchar(150) DEFAULT NULL AFTER `responsible_person_name`,
  ADD COLUMN `responsible_person_phone` varchar(30) DEFAULT NULL AFTER `responsible_person_email`,
  ADD COLUMN `qualified_person_name` varchar(150) DEFAULT NULL AFTER `responsible_person_phone`,
  ADD COLUMN `qualified_person_email` varchar(150) DEFAULT NULL AFTER `qualified_person_name`,
  ADD COLUMN `wda_licence_number` varchar(100) DEFAULT NULL AFTER `licence_expiry_date`,
  ADD COLUMN `wda_expiry_date` date DEFAULT NULL AFTER `wda_licence_number`,
  ADD COLUMN `mhra_registration` varchar(100) DEFAULT NULL AFTER `wda_expiry_date`,
  ADD COLUMN `gmp_certificate_number` varchar(100) DEFAULT NULL AFTER `mhra_registration`,
  ADD COLUMN `gmp_expiry_date` date DEFAULT NULL AFTER `gmp_certificate_number`,
  ADD COLUMN `gdp_certificate_number` varchar(100) DEFAULT NULL AFTER `gmp_expiry_date`,
  ADD COLUMN `gdp_expiry_date` date DEFAULT NULL AFTER `gdp_certificate_number`,
  ADD COLUMN `specials_licence_number` varchar(100) DEFAULT NULL AFTER `gdp_expiry_date`,
  ADD COLUMN `import_licence_number` varchar(100) DEFAULT NULL AFTER `specials_licence_number`,
  ADD COLUMN `controlled_drugs_licence` varchar(100) DEFAULT NULL AFTER `import_licence_number`,
  ADD COLUMN `eudragmdp_number` varchar(100) DEFAULT NULL AFTER `controlled_drugs_licence`,
  ADD COLUMN `iso_certifications` varchar(255) DEFAULT NULL AFTER `eudragmdp_number`,
  ADD COLUMN `bank_name` varchar(150) DEFAULT NULL AFTER `iso_certifications`,
  ADD COLUMN `bank_account_number` varchar(50) DEFAULT NULL AFTER `bank_name`,
  ADD COLUMN `bank_sort_code` varchar(20) DEFAULT NULL AFTER `bank_account_number`,
  ADD COLUMN `payment_terms` varchar(100) DEFAULT NULL AFTER `bank_sort_code`,
  ADD COLUMN `credit_limit` varchar(50) DEFAULT NULL AFTER `payment_terms`,
  ADD COLUMN `risk_notes` text AFTER `risk_rating`,
  ADD COLUMN `onboarding_date` date DEFAULT NULL AFTER `next_review_date`,
  ADD COLUMN `nhs_customer` tinyint(1) NOT NULL DEFAULT 0 AFTER `onboarding_date`,
  ADD COLUMN `nhs_framework_ref` varchar(100) DEFAULT NULL AFTER `nhs_customer`
', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Backfill registered_address from address where empty
UPDATE customers SET registered_address = address WHERE (registered_address IS NULL OR registered_address='') AND address IS NOT NULL AND address<>'';
UPDATE customers SET wda_licence_number = licence_number WHERE (wda_licence_number IS NULL OR wda_licence_number='') AND licence_number IS NOT NULL AND licence_number<>'';
UPDATE customers SET wda_expiry_date = licence_expiry_date WHERE wda_expiry_date IS NULL AND licence_expiry_date IS NOT NULL;

-- Ensure party categories seeded (idempotent)
INSERT INTO `party_categories` (`name`,`slug`,`description`,`requires_licence`,`licence_type`,`sort_order`,`icon`)
SELECT * FROM (
  SELECT 'Wholesaler' AS name, 'wholesaler' AS slug, 'Wholesale distribution' AS description, 1 AS requires_licence, 'WDA(H)' AS licence_type, 10 AS sort_order, 'building' AS icon UNION ALL
  SELECT 'Pharmacy','pharmacy','Community / retail pharmacy',1,'GPhC / Pharmacy',20,'capsule' UNION ALL
  SELECT 'Hospital / NHS','hospital','Hospital or NHS trust',1,'Hospital / NHS',30,'hospital' UNION ALL
  SELECT 'Manufacturer','manufacturer','MAH / manufacturer',1,'MIA / Manufacturer',40,'gear' UNION ALL
  SELECT 'Specials','specials','Specials / unlicensed',1,'Specials',50,'flask' UNION ALL
  SELECT 'Healthcare Professional','hcp','Named HCP / clinic',0,NULL,60,'person' UNION ALL
  SELECT 'Transport / 3PL','transport','Logistics / cold-chain carrier',0,NULL,70,'truck' UNION ALL
  SELECT 'Other','other','Other trading party',0,NULL,99,'tag'
) x WHERE NOT EXISTS (SELECT 1 FROM party_categories pc WHERE pc.slug=x.slug);
