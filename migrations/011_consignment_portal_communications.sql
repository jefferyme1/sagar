-- Controlled supplier portal references, consignment evidence and linked outbound communications.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='portal_url');
SET @sql := IF(@c=0,
  'ALTER TABLE suppliers
    ADD COLUMN portal_url varchar(500) DEFAULT NULL AFTER website,
    ADD COLUMN portal_username varchar(255) DEFAULT NULL AFTER portal_url,
    ADD COLUMN portal_credential_id int unsigned DEFAULT NULL AFTER portal_username',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='secure_credentials' AND COLUMN_NAME='encrypted_secret');
SET @sql := IF(@c=0,
  'ALTER TABLE secure_credentials
    ADD COLUMN encrypted_secret longtext DEFAULT NULL AFTER secret_fingerprint,
    ADD COLUMN secret_nonce varchar(255) DEFAULT NULL AFTER encrypted_secret',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE secure_credentials MODIFY COLUMN service_type enum(
  'xero','quickbooks','smtp','supplier_portal','cold_chain_api','ai_api','other'
) NOT NULL;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND COLUMN_NAME='consignment_type');
SET @sql := IF(@c=0,
  'ALTER TABLE dispatches
    ADD COLUMN consignment_type enum(''part'',''final'',''manual'') NOT NULL DEFAULT ''manual'' AFTER consignment_note,
    ADD COLUMN number_of_boxes int unsigned NOT NULL DEFAULT 0 AFTER consignment_type,
    ADD COLUMN number_of_pallets int unsigned NOT NULL DEFAULT 0 AFTER number_of_boxes,
    ADD COLUMN vehicle_registration varchar(50) DEFAULT NULL AFTER driver_company,
    ADD COLUMN handover_temperature decimal(6,2) DEFAULT NULL AFTER logger_details,
    ADD COLUMN temperature_unit enum(''C'',''F'') NOT NULL DEFAULT ''C'' AFTER handover_temperature,
    ADD COLUMN seal_condition varchar(100) DEFAULT NULL AFTER temperature_unit,
    ADD COLUMN signed_by_name varchar(200) DEFAULT NULL AFTER seal_condition,
    ADD COLUMN signed_at datetime DEFAULT NULL AFTER signed_by_name,
    ADD COLUMN signed_consignment_file varchar(255) DEFAULT NULL AFTER collection_evidence_file,
    ADD COLUMN temperature_evidence_file varchar(255) DEFAULT NULL AFTER signed_consignment_file',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS consignment_documents (
  id int unsigned NOT NULL AUTO_INCREMENT,
  document_number varchar(40) NOT NULL,
  dispatch_id int unsigned NOT NULL,
  version int unsigned NOT NULL DEFAULT 1,
  fulfillment_type enum('part','final','manual') NOT NULL,
  payload_json longtext NOT NULL,
  payload_hash char(64) NOT NULL,
  pdf_path varchar(500) DEFAULT NULL,
  status enum('issued','superseded','void') NOT NULL DEFAULT 'issued',
  issued_by int unsigned DEFAULT NULL,
  issued_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_consignment_document_number (document_number),
  UNIQUE KEY uq_consignment_dispatch_version (dispatch_id,version),
  KEY idx_consignment_dispatch (dispatch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='consignment_documents' AND COLUMN_NAME='pdf_path');
SET @sql := IF(@c=0, 'ALTER TABLE consignment_documents ADD COLUMN pdf_path varchar(500) DEFAULT NULL AFTER payload_hash', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS outbound_communications (
  id int unsigned NOT NULL AUTO_INCREMENT,
  communication_number varchar(30) NOT NULL,
  party_type enum('customer','supplier','transport') NOT NULL,
  party_id int unsigned DEFAULT NULL,
  sales_order_id int unsigned DEFAULT NULL,
  customer_invoice_id int unsigned DEFAULT NULL,
  supplier_invoice_id int unsigned DEFAULT NULL,
  dispatch_id int unsigned DEFAULT NULL,
  credit_note_id int unsigned DEFAULT NULL,
  recipient_email varchar(255) NOT NULL,
  subject varchar(255) NOT NULL,
  body text NOT NULL,
  attachment_path varchar(500) DEFAULT NULL,
  status enum('draft','queued','sent','failed') NOT NULL DEFAULT 'draft',
  failure_message text DEFAULT NULL,
  sent_at datetime DEFAULT NULL,
  created_by int unsigned DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_outbound_communication_number (communication_number),
  KEY idx_outbound_sales_order (sales_order_id),
  KEY idx_outbound_dispatch (dispatch_id),
  KEY idx_outbound_customer_invoice (customer_invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
