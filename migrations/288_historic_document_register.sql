-- Historic Document Register — past PDF/docs with optional batch/expiry lines (Commercial Pilot)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS historic_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  document_number VARCHAR(40) NOT NULL,
  document_type VARCHAR(60) NOT NULL,
  title VARCHAR(255) NOT NULL,
  reference_number VARCHAR(120) NULL,
  document_date DATE NOT NULL COMMENT 'Business / real-world date of the original document',
  party_type ENUM('none','customer','supplier','contractor','other') NOT NULL DEFAULT 'none',
  party_id INT UNSIGNED NULL,
  party_name VARCHAR(255) NULL,
  site_id INT UNSIGNED NULL,
  retention_class VARCHAR(40) NOT NULL DEFAULT '5y',
  retain_until DATE NULL COMMENT 'Computed/guide date; lifetime = NULL',
  summary TEXT NULL,
  source_note VARCHAR(500) NULL COMMENT 'e.g. Loaded from paper archive cupboard B',
  file_path VARCHAR(500) NULL,
  original_filename VARCHAR(255) NULL,
  mime_type VARCHAR(120) NULL,
  sha256 CHAR(64) NULL,
  file_size INT UNSIGNED NULL,
  status ENUM('active','void') NOT NULL DEFAULT 'active',
  void_reason TEXT NULL,
  voided_by INT UNSIGNED NULL,
  voided_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_historic_doc_number (document_number),
  KEY idx_hd_type_date (document_type, document_date),
  KEY idx_hd_party (party_type, party_id),
  KEY idx_hd_site (site_id),
  KEY idx_hd_status (status),
  KEY idx_hd_retain (retain_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS historic_document_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  historic_document_id INT UNSIGNED NOT NULL,
  line_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  product_id INT UNSIGNED NULL,
  product_name VARCHAR(255) NULL,
  batch_number VARCHAR(120) NULL,
  expiry_date DATE NULL,
  quantity DECIMAL(14,3) NULL,
  unit VARCHAR(40) NULL,
  notes VARCHAR(500) NULL,
  KEY idx_hdl_doc (historic_document_id),
  KEY idx_hdl_batch (batch_number),
  KEY idx_hdl_expiry (expiry_date),
  KEY idx_hdl_product (product_id),
  CONSTRAINT fk_hdl_doc FOREIGN KEY (historic_document_id) REFERENCES historic_documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO modules (name, slug, description, icon, sort_order)
SELECT 'Historic Documents', 'historic_documents', 'Past invoices/POs/SOPs/temps etc with PDF + batch lines', 'archive', 56
WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='historic_documents');
