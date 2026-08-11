-- Phase 1B.1 — Qualification submit metadata + notifications pending-RP type
-- cPanel-safe: plain ALTER (installer ignores duplicate column/key/FK). No PREPARE/user-vars.

ALTER TABLE `qualifications` ADD COLUMN `submitted_by` int unsigned DEFAULT NULL;
ALTER TABLE `qualifications` ADD COLUMN `submitted_at` datetime DEFAULT NULL;
ALTER TABLE `qualifications` ADD COLUMN `submission_version` int unsigned NOT NULL DEFAULT 0;
ALTER TABLE `qualifications` ADD KEY `idx_qual_submitted_by` (`submitted_by`);
ALTER TABLE `qualifications` ADD KEY `idx_qual_dossier_status_party` (`dossier_status`,`status`,`party_type`);
ALTER TABLE `qualifications` ADD CONSTRAINT `fk_qual_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `notifications`
  MODIFY COLUMN `alert_type` enum(
    'licence_expiry',
    'capa_overdue',
    'stock_low',
    'stock_out',
    'po_overdue',
    'delivery_overdue',
    'contract_expiry',
    'audit_due',
    'payment_overdue',
    'qualification_pending_rp'
  ) NOT NULL;

ALTER TABLE `notifications` ADD COLUMN `user_id` int unsigned DEFAULT NULL;
ALTER TABLE `notifications` ADD COLUMN `dedupe_key` varchar(120) DEFAULT NULL;
ALTER TABLE `notifications` ADD KEY `idx_notif_user_unread` (`user_id`,`is_read`,`is_dismissed`);
ALTER TABLE `notifications` ADD UNIQUE KEY `uq_notif_dedupe` (`dedupe_key`);
ALTER TABLE `notifications` ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('289_phase1b1_qualification_submit_notify_tasks');
