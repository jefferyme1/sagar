-- Phase 1g — Workflow task engine (create / assign / complete / void)
-- Idempotent.

CREATE TABLE IF NOT EXISTS `workflow_tasks` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `priority` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','in_progress','completed','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `record_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` int(10) UNSIGNED DEFAULT NULL,
  `site_id` int(10) UNSIGNED DEFAULT NULL,
  `completion_notes` text COLLATE utf8mb4_unicode_ci,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int(10) UNSIGNED DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wt_number` (`task_number`),
  KEY `idx_wt_status` (`status`),
  KEY `idx_wt_assigned` (`assigned_to`),
  KEY `idx_wt_due` (`due_date`),
  KEY `idx_wt_record` (`record_type`,`record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `modules` (`name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 'Workflow Tasks', 'workflow_tasks', 'GDP workflow tasks — create, assign, complete, void', 'list-task', 54
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='workflow_tasks');

-- Seed example task for admin if table empty
INSERT INTO `workflow_tasks`
  (`task_number`,`title`,`description`,`priority`,`status`,`assigned_to`,`due_date`,`record_type`,`notes`,`created_by`)
SELECT 'TASK-2026-0001',
       'Review My Tasks inbox and assign follow-ups',
       'Seed workflow task — confirm assignees can see this on My Tasks and complete with notes.',
       'medium','open',
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1),
       DATE_ADD(CURDATE(), INTERVAL 7 DAY),
       NULL,
       'Seeded by migration 022.',
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1)
FROM DUAL
WHERE (SELECT COUNT(*) FROM workflow_tasks) = 0
  AND EXISTS (SELECT 1 FROM users WHERE email='admin@pharma.com' LIMIT 1);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('022_phase1g_workflow_tasks');
