-- Commercial Pilot floor 287: evidence metadata, installation, org settings, trade conditions
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS installations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  installation_id CHAR(36) NOT NULL,
  customer_org_name VARCHAR(255) NOT NULL DEFAULT '',
  product_version VARCHAR(64) NOT NULL DEFAULT '1.0.0-pilot',
  release_status VARCHAR(64) NOT NULL DEFAULT 'controlled_validation_candidate',
  schema_floor INT UNSIGNED NOT NULL DEFAULT 287,
  source_commit VARCHAR(64) NULL,
  build_date DATE NULL,
  manifest_fingerprint CHAR(64) NULL,
  environment VARCHAR(32) NOT NULL DEFAULT 'local',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_installation_id (installation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS organisation_settings (
  id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  legal_name VARCHAR(255) NOT NULL DEFAULT '',
  trading_name VARCHAR(255) NOT NULL DEFAULT '',
  registered_address TEXT NULL,
  company_number VARCHAR(64) NULL,
  vat_number VARCHAR(64) NULL,
  wda_number VARCHAR(64) NULL,
  portal_title VARCHAR(255) NOT NULL DEFAULT 'GDP Portal',
  logo_path VARCHAR(500) NULL,
  favicon_path VARCHAR(500) NULL,
  support_email VARCHAR(255) NULL,
  support_phone VARCHAR(64) NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Europe/London',
  currency VARCHAR(8) NOT NULL DEFAULT 'GBP',
  date_format VARCHAR(32) NOT NULL DEFAULT 'd/m/Y',
  email_domain VARCHAR(255) NULL,
  terminology_json JSON NULL,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  updated_by INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO organisation_settings (id, legal_name, trading_name, portal_title)
VALUES (1, '', '', 'GDP Portal');

CREATE TABLE IF NOT EXISTS trade_partner_conditions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  party_type ENUM('customer','supplier') NOT NULL,
  party_id INT UNSIGNED NOT NULL,
  permitted_site_id INT UNSIGNED NULL,
  permitted_product_id INT UNSIGNED NULL,
  permitted_category VARCHAR(80) NULL,
  permitted_activity VARCHAR(120) NULL,
  max_value DECIMAL(14,2) NULL,
  max_quantity DECIMAL(14,3) NULL,
  expires_on DATE NULL,
  additional_approval_required TINYINT(1) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  status ENUM('active','expired','void') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tpc_party (party_type, party_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS release_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  installation_id CHAR(36) NOT NULL,
  product_version VARCHAR(64) NOT NULL,
  schema_floor INT UNSIGNED NOT NULL,
  source_commit VARCHAR(64) NULL,
  manifest_fingerprint CHAR(64) NULL,
  previous_version VARCHAR(64) NULL,
  release_notes TEXT NULL,
  migration_result TEXT NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  deployed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_release_install (installation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE evidence_attachments ADD COLUMN installation_id VARCHAR(64) NULL;
ALTER TABLE evidence_attachments ADD COLUMN site_id INT UNSIGNED NULL;
ALTER TABLE evidence_attachments ADD COLUMN document_category VARCHAR(80) NULL;
ALTER TABLE evidence_attachments ADD COLUMN storage_filename VARCHAR(255) NULL;
ALTER TABLE evidence_attachments ADD COLUMN mime_type VARCHAR(120) NULL;
ALTER TABLE evidence_attachments ADD COLUMN sha256 CHAR(64) NULL;
ALTER TABLE evidence_attachments ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE evidence_attachments ADD COLUMN confidentiality VARCHAR(40) NOT NULL DEFAULT 'internal';
ALTER TABLE evidence_attachments ADD COLUMN verified_by INT UNSIGNED NULL;
ALTER TABLE evidence_attachments ADD COLUMN verified_at DATETIME NULL;
ALTER TABLE evidence_attachments ADD COLUMN retention_rule VARCHAR(80) NULL;
ALTER TABLE evidence_attachments ADD COLUMN review_at DATE NULL;
ALTER TABLE evidence_attachments ADD COLUMN predecessor_id INT UNSIGNED NULL;
ALTER TABLE evidence_attachments ADD COLUMN destruction_status VARCHAR(40) NULL;
