-- AARJAY GDP Portal install.sql
-- Regenerated from live aarjay_gdp schema+data (settlement floor 243+) on 2026-07-18
-- Source of truth: migrated runtime DB. Do not hand-edit SoftLifecycle/site_id columns.
-- Previous copy: install.sql.bak-pre-244

-- MySQL dump 10.13  Distrib 9.5.0, for macos15.7 (arm64)
--
-- Host: localhost    Database: aarjay_gdp
-- ------------------------------------------------------
-- Server version	9.5.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `account_reopenings`
--

DROP TABLE IF EXISTS `account_reopenings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_reopenings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `reopening_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` int unsigned NOT NULL,
  `request_date` date NOT NULL,
  `inactive_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `new_licence_check` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_questionnaire` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `complaint_issue_review` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `risk_rating_update` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `rp_approved_by` int unsigned DEFAULT NULL,
  `rp_approval_date` date DEFAULT NULL,
  `decision` enum('pending','reopen','reject','conditional') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `conditions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `evidence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','under_review','rp_review','approved','rejected','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reopening_number` (`reopening_number`),
  KEY `idx_ar_customer` (`customer_id`),
  KEY `idx_ar_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_reopenings`
--

LOCK TABLES `account_reopenings` WRITE;
/*!40000 ALTER TABLE `account_reopenings` DISABLE KEYS */;
INSERT INTO `account_reopenings` VALUES (1,'AR-2026-0001',5,'2026-07-10','Customer account was pending/high risk due to licence re-qualification requirement.','Updated licence details reviewed; additional RP approval required before unrestricted supply.','Updated questionnaire requested and partially reviewed.','No open critical complaints; previous concerns reviewed by QA.','high',1,'2026-07-10','conditional','Conditional approval: first three orders require RP review and valid transport confirmation.',NULL,'approved',NULL,NULL,1,'2026-07-10 23:20:00','2026-07-10 23:20:00');
/*!40000 ALTER TABLE `account_reopenings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `account_statement_lines`
--

DROP TABLE IF EXISTS `account_statement_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_statement_lines` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `statement_id` int unsigned NOT NULL,
  `line_date` date NOT NULL,
  `reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `debit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_asl_statement` (`statement_id`),
  KEY `idx_asl_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_statement_lines`
--

LOCK TABLES `account_statement_lines` WRITE;
/*!40000 ALTER TABLE `account_statement_lines` DISABLE KEYS */;
INSERT INTO `account_statement_lines` VALUES (1,1,'2026-06-24','CI-2026-0001','Final invoice pending',111.00,0.00,'active',NULL,NULL);
/*!40000 ALTER TABLE `account_statement_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `account_statements`
--

DROP TABLE IF EXISTS `account_statements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_statements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `statement_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_type` enum('customer','supplier') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_id` int unsigned NOT NULL,
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `statement_date` date NOT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_debits` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_credits` decimal(12,2) NOT NULL DEFAULT '0.00',
  `closing_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','generated','sent','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `statement_number` (`statement_number`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_statements`
--

LOCK TABLES `account_statements` WRITE;
/*!40000 ALTER TABLE `account_statements` DISABLE KEYS */;
INSERT INTO `account_statements` VALUES (1,'CST-2026-0001','customer',1,'Boots Pharmacy Ltd','2026-06-01','2026-06-30','2026-07-01',0.00,111.00,0.00,111.00,'generated',NULL,NULL,'Seed customer statement.',1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `account_statements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounting_integrations`
--

DROP TABLE IF EXISTS `accounting_integrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounting_integrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `provider` enum('xero','quickbooks','sage','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('not_configured','configured','test_mode','connected','error','disabled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_configured',
  `status_changed_at` datetime DEFAULT NULL,
  `client_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `api_base_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sync_sales_invoices` tinyint(1) NOT NULL DEFAULT '1',
  `sync_purchase_invoices` tinyint(1) NOT NULL DEFAULT '1',
  `sync_contractor_invoices` tinyint(1) NOT NULL DEFAULT '1',
  `sync_payments` tinyint(1) NOT NULL DEFAULT '1',
  `sync_vat_report` tinyint(1) NOT NULL DEFAULT '1',
  `last_tested_at` datetime DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_provider` (`provider`),
  KEY `idx_ai_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounting_integrations`
--

LOCK TABLES `accounting_integrations` WRITE;
/*!40000 ALTER TABLE `accounting_integrations` DISABLE KEYS */;
INSERT INTO `accounting_integrations` VALUES (1,'xero','Xero Sandbox Stub','test_mode',NULL,'YOUR_XERO_CLIENT_ID','YOUR_TENANT_ID','https://api.xero.com',1,1,1,1,1,NULL,'Stage 4 integration stub only. Do not store secrets until encrypted credential storage is implemented.',1,1,'2026-07-10 22:30:00','2026-07-10 22:30:00'),(2,'quickbooks','QuickBooks Sandbox Stub','not_configured',NULL,'YOUR_QB_CLIENT_ID','YOUR_REALM_ID','https://sandbox-quickbooks.api.intuit.com',1,1,1,1,1,NULL,'Stage 4 integration stub only.',1,1,'2026-07-10 22:35:00','2026-07-10 22:35:00');
/*!40000 ALTER TABLE `accounting_integrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounting_sync_logs`
--

DROP TABLE IF EXISTS `accounting_sync_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounting_sync_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `integration_id` int unsigned DEFAULT NULL,
  `sync_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` enum('export','import') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'export',
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `records_attempted` int unsigned NOT NULL DEFAULT '0',
  `records_succeeded` int unsigned NOT NULL DEFAULT '0',
  `records_failed` int unsigned NOT NULL DEFAULT '0',
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asl_integration` (`integration_id`),
  KEY `idx_asl_type` (`sync_type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounting_sync_logs`
--

LOCK TABLES `accounting_sync_logs` WRITE;
/*!40000 ALTER TABLE `accounting_sync_logs` DISABLE KEYS */;
INSERT INTO `accounting_sync_logs` VALUES (1,1,'vat_report','export','dry_run',3,3,0,'Seed dry run: VAT report export prepared for Xero sandbox stub. No external API call made.',1,'2026-07-10 22:40:00');
/*!40000 ALTER TABLE `accounting_sync_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts_communication_log`
--

DROP TABLE IF EXISTS `accounts_communication_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts_communication_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `communication_date` date NOT NULL,
  `party_type` enum('customer','supplier','contractor','accountant','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('open','waiting_response','closed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_communication_log`
--

LOCK TABLES `accounts_communication_log` WRITE;
/*!40000 ALTER TABLE `accounts_communication_log` DISABLE KEYS */;
INSERT INTO `accounts_communication_log` VALUES (1,'2026-07-10','accountant','External Accountant','QMS portal export pack','Sent initial VAT/payment export pack for review.','closed',NULL,NULL,1,'2026-07-10 21:15:00');
/*!40000 ALTER TABLE `accounts_communication_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts_payments`
--

DROP TABLE IF EXISTS `accounts_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts_payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `party_type` enum('customer','supplier','contractor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_id` int unsigned DEFAULT NULL,
  `invoice_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `due_date` date DEFAULT NULL,
  `payment_status` enum('pending','part_paid','paid','overdue','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `paid_date` date DEFAULT NULL,
  `bank_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ap_status` (`payment_status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_payments`
--

LOCK TABLES `accounts_payments` WRITE;
/*!40000 ALTER TABLE `accounts_payments` DISABLE KEYS */;
INSERT INTO `accounts_payments` VALUES (1,'contractor','contractor_invoice',1,'COOL-INV-2026-001','CoolTech Refrigeration Ltd',540.00,'2026-07-31','pending',NULL,NULL,NULL,'BACS-COOL-0701','Awaiting payment run.','2026-07-10 21:10:00'),(2,'contractor','contractor_invoice',2,'CAL-INV-2026-001','Calibrate UK Ltd',144.00,'2026-07-31','paid',NULL,NULL,'2026-07-05','BACS-CAL-0701','Paid.','2026-07-10 21:10:00');
/*!40000 ALTER TABLE `accounts_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `record_id` int DEFAULT NULL COMMENT 'ID of the record that was changed',
  `record_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. supplier, invoice, user',
  `old_values` json DEFAULT NULL COMMENT 'Previous state (UK audit trail requirement)',
  `new_values` json DEFAULT NULL COMMENT 'New state after change',
  `session_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'PHP session ID for traceability',
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Browser/client for security audit',
  `severity` enum('info','warning','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'info',
  `retention_flag` tinyint(1) DEFAULT '0' COMMENT 'Flag records that must be retained per UK law (min 5 years GDP)',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `module` (`module`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=125 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,1,'LOGIN','Auth','User logged in','127.0.0.1','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,'info',0),(2,1,'CREATE','Invoices','Created invoice INV-0001','127.0.0.1','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,'info',0),(3,1,'CREATE','Invoices','Created invoice INV-0002','127.0.0.1','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,'info',0),(4,2,'CREATE','Invoices','Created invoice INV-0003','127.0.0.1','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,'info',0),(5,1,'UPDATE','Invoices','Updated invoice INV-0001 status to paid','127.0.0.1','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,'info',0),(6,1,'UPDATE','Users','Updated user: Sarah Johnson (sarah@pharma.com) ID 2','152.59.5.64','2026-06-21 17:38:23',NULL,NULL,NULL,NULL,'464da3213457045d5b2f4060ddbf439e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(7,1,'UPDATE','Users','Updated user: Sarah Johnson (sarah@pharma.com) ID 2','152.59.5.64','2026-06-21 17:38:23',NULL,NULL,NULL,NULL,'464da3213457045d5b2f4060ddbf439e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(8,1,'UPDATE','Users','Updated user: Sarah Johnson (sarah@pharma.com) ID 2','152.59.5.64','2026-06-21 17:39:58',NULL,NULL,NULL,NULL,'464da3213457045d5b2f4060ddbf439e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(9,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-21 17:44:31',NULL,NULL,NULL,NULL,'be7da010908f8f83574089b87e5c0098','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(10,1,'LOGIN','Auth','User logged in successfully','152.59.1.246','2026-06-21 17:47:46',NULL,NULL,NULL,NULL,'804c643b3628b0133799965ee2a152dd','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(11,1,'CREATE','supplier_audits','Audit added for Sigma Pharmaceuticals: satisfactory (ref: Aud-2026-06-21)','152.59.5.253','2026-06-21 18:15:02',4,'supplier',NULL,'{\"audit_id\": \"1\", \"audit_date\": \"2026-06-21\", \"audit_type\": \"periodic\", \"overall_rating\": \"satisfactory\", \"report_reference\": \"Aud-2026-06-21\"}','464da3213457045d5b2f4060ddbf439e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',1),(12,1,'LOGOUT','Auth','User logged out','45.148.13.231','2026-06-21 18:19:40',NULL,NULL,NULL,NULL,'0959f8394600251e5546df889114907e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(13,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-21 18:20:29',NULL,NULL,NULL,NULL,'93530527fccb5a54ecbd6c1a3070f370','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(14,1,'LOGOUT','Auth','User logged out','152.59.5.253','2026-06-21 18:24:43',NULL,NULL,NULL,NULL,'464da3213457045d5b2f4060ddbf439e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(15,1,'LOGIN','Auth','User logged in successfully','152.59.5.253','2026-06-21 18:25:00',NULL,NULL,NULL,NULL,'9f964dd3b3626a83cbcc7b3706958558','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(16,1,'LOGOUT','Auth','User logged out','152.59.5.253','2026-06-21 18:28:10',NULL,NULL,NULL,NULL,'9f964dd3b3626a83cbcc7b3706958558','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(17,1,'LOGOUT','Auth','User logged out','152.59.1.32','2026-06-21 18:31:54',NULL,NULL,NULL,NULL,'804c643b3628b0133799965ee2a152dd','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(18,1,'LOGIN','Auth','User logged in successfully','136.226.233.113','2026-06-21 22:42:40',NULL,NULL,NULL,NULL,'413322b10f06a123a4992593237b3f4f','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(19,1,'LOGOUT','Auth','User logged out','167.103.186.123','2026-06-21 22:54:54',NULL,NULL,NULL,NULL,'413322b10f06a123a4992593237b3f4f','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(20,1,'LOGIN','Auth','User logged in successfully','152.59.4.51','2026-06-22 03:25:08',NULL,NULL,NULL,NULL,'398ec4b930ae148dd6683acc1c7c8155','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(21,1,'UPDATE','Suppliers','Updated supplier: Alliance Healthcare UK (ID 1)','152.59.4.51','2026-06-22 03:28:45',1,'supplier','{\"id\": 1, \"city\": \"Hoddesdon\", \"email\": \"david.clarke@alliancehealthcare.co.uk\", \"notes\": null, \"phone\": \"020 7946 0123\", \"status\": \"active\", \"address\": \"1 Vestry Road\", \"country\": \"United Kingdom\", \"website\": null, \"currency\": \"GBP\", \"postcode\": \"EN11 0DE\", \"bank_name\": null, \"created_at\": \"2026-06-21 11:45:10\", \"risk_level\": \"medium\", \"risk_notes\": null, \"updated_at\": \"2026-06-21 11:45:10\", \"vat_number\": \"GB123456789\", \"approved_by\": null, \"blacklisted\": 0, \"duns_number\": null, \"company_name\": \"Alliance Healthcare UK\", \"contact_name\": \"David Clarke\", \"credit_limit\": null, \"nhs_supplier\": 0, \"trading_name\": null, \"approved_date\": null, \"payment_terms\": \"30 days\", \"supplier_type\": \"wholesaler\", \"bank_sort_code\": null, \"next_audit_due\": null, \"approved_status\": \"pending\", \"gdp_expiry_date\": null, \"gmp_expiry_date\": null, \"last_audit_date\": null, \"onboarding_date\": null, \"trading_address\": null, \"wda_expiry_date\": null, \"blacklist_reason\": null, \"eudragmdp_number\": null, \"mhra_registration\": null, \"nhs_framework_ref\": null, \"company_reg_number\": null, \"iso_certifications\": null, \"registered_address\": null, \"wda_licence_number\": null, \"bank_account_number\": null, \"import_licence_number\": null, \"qualified_person_name\": null, \"emergency_contact_name\": null, \"gdp_certificate_number\": null, \"gmp_certificate_number\": null, \"qualified_person_email\": null, \"emergency_contact_email\": null, \"emergency_contact_phone\": null, \"responsible_person_name\": null, \"specials_licence_number\": null, \"controlled_drugs_licence\": null, \"responsible_person_email\": null, \"responsible_person_phone\": null}','{\"city\": \"Hoddesdon\", \"email\": \"david.clarke@alliancehealthcare.co.uk\", \"notes\": \"\", \"phone\": \"020 7946 0123\", \"status\": \"active\", \"country\": \"United Kingdom\", \"website\": \"\", \"currency\": \"GBP\", \"postcode\": \"EN11 0DE\", \"bank_name\": \"\", \"categories\": [1, 2, 3, 8, 9], \"risk_level\": \"medium\", \"risk_notes\": \"\", \"vat_number\": \"GB123456789\", \"company_name\": \"Alliance Healthcare UK\", \"contact_name\": \"David Clarke\", \"credit_limit\": \"\", \"nhs_supplier\": \"0\", \"trading_name\": \"\", \"payment_terms\": \"30 days\", \"bank_sort_code\": \"\", \"approved_status\": \"approved\", \"gdp_expiry_date\": \"\", \"gmp_expiry_date\": \"\", \"onboarding_date\": \"\", \"trading_address\": \"\", \"wda_expiry_date\": \"\", \"eudragmdp_number\": \"\", \"mhra_registration\": \"\", \"nhs_framework_ref\": \"\", \"company_reg_number\": \"\", \"iso_certifications\": \"\", \"registered_address\": \"Register address\", \"wda_licence_number\": \"\", \"bank_account_number\": \"\", \"import_licence_number\": \"\", \"qualified_person_name\": \"\", \"emergency_contact_name\": \"Emergency contact name\", \"gdp_certificate_number\": \"\", \"gmp_certificate_number\": \"\", \"qualified_person_email\": \"\", \"emergency_contact_email\": \"emergency@gmail.com\", \"emergency_contact_phone\": \"4455223366\", \"responsible_person_name\": \"David\", \"specials_licence_number\": \"\", \"controlled_drugs_licence\": \"\", \"responsible_person_email\": \"david@nhs.com\", \"responsible_person_phone\": \"4422663355\"}','398ec4b930ae148dd6683acc1c7c8155','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',1),(22,1,'UPDATE','Suppliers','Updated supplier: MedExpress UK Ltd (ID 6)','152.59.4.51','2026-06-22 03:30:49',6,'supplier','{\"id\": 6, \"city\": \"Cleckheaton\", \"email\": \"cfrost@medexpress.co.uk\", \"notes\": null, \"phone\": \"0113 456 7890\", \"status\": \"inactive\", \"address\": \"7 Interchange 26\", \"country\": \"United Kingdom\", \"website\": null, \"currency\": \"GBP\", \"postcode\": \"BD19 4TZ\", \"bank_name\": null, \"created_at\": \"2026-06-21 11:45:10\", \"risk_level\": \"medium\", \"risk_notes\": null, \"updated_at\": \"2026-06-21 11:45:10\", \"vat_number\": null, \"approved_by\": null, \"blacklisted\": 0, \"duns_number\": null, \"company_name\": \"MedExpress UK Ltd\", \"contact_name\": \"Caroline Frost\", \"credit_limit\": null, \"nhs_supplier\": 0, \"trading_name\": null, \"approved_date\": null, \"payment_terms\": \"30 days\", \"supplier_type\": \"wholesaler\", \"bank_sort_code\": null, \"next_audit_due\": null, \"approved_status\": \"pending\", \"gdp_expiry_date\": null, \"gmp_expiry_date\": null, \"last_audit_date\": null, \"onboarding_date\": null, \"trading_address\": null, \"wda_expiry_date\": null, \"blacklist_reason\": null, \"eudragmdp_number\": null, \"mhra_registration\": null, \"nhs_framework_ref\": null, \"company_reg_number\": null, \"iso_certifications\": null, \"registered_address\": null, \"wda_licence_number\": null, \"bank_account_number\": null, \"import_licence_number\": null, \"qualified_person_name\": null, \"emergency_contact_name\": null, \"gdp_certificate_number\": null, \"gmp_certificate_number\": null, \"qualified_person_email\": null, \"emergency_contact_email\": null, \"emergency_contact_phone\": null, \"responsible_person_name\": null, \"specials_licence_number\": null, \"controlled_drugs_licence\": null, \"responsible_person_email\": null, \"responsible_person_phone\": null}','{\"city\": \"Cleckheaton\", \"email\": \"cfrost@medexpress.co.uk\", \"notes\": \"\", \"phone\": \"0113 456 7890\", \"status\": \"inactive\", \"country\": \"United Kingdom\", \"website\": \"\", \"currency\": \"GBP\", \"postcode\": \"BD19 4TZ\", \"bank_name\": \"\", \"categories\": [3, 4, 10, 12], \"risk_level\": \"low\", \"risk_notes\": \"\", \"vat_number\": \"\", \"company_name\": \"MedExpress UK Ltd\", \"contact_name\": \"Caroline Frost\", \"credit_limit\": \"\", \"nhs_supplier\": \"0\", \"trading_name\": \"\", \"payment_terms\": \"30 days\", \"bank_sort_code\": \"\", \"approved_status\": \"approved\", \"gdp_expiry_date\": \"\", \"gmp_expiry_date\": \"\", \"onboarding_date\": \"\", \"trading_address\": \"\", \"wda_expiry_date\": \"\", \"eudragmdp_number\": \"\", \"mhra_registration\": \"\", \"nhs_framework_ref\": \"\", \"company_reg_number\": \"\", \"iso_certifications\": \"\", \"registered_address\": \"Register address\", \"wda_licence_number\": \"\", \"bank_account_number\": \"\", \"import_licence_number\": \"\", \"qualified_person_name\": \"\", \"emergency_contact_name\": \"\", \"gdp_certificate_number\": \"\", \"gmp_certificate_number\": \"\", \"qualified_person_email\": \"\", \"emergency_contact_email\": \"\", \"emergency_contact_phone\": \"\", \"responsible_person_name\": \"Caroline\", \"specials_licence_number\": \"\", \"controlled_drugs_licence\": \"\", \"responsible_person_email\": \"caroline@gmail.com\", \"responsible_person_phone\": \"\"}','398ec4b930ae148dd6683acc1c7c8155','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',1),(23,1,'LOGOUT','Auth','User logged out','152.59.4.51','2026-06-22 03:31:59',NULL,NULL,NULL,NULL,'398ec4b930ae148dd6683acc1c7c8155','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(24,1,'LOGIN','Auth','User logged in successfully','152.59.4.51','2026-06-22 03:32:26',NULL,NULL,NULL,NULL,'aade3b47a655b163ca2cf09ead23beac','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(25,1,'LOGOUT','Auth','User logged out','152.59.4.51','2026-06-22 03:34:07',NULL,NULL,NULL,NULL,'aade3b47a655b163ca2cf09ead23beac','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(26,1,'LOGOUT','Auth','User logged out','152.59.2.31','2026-06-22 10:01:16',NULL,NULL,NULL,NULL,'b85be5aadc871767062d8dda81a32d7e','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(27,1,'LOGIN','Auth','User logged in successfully','152.59.2.31','2026-06-22 10:06:32',NULL,NULL,NULL,NULL,'0abe299304df13aa05b34e4411bab393','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(28,1,'LOGOUT','Auth','User logged out','152.59.2.31','2026-06-22 10:07:23',NULL,NULL,NULL,NULL,'0abe299304df13aa05b34e4411bab393','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(29,1,'LOGIN','Auth','User logged in successfully','152.59.2.202','2026-06-22 10:52:46',NULL,NULL,NULL,NULL,'830ce6b9ce6e933c30a59f97deb43251','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(30,1,'CREATE','Products','Created product: Medicine 1 (ID 1)','152.59.2.202','2026-06-22 11:16:26',1,'product',NULL,'{\"sku\": \"med001\", \"form\": \"hard\", \"name\": \"Medicine 1\", \"unit\": \"each\", \"brand\": \"Cipla Med\", \"status\": \"active\", \"barcode\": \"654s4df\", \"category\": \"tablet\", \"strength\": \"250mg\", \"vat_rate\": \"20\", \"max_stock\": \"100\", \"cost_price\": \"10\", \"supplier_id\": \"2\", \"generic_name\": \"Head\", \"manufacturer\": \"Cipla\", \"current_stock\": \"10\", \"reorder_level\": \"5\", \"selling_price\": \"12\", \"licence_number\": \"lic001\", \"last_expiry_date\": \"2026-06-01\", \"max_temp_celsius\": \"8\", \"min_temp_celsius\": \"4\", \"reorder_quantity\": \"7\", \"last_batch_number\": \"#sdf54\", \"cold_chain_required\": 0, \"refrigeration_required\": 0, \"controlled_drug_schedule\": \"1\"}','830ce6b9ce6e933c30a59f97deb43251','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',1),(31,1,'CREATE','Contracts','Created contract CON-0001: Contract 1 (ID 1)','152.59.2.202','2026-06-22 11:19:49',1,'contract',NULL,'{\"title\": \"Contract 1\", \"status\": \"draft\", \"currency\": \"GBP\", \"end_date\": \"2027-07-22\", \"key_terms\": \"1- key term 1\\r\\n2- key term 2\", \"start_date\": \"2026-06-22\", \"description\": \"this is descrription of contract\", \"review_date\": \"2026-08-20\", \"reviewed_by\": \"1\", \"supplier_id\": 2, \"renewal_date\": \"2026-10-23\", \"contract_type\": \"nda\", \"contract_value\": \"500\", \"signatory_name\": \"Sagar\", \"document_reference\": \"\", \"supplier_signatory_name\": \"David\"}','830ce6b9ce6e933c30a59f97deb43251','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',1),(32,1,'LOGOUT','Auth','User logged out','152.59.2.202','2026-06-22 11:20:04',NULL,NULL,NULL,NULL,'830ce6b9ce6e933c30a59f97deb43251','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(33,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-22 11:47:47',NULL,NULL,NULL,NULL,'a68ace9bce01939e318c233526bb0841','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(34,1,'LOGIN','Auth','User logged in successfully','152.59.0.183','2026-06-22 18:41:38',NULL,NULL,NULL,NULL,'0ae2518f2188f52591616c6f0f5e961a','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(35,1,'LOGIN','Auth','User logged in successfully','148.252.141.215','2026-06-22 19:15:43',NULL,NULL,NULL,NULL,'10e7bf8637986c4dc497b85ac2a82448','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(36,1,'LOGIN','Auth','User logged in successfully','148.252.141.215','2026-06-22 20:22:50',NULL,NULL,NULL,NULL,'9bca1b54f014d7c7bbf65f04569bf438','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(37,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-23 01:19:06',NULL,NULL,NULL,NULL,'f815f5c259f81b002821e8170771f38a','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(38,1,'LOGIN','Auth','User logged in successfully','136.226.233.113','2026-06-23 01:19:27',NULL,NULL,NULL,NULL,'4ce44eedbdaab25c0bf309834e228b6c','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(39,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-23 01:19:28',NULL,NULL,NULL,NULL,'8b76e1b2cee99d853c20fa65e0240524','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(40,1,'CREATE','Products','Created product: amlodipine (ID 2)','45.148.13.231','2026-06-23 01:22:25',2,'product',NULL,'{\"sku\": \"\", \"form\": \"tablet\", \"name\": \"amlodipine\", \"unit\": \"pack\", \"brand\": \"sandoz\", \"status\": \"active\", \"barcode\": \"\", \"category\": \"tablet\", \"strength\": \"10mg\", \"vat_rate\": \"20\", \"max_stock\": \"\", \"cost_price\": \"0\", \"supplier_id\": \"\", \"generic_name\": \"amlodipine\", \"manufacturer\": \"sandoz\", \"current_stock\": \"0\", \"reorder_level\": \"0\", \"selling_price\": \"0\", \"licence_number\": \"\", \"last_expiry_date\": \"\", \"max_temp_celsius\": \"\", \"min_temp_celsius\": \"\", \"reorder_quantity\": \"0\", \"last_batch_number\": \"\", \"cold_chain_required\": 0, \"refrigeration_required\": 0, \"controlled_drug_schedule\": \"none\"}','8b76e1b2cee99d853c20fa65e0240524','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',1),(41,1,'LOGOUT','Auth','User logged out','45.148.13.231','2026-06-23 01:45:34',NULL,NULL,NULL,NULL,'8b76e1b2cee99d853c20fa65e0240524','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(42,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-23 01:45:58',NULL,NULL,NULL,NULL,'235334e7e8682a4471094f602916acfb','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(43,1,'LOGIN','Auth','User logged in successfully','152.59.2.39','2026-06-23 02:02:33',NULL,NULL,NULL,NULL,'e431d01d1b9f4a0068d7f5dbfd83db47','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(44,1,'LOGIN','Auth','User logged in successfully','152.59.2.39','2026-06-23 02:05:38',NULL,NULL,NULL,NULL,'c11d6ab260b0273b6c185ab08dd5570a','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(45,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-06-23 03:35:08',NULL,NULL,NULL,NULL,'1b25392a43734a2ae2fbc467232d51a2','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(46,1,'LOGIN','Auth','User logged in successfully','167.103.186.123','2026-06-23 03:36:53',NULL,NULL,NULL,NULL,'d0f5fa8344468d361c0233923863cfc9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(47,1,'LOGOUT','Auth','User logged out','167.103.186.123','2026-06-23 03:48:01',NULL,NULL,NULL,NULL,'d0f5fa8344468d361c0233923863cfc9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(48,1,'LOGIN','Auth','User logged in successfully','152.59.0.2','2026-06-23 21:34:46',NULL,NULL,NULL,NULL,'4b0b2684d75754ce770dcc0f00e38322','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(49,1,'LOGOUT','Auth','User logged out','152.59.0.2','2026-06-23 21:36:13',NULL,NULL,NULL,NULL,'4b0b2684d75754ce770dcc0f00e38322','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36','info',0),(50,1,'LOGIN','Auth','User logged in successfully','152.59.36.86','2026-06-26 19:23:47',NULL,NULL,NULL,NULL,'b848b2d7c2fdfbe57291d5e744497af0','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(51,1,'LOGOUT','Auth','User logged out','152.59.36.86','2026-06-26 19:24:29',NULL,NULL,NULL,NULL,'b848b2d7c2fdfbe57291d5e744497af0','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(52,1,'LOGIN','Auth','User logged in successfully','92.207.214.207','2026-06-26 22:43:48',NULL,NULL,NULL,NULL,'eb6522617d7abe0323b69e54c17b43e5','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(53,1,'LOGIN','Auth','User logged in successfully','136.226.233.113','2026-06-27 17:06:24',NULL,NULL,NULL,NULL,'1a851e1c8123e31b6e3c142eac274e6b','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(54,1,'LOGIN','Auth','User logged in successfully','136.226.233.113','2026-06-27 17:09:13',NULL,NULL,NULL,NULL,'ef493dbc33085d2edf41c58a803172fd','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(55,1,'LOGOUT','Auth','User logged out','136.226.233.113','2026-06-27 17:18:58',NULL,NULL,NULL,NULL,'ef493dbc33085d2edf41c58a803172fd','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','info',0),(56,1,'LOGIN','Auth','User logged in successfully','152.59.3.65','2026-07-01 15:00:09',NULL,NULL,NULL,NULL,'e6c8080fbcd98c33fdaa37c9308a19ea','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','info',0),(57,1,'LOGOUT','Auth','User logged out','152.59.3.65','2026-07-01 15:01:23',NULL,NULL,NULL,NULL,'e6c8080fbcd98c33fdaa37c9308a19ea','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','info',0),(58,1,'LOGIN','Auth','User logged in successfully','45.148.13.231','2026-07-01 15:02:31',NULL,NULL,NULL,NULL,'46d70fc0e3dbceb427979a382f9e27d6','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(59,1,'LOGIN','Auth','User logged in successfully','152.59.3.241','2026-07-01 22:56:54',NULL,NULL,NULL,NULL,'2995dc771fe4cfa9f968a37583cca192','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','info',0),(60,1,'LOGIN','Auth','User logged in successfully','152.59.3.166','2026-07-02 01:46:30',NULL,NULL,NULL,NULL,'0fc591d8b2efc2535bc518cbf999841f','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','info',0),(61,1,'LOGIN','Auth','User logged in successfully','152.59.0.18','2026-07-03 19:17:43',NULL,NULL,NULL,NULL,'f284f3548ef1f816fe3aa30276a9cb73','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(62,1,'LOGOUT','Auth','User logged out','152.59.0.18','2026-07-03 19:19:13',NULL,NULL,NULL,NULL,'f284f3548ef1f816fe3aa30276a9cb73','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(63,1,'LOGIN','Auth','User logged in successfully','152.59.0.18','2026-07-03 19:19:31',NULL,NULL,NULL,NULL,'ec113d677d503499d2c1a513e8b32630','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(64,1,'LOGIN','Auth','User logged in successfully','92.207.214.207','2026-07-03 19:29:44',NULL,NULL,NULL,NULL,'01f05923899a786757833b1c8bf45585','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Mobile/15E148 Safari/604.1','info',0),(65,1,'LOGIN','Auth','User logged in successfully','92.207.214.207','2026-07-03 19:31:50',NULL,NULL,NULL,NULL,'d9ce5f99efe3dbd4d7651563c974bf2f','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(66,1,'CREATE','Invoices','Created invoice INV-0007 (ID 7)','92.207.214.207','2026-07-03 19:34:10',NULL,NULL,NULL,NULL,'d9ce5f99efe3dbd4d7651563c974bf2f','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(67,1,'LOGIN','Auth','User logged in successfully','92.207.214.207','2026-07-03 20:41:43',NULL,NULL,NULL,NULL,'de97cf8141b73bfcce209cee412c8c15','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(68,1,'LOGIN','Auth','User logged in successfully','152.59.5.33','2026-07-03 21:08:19',NULL,NULL,NULL,NULL,'5a3c8c00e652c164f570b2c99777e99a','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(69,1,'LOGOUT','Auth','User logged out','152.59.5.33','2026-07-03 21:26:09',NULL,NULL,NULL,NULL,'5a3c8c00e652c164f570b2c99777e99a','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','info',0),(70,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 07:54:38',NULL,NULL,NULL,NULL,'0d317b156134b4218db6dd6197980424','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',0),(71,1,'UPDATE','Profile','Changed own account password','127.0.0.1','2026-07-16 07:57:44',NULL,NULL,NULL,NULL,'0d317b156134b4218db6dd6197980424','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','warning',0),(72,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 08:42:08',NULL,NULL,NULL,NULL,'09e1447ac09e3b9288f31af383c35c11','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',0),(73,1,'UPDATE','Profile','Changed own account password','127.0.0.1','2026-07-16 08:42:59',NULL,NULL,NULL,NULL,'09e1447ac09e3b9288f31af383c35c11','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','warning',0),(74,1,'LOGOUT','Auth','User logged out','127.0.0.1','2026-07-16 09:44:08',NULL,NULL,NULL,NULL,'09e1447ac09e3b9288f31af383c35c11','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',0),(75,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 09:44:27',NULL,NULL,NULL,NULL,'1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',0),(76,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 12:31:45',NULL,NULL,NULL,NULL,'975a4c17f69e9d1320395e241920df0a','curl/8.7.1','info',0),(77,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 12:32:38',NULL,NULL,NULL,NULL,'234fa84ea6d5e6f635b2e53fa98e2b0a','curl/8.7.1','info',0),(78,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 13:05:41',NULL,NULL,NULL,NULL,'c9715037c390fdc0a7971c9c6abfdc23','curl/8.7.1','info',0),(79,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 13:06:05',NULL,NULL,NULL,NULL,'99e9b4faf8ea9f29a4f8f75286310669','curl/8.7.1','info',0),(80,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-16 13:13:51',NULL,NULL,NULL,NULL,'65d99ce3801298cd07fafd24ffe33710','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(81,1,'UPDATE','Profile','Changed own account password','127.0.0.1','2026-07-16 13:14:54',NULL,NULL,NULL,NULL,'65d99ce3801298cd07fafd24ffe33710','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','warning',0),(82,1,'CREATE','Products','Created product: FREESTYLE LIBRE PLUS (ID 13)','127.0.0.1','2026-07-16 14:12:02',13,'product',NULL,'{\"sku\": \"\", \"form\": \"\", \"name\": \"FREESTYLE LIBRE PLUS\", \"unit\": \"pack\", \"brand\": \"ABOTTE\", \"status\": \"active\", \"barcode\": \"\", \"category\": \"other\", \"strength\": \"2\", \"vat_rate\": \"20\", \"max_stock\": \"\", \"cost_price\": \"0\", \"supplier_id\": \"\", \"generic_name\": \"\", \"manufacturer\": \"\", \"current_stock\": \"0\", \"reorder_level\": \"0\", \"selling_price\": \"0\", \"licence_number\": \"\", \"last_expiry_date\": \"\", \"max_temp_celsius\": \"\", \"min_temp_celsius\": \"\", \"reorder_quantity\": \"0\", \"last_batch_number\": \"\", \"cold_chain_required\": 0, \"refrigeration_required\": 0, \"controlled_drug_schedule\": \"none\"}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(83,1,'CREATE','Customer Invoices','Created proforma invoice #4','127.0.0.1','2026-07-16 14:14:55',4,'customer_invoice',NULL,'{\"notes\": \"\", \"due_date\": \"2026-07-16\", \"paid_date\": \"\", \"line_count\": 1, \"net_amount\": 57300, \"vat_amount\": 11460, \"customer_id\": \"5\", \"gross_amount\": 68760, \"invoice_date\": \"2026-07-16\", \"invoice_type\": \"proforma\", \"bank_reference\": \"\", \"credit_note_id\": \"\", \"payment_status\": \"draft\", \"sales_order_id\": \"\", \"customer_po_number\": \"fjdjf\", \"payment_terms_code\": \"upfront\", \"payment_terms_days\": 0, \"source_proforma_id\": \"0\", \"batch_details_added\": false, \"payment_terms_label\": \"Upfront / Immediate\", \"final_invoice_generated\": 0}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(84,1,'CREATE','Purchase Requests','Created Purchase Request PR-2026-0006 (ID 7)','127.0.0.1','2026-07-16 14:18:13',7,'purchase_request',NULL,'{\"notes\": \"\", \"status\": \"draft\", \"order_date\": \"2026-07-16\", \"ordered_by\": \"1\", \"supplier_id\": 1, \"order_method\": \"email\", \"sales_order_id\": 0, \"payment_due_date\": \"2026-08-15\", \"payment_terms_code\": \"net_30\", \"payment_terms_days\": 30, \"payment_terms_label\": \"30 days\", \"supplier_invoice_file\": \"\", \"expected_delivery_date\": \"2026-07-23\", \"supplier_confirmation_file\": \"\"}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(85,1,'CREATE','Products','Created product: DEPO PROVERA (ID 14)','127.0.0.1','2026-07-16 14:30:48',14,'product',NULL,'{\"sku\": \"\", \"form\": \"\", \"name\": \"DEPO PROVERA\", \"unit\": \"pack\", \"brand\": \"\", \"status\": \"active\", \"barcode\": \"\", \"category\": \"injection\", \"strength\": \"150MG/ML\", \"vat_rate\": \"5\", \"max_stock\": \"\", \"cost_price\": \"0\", \"supplier_id\": \"\", \"generic_name\": \"\", \"manufacturer\": \"\", \"current_stock\": \"0\", \"reorder_level\": \"0\", \"selling_price\": \"0\", \"licence_number\": \"\", \"last_expiry_date\": \"\", \"max_temp_celsius\": \"\", \"min_temp_celsius\": \"\", \"reorder_quantity\": \"0\", \"last_batch_number\": \"\", \"cold_chain_required\": 0, \"refrigeration_required\": 0, \"controlled_drug_schedule\": \"none\"}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(86,1,'CREATE','Customers','Created customer: SMARTWAYS (ID 7)','127.0.0.1','2026-07-16 14:39:06',7,'customer',NULL,'{\"city\": \"LONDON\", \"notes\": \"\", \"address\": \"\", \"country\": \"United Kingdom\", \"website\": \"\", \"currency\": \"GBP\", \"postcode\": \"HA2 6NW\", \"bank_name\": \"\", \"categories\": [16, 20, 23, 25, 1, 26, 5], \"risk_notes\": \"\", \"vat_number\": \"43434343434\", \"order_email\": \"MAK@123.COM\", \"risk_rating\": \"low\", \"credit_limit\": \"\", \"nhs_customer\": \"0\", \"trading_name\": \"SMARTWAYS\", \"customer_name\": \"SMARTWAYS\", \"customer_type\": \"\", \"payment_terms\": \"30 days\", \"account_status\": \"active\", \"accounts_email\": \"\", \"bank_sort_code\": \"\", \"licence_number\": \"\", \"approval_status\": \"approved\", \"gdp_expiry_date\": \"\", \"gmp_expiry_date\": \"\", \"licence_details\": \"\", \"onboarding_date\": \"2026-07-16\", \"trading_address\": \"10 LYON ROAD\", \"wda_expiry_date\": \"\", \"eudragmdp_number\": \"\", \"next_review_date\": \"\", \"main_contact_name\": \"MANOJ\", \"mhra_registration\": \"SL2342424\", \"nhs_framework_ref\": \"\", \"company_reg_number\": \"34934946\", \"iso_certifications\": \"\", \"main_contact_phone\": \"42342323234\", \"registered_address\": \"10 LYON ROAD\", \"wda_licence_number\": \"3243434\", \"bank_account_number\": \"\", \"licence_expiry_date\": \"\", \"customer_portal_link\": \"\", \"quality_recall_email\": \"\", \"import_licence_number\": \"\", \"qualified_person_name\": \"\", \"emergency_contact_name\": \"\", \"gdp_certificate_number\": \"\", \"gmp_certificate_number\": \"\", \"qualified_person_email\": \"\", \"emergency_contact_email\": \"\", \"emergency_contact_phone\": \"\", \"responsible_person_name\": \"JOE ROW\", \"specials_licence_number\": \"\", \"controlled_drugs_licence\": \"\", \"responsible_person_email\": \"\", \"responsible_person_phone\": \"\", \"default_payment_terms_code\": \"net_30\", \"delivery_collection_contact\": \"\"}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(87,1,'CREATE','Customer Invoices','Created proforma invoice #5','127.0.0.1','2026-07-16 14:43:36',5,'customer_invoice',NULL,'{\"notes\": \"\", \"due_date\": \"2026-07-16\", \"paid_date\": \"\", \"line_count\": 2, \"net_amount\": 57850, \"vat_amount\": 11487.5, \"customer_id\": \"7\", \"gross_amount\": 69337.5, \"invoice_date\": \"2026-07-16\", \"invoice_type\": \"proforma\", \"bank_reference\": \"\", \"credit_note_id\": \"\", \"payment_status\": \"pending\", \"sales_order_id\": \"\", \"customer_po_number\": \"\", \"payment_terms_code\": \"upfront\", \"payment_terms_days\": 0, \"source_proforma_id\": \"0\", \"batch_details_added\": false, \"payment_terms_label\": \"Upfront / Immediate\", \"final_invoice_generated\": 0}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(88,1,'CREATE','GDP Gap Analysis','Created GDP Gap Analysis GAP-2026-0002 (ID 2)','127.0.0.1','2026-07-17 16:11:04',2,'gdp_gap_analysis',NULL,NULL,'1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(89,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 17:27:26',NULL,NULL,NULL,NULL,'31c5adad4bb492766095be0327d851f3','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','info',0),(90,1,'UPDATE','Profile','Changed own account password','127.0.0.1','2026-07-17 17:28:02',NULL,NULL,NULL,NULL,'31c5adad4bb492766095be0327d851f3','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15','warning',0),(91,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 17:48:35',NULL,NULL,NULL,NULL,'79237747aafad16997205525585ef889','curl/8.7.1','info',0),(92,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 17:48:35',NULL,NULL,NULL,NULL,'f4587fb66689b40304a624178059b919','curl/8.7.1','info',0),(93,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 17:49:13',NULL,NULL,NULL,NULL,'6ac52e60aaffc4e552c96a9f8ceaf192','curl/8.7.1','info',0),(94,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 17:55:50',NULL,NULL,NULL,NULL,'1137668b878f5a52280296ea1ba1182d','curl/8.7.1','info',0),(95,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 18:07:22',NULL,NULL,NULL,NULL,'c6c0ced1dc9c997a6c476bfe51e2024e','curl/8.7.1','info',0),(96,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-17 18:07:45',NULL,NULL,NULL,NULL,'64c35f4e55e616ca71292cc94bbe4d8b','curl/8.7.1','info',0),(97,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 04:36:11',NULL,NULL,NULL,NULL,'f3ac115f7309816aaca481650386b5f4','curl/8.7.1','info',0),(98,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 04:42:27',NULL,NULL,NULL,NULL,'b90ffae96cba07fdf10e0a14833807f8','curl/8.7.1','info',0),(99,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 04:46:02',NULL,NULL,NULL,NULL,'154c3855380539e029404a484afcf1b1','curl/8.7.1','info',0),(100,1,'VOID','Cleaning Logs','Void cleaning_logs CLN-2026-0002 (ID 2): Phase 3c smoke void','unknown','2026-07-18 04:54:07',2,'cleaning_logs','{\"status\": \"pass\"}','{\"action\": \"void\", \"reason\": \"Phase 3c smoke void\", \"to_status\": \"void\", \"from_status\": \"pass\", \"site_context\": null}','920d600a6be53dde93f4b9d34f5901da','','warning',1),(101,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 04:54:08',NULL,NULL,NULL,NULL,'475eb895f5ceca57967887e8a91f31d8','curl/8.7.1','info',0),(102,1,'VOID','Cold-chain Imports','Void cold_chain_import test (ID 3): Phase 3d void smoke','unknown','2026-07-18 05:59:15',3,'cold_chain_import','{\"status\": \"processed\"}','{\"action\": \"void\", \"reason\": \"Phase 3d void smoke\", \"to_status\": \"void\", \"from_status\": \"processed\", \"site_context\": null}','321a42c0c1aeb29929a5e1acf733810b','','warning',1),(103,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 05:59:16',NULL,NULL,NULL,NULL,'72d15d2492ccdd66f10b35db13322343','curl/8.7.1','info',0),(104,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:12:16',NULL,NULL,NULL,NULL,'39bff501501087e036df472b57715cb1','curl/8.7.1','info',0),(105,1,'VOID','Evidence Attachments','Void evidence_attachment ATT-2026-0002 (ID 2): Phase 1f smoke void','unknown','2026-07-18 06:18:40',2,'evidence_attachment','{\"status\": \"active\"}','{\"action\": \"void\", \"reason\": \"Phase 1f smoke void\", \"to_status\": \"void\", \"from_status\": \"active\", \"site_context\": null}','c9de346cebf827024251a2cace124431','','warning',1),(106,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:18:40',NULL,NULL,NULL,NULL,'788b82380cb9ff5752b6c59b45f338b6','curl/8.7.1','info',0),(107,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:22:27',NULL,NULL,NULL,NULL,'7f179940620a7a8632a410d0a0b971c3','curl/8.7.1','info',0),(108,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:22:35',NULL,NULL,NULL,NULL,'c8bc73e0f8dba09bb42ce4c35ab152e9','curl/8.7.1','info',0),(109,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:22:44',NULL,NULL,NULL,NULL,'54f5e6d595a82df1ae1f7989614ec31f','curl/8.7.1','info',0),(110,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:31:55',NULL,NULL,NULL,NULL,'0b6dca1bdda9dc9bb550a53cba5523a7','curl/8.7.1','info',0),(111,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:39:13',NULL,NULL,NULL,NULL,'67f97929ad7768923e0202bca898577c','curl/8.7.1','info',0),(112,1,'CREATE','GDP Gap Analysis','Created GDP Gap Analysis GAP-2026-0003 (ID 3)','127.0.0.1','2026-07-18 06:40:14',3,'gdp_gap_analysis',NULL,NULL,'1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1),(113,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:43:50',NULL,NULL,NULL,NULL,'4060e3e98e3a38dcb98b8514cbc53d75','curl/8.7.1','info',0),(114,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:45:43',NULL,NULL,NULL,NULL,'cc8f2d5b6f1507b6af66db2bd7264995','curl/8.7.1','info',0),(115,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:50:00',NULL,NULL,NULL,NULL,'00656a2e23919912181f3b48057aa634','curl/8.7.1','info',0),(116,4,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:50:00',NULL,NULL,NULL,NULL,'33621a195d25f1bb137c3c2d0ae1ec54','curl/8.7.1','info',0),(117,4,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:50:11',NULL,NULL,NULL,NULL,'5bbdbb11ff703ce64ffe5459696e2f66','curl/8.7.1','info',0),(118,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:54:54',NULL,NULL,NULL,NULL,'9bc21040fda959c5e072912ae49b7292','curl/8.7.1','info',0),(119,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:55:09',NULL,NULL,NULL,NULL,'ed116eee779adbfafb68f834f0663de1','curl/8.7.1','info',0),(120,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:55:43',NULL,NULL,NULL,NULL,'e67490cd1737f012e99358a39314c85a','curl/8.7.1','info',0),(121,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:56:09',NULL,NULL,NULL,NULL,'2dcee15c2ca982c8523b55c266a4a686','Python-urllib/3.9','info',0),(122,1,'LOGIN','Auth','User logged in successfully','127.0.0.1','2026-07-18 06:56:31',NULL,NULL,NULL,NULL,'746e899cfb6ad74f3d35161173836433','Python-urllib/3.9','info',0),(123,1,'UPDATE','Temperature','Updated temperature log ID 2','127.0.0.1','2026-07-18 10:45:39',2,'temperature_log',NULL,NULL,'1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','warning',1),(124,1,'UPDATE','CAPA','Advanced CAPA CAPA-2026-0002 in_progress → effectiveness_check','127.0.0.1','2026-07-18 10:47:55',2,'capa','{\"status\": \"in_progress\"}','{\"status\": \"effectiveness_check\", \"approval_id\": null}','1fd45a0fc7e5d9fbd16f8cb96194790e','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.11.25 Chrome/144.0.7559.236 Electron/40.10.3 Safari/537.36','info',1);
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_assistant_messages`
--

DROP TABLE IF EXISTS `ai_assistant_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_assistant_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` int unsigned NOT NULL,
  `sender` enum('user','assistant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aia_msg_thread` (`thread_id`),
  KEY `idx_aia_msg_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_assistant_messages`
--

LOCK TABLES `ai_assistant_messages` WRITE;
/*!40000 ALTER TABLE `ai_assistant_messages` DISABLE KEYS */;
INSERT INTO `ai_assistant_messages` VALUES (1,1,'user','How should I prepare for inspection?','active',NULL,NULL,1,'2026-07-10 23:59:59'),(2,1,'assistant','Local GDP Assistant response (no external AI/API call).\nRole context: QA / RP Assistant.\n\nInspection preparation guidance:\nOpen GDP Gap Analysis and Inspection Packs. Check SOPs, training, CAPA, recalls, technical agreements, calibration, premises checks and MHRA Inspection History.\n\nReminder: This helper is template-based and should be reviewed by RP/QA before relying on its output.','active',NULL,NULL,1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `ai_assistant_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_assistant_threads`
--

DROP TABLE IF EXISTS `ai_assistant_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_assistant_threads` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `thread_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `assistant_role` enum('rp','qa','warehouse','accounts','auditor','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'qa',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `thread_number` (`thread_number`),
  KEY `idx_aia_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_assistant_threads`
--

LOCK TABLES `ai_assistant_threads` WRITE;
/*!40000 ALTER TABLE `ai_assistant_threads` DISABLE KEYS */;
INSERT INTO `ai_assistant_threads` VALUES (1,'AIA-2026-0001','Seed GDP Assistant Thread','qa','active',NULL,NULL,1,'2026-07-10 23:59:59','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `ai_assistant_threads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_report_drafts`
--

DROP TABLE IF EXISTS `ai_report_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_report_drafts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `draft_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `report_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` int unsigned DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prompt_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `draft_text` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','reviewed','approved','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `draft_number` (`draft_number`),
  KEY `idx_air_type` (`report_type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_report_drafts`
--

LOCK TABLES `ai_report_drafts` WRITE;
/*!40000 ALTER TABLE `ai_report_drafts` DISABLE KEYS */;
INSERT INTO `ai_report_drafts` VALUES (1,'AIR-2026-0001','gdp_gap_summary',1,'GDP Gap Analysis Inspection Readiness Draft','Seed draft generated after Stage 4 AI report writer was added.','AI-assisted GDP report draft\nGenerated: 10/07/2026 22:00\nReport type: GDP Gap Analysis Summary\n\nAssessment GAP-2026-0001 shows the portal is substantially built with remaining actions tracked through training and premises/equipment records.\n\nRecommended closing statement:\nAll amber/red actions should be tracked to closure with retained evidence and RP/QA review before inspection.','draft',NULL,NULL,1,'2026-07-10 22:00:00','2026-07-10 22:00:00');
/*!40000 ALTER TABLE `ai_report_drafts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `approval_signatures`
--

DROP TABLE IF EXISTS `approval_signatures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `approval_signatures` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_id` int unsigned DEFAULT NULL,
  `approval_context` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `signature_id` int unsigned DEFAULT NULL,
  `meaning` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `signed_at` datetime NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_as_record` (`record_type`,`record_id`),
  KEY `idx_as_user` (`user_id`),
  KEY `idx_as_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_signatures`
--

LOCK TABLES `approval_signatures` WRITE;
/*!40000 ALTER TABLE `approval_signatures` DISABLE KEYS */;
INSERT INTO `approval_signatures` VALUES (1,'gdp_gap_analysis',1,'Seed RP review of GDP gap snapshot',1,1,'I approve this GDP readiness snapshot for staging review.','2026-07-10 23:59:59','127.0.0.1','Seed','Seed approval signature.','active',NULL,NULL,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `approval_signatures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asset_purchase_register`
--

DROP TABLE IF EXISTS `asset_purchase_register`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_purchase_register` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `purchase_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_id` int unsigned NOT NULL,
  `purchase_date` date NOT NULL,
  `supplier_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_category_id` int unsigned DEFAULT NULL,
  `depreciation_category` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `status` enum('draft','capitalised','expensed','sent_to_accountant','disposed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `accountant_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_number` (`purchase_number`),
  KEY `idx_ap_asset` (`asset_id`),
  KEY `idx_ap_tax` (`tax_category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asset_purchase_register`
--

LOCK TABLES `asset_purchase_register` WRITE;
/*!40000 ALTER TABLE `asset_purchase_register` DISABLE KEYS */;
INSERT INTO `asset_purchase_register` VALUES (1,'AST-2026-0001',1,'2026-01-10','CoolTech Refrigeration Ltd','INV-COOL-0001',1250.00,250.00,1500.00,10,'Cold-chain equipment','2028-01-10','capitalised',NULL,NULL,'Seed asset purchase for Woodhall Fridge 1.',1,'2026-07-10 23:59:30','2026-07-10 23:59:30');
/*!40000 ALTER TABLE `asset_purchase_register` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audits`
--

DROP TABLE IF EXISTS `audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audits` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `audit_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `audit_type` enum('internal','self_inspection','supplier','customer','mhra_preparation','for_cause','mock_recall','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'internal',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `audit_date` date NOT NULL,
  `auditor_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auditor_user_id` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `findings_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `critical_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `major_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `minor_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `overall_rating` enum('satisfactory','minor_findings','major_findings','critical','not_rated') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_rated',
  `capa_required` tinyint(1) NOT NULL DEFAULT '0',
  `capa_id` int unsigned DEFAULT NULL,
  `next_audit_due` date DEFAULT NULL,
  `closure_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('planned','in_progress','report_draft','capa_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `audit_number` (`audit_number`),
  KEY `idx_audit_type` (`audit_type`),
  KEY `idx_audit_date` (`audit_date`),
  KEY `idx_audit_rating` (`overall_rating`),
  KEY `idx_audit_status` (`status`),
  KEY `idx_audit_capa` (`capa_id`),
  KEY `idx_audit_auditor_user` (`auditor_user_id`),
  KEY `fk_audit_created_by` (`created_by`),
  KEY `idx_audit_site` (`site_id`),
  CONSTRAINT `fk_audit_auditor_user` FOREIGN KEY (`auditor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_audit_capa` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_audit_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audits`
--

LOCK TABLES `audits` WRITE;
/*!40000 ALTER TABLE `audits` DISABLE KEYS */;
INSERT INTO `audits` VALUES (1,'AUD-2026-0001','self_inspection','Quarterly GDP Self-Inspection - QMS and Stock Traceability','2026-07-10','QA Manager',1,2,'GDP QMS modules: deviations, CAPA, change control, SOP/document control, recalls, falsified medicines, defective stock, batch traceability and dispatch evidence.','Overall satisfactory. Minor findings: ensure every defective stock photo is uploaded within 24 hours and all recall contact logs are closed within target time.',NULL,NULL,'1) Add reminder to upload defective stock evidence. 2) Review recall contact log closure KPI weekly.','minor_findings',1,2,'2026-10-10','Audit report approved by RP; CAPA linked for recall/dispatch checklist improvements.','closed',NULL,NULL,1,'2026-07-10 17:00:00','2026-07-18 07:09:56');
/*!40000 ALTER TABLE `audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backup_register`
--

DROP TABLE IF EXISTS `backup_register`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_register` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `backup_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `backup_date` date NOT NULL,
  `backup_type` enum('database','files','full') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'database',
  `storage_location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('scheduled','completed','failed','verified','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `verified_by` int unsigned DEFAULT NULL,
  `verified_date` date DEFAULT NULL,
  `restore_tested` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `backup_number` (`backup_number`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backup_register`
--

LOCK TABLES `backup_register` WRITE;
/*!40000 ALTER TABLE `backup_register` DISABLE KEYS */;
INSERT INTO `backup_register` VALUES (1,'BKP-2026-0001','2026-07-10','full','Workspace ZIP handoff','v14.3.zip','completed',NULL,NULL,1,'2026-07-10',0,'Seed backup/handoff record.',1,'2026-07-10 23:59:00');
/*!40000 ALTER TABLE `backup_register` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business_continuity_plans`
--

DROP TABLE IF EXISTS `business_continuity_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `business_continuity_plans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `site_id` int unsigned DEFAULT NULL,
  `scenario_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `alternative_storage` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_review_date` date DEFAULT NULL,
  `next_review_date` date DEFAULT NULL,
  `tested_date` date DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_bcp_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_continuity_plans`
--

LOCK TABLES `business_continuity_plans` WRITE;
/*!40000 ALTER TABLE `business_continuity_plans` DISABLE KEYS */;
INSERT INTO `business_continuity_plans` VALUES (1,1,'fridge_failure','Move stock to backup validated fridge or approved GDP storage; notify RP and raise deviation if excursion occurs.','Backup validated cold-chain storage / qualified courier route.','2026-07-10','2027-07-10','2026-07-10','active',NULL,NULL);
/*!40000 ALTER TABLE `business_continuity_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calibration_certificates`
--

DROP TABLE IF EXISTS `calibration_certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calibration_certificates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `calibration_date` date NOT NULL,
  `certificate_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_due_date` date NOT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `result` enum('pass','fail','pending','expired') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cal_asset` (`asset_id`),
  KEY `idx_cal_due` (`next_due_date`),
  KEY `idx_cal_contractor` (`contractor_id`),
  KEY `fk_cal_created_by` (`created_by`),
  KEY `idx_cal_cert_status` (`status`),
  KEY `idx_cal_site_id` (`site_id`),
  CONSTRAINT `fk_cal_asset` FOREIGN KEY (`asset_id`) REFERENCES `equipment_assets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cal_contractor` FOREIGN KEY (`contractor_id`) REFERENCES `contractors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cal_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_calibration_certificates_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calibration_certificates`
--

LOCK TABLES `calibration_certificates` WRITE;
/*!40000 ALTER TABLE `calibration_certificates` DISABLE KEYS */;
INSERT INTO `calibration_certificates` VALUES (1,2,1,'2026-07-01',NULL,'2027-07-01',2,'pass','active',NULL,NULL,'Logger calibration certificate verified; next due 2027-07-01.',1,'2026-07-10 19:20:00');
/*!40000 ALTER TABLE `calibration_certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `capas`
--

DROP TABLE IF EXISTS `capas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `capas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `capa_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_type` enum('deviation','supplier_audit','complaint','inspection','recall','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `deviation_id` int unsigned DEFAULT NULL,
  `supplier_audit_id` int unsigned DEFAULT NULL,
  `complaint_id` int unsigned DEFAULT NULL,
  `mhra_inspection_id` int unsigned DEFAULT NULL,
  `recall_id` int unsigned DEFAULT NULL,
  `root_cause` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `corrective_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `preventive_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `assigned_to` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `effectiveness_check` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `effectiveness_check_date` date DEFAULT NULL,
  `status` enum('open','in_progress','effectiveness_check','completed','overdue','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `priority` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `closure_date` date DEFAULT NULL,
  `closure_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `capa_number` (`capa_number`),
  KEY `idx_capa_source_type` (`source_type`),
  KEY `idx_capa_deviation` (`deviation_id`),
  KEY `idx_capa_audit` (`supplier_audit_id`),
  KEY `idx_capa_status` (`status`),
  KEY `idx_capa_priority` (`priority`),
  KEY `idx_capa_due_date` (`due_date`),
  KEY `idx_capa_assigned_to` (`assigned_to`),
  KEY `idx_capa_created_by` (`created_by`),
  KEY `idx_capa_complaint` (`complaint_id`),
  KEY `idx_capa_inspection` (`mhra_inspection_id`),
  KEY `idx_capa_recall` (`recall_id`),
  KEY `idx_capa_site` (`site_id`),
  CONSTRAINT `fk_capa_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_capa_audit` FOREIGN KEY (`supplier_audit_id`) REFERENCES `supplier_audits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_capa_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_capa_deviation` FOREIGN KEY (`deviation_id`) REFERENCES `deviations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `capas`
--

LOCK TABLES `capas` WRITE;
/*!40000 ALTER TABLE `capas` DISABLE KEYS */;
INSERT INTO `capas` VALUES (1,'CAPA-2026-0001','Fridge 2 Door Alarm Maintenance & Staff Retraining','CAPA from DEV-2026-0001 - Fridge 2 temp excursion 12C','deviation',1,NULL,NULL,NULL,NULL,'Root cause: Door alarm battery low, maintenance overdue.','Corrective: Replace battery, quarantine batch, notify RP.','Preventive: Monthly checks, retrain staff, add reminder sticker.',1,2,'2026-06-27','Check 30 days no excursions, maintenance logs, training records.','2026-07-27','closed',NULL,NULL,'high','2026-06-22','Closed after effectiveness passed.',1,'2026-06-20 16:00:00','2026-07-18 06:55:23'),(2,'CAPA-2026-0002','Driver Signature SOP & Retraining','CAPA from DEV-2026-0002 - Missing driver signature','deviation',2,NULL,NULL,NULL,NULL,'Root cause: Staff forgot signature for buyer-arranged.','Corrective: Obtain retrospective signature.','Preventive: Update SOP-012 checklist, retrain, laminated checklist.',1,2,'2026-07-03','Audit next 10 buyer-arranged dispatches.','2026-08-03','effectiveness_check','2026-07-18 10:47:55',NULL,'medium',NULL,NULL,1,'2026-06-26 11:00:00','2026-07-18 10:47:55'),(3,'CAPA-2026-0003','P2b smoke CAPA from complaint','test','complaint',NULL,NULL,1,NULL,NULL,'x','y','z',1,2,'2026-07-25','monitor','2026-08-17','open',NULL,NULL,'medium',NULL,NULL,1,'2026-07-17 18:07:21','2026-07-18 06:55:23');
/*!40000 ALTER TABLE `capas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `change_controls`
--

DROP TABLE IF EXISTS `change_controls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `change_controls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `change_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'CC-YYYY-0001 auto-generated',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Planned change details',
  `change_type` enum('equipment','premises','process','document','system','supplier','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `risk_assessment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `risk_assessment_id` int unsigned DEFAULT NULL,
  `risk_rating` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `sop_impact` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'SOPs impacted',
  `primary_sop_id` int unsigned DEFAULT NULL,
  `training_impact` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `equipment_impact` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `equipment_asset_id` int unsigned DEFAULT NULL,
  `site_impact` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Woodhall, Grovehill, Both',
  `site_id` int unsigned DEFAULT NULL,
  `requested_by` int unsigned DEFAULT NULL COMMENT 'FK users.id',
  `approved_by` int unsigned DEFAULT NULL COMMENT 'FK users.id - RP approval',
  `approval_date` date DEFAULT NULL,
  `approval_status` enum('draft','pending_approval','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `completion_date` date DEFAULT NULL,
  `completion_evidence` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','pending_approval','approved','in_progress','completed','closed','void','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `change_number` (`change_number`),
  KEY `idx_cc_type` (`change_type`),
  KEY `idx_cc_risk_rating` (`risk_rating`),
  KEY `idx_cc_approval_status` (`approval_status`),
  KEY `idx_cc_status` (`status`),
  KEY `idx_cc_requested_by` (`requested_by`),
  KEY `idx_cc_approved_by` (`approved_by`),
  KEY `fk_cc_created_by` (`created_by`),
  KEY `idx_cc_risk` (`risk_assessment_id`),
  KEY `idx_cc_sop` (`primary_sop_id`),
  KEY `idx_cc_equipment` (`equipment_asset_id`),
  KEY `idx_cc_site` (`site_id`),
  CONSTRAINT `fk_cc_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cc_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cc_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `change_controls`
--

LOCK TABLES `change_controls` WRITE;
/*!40000 ALTER TABLE `change_controls` DISABLE KEYS */;
INSERT INTO `change_controls` VALUES (1,'CC-2026-0001','New Fridge Installation - Grovehill Site','Installation of new validated fridge (Fridge 3) at Grovehill site for additional cold chain capacity. Requires site profile update, fridge asset creation, contractor qualification, temperature mapping, logger calibration, SOP update, staff training, RP approval.','equipment','Risk Assessment: New fridge asset introduces temperature excursion risk if not validated, mapping required. Risk rating: Medium. Mitigation: Full IQ/OQ/PQ, 48hr mapping with 9 probes, logger calibration, SOP update, training, RP approval before use.',NULL,'medium','SOP-001 Cold Chain Management - update to include Fridge 3 location, monitoring procedure, alarm settings. SOP-012 Maintenance - add Fridge 3 to monthly checks. Change history to be documented.',NULL,'All warehouse staff at Grovehill site (5 staff) require training on Fridge 3 operation, alarm response, daily checks. Training Matrix to be updated, read & sign for SOP-001 v2.1.','New fridge asset: Liebherr LKU 1550, serial LKU-2026-003, supplier Phoenix Medical, contractor Cold Chain Solutions Ltd qualified, installation qualification required.',NULL,'Grovehill',2,2,1,'2026-06-22','approved','2026-07-15','Completion evidence: IQ/OQ/PQ reports filed (mapping report MAP-FRIDGE3-2026-001, 48hr mapping 2-8C passed, 9 probes all within 2-8C, max 5.2C min 2.1C), logger calibration cert CAL-2026-045 valid until 2026-12-31, SOP-001 v2.1 effective 2026-07-10, training records 5/5 staff completed, RP approval signed 2026-07-15, Fridge 3 active in system.','completed',NULL,NULL,2,'2026-06-15 09:00:00','2026-07-18 07:02:22'),(2,'CC-2026-0002','P2b CC with risk FK','test','equipment','narrative',1,'high','',1,'','',1,'Woodhall',1,1,NULL,NULL,'draft',NULL,'','draft',NULL,NULL,1,'2026-07-17 18:07:21','2026-07-18 07:02:22');
/*!40000 ALTER TABLE `change_controls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cleaning_logs`
--

DROP TABLE IF EXISTS `cleaning_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cleaning_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `log_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `area_cleaned` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cleaning_date` date NOT NULL,
  `staff_id` int unsigned DEFAULT NULL,
  `checklist` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `issue_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('pass','issue_found','follow_up_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pass',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `follow_up_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `log_number` (`log_number`),
  KEY `idx_cl_site` (`site_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cleaning_logs`
--

LOCK TABLES `cleaning_logs` WRITE;
/*!40000 ALTER TABLE `cleaning_logs` DISABLE KEYS */;
INSERT INTO `cleaning_logs` VALUES (1,'CLN-2026-0001',1,'Main Warehouse','2026-07-10',2,'Floors swept, benches wiped, waste removed, fridge handles cleaned.',NULL,'pass',NULL,NULL,NULL,1,'2026-07-10 20:05:00','2026-07-18 04:54:07'),(2,'CLN-2026-0002',2,'Pack area','2026-07-18',1,'Sweep + wipe',NULL,'void',NULL,'Phase 3c smoke void',NULL,1,'2026-07-18 04:54:07','2026-07-18 04:54:07');
/*!40000 ALTER TABLE `cleaning_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cold_chain_import_rows`
--

DROP TABLE IF EXISTS `cold_chain_import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cold_chain_import_rows` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `import_id` int unsigned NOT NULL,
  `reading_date` date DEFAULT NULL,
  `reading_time` time DEFAULT NULL,
  `location_label` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `min_temp` decimal(5,2) DEFAULT NULL,
  `max_temp` decimal(5,2) DEFAULT NULL,
  `alarm` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `import_status` enum('imported','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'imported',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ccir_import` (`import_id`),
  KEY `idx_ccir_alarm` (`alarm`),
  KEY `idx_ccir_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cold_chain_import_rows`
--

LOCK TABLES `cold_chain_import_rows` WRITE;
/*!40000 ALTER TABLE `cold_chain_import_rows` DISABLE KEYS */;
INSERT INTO `cold_chain_import_rows` VALUES (1,1,'2026-07-10','09:00:00','Fridge 1',2.80,5.10,0,'Seed import sample','imported',NULL,'active',NULL,NULL,'2026-07-10 22:50:00'),(2,2,'2026-07-18','09:00:00','Fridge 1',2.80,5.10,0,'ok','imported',NULL,'active',NULL,NULL,'2026-07-18 05:59:15'),(3,2,'2026-07-18','10:00:00','Fridge 1',1.50,9.20,1,'excursion sample','imported',NULL,'active',NULL,NULL,'2026-07-18 05:59:15'),(4,3,'2026-07-18','11:00:00','Warehouse',3.00,4.00,0,'file','imported',NULL,'active',NULL,NULL,'2026-07-18 05:59:15');
/*!40000 ALTER TABLE `cold_chain_import_rows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cold_chain_imports`
--

DROP TABLE IF EXISTS `cold_chain_imports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cold_chain_imports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `import_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` enum('manual_csv','portal_csv','pdf_extract','api_stub') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual_csv',
  `portal_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `asset_id` int unsigned DEFAULT NULL,
  `import_date` date NOT NULL,
  `raw_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `row_count` int unsigned NOT NULL DEFAULT '0',
  `imported_count` int unsigned NOT NULL DEFAULT '0',
  `failed_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('draft','processed','failed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `imported_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_number` (`import_number`),
  KEY `idx_cci_date` (`import_date`),
  KEY `idx_cci_asset` (`asset_id`),
  KEY `idx_cci_site_id` (`site_id`),
  CONSTRAINT `fk_cold_chain_imports_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cold_chain_imports`
--

LOCK TABLES `cold_chain_imports` WRITE;
/*!40000 ALTER TABLE `cold_chain_imports` DISABLE KEYS */;
INSERT INTO `cold_chain_imports` VALUES (1,'CCI-2026-0001','manual_csv','Logger Portal Sample','LOG-WH-001',2,'2026-07-10','date,time,location,min,max,alarm,notes\n2026-07-10,09:00,Fridge 1,2.8,5.1,no,Seed import sample',NULL,1,1,0,'processed',NULL,NULL,NULL,1,1,'2026-07-10 22:50:00'),(2,'CCI-2026-0002','portal_csv','Smoke portal','LOG-1',NULL,'2026-07-18','date,time,location,min,max,alarm,notes\n2026-07-18,09:00,Fridge 1,2.8,5.1,no,ok\n2026-07-18,10:00,Fridge 1,1.5,9.2,yes,excursion sample\n','uploads/cold_chain/smoke.csv',2,2,0,'processed',NULL,NULL,'Phase 3d smoke',1,2,'2026-07-18 05:59:15'),(3,'CCI-2026-0003','portal_csv','File smoke','LOG-2',NULL,'2026-07-18','date,time,location,min,max,alarm,notes\n2026-07-18,11:00,Warehouse,3.0,4.0,no,file\n','uploads/cold_chain/CCI_SMOKE_49f40c.csv',1,1,0,'void',NULL,'Phase 3d void smoke','',1,2,'2026-07-18 05:59:15');
/*!40000 ALTER TABLE `cold_chain_imports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `communication_logs`
--

DROP TABLE IF EXISTS `communication_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `communication_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `party_type` enum('customer','supplier','contractor','staff','accountant','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_id` int unsigned DEFAULT NULL,
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_datetime` datetime NOT NULL,
  `method` enum('email','phone','whatsapp','portal','in_person','letter','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'email',
  `person_contacted` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` enum('recall','order','invoice','technical_agreement','review','complaint','service_request','payment','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `follow_up_required` tinyint(1) NOT NULL DEFAULT '0',
  `follow_up_due_date` date DEFAULT NULL,
  `follow_up_owner` int unsigned DEFAULT NULL,
  `status` enum('open','waiting_response','closed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comm_party` (`party_type`,`party_id`),
  KEY `idx_comm_reason` (`reason`),
  KEY `idx_comm_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `communication_logs`
--

LOCK TABLES `communication_logs` WRITE;
/*!40000 ALTER TABLE `communication_logs` DISABLE KEYS */;
INSERT INTO `communication_logs` VALUES (1,'contractor',1,'CoolTech Refrigeration Ltd','2026-07-10 14:00:00','phone','Paul Engineer','service_request','Fridge 1 service confirmation','Confirmed next routine fridge service and emergency call-out contact details.',NULL,0,NULL,NULL,'closed',NULL,NULL,1,'2026-07-10 14:05:00');
/*!40000 ALTER TABLE `communication_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_profiles`
--

DROP TABLE IF EXISTS `company_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `wda_licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `licence_document` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registered_office` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `trading_addresses` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `rp_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rp_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rp_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deputy_rp_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deputy_rp_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gdp_scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_profiles`
--

LOCK TABLES `company_profiles` WRITE;
/*!40000 ALTER TABLE `company_profiles` DISABLE KEYS */;
INSERT INTO `company_profiles` VALUES (1,'AARJAY Healthcare Ltd','WDA(H)-AARJAY-001',NULL,'Registered office address to be confirmed','Woodhall and Grovehill GDP sites','Responsible Person','rp@aarjay.example','020 7000 0001','Deputy RP','qa@aarjay.example','info@aarjay.example','020 7000 0000','Wholesale distribution of medicinal products under GDP controls.','active',NULL);
/*!40000 ALTER TABLE `company_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaints`
--

DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `complaint_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` enum('customer','supplier','internal','regulatory','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `customer_id` int unsigned DEFAULT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `batch_id` int unsigned DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `received_date` date NOT NULL,
  `investigation` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `root_cause` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `outcome` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('open','under_investigation','pending_capa','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `priority` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `assigned_to` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `closure_date` date DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `complaint_number` (`complaint_number`),
  KEY `idx_comp_source` (`source`),
  KEY `idx_comp_customer` (`customer_id`),
  KEY `idx_comp_supplier` (`supplier_id`),
  KEY `idx_comp_product` (`product_id`),
  KEY `idx_comp_batch` (`batch_id`),
  KEY `idx_comp_status` (`status`),
  KEY `idx_comp_priority` (`priority`),
  KEY `idx_comp_assigned_to` (`assigned_to`),
  KEY `idx_comp_capa` (`capa_id`),
  KEY `fk_comp_created_by` (`created_by`),
  KEY `idx_complaint_site` (`site_id`),
  CONSTRAINT `fk_comp_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_capa` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comp_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaints`
--

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
INSERT INTO `complaints` VALUES (1,'COMP-2026-0001','customer',2,NULL,2,3,'Damaged Packaging - Ibuprofen Box Torn','Customer Lloyds Pharmacy Regional Hub reported 1 box of Ibuprofen 400mg Tablets x 84 with torn outer packaging, inner blisters intact.','2026-06-28','Checked batch BATCH-2026-045 - packaging line issue, 1 box affected, QA inspection: inner blisters intact, product quality not affected.',NULL,'Replacement box sent via APC Overnight, customer satisfied, batch remains available.',NULL,'closed',NULL,NULL,'low',1,2,'2026-06-29',1,'2026-06-28 10:00:00','2026-07-18 07:02:22');
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consignment_documents`
--

DROP TABLE IF EXISTS `consignment_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `consignment_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `document_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dispatch_id` int unsigned NOT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `fulfillment_type` enum('part','final','manual') COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload_json` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('issued','superseded','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `issued_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_consignment_document_number` (`document_number`),
  UNIQUE KEY `uq_consignment_dispatch_version` (`dispatch_id`,`version`),
  KEY `idx_consignment_dispatch` (`dispatch_id`),
  KEY `idx_cd_site_id` (`site_id`),
  CONSTRAINT `fk_consignment_documents_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consignment_documents`
--

LOCK TABLES `consignment_documents` WRITE;
/*!40000 ALTER TABLE `consignment_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `consignment_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contractor_invoices`
--

DROP TABLE IF EXISTS `contractor_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contractor_invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contractor_id` int unsigned NOT NULL,
  `invoice_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_category_id` int unsigned DEFAULT NULL,
  `bank_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','sent','pending','part_paid','paid','overdue','cancelled','sent_to_accountant','exported','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `paid_date` date DEFAULT NULL,
  `attachment_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ci_contractor` (`contractor_id`),
  KEY `idx_ci_tax` (`tax_category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contractor_invoices`
--

LOCK TABLES `contractor_invoices` WRITE;
/*!40000 ALTER TABLE `contractor_invoices` DISABLE KEYS */;
INSERT INTO `contractor_invoices` VALUES (1,1,'COOL-INV-2026-001','2026-07-01','2026-07-31',450.00,20.00,90.00,540.00,3,'BACS-COOL-0701','pending',NULL,NULL,NULL,NULL,'Fridge 1 service and call-out cover.',1,'2026-07-10 21:00:00','2026-07-10 21:00:00'),(2,2,'CAL-INV-2026-001','2026-07-01','2026-07-31',120.00,20.00,24.00,144.00,6,'BACS-CAL-0701','paid',NULL,NULL,'2026-07-05',NULL,'Logger calibration certificate.',1,'2026-07-10 21:05:00','2026-07-10 21:05:00');
/*!40000 ALTER TABLE `contractor_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contractors`
--

DROP TABLE IF EXISTS `contractors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contractors` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contractor_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_type` enum('pest_control','fire_safety','cleaning','it_hosting','developer','hosting','insurance','fridge_engineer','calibration','temperature_monitoring','security','alarm','waste','transport','maintenance','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `main_contact` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_link` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accounts_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `service_agreement_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` enum('pending','paid','part_paid','overdue') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contractor_service` (`service_type`),
  KEY `fk_contractors_created_by` (`created_by`),
  KEY `idx_contractor_status` (`status`),
  CONSTRAINT `fk_contractors_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contractors`
--

LOCK TABLES `contractors` WRITE;
/*!40000 ALTER TABLE `contractors` DISABLE KEYS */;
INSERT INTO `contractors` VALUES (1,'CoolTech Refrigeration Ltd','fridge_engineer','Paul Engineer','service@cooltech.example','020 7000 1111','07700 900111','https://cooltech.example',NULL,'accounts@cooltech.example',NULL,NULL,'paid','active',NULL,NULL,'Fridge installation, servicing and emergency call-out contractor.',1,'2026-07-10 19:00:00','2026-07-10 19:00:00'),(2,'Calibrate UK Ltd','calibration','Sonia Calibrator','certs@calibrateuk.example','020 7000 2222','07700 900222','https://calibrateuk.example',NULL,'accounts@calibrateuk.example',NULL,NULL,'paid','active',NULL,NULL,'Logger/probe calibration certificate provider.',1,'2026-07-10 19:05:00','2026-07-10 19:05:00'),(3,'Guardian Pest Control Ltd','pest_control','Duty Desk',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending','active',NULL,NULL,'Seeded Phase 1q — replace with live contract details',1,'2026-07-18 08:41:40','2026-07-18 08:41:40'),(4,'SafeGuard Fire & Safety Ltd','fire_safety','Duty Desk',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending','active',NULL,NULL,'Seeded Phase 1q — replace with live contract details',1,'2026-07-18 08:41:40','2026-07-18 08:41:40'),(5,'VOID_TEST_TMP','other',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending','void','2026-07-18 11:14:08','migration smoke test',NULL,1,'2026-07-18 11:14:08','2026-07-18 11:14:08');
/*!40000 ALTER TABLE `contractors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contracts`
--

DROP TABLE IF EXISTS `contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contracts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contract_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned NOT NULL,
  `contract_type` enum('supply_agreement','framework','nda','quality_agreement','distribution','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'supply_agreement',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `status` enum('active','expired','renewed','terminated','draft','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `contract_value` decimal(12,2) DEFAULT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GBP',
  `signatory_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supplier_signatory_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `key_terms` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `review_date` date DEFAULT NULL,
  `reviewed_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_number` (`contract_number`),
  KEY `idx_contract_supplier` (`supplier_id`),
  KEY `idx_contract_status` (`status`),
  KEY `idx_contract_end_date` (`end_date`),
  KEY `fk_contract_reviewed_by` (`reviewed_by`),
  KEY `fk_contract_created_by` (`created_by`),
  KEY `idx_contracts_site_id` (`site_id`),
  CONSTRAINT `fk_contract_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contract_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contract_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_contracts_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contracts`
--

LOCK TABLES `contracts` WRITE;
/*!40000 ALTER TABLE `contracts` DISABLE KEYS */;
INSERT INTO `contracts` VALUES (1,'CON-0001',2,'nda','Contract 1','this is descrription of contract','2026-06-22','2027-07-22','2026-10-23','draft',NULL,NULL,500.00,'GBP','Sagar','David',NULL,'1- key term 1\r\n2- key term 2','2026-08-20',1,1,2,'2026-06-22 11:19:49','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_notes`
--

DROP TABLE IF EXISTS `credit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `credit_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `credit_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `linked_invoice_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_invoice_id` int unsigned DEFAULT NULL,
  `sales_order_id` int unsigned DEFAULT NULL,
  `dispatch_id` int unsigned DEFAULT NULL,
  `party_type` enum('customer','supplier','contractor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `credit_date` date NOT NULL,
  `status` enum('draft','issued','sent_to_accountant','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `tax_category_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_number` (`credit_number`),
  KEY `idx_cn_tax` (`tax_category_id`),
  KEY `idx_credit_customer_invoice` (`customer_invoice_id`),
  KEY `idx_cn_site_id` (`site_id`),
  CONSTRAINT `fk_credit_notes_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_notes`
--

LOCK TABLES `credit_notes` WRITE;
/*!40000 ALTER TABLE `credit_notes` DISABLE KEYS */;
INSERT INTO `credit_notes` VALUES (1,'CN-2026-0001','COOL-INV-2026-001',NULL,NULL,NULL,'contractor','CoolTech Refrigeration Ltd','Goodwill credit for delayed service attendance.',50.00,10.00,60.00,'2026-07-10','issued',NULL,NULL,3,1,2,'2026-07-10 21:20:00');
/*!40000 ALTER TABLE `credit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_category_map`
--

DROP TABLE IF EXISTS `customer_category_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_category_map` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ccm_cust_cat` (`customer_id`,`category_id`),
  KEY `idx_ccm_cat` (`category_id`),
  KEY `idx_ccm_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_category_map`
--

LOCK TABLES `customer_category_map` WRITE;
/*!40000 ALTER TABLE `customer_category_map` DISABLE KEYS */;
INSERT INTO `customer_category_map` VALUES (1,1,16,'active','2026-07-18 12:16:41',NULL),(2,7,1,'active',NULL,NULL),(3,7,5,'active',NULL,NULL),(4,7,16,'active',NULL,NULL),(5,7,20,'active',NULL,NULL),(6,7,23,'active',NULL,NULL),(7,7,25,'active',NULL,NULL),(8,7,26,'active',NULL,NULL);
/*!40000 ALTER TABLE `customer_category_map` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_invoice_items`
--

DROP TABLE IF EXISTS `customer_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_invoice_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_mode` enum('stock','manual','pending') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `stock_batch_id` int unsigned DEFAULT NULL,
  `batch_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `list_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `discount_rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `cost_basis` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `margin_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `idx_ci_items_invoice` (`customer_invoice_id`),
  KEY `idx_ci_items_product` (`product_id`),
  KEY `idx_ci_items_batch` (`stock_batch_id`),
  KEY `idx_ci_items_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_invoice_items`
--

LOCK TABLES `customer_invoice_items` WRITE;
/*!40000 ALTER TABLE `customer_invoice_items` DISABLE KEYS */;
INSERT INTO `customer_invoice_items` VALUES (1,4,13,'FREESTYLE LIBRE PLUS','pending',NULL,NULL,NULL,1500.00,38.20,38.20,0.00,0.0000,0.0000,0.0000,0.0000,20.00,11460.00,57300.00,68760.00,NULL,'active'),(2,5,13,'FREESTYLE LIBRE PLUS','pending',NULL,NULL,NULL,1500.00,38.20,38.20,0.00,0.0000,0.0000,0.0000,0.0000,20.00,11460.00,57300.00,68760.00,NULL,'active'),(3,5,14,'DEPO PROVERA','pending',NULL,NULL,NULL,50.00,11.00,11.00,0.00,0.0000,0.0000,0.0000,0.0000,5.00,27.50,550.00,577.50,NULL,'active');
/*!40000 ALTER TABLE `customer_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_invoices`
--

DROP TABLE IF EXISTS `customer_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_type` enum('proforma','final') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proforma',
  `source_proforma_id` int unsigned DEFAULT NULL,
  `customer_id` int unsigned NOT NULL,
  `sales_order_id` int unsigned DEFAULT NULL,
  `customer_po_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'upfront',
  `payment_terms_days` smallint unsigned NOT NULL DEFAULT '0',
  `payment_terms_label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Upfront / Immediate',
  `issued_at` datetime DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_status` enum('draft','sent','pending','part_paid','paid','overdue','cancelled','credit_note_issued','sent_to_accountant','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `paid_date` date DEFAULT NULL,
  `bank_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `batch_details_added` tinyint(1) NOT NULL DEFAULT '0',
  `final_invoice_generated` tinyint(1) NOT NULL DEFAULT '0',
  `credit_note_id` int unsigned DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `idx_cinv_customer` (`customer_id`),
  KEY `idx_cinv_so` (`sales_order_id`),
  KEY `idx_cinv_status` (`payment_status`),
  KEY `idx_customer_invoice_proforma` (`source_proforma_id`),
  KEY `idx_customer_invoice_due` (`due_date`,`payment_status`),
  KEY `idx_cinv_site_id` (`site_id`),
  CONSTRAINT `fk_customer_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_invoices`
--

LOCK TABLES `customer_invoices` WRITE;
/*!40000 ALTER TABLE `customer_invoices` DISABLE KEYS */;
INSERT INTO `customer_invoices` VALUES (1,'PRO-2026-0001','proforma',NULL,1,1,'CUST-PO-9001','2026-06-16','2026-07-16','upfront',0,'Upfront / Immediate',NULL,NULL,92.50,18.50,111.00,'sent',NULL,NULL,NULL,NULL,0,0,NULL,'Seed proforma for Boots sales order.',1,2,'2026-06-16 10:00:00','2026-07-18 12:43:14'),(2,'CI-2026-0001','final',NULL,1,1,'CUST-PO-9001','2026-06-24','2026-07-24','upfront',0,'Upfront / Immediate',NULL,NULL,92.50,18.50,111.00,'pending',NULL,NULL,NULL,NULL,1,1,NULL,'Final invoice after dispatch batch details confirmed.',1,2,'2026-06-24 15:00:00','2026-07-18 12:43:14'),(4,'PRO-2026-0002','proforma',NULL,5,NULL,'fjdjf','2026-07-16','2026-07-16','upfront',0,'Upfront / Immediate',NULL,NULL,57300.00,11460.00,68760.00,'draft',NULL,NULL,NULL,NULL,0,0,NULL,NULL,1,2,'2026-07-16 14:14:55','2026-07-18 12:43:14'),(5,'PRO-2026-0003','proforma',NULL,7,NULL,NULL,'2026-07-16','2026-07-16','upfront',0,'Upfront / Immediate','2026-07-16 22:43:36',NULL,57850.00,11487.50,69337.50,'pending',NULL,NULL,NULL,NULL,0,0,NULL,NULL,1,2,'2026-07-16 14:43:36','2026-07-18 12:43:14');
/*!40000 ALTER TABLE `customer_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trading_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_reg_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. pharmacy, hospital, wholesaler, clinic',
  `licence_details` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Licence number/details as free text (see also licence_number)',
  `licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `licence_expiry_date` date DEFAULT NULL,
  `wda_licence_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wda_expiry_date` date DEFAULT NULL,
  `mhra_registration` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gmp_certificate_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gmp_expiry_date` date DEFAULT NULL,
  `gdp_certificate_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gdp_expiry_date` date DEFAULT NULL,
  `specials_licence_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `import_licence_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `controlled_drugs_licence` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eudragmdp_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `iso_certifications` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_sort_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_terms` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'net_30',
  `credit_limit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` enum('pending','approved','suspended','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `risk_rating` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `risk_notes` text COLLATE utf8mb4_unicode_ci,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `registered_address` text COLLATE utf8mb4_unicode_ci,
  `trading_address` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postcode` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'United Kingdom',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GBP',
  `main_contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `main_contact_phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accounts_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quality_recall_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsible_person_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsible_person_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsible_person_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualified_person_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualified_person_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_portal_link` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_collection_contact` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Name/phone of delivery or collection contact',
  `transport_arrangement` enum('customer_own_vehicle','our_nominated_3pl','customer_nominated_carrier','per_order') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'per_order',
  `preferred_transport_provider_id` int unsigned DEFAULT NULL,
  `transport_ta_id` int unsigned DEFAULT NULL,
  `transport_notes` text COLLATE utf8mb4_unicode_ci,
  `emergency_contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_status` enum('active','inactive','suspended','reopened','closed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `next_review_date` date DEFAULT NULL COMMENT 'Next qualification/account review due date, shown on record header',
  `onboarding_date` date DEFAULT NULL,
  `nhs_customer` tinyint(1) NOT NULL DEFAULT '0',
  `nhs_framework_ref` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `linked_supplier_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_name` (`customer_name`),
  KEY `idx_customers_approval` (`approval_status`),
  KEY `idx_customers_account_status` (`account_status`),
  KEY `idx_customers_created_by` (`created_by`),
  KEY `idx_cust_linked_supp` (`linked_supplier_id`),
  KEY `idx_cust_transport_prov` (`preferred_transport_provider_id`),
  KEY `idx_cust_transport_ta` (`transport_ta_id`),
  CONSTRAINT `fk_customers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'Boots Pharmacy Ltd',NULL,NULL,NULL,'pharmacy','WDA(H) Licensed Pharmacy Chain - 2500 branches','WDA(H) 45012','2027-03-31','WDA(H) 45012','2027-03-31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'net_30',NULL,'approved','low',NULL,'1 Thane Road, Nottingham','1 Thane Road, Nottingham',NULL,'Nottingham','NG90 1BS','United Kingdom','GBP','Alice Turner - Procurement Manager','0115 950 6111','orders@bootspharmacy.nhs.uk','accounts@bootspharmacy.co.uk','quality.recall@boots.co.uk',NULL,NULL,NULL,NULL,NULL,'https://www.boots.com','https://portal.boots.com/orders','Warehouse Gate 2, ask for Dave - 24hr access','per_order',NULL,NULL,NULL,'Alice Turner','0115 950 6111',NULL,'active',NULL,NULL,'2027-01-15',NULL,0,NULL,'Long-standing NHS-affiliated pharmacy chain, 2500 branches, low risk, annual review, GDP compliant.',NULL,1,'2026-07-09 14:03:00','2026-07-16 09:04:19'),(2,'Lloyds Pharmacy Regional Hub - Leeds',NULL,NULL,NULL,'pharmacy','WDA(H) Regional Distribution Hub','WDA(H) 51890','2026-11-30','WDA(H) 51890','2026-11-30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'net_30',NULL,'approved','medium',NULL,'22 Regional Way, White Rose Business Park','22 Regional Way, White Rose Business Park',NULL,'Leeds','LS11 0AG','United Kingdom','GBP','Mark Ellison - Hub Manager','0113 244 7788','regional.orders@lloydspharmacy.co.uk','regional.accounts@lloydspharmacy.co.uk','regional.recall@lloydspharmacy.co.uk',NULL,NULL,NULL,NULL,NULL,'https://www.lloydspharmacy.com',NULL,'Loading bay B, ring bell twice, Mon-Fri 08:00-18:00','per_order',NULL,NULL,NULL,'Mark Ellison','0113 244 7788',NULL,'active',NULL,NULL,'2026-09-01',NULL,0,NULL,'Regional hub serving 150 branches, medium risk due to payment history, quarterly review, requires delivery slot booking.',NULL,1,'2026-07-09 14:03:00','2026-07-16 09:04:19'),(3,'Weldricks Pharmacy Ltd',NULL,NULL,NULL,'pharmacy','Independent Pharmacy Chain - Yorkshire','WDA(H) 39201','2027-06-30','WDA(H) 39201','2027-06-30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'net_30',NULL,'approved','low',NULL,'15 Market Street','15 Market Street',NULL,'Doncaster','DN1 1NE','United Kingdom','GBP','Sarah Weldrick - Superintendent','01302 342 999','purchasing@weldricks.co.uk','accounts@weldricks.co.uk','quality@weldricks.co.uk',NULL,NULL,NULL,NULL,NULL,'https://www.weldricks.co.uk','https://orders.weldricks.co.uk','Main warehouse reception, ask for pharmacy team','per_order',NULL,NULL,NULL,'Sarah Weldrick','01302 342 999',NULL,'active',NULL,NULL,'2027-03-01',NULL,0,NULL,'Family-owned chain 60 branches, low risk, strong payment history, GDP compliant.',NULL,1,'2026-07-10 10:00:00','2026-07-16 09:04:19'),(4,'Day Lewis Community Pharmacy Group',NULL,NULL,NULL,'pharmacy','Community Pharmacy Group - Southern England','WDA(H) 41055','2027-09-15','WDA(H) 41055','2027-09-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'net_30',NULL,'approved','medium',NULL,'12 Charles Street','12 Charles Street',NULL,'Southampton','SO14 2AA','United Kingdom','GBP','James Lewis - Operations Director','023 8033 4455','orders@daylewis.co.uk','accounts@daylewis.co.uk','recall@daylewis.co.uk',NULL,NULL,NULL,NULL,NULL,'https://www.daylewis.co.uk',NULL,'Rear delivery entrance, code 4521, contact James on arrival','per_order',NULL,NULL,NULL,'James Lewis','023 8033 4455',NULL,'active',NULL,NULL,'2027-05-01',NULL,0,NULL,'250 branches across South England, medium risk, requires POD signature, temperature logger for cold chain.',NULL,1,'2026-07-10 10:05:00','2026-07-16 09:04:19'),(5,'Jhoots Pharmacy UK - Midlands Hub',NULL,NULL,NULL,'pharmacy','Independent Pharmacy Group - Midlands','WDA(H) 38720','2026-12-31','WDA(H) 38720','2026-12-31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'net_30',NULL,'pending','high',NULL,'45 High Street','45 High Street',NULL,'Birmingham','B15 1DA','United Kingdom','GBP','Bal Jhooti - Director','0121 456 7890','orders@jhootspharmacy.co.uk','accounts@jhootspharmacy.co.uk','quality@jhootspharmacy.co.uk',NULL,NULL,NULL,NULL,NULL,'https://www.jhootspharmacy.co.uk',NULL,'Front entrance only, no rear access','per_order',NULL,NULL,NULL,'Bal Jhooti','0121 456 7890',NULL,'active',NULL,NULL,'2026-08-15',NULL,0,NULL,'Midlands group 45 branches, pending re-qualification, high risk - requires RP review before new orders, licence check due Dec 2026.',NULL,1,'2026-07-10 10:10:00','2026-07-16 09:04:19'),(7,'SMARTWAYS','SMARTWAYS','34934946','43434343434',NULL,NULL,'3243434',NULL,'3243434',NULL,'SL2342424',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'approved','low',NULL,'10 LYON ROAD','10 LYON ROAD','10 LYON ROAD','LONDON','HA2 6NW','United Kingdom','GBP','MANOJ','42342323234','MAK@123.COM',NULL,NULL,'JOE ROW',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'customer_own_vehicle',NULL,1,NULL,NULL,NULL,NULL,'active',NULL,NULL,NULL,'2026-07-16',0,NULL,NULL,NULL,1,'2026-07-16 14:39:06','2026-07-16 14:39:06');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dashboard_analytics_snapshots`
--

DROP TABLE IF EXISTS `dashboard_analytics_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dashboard_analytics_snapshots` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `snapshot_date` date NOT NULL,
  `summary_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dash_snapshot_date` (`snapshot_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dashboard_analytics_snapshots`
--

LOCK TABLES `dashboard_analytics_snapshots` WRITE;
/*!40000 ALTER TABLE `dashboard_analytics_snapshots` DISABLE KEYS */;
INSERT INTO `dashboard_analytics_snapshots` VALUES (1,'2026-07-10','{\"summary\":\"Seed analytics snapshot for release handoff\"}',1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `dashboard_analytics_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `data_import_jobs`
--

DROP TABLE IF EXISTS `data_import_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `data_import_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_entity` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_filename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `row_count` int unsigned NOT NULL DEFAULT '0',
  `valid_count` int unsigned NOT NULL DEFAULT '0',
  `invalid_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('draft','validated','failed','imported','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `job_number` (`job_number`),
  KEY `idx_dij_target` (`target_entity`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `data_import_jobs`
--

LOCK TABLES `data_import_jobs` WRITE;
/*!40000 ALTER TABLE `data_import_jobs` DISABLE KEYS */;
INSERT INTO `data_import_jobs` VALUES (1,'IMP-2026-0001','suppliers','seed_suppliers.csv','company_name,contact_name,email,notes\nExample Supplier,Jane Contact,jane@example.com,Seed row',1,1,0,'validated',NULL,NULL,1,'2026-07-10 23:59:59','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `data_import_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `data_import_rows`
--

DROP TABLE IF EXISTS `data_import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `data_import_rows` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_id` int unsigned NOT NULL,
  `row_number` int unsigned NOT NULL,
  `row_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `validation_status` enum('valid','invalid') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
  `validation_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dir_job` (`job_id`),
  KEY `idx_dir_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `data_import_rows`
--

LOCK TABLES `data_import_rows` WRITE;
/*!40000 ALTER TABLE `data_import_rows` DISABLE KEYS */;
INSERT INTO `data_import_rows` VALUES (1,1,1,'{\"company_name\":\"Example Supplier\",\"contact_name\":\"Jane Contact\",\"email\":\"jane@example.com\",\"notes\":\"Seed row\"}','valid','Ready for staged import','active',NULL,NULL,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `data_import_rows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `defective_stock`
--

DROP TABLE IF EXISTS `defective_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `defective_stock` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `defect_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `reported_date` date NOT NULL,
  `damage_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `photos_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_decision` enum('immediate_quarantine','maintain_quarantine','release_after_review','dispose','return_to_supplier') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'immediate_quarantine',
  `qa_review_by` int unsigned DEFAULT NULL,
  `qa_review_date` date DEFAULT NULL,
  `qa_decision` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `disposal_required` tinyint(1) NOT NULL DEFAULT '0',
  `disposal_date` date DEFAULT NULL,
  `disposal_method` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disposal_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deviation_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('open','quarantined','qa_review','awaiting_disposal','disposed','released','capa_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `defect_number` (`defect_number`),
  KEY `idx_ds_product` (`product_id`),
  KEY `idx_ds_batch` (`batch_id`),
  KEY `idx_ds_supplier` (`supplier_id`),
  KEY `idx_ds_decision` (`quarantine_decision`),
  KEY `idx_ds_status` (`status`),
  KEY `idx_ds_deviation` (`deviation_id`),
  KEY `idx_ds_capa` (`capa_id`),
  KEY `idx_ds_qa_review_by` (`qa_review_by`),
  KEY `fk_ds_created_by` (`created_by`),
  KEY `idx_ds_site_id` (`site_id`),
  CONSTRAINT `fk_defective_stock_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ds_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`),
  CONSTRAINT `fk_ds_capa` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ds_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ds_deviation` FOREIGN KEY (`deviation_id`) REFERENCES `deviations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ds_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_ds_qa_review_by` FOREIGN KEY (`qa_review_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ds_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `defective_stock`
--

LOCK TABLES `defective_stock` WRITE;
/*!40000 ALTER TABLE `defective_stock` DISABLE KEYS */;
INSERT INTO `defective_stock` VALUES (1,'DEF-2026-0001',2,3,'BATCH-2026-045',1,'2026-06-28','Customer complaint identified one torn outer box of Ibuprofen 400mg Tablets x 84. Inner blisters intact; QA retained evidence photo and quarantined affected pack.',NULL,'maintain_quarantine',1,'2026-06-29','Product quality not affected for remaining batch; damaged outer pack written off and replacement supplied.',1,'2026-06-29','GDP waste stream / witnessed destruction of damaged outer pack','WASTE-2026-0042',NULL,NULL,'disposed',NULL,NULL,1,2,'2026-06-28 10:30:00','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `defective_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deliveries`
--

DROP TABLE IF EXISTS `deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `deliveries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `delivery_reference` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_order_id` int unsigned DEFAULT NULL,
  `supplier_id` int unsigned NOT NULL,
  `delivery_date` date NOT NULL,
  `received_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `carrier` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','in_transit','arrived','checked','accepted','rejected','partial','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `was_cold_chain_maintained` tinyint(1) DEFAULT NULL,
  `cold_chain_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `document_reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_delivery_ref` (`delivery_reference`),
  KEY `idx_del_supplier` (`supplier_id`),
  KEY `idx_del_po` (`purchase_order_id`),
  KEY `idx_del_status` (`status`),
  KEY `idx_del_date` (`delivery_date`),
  KEY `fk_del_received_by` (`received_by`),
  KEY `idx_del_site_id` (`site_id`),
  CONSTRAINT `fk_del_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_del_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_del_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_deliveries_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deliveries`
--

LOCK TABLES `deliveries` WRITE;
/*!40000 ALTER TABLE `deliveries` DISABLE KEYS */;
/*!40000 ALTER TABLE `deliveries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `delivery_items`
--

DROP TABLE IF EXISTS `delivery_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `delivery_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `delivery_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity_expected` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_received` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_rejected` decimal(12,2) NOT NULL DEFAULT '0.00',
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `temperature_on_arrival` decimal(5,2) DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_di_delivery` (`delivery_id`),
  KEY `idx_di_product` (`product_id`),
  KEY `idx_deli_status` (`status`),
  CONSTRAINT `fk_di_delivery` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_di_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `delivery_items`
--

LOCK TABLES `delivery_items` WRITE;
/*!40000 ALTER TABLE `delivery_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `delivery_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `developer_access_logs`
--

DROP TABLE IF EXISTS `developer_access_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `developer_access_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `developer_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `company` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_start` datetime NOT NULL,
  `access_end` datetime DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `access_scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','revoked','expired','pending') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `developer_access_logs`
--

LOCK TABLES `developer_access_logs` WRITE;
/*!40000 ALTER TABLE `developer_access_logs` DISABLE KEYS */;
INSERT INTO `developer_access_logs` VALUES (1,'Developer','Arena build workspace','Build and package GDP portal MVC release candidate.','2026-07-10 09:00:00',NULL,1,'Development workspace; no production credentials.','Source code only','expired',NULL,NULL,1,'2026-07-10 23:59:00');
/*!40000 ALTER TABLE `developer_access_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deviations`
--

DROP TABLE IF EXISTS `deviations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `deviations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `deviation_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'DEV-YYYY-0001 auto-generated',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'What went wrong',
  `deviation_date` date NOT NULL,
  `reported_by` int unsigned DEFAULT NULL COMMENT 'FK users.id',
  `assigned_to` int unsigned DEFAULT NULL COMMENT 'FK users.id - QA/RP',
  `site_id` int unsigned DEFAULT NULL,
  `deviation_type` enum('temperature_excursion','dispatch_error','documentation','product_quality','equipment','premises','supplier','customer_complaint','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `severity` enum('minor','major','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'minor',
  `immediate_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Immediate containment action',
  `root_cause` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `impact_assessment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Impact on product quality / GDP',
  `product_id` int unsigned DEFAULT NULL COMMENT 'FK products.id if product affected',
  `batch_id` int unsigned DEFAULT NULL COMMENT 'FK stock_batches.id if batch affected',
  `dispatch_id` int unsigned DEFAULT NULL COMMENT 'FK dispatches.id if dispatch related',
  `temperature_log_id` int unsigned DEFAULT NULL COMMENT 'FK temperature_logs.id if temp excursion',
  `temperature_excursion_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL COMMENT 'FK capas.id - CAPA raised from this deviation',
  `status` enum('open','under_investigation','pending_capa','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `closure_date` date DEFAULT NULL,
  `closure_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deviation_number` (`deviation_number`),
  KEY `idx_dev_type` (`deviation_type`),
  KEY `idx_dev_severity` (`severity`),
  KEY `idx_dev_status` (`status`),
  KEY `idx_dev_date` (`deviation_date`),
  KEY `idx_dev_product` (`product_id`),
  KEY `idx_dev_batch` (`batch_id`),
  KEY `idx_dev_dispatch` (`dispatch_id`),
  KEY `idx_dev_reported_by` (`reported_by`),
  KEY `idx_dev_assigned_to` (`assigned_to`),
  KEY `idx_dev_capa` (`capa_id`),
  KEY `fk_dev_created_by` (`created_by`),
  KEY `idx_dev_excursion` (`temperature_excursion_id`),
  KEY `idx_dev_site` (`site_id`),
  CONSTRAINT `fk_dev_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_capa_id` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `dispatches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dev_reported_by` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deviations`
--

LOCK TABLES `deviations` WRITE;
/*!40000 ALTER TABLE `deviations` DISABLE KEYS */;
INSERT INTO `deviations` VALUES (1,'DEV-2026-0001','Temperature Excursion - Fridge 2','Fridge 2 recorded 12.0C at 15:30 on 2026-06-20 - limit 2-8C per SOP-001. Affected batch BATCH-2026-003 Omeprazole 20mg quarantined. Logger SN456 validated.','2026-06-20',2,1,2,'temperature_excursion','major','Immediate: Quarantined batch BATCH-2026-003, moved to quarantine zone, notified RP, logger data downloaded, fridge 2 taken out of service for investigation.','Root cause: Fridge 2 door left ajar by warehouse staff during stock check - door alarm battery low, alarm did not sound. Door alarm maintenance overdue (last check 2026-01-15, due quarterly).','Impact: Batch BATCH-2026-003 (Omeprazole) - 200 units quarantined, no patient risk yet as not dispatched, product stability data to be reviewed by QA. No other batches in Fridge 2 affected (Fridge 2 only contained this batch at time). GDP requirement: deviation + CAPA required per UK GDP guidelines.',4,9,NULL,NULL,NULL,1,'closed',NULL,NULL,'2026-06-22','Closed after CAPA-2026-0001 completed: door alarm battery replaced, maintenance schedule updated to monthly, staff retraining completed, batch dispositioned as destroyed per QA decision (cold chain breach >8C for 45min, stability not guaranteed).',2,'2026-06-20 15:45:00','2026-07-18 06:55:23'),(2,'DEV-2026-0002','Dispatch Documentation Error - Missing Driver Signature','Dispatch DISP-2026-0002 to Lloyds Pharmacy - driver signature missing from POD, collection evidence file shows driver name but no signature per GDP requirement for buyer-arranged transport.','2026-06-26',3,1,2,'dispatch_error','minor','Immediate: Contacted Lloyds Pharmacy to request retrospective signature from driver Bob Driver, obtained email confirmation of collection with signature scan.','Root cause: Warehouse staff forgot to ask driver for signature as transport was buyer-arranged but SOP-012 requires signature for all buyer-arranged collections.','Impact: Low - goods delivered successfully, signature later obtained, no product quality impact, but GDP documentation gap. Training issue.',2,3,2,NULL,NULL,2,'pending_capa',NULL,NULL,NULL,NULL,3,'2026-06-26 10:00:00','2026-07-18 06:55:23'),(3,'DEV-2026-0003','Supplier Invoice Mismatch - Quantity Short','Purchase Request PR-2026-0002 - ordered 30 packs Ibuprofen, supplier confirmation said 30, but delivered 15. 15 short. Supplier AAH Pharma informed, 15 pending delivery expected 2026-06-25.','2026-06-19',2,2,1,'supplier','minor','Immediate: Logged discrepancy in GRN-2026-0002, informed supplier via email, updated PR quantity_received 15, status part_received, requested POD for remaining 15.','Root cause: Supplier AAH picking error - warehouse short on stock, not communicated proactively.','Impact: Low - stock still sufficient for current orders (40 units available), but PO remains open. No patient impact.',2,3,NULL,NULL,NULL,NULL,'open',NULL,NULL,NULL,NULL,2,'2026-06-19 11:00:00','2026-07-18 06:55:23');
/*!40000 ALTER TABLE `deviations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dispatch_items`
--

DROP TABLE IF EXISTS `dispatch_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispatch_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `dispatch_id` int unsigned NOT NULL,
  `sales_order_item_id` int unsigned DEFAULT NULL COMMENT 'FK sales_order_items.id - which SO line this fulfils',
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Snapshot copy of product name at dispatch time',
  `batch_id` int unsigned DEFAULT NULL COMMENT 'FK stock_batches.id - actual batch dispatched',
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Snapshot batch number for traceability if batch later deleted',
  `expiry_date` date DEFAULT NULL,
  `quantity_dispatched` decimal(12,2) NOT NULL DEFAULT '1.00',
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_disp_items_dispatch` (`dispatch_id`),
  KEY `idx_disp_items_so_item` (`sales_order_item_id`),
  KEY `idx_disp_items_product` (`product_id`),
  KEY `idx_disp_items_batch` (`batch_id`),
  KEY `idx_di_status` (`status`),
  CONSTRAINT `fk_disp_items_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_disp_items_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `dispatches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_disp_items_so_item` FOREIGN KEY (`sales_order_item_id`) REFERENCES `sales_order_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dispatch_items`
--

LOCK TABLES `dispatch_items` WRITE;
/*!40000 ALTER TABLE `dispatch_items` DISABLE KEYS */;
INSERT INTO `dispatch_items` VALUES (1,1,1,1,'Paracetamol 500mg Tablets x 100',1,'BATCH-2026-001','2027-06-30',5.00,'Full SO line dispatched - POD obtained','active',NULL),(2,2,2,2,'Ibuprofen 400mg Tablets x 84',3,'BATCH-2026-045','2026-09-01',3.00,'Buyer own fleet collection - signature + evidence uploaded','active',NULL),(3,3,5,11,'Insulin Glargine 100IU/mL Cartridge x 5',7,'BATCH-2026-010','2026-10-15',1.00,'Cold chain - logger SN999, Fridge 1 validated, 2-8C maintained','active',NULL);
/*!40000 ALTER TABLE `dispatch_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dispatches`
--

DROP TABLE IF EXISTS `dispatches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispatches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `dispatch_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'DISP-YYYY-0001 auto-generated',
  `sales_order_id` int unsigned DEFAULT NULL COMMENT 'FK sales_orders.id - linked sales order',
  `customer_id` int unsigned NOT NULL COMMENT 'FK customers.id - customer receiving goods',
  `dispatch_date` date NOT NULL,
  `dispatch_time` time DEFAULT NULL COMMENT 'Time of picking/dispatch',
  `picked_by` int unsigned DEFAULT NULL COMMENT 'User who picked',
  `checked_by` int unsigned DEFAULT NULL COMMENT 'User who checked',
  `consignment_note` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Consignment / AWB number',
  `consignment_type` enum('part','final','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `number_of_boxes` int unsigned NOT NULL DEFAULT '0',
  `number_of_pallets` int unsigned NOT NULL DEFAULT '0',
  `transport_company` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Driver name - GDP mandatory if buyer-arranged',
  `driver_company` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Driver company / 3PL',
  `vehicle_registration` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_date` datetime DEFAULT NULL COMMENT 'Actual collection date/time',
  `collection_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_details` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Temperature logger details if required',
  `handover_temperature` decimal(6,2) DEFAULT NULL,
  `temperature_unit` enum('C','F') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'C',
  `seal_condition` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signed_by_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signed_at` datetime DEFAULT NULL,
  `status` enum('draft','ready','dispatched','collected','delivered','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `collection_evidence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Uploaded proof of collection / signature',
  `signed_consignment_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature_evidence_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dispatch_number` (`dispatch_number`),
  KEY `idx_dispatches_sales_order` (`sales_order_id`),
  KEY `idx_dispatches_customer` (`customer_id`),
  KEY `idx_dispatches_status` (`status`),
  KEY `idx_dispatches_date` (`dispatch_date`),
  KEY `idx_dispatches_created_by` (`created_by`),
  KEY `fk_dispatches_picked_by` (`picked_by`),
  KEY `fk_dispatches_checked_by` (`checked_by`),
  KEY `idx_dispatch_site_id` (`site_id`),
  CONSTRAINT `fk_dispatches_checked_by` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dispatches_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dispatches_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_dispatches_picked_by` FOREIGN KEY (`picked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dispatches_sales_order` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dispatches_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dispatches`
--

LOCK TABLES `dispatches` WRITE;
/*!40000 ALTER TABLE `dispatches` DISABLE KEYS */;
INSERT INTO `dispatches` VALUES (1,'DISP-2026-0001',1,1,'2026-06-24','10:30:00',1,2,'APC-123456789','manual',0,0,'APC Overnight','James Driver','APC Overnight Ltd - GDP Approved Carrier',NULL,'2026-06-24 14:00:00','APC-REF-1001','Logger SN12345 - Validated 2-8C, Cal due 2026-12-31',NULL,'C',NULL,NULL,NULL,'delivered',NULL,NULL,NULL,NULL,NULL,'Boots Pharmacy routine delivery - 5 packs Paracetamol, POD signature obtained, GDP compliant, no temp excursion',1,1,'2026-06-24 09:00:00','2026-07-18 11:08:53'),(2,'DISP-2026-0002',2,2,'2026-06-25','11:00:00',1,2,'LLOYD-FLEET-002','manual',0,0,'Lloyds Pharmacy Own Fleet - Buyer Arranged','Bob Driver','Lloyds Fleet - Buyer Van Reg LD11 PHM',NULL,'2026-06-25 15:30:00','BUYER-COLL-002','N/A - Ambient, no logger required',NULL,'C',NULL,NULL,NULL,'collected',NULL,NULL,NULL,NULL,NULL,'Lloyds regional hub collection - Ibuprofen 3 packs, buyer own fleet, driver Bob Driver signature + company, collection evidence file uploaded, GDP mandatory fields captured',1,2,'2026-06-25 10:00:00','2026-07-18 11:08:53'),(3,'DISP-2026-0003',4,4,'2026-07-07','09:15:00',1,2,'APC-COLD-003','manual',0,0,'APC Overnight - Cold Chain Validated','Sarah Coldchain','APC Cold Chain - GDP Approved, 2-8C Van',NULL,'2026-07-07 11:00:00','APC-REF-003','Logger SN999 - Cold Chain 2-8C, Validated, Fridge 1',NULL,'C',NULL,NULL,NULL,'dispatched',NULL,NULL,NULL,NULL,NULL,'Day Lewis - Insulin Glargine cold chain, 1 pack, requires 2-8C logger, picked from Fridge 1, checked by QA, GDP handover evidence complete',1,2,'2026-07-07 08:00:00','2026-07-18 11:08:53');
/*!40000 ALTER TABLE `dispatches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document_controls`
--

DROP TABLE IF EXISTS `document_controls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `document_controls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `document_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_type` enum('sop','policy','form','template','licence','certificate','agreement','mapping_report','audit_report','inspection_letter','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0',
  `effective_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `owner` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` enum('draft','under_review','approved','effective','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `change_history` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','under_review','approved','effective','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_number` (`document_number`),
  KEY `idx_doc_type` (`document_type`),
  KEY `idx_doc_status` (`status`),
  KEY `idx_doc_approval_status` (`approval_status`),
  KEY `idx_doc_review_date` (`review_date`),
  KEY `idx_doc_superseded_by` (`superseded_by_id`),
  KEY `fk_doc_created_by` (`created_by`),
  KEY `idx_doc_site_id` (`site_id`),
  CONSTRAINT `fk_doc_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_doc_superseded_by` FOREIGN KEY (`superseded_by_id`) REFERENCES `document_controls` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_document_controls_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_controls`
--

LOCK TABLES `document_controls` WRITE;
/*!40000 ALTER TABLE `document_controls` DISABLE KEYS */;
INSERT INTO `document_controls` VALUES (1,'DOC-2026-0001','policy','GDP Quality Policy','1.0','2026-01-01','2027-01-01','QA Manager','effective',NULL,NULL,'v1.0 - Initial GDP Quality Policy approved by RP.','effective',NULL,NULL,1,2,'2026-01-01 09:00:00','2026-07-18 12:32:24'),(2,'DOC-2026-0002','certificate','WDA(H) Licence Certificate - Alliance Healthcare','1.0','2026-03-31','2027-03-31','QA Manager','effective',NULL,NULL,'WDA(H) 45012 - Alliance Healthcare UK, expiry 2027-03-31, verified.','effective',NULL,NULL,1,2,'2026-03-31 10:00:00','2026-07-18 12:32:24'),(3,'DOC-2026-0003','agreement','Technical Agreement - APC Overnight GDP','1.1','2026-06-01','2027-06-01','QA Manager','effective',NULL,NULL,'v1.1 - Updated to include Fridge 3 at Grovehill, 2-8C validated transport. v1.0 - Initial.','effective',NULL,NULL,1,2,'2026-06-01 09:00:00','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `document_controls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `electronic_signatures`
--

DROP TABLE IF EXISTS `electronic_signatures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `electronic_signatures` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `signature_label` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `signature_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` enum('sop_signoff','approval','review','closure','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approval',
  `status` enum('active','revoked','expired') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_es_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `electronic_signatures`
--

LOCK TABLES `electronic_signatures` WRITE;
/*!40000 ALTER TABLE `electronic_signatures` DISABLE KEYS */;
INSERT INTO `electronic_signatures` VALUES (1,1,'Admin RP approval signature','$2y$10$placeholderhashforseedonly','approval','active',NULL,NULL,1,'2026-07-10 23:59:59','2026-07-10 23:59:59'),(2,1,'Admin SOP Sign','$2y$12$yu9jenF2eCsu9TCwd0Pht.6ze.0K.AgZrhTlQT.crP4nkMVjX9QSC','sop_signoff','active',NULL,NULL,1,'2026-07-18 06:12:15','2026-07-18 06:12:15');
/*!40000 ALTER TABLE `electronic_signatures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_reminders`
--

DROP TABLE IF EXISTS `email_reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_reminders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `reminder_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reminder_type` enum('licence_expiry','training_due','sop_signoff_due','calibration_due','capa_due','technical_agreement_review','audit_due','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `target_module` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_id` int unsigned DEFAULT NULL,
  `recipient_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_date` date DEFAULT NULL,
  `send_after` datetime DEFAULT NULL,
  `status` enum('queued','dry_run','sent','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `status_changed_at` datetime DEFAULT NULL,
  `attempt_count` int unsigned NOT NULL DEFAULT '0',
  `last_attempt_at` datetime DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reminder_number` (`reminder_number`),
  KEY `idx_er_status` (`status`),
  KEY `idx_er_due` (`due_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_reminders`
--

LOCK TABLES `email_reminders` WRITE;
/*!40000 ALTER TABLE `email_reminders` DISABLE KEYS */;
INSERT INTO `email_reminders` VALUES (1,'REM-2026-0001','training_due','training_matrix',2,'qa@aarjay.example','Training due: GDP Goods-In and Defective Stock Handling','Seed reminder for upcoming training requirement.','2026-07-24','2026-07-10 09:00:00','queued',NULL,0,NULL,NULL,1,'2026-07-10 23:59:50','2026-07-10 23:59:50');
/*!40000 ALTER TABLE `email_reminders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_smtp_settings`
--

DROP TABLE IF EXISTS `email_smtp_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_smtp_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `smtp_host` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `smtp_port` int unsigned DEFAULT NULL,
  `smtp_username` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encryption` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('not_configured','configured','disabled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_configured',
  `status_changed_at` datetime DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_by` int unsigned DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_smtp_settings`
--

LOCK TABLES `email_smtp_settings` WRITE;
/*!40000 ALTER TABLE `email_smtp_settings` DISABLE KEYS */;
INSERT INTO `email_smtp_settings` VALUES (1,'smtp.example.com',587,NULL,'no-reply@aarjay.example','AARJAY GDP Portal','tls','not_configured',NULL,'Placeholder SMTP metadata only. Store password in Secure Credentials after encryption is configured.',1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `email_smtp_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_templates`
--

DROP TABLE IF EXISTS `email_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_type` enum('licence_expiry','training_due','sop_signoff_due','calibration_due','capa_due','recall_notice','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `subject_template` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_template` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `available_tokens` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','active','inactive','superseded') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_et_type` (`template_type`),
  KEY `idx_et_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_templates`
--

LOCK TABLES `email_templates` WRITE;
/*!40000 ALTER TABLE `email_templates` DISABLE KEYS */;
INSERT INTO `email_templates` VALUES (1,'Training Due Reminder','training_due','Training due: {{record}}','Dear {{name}},\n\nYour {{module}} item {{record}} is due on {{due_date}}.\n\nOpen: {{link}}\n\nRegards,\nAARJAY GDP Portal','{{name}}, {{due_date}}, {{module}}, {{record}}, {{link}}','active',NULL,1,'2026-07-10 23:59:59','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `email_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `emergency_contacts`
--

DROP TABLE IF EXISTS `emergency_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `emergency_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `availability` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_emergency_contacts_site` (`site_id`),
  KEY `idx_ec_status` (`status`),
  CONSTRAINT `fk_emergency_contacts_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `emergency_contacts`
--

LOCK TABLES `emergency_contacts` WRITE;
/*!40000 ALTER TABLE `emergency_contacts` DISABLE KEYS */;
INSERT INTO `emergency_contacts` VALUES (1,'Responsible Person','RP',1,'020 7000 0001','07700 000001','rp@aarjay.example','24/7 escalation','GDP emergency contact','active',NULL,NULL),(2,'CoolTech Emergency','Fridge Engineer',1,'020 7000 1111','07700 900111','service@cooltech.example','24/7','Fridge emergency call-out','active',NULL,NULL);
/*!40000 ALTER TABLE `emergency_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `equipment_assets`
--

DROP TABLE IF EXISTS `equipment_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipment_assets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_tag` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_type` enum('fridge','temperature_logger','temperature_probe','fire_safety','cleaning','pest_control','it','vehicle','shelving','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `serial_number` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `make_model` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_invoice` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `calibration_required` tinyint(1) NOT NULL DEFAULT '0',
  `qualification_status` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mapping_status` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_plan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `service_date` date DEFAULT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `status` enum('active','qualification_pending','maintenance','broken','removed','sold','replaced') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_tag` (`asset_tag`),
  KEY `idx_asset_type` (`asset_type`),
  KEY `idx_asset_status` (`status`),
  KEY `idx_asset_contractor` (`contractor_id`),
  KEY `fk_asset_created_by` (`created_by`),
  KEY `idx_ea_site_id` (`site_id`),
  CONSTRAINT `fk_asset_contractor` FOREIGN KEY (`contractor_id`) REFERENCES `contractors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_asset_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_equipment_assets_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `equipment_assets`
--

LOCK TABLES `equipment_assets` WRITE;
/*!40000 ALTER TABLE `equipment_assets` DISABLE KEYS */;
INSERT INTO `equipment_assets` VALUES (1,'FRI-0001','Woodhall Fridge 1','fridge','FR-WH-001',1,'Cold Chain Room','Labcold RLDF/G 0519','2026-01-10','INV-COOL-0001','2028-01-10',1,'IQ/OQ/PQ complete','Mapping passed','LOG-WH-001','Move stock to backup fridge; call CoolTech emergency line; notify RP if >8C for 15 min.','2026-07-01',1,'active',NULL,'Primary 2-8C fridge.',1,'2026-07-10 19:10:00','2026-07-18 07:19:40'),(2,'LOG-0002','Woodhall Logger 1','temperature_logger','LOG-WH-001',1,'Fridge 1','Testo 174T','2026-01-10','INV-CAL-0001','2028-01-10',1,'Active','N/A','LOG-WH-001',NULL,'2026-07-01',2,'active',NULL,'Logger paired with Fridge 1.',1,'2026-07-10 19:15:00','2026-07-18 07:19:40');
/*!40000 ALTER TABLE `equipment_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evidence_attachments`
--

DROP TABLE IF EXISTS `evidence_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evidence_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `attachment_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_type` enum('supplier','customer','contractor','product','batch','dispatch','recall','deviation','capa','complaint','audit','training','premises','accounts','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `record_id` int unsigned DEFAULT NULL,
  `category` enum('email','photo','certificate','agreement','invoice','report','form','evidence','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'evidence',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` int unsigned NOT NULL DEFAULT '0',
  `file_extension` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attachment_number` (`attachment_number`),
  KEY `idx_ea_record` (`record_type`,`record_id`),
  KEY `idx_ea_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evidence_attachments`
--

LOCK TABLES `evidence_attachments` WRITE;
/*!40000 ALTER TABLE `evidence_attachments` DISABLE KEYS */;
INSERT INTO `evidence_attachments` VALUES (1,'ATT-2026-0001','Seed GDP evidence placeholder','other',NULL,'evidence','uploads/documents/.gitkeep','placeholder.txt',0,'txt','Seed evidence attachment metadata only.','active',NULL,NULL,1,'2026-07-10 23:59:59','2026-07-10 23:59:59'),(2,'ATT-2026-0002','Phase 1f smoke evidence','capa',3,'evidence','uploads/evidence_attachments/ATT_SMOKE_dba519.txt','ATT_SMOKE_dba519.txt',14,'txt','smoke','void',NULL,NULL,1,'2026-07-18 06:18:40','2026-07-18 06:18:40');
/*!40000 ALTER TABLE `evidence_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `export_history`
--

DROP TABLE IF EXISTS `export_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_history` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `export_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `export_type` enum('accountant_pack','inspection_pack','vat_report','payment_tracker','module_csv','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `module_slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `export_format` enum('csv','xlsx','pdf','zip','json') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'csv',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `filters_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `row_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('generated','downloaded','sent','failed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `generated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `export_number` (`export_number`),
  KEY `idx_export_type` (`export_type`),
  KEY `idx_export_module` (`module_slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `export_history`
--

LOCK TABLES `export_history` WRITE;
/*!40000 ALTER TABLE `export_history` DISABLE KEYS */;
INSERT INTO `export_history` VALUES (1,'EXP-2026-0001','accountant_pack','accounts_finance','json','accountant_export_pack_2026-07-10.json','{}',5,'generated',NULL,NULL,'Seed export history record.',1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `export_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `external_certificates`
--

DROP TABLE IF EXISTS `external_certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `external_certificates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `certificate_type` enum('gdp_training','fire_safety','manual_handling','cold_chain','data_protection','first_aid','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `issuing_body` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `certificate_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reminder_days` int unsigned NOT NULL DEFAULT '60',
  `status` enum('valid','expiring','expired','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `training_matrix_id` int unsigned DEFAULT NULL,
  `training_record_id` int unsigned DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_number` (`certificate_number`),
  KEY `idx_ec_user` (`user_id`),
  KEY `idx_ec_expiry` (`expiry_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `external_certificates`
--

LOCK TABLES `external_certificates` WRITE;
/*!40000 ALTER TABLE `external_certificates` DISABLE KEYS */;
INSERT INTO `external_certificates` VALUES (1,'CERT-2026-0001',1,'gdp_training','Internal QA','2026-07-10','2027-07-10',NULL,60,'valid',NULL,NULL,1,1,'Seed GDP training certificate linked to training matrix/record.',1,'2026-07-10 23:40:00','2026-07-10 23:40:00');
/*!40000 ALTER TABLE `external_certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `falsified_medicines`
--

DROP TABLE IF EXISTS `falsified_medicines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `falsified_medicines` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `suspicion_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `evidence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photos_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_decision` enum('immediate_quarantine','maintain_quarantine','release_after_review','dispose') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'immediate_quarantine',
  `rp_review_by` int unsigned DEFAULT NULL,
  `rp_review_date` date DEFAULT NULL,
  `rp_decision` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `mhra_notification_required` tinyint(1) NOT NULL DEFAULT '0',
  `mhra_notification_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mhra_notification_date` date DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('open','quarantined','rp_review','mhra_notified','capa_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `case_number` (`case_number`),
  KEY `idx_fm_product` (`product_id`),
  KEY `idx_fm_batch` (`batch_id`),
  KEY `idx_fm_supplier` (`supplier_id`),
  KEY `idx_fm_decision` (`quarantine_decision`),
  KEY `idx_fm_status` (`status`),
  KEY `idx_fm_rp_review_by` (`rp_review_by`),
  KEY `idx_fm_capa` (`capa_id`),
  KEY `fk_fm_created_by` (`created_by`),
  KEY `idx_fm_site_id` (`site_id`),
  CONSTRAINT `fk_falsified_medicines_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fm_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`),
  CONSTRAINT `fk_fm_capa` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fm_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_fm_rp_review_by` FOREIGN KEY (`rp_review_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fm_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `falsified_medicines`
--

LOCK TABLES `falsified_medicines` WRITE;
/*!40000 ALTER TABLE `falsified_medicines` DISABLE KEYS */;
INSERT INTO `falsified_medicines` VALUES (1,'FM-2026-0001',9,8,'BATCH-2026-008',5,'Suspicious secondary packaging and inconsistent tamper-evident seal reported during Goods-In visual check. Product quarantined pending RP review and supplier authenticity confirmation.',NULL,NULL,'immediate_quarantine',1,'2026-07-10','Maintain quarantine; request supplier authenticity confirmation and retain photos/evidence for MHRA assessment.',1,'MHRA-FMD-2026-0001','2026-07-10',NULL,'mhra_notified',NULL,NULL,1,1,'2026-07-10 16:00:00','2026-07-18 12:32:23');
/*!40000 ALTER TABLE `falsified_medicines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fire_safety_records`
--

DROP TABLE IF EXISTS `fire_safety_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fire_safety_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `record_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_date` date NOT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `actions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `next_due_date` date DEFAULT NULL,
  `emergency_contacts` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('pass','issue_found','follow_up_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pass',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_number` (`record_number`),
  KEY `idx_fs_site` (`site_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fire_safety_records`
--

LOCK TABLES `fire_safety_records` WRITE;
/*!40000 ALTER TABLE `fire_safety_records` DISABLE KEYS */;
INSERT INTO `fire_safety_records` VALUES (1,'FS-2026-0001',1,'alarm_test','2026-07-10',NULL,'Weekly fire alarm call-point test passed; emergency lighting visual check complete.','No action required.','2026-07-17','Emergency: 999; Site lead: Admin User','pass',NULL,NULL,1,'2026-07-10 20:15:00','2026-07-18 04:54:07'),(2,'FS-2026-0002',2,'alarm_test','2026-07-18',NULL,'Monthly test OK',NULL,'2026-08-17','RP','pass',NULL,NULL,1,'2026-07-18 04:54:07','2026-07-18 04:54:07');
/*!40000 ALTER TABLE `fire_safety_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `forms_templates`
--

DROP TABLE IF EXISTS `forms_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `forms_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `form_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `form_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('account_opening','supplier_customer_questionnaire','technical_agreement','deviation','capa','change_control','recall','returns','temperature','cleaning','fire_safety','pest_control','audit','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `version` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0',
  `applicable_module` enum('suppliers','customers','contracts','deviations','capas','change_controls','recalls','returns','temperature_logs','premises_equipment','audits','document_controls','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linked_document_id` int unsigned DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `status` enum('draft','under_review','approved','effective','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `form_number` (`form_number`),
  KEY `idx_ft_category` (`category`),
  KEY `idx_ft_module` (`applicable_module`),
  KEY `idx_ft_status` (`status`),
  KEY `idx_ft_review_date` (`review_date`),
  KEY `idx_ft_linked_document` (`linked_document_id`),
  KEY `idx_ft_created_by` (`created_by`),
  KEY `idx_ft_site_id` (`site_id`),
  CONSTRAINT `fk_forms_templates_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ft_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ft_linked_document` FOREIGN KEY (`linked_document_id`) REFERENCES `document_controls` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `forms_templates`
--

LOCK TABLES `forms_templates` WRITE;
/*!40000 ALTER TABLE `forms_templates` DISABLE KEYS */;
INSERT INTO `forms_templates` VALUES (1,'FRM-2026-0001','Supplier GDP Questionnaire','supplier_customer_questionnaire','2.0','suppliers',NULL,NULL,'2027-07-10','effective',NULL,NULL,'Used for supplier onboarding and annual supplier review; attach completed questionnaires to supplier records.',1,2,'2026-07-10 12:30:00','2026-07-18 12:32:24'),(2,'FRM-2026-0002','Customer Account Opening and Licence Check','account_opening','1.3','customers',NULL,NULL,'2027-07-10','effective',NULL,NULL,'Captures WDA/GPhC/GMC licence validation, recall contact email and delivery/collection contacts before account approval.',1,2,'2026-07-10 12:35:00','2026-07-18 12:32:24'),(3,'FRM-2026-0003','Product Recall Customer Contact Log','recall','1.0','recalls',NULL,NULL,'2027-07-10','effective',NULL,NULL,'Used during recall events to evidence customer contact status, quantities returned and unresolved quantities.',1,2,'2026-07-10 12:40:00','2026-07-18 12:32:24'),(4,'FRM-2026-0004','Temperature Excursion Deviation Form','temperature','1.1','temperature_logs',NULL,NULL,'2027-07-10','effective',NULL,NULL,'Template links temperature excursion evidence to Deviation and CAPA records.',1,2,'2026-07-10 12:45:00','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `forms_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gdp_gap_analyses`
--

DROP TABLE IF EXISTS `gdp_gap_analyses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gdp_gap_analyses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `analysis_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `assessment_date` date NOT NULL,
  `assessed_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `mhra_inspection_id` int unsigned DEFAULT NULL,
  `overall_status` enum('inspection_ready','minor_actions','major_actions','not_ready') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'minor_actions',
  `status` enum('draft','final','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `green_count` int unsigned NOT NULL DEFAULT '0',
  `amber_count` int unsigned NOT NULL DEFAULT '0',
  `red_count` int unsigned NOT NULL DEFAULT '0',
  `summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `finalized_at` datetime DEFAULT NULL,
  `finalized_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `analysis_number` (`analysis_number`),
  KEY `idx_gap_date` (`assessment_date`),
  KEY `idx_gap_overall` (`overall_status`),
  KEY `idx_gap_assessed_by` (`assessed_by`),
  KEY `fk_gap_created_by` (`created_by`),
  KEY `idx_gap_lifecycle` (`status`),
  KEY `idx_gap_site` (`site_id`),
  KEY `idx_gap_mhra` (`mhra_inspection_id`),
  CONSTRAINT `fk_gap_assessed_by` FOREIGN KEY (`assessed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gap_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gdp_gap_analyses_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gdp_gap_analyses`
--

LOCK TABLES `gdp_gap_analyses` WRITE;
/*!40000 ALTER TABLE `gdp_gap_analyses` DISABLE KEYS */;
INSERT INTO `gdp_gap_analyses` VALUES (1,'GAP-2026-0001','2026-07-10',1,2,NULL,'major_actions','draft',NULL,NULL,8,5,0,'Initial GDP inspection readiness snapshot after QMS/recall/falsified/defective/audit modules were added. Main remaining gaps: training/read-and-sign and premises/equipment modules still to be built.',NULL,NULL,1,'2026-07-10 18:00:00','2026-07-18 12:32:24'),(2,'GAP-2026-0002','2026-07-18',1,2,NULL,'not_ready','draft',NULL,NULL,10,2,1,'Auto-generated GDP readiness snapshot from current module data.',NULL,NULL,1,'2026-07-17 16:11:04','2026-07-18 12:32:24'),(3,'GAP-2026-0003','2026-07-18',1,2,NULL,'not_ready','draft',NULL,NULL,12,3,1,'Auto-generated GDP readiness snapshot from current module data. Internal use only — not MHRA approval.',NULL,NULL,1,'2026-07-18 06:40:14','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `gdp_gap_analyses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gdp_gap_analysis_items`
--

DROP TABLE IF EXISTS `gdp_gap_analysis_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gdp_gap_analysis_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `analysis_id` int unsigned NOT NULL,
  `item_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `linked_module` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_route` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('green','amber','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'amber',
  `row_status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `status_changed_at` datetime DEFAULT NULL,
  `evidence_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `action_required` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gap_item_analysis` (`analysis_id`),
  KEY `idx_gap_item_status` (`status`),
  KEY `idx_gap_item_module` (`linked_module`),
  KEY `idx_gap_item_row_status` (`row_status`),
  CONSTRAINT `fk_gap_item_analysis` FOREIGN KEY (`analysis_id`) REFERENCES `gdp_gap_analyses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gdp_gap_analysis_items`
--

LOCK TABLES `gdp_gap_analysis_items` WRITE;
/*!40000 ALTER TABLE `gdp_gap_analysis_items` DISABLE KEYS */;
INSERT INTO `gdp_gap_analysis_items` VALUES (1,1,'sops_reviewed','SOPs complete and reviewed','sops',NULL,'green','active',NULL,NULL,'SOP master present with controlled SOPs and review dates.','',10,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(2,1,'documents_current','Controlled documents current','document_controls',NULL,'green','active',NULL,NULL,'Document Control and Forms/Templates libraries present.','',20,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(3,1,'supplier_reviews','Supplier reviews complete','suppliers',NULL,'green','active',NULL,NULL,'Supplier master and supplier audit records present.','',30,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(4,1,'customer_reviews','Customer reviews complete','customers',NULL,'green','active',NULL,NULL,'Customer master qualification fields present.','',40,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(5,1,'temperature_records','Temperature records complete','temperature_logs',NULL,'amber','active',NULL,NULL,'Temperature logs exist; premises/equipment calibration modules not yet complete.','Build premises/equipment calibration records.',50,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(6,1,'capa_overdue','CAPA overdue','capas',NULL,'green','active',NULL,NULL,'CAPA hub present and linked to deviations/audits.','',60,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(7,1,'change_controls_open','Change controls open','change_controls',NULL,'green','active',NULL,NULL,'Change Control workflow present.','',70,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(8,1,'recalls_tested','Recalls tested','recalls',NULL,'green','active',NULL,NULL,'Recall workflow and customer contact log present.','',80,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(9,1,'falsified_closed','Falsified medicines controlled','falsified_medicines',NULL,'amber','active',NULL,NULL,'Falsified Medicines module present with seed open MHRA case.','Close RP/MHRA decision evidence.',90,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(10,1,'defective_stock_closed','Defective stock controlled','defective_stock',NULL,'green','active',NULL,NULL,'Defective Stock workflow present with disposal record.','',100,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(11,1,'audits_completed','Audits completed','audits',NULL,'green','active',NULL,NULL,'Audit module present with self-inspection seed record.','',110,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(12,1,'training_read_sign','Training and read-and-sign complete','training',NULL,'amber','active',NULL,NULL,'Training Matrix and SOP Read & Sign not yet built.','Build Training Matrix + SOP Read & Sign.',120,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(13,1,'premises_equipment','Premises/equipment records current','premises_equipment',NULL,'amber','active',NULL,NULL,'Fridge assets, calibration, cleaning, pest/fire modules not yet built.','Build Premises & Equipment modules.',130,'2026-07-10 18:00:00','2026-07-10 18:00:00'),(14,2,'sops_reviewed','SOPs complete and reviewed','sops',NULL,'green','active',NULL,NULL,'3 SOP(s); 0 overdue review(s).','',10,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(15,2,'documents_current','Controlled documents current','document_controls',NULL,'green','active',NULL,NULL,'0 controlled document(s) overdue review.','',20,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(16,2,'supplier_reviews','Supplier reviews complete','suppliers',NULL,'green','active',NULL,NULL,'0 supplier review/audit(s) overdue.','',30,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(17,2,'customer_reviews','Customer reviews complete','customers',NULL,'green','active',NULL,NULL,'0 customer review(s) overdue.','',40,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(18,2,'temperature_records','Temperature records complete','temperature_logs',NULL,'green','active',NULL,NULL,'0 out-of-range temperature record(s) in last 90 days.','',50,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(19,2,'capa_overdue','CAPA overdue','capas',NULL,'red','active',NULL,NULL,'1 overdue open CAPA(s).','Close or re-baseline overdue CAPA.',60,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(20,2,'change_controls_open','Change controls open','change_controls',NULL,'green','active',NULL,NULL,'0 open change control(s).','',70,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(21,2,'recalls_tested','Recalls tested / open recalls controlled','recalls',NULL,'amber','active',NULL,NULL,'1 open recall workflow(s).','Close recall contact logs and closure evidence.',80,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(22,2,'falsified_closed','Falsified medicine cases controlled','falsified_medicines',NULL,'amber','active',NULL,NULL,'1 open suspected falsified medicine case(s).','Complete RP/MHRA decision and closure.',90,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(23,2,'defective_stock_closed','Defective stock controlled','defective_stock',NULL,'green','active',NULL,NULL,'0 active defective stock record(s).','',100,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(24,2,'audits_completed','Audits completed','audits',NULL,'green','active',NULL,NULL,'0 audit(s) overdue; 0 open critical audit(s).','',110,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(25,2,'training_read_sign','Staff training and read-and-sign complete','training',NULL,'green','active',NULL,NULL,'Training tables present.','',120,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(26,2,'premises_equipment','Calibration, cleaning, pest/fire records current','premises_equipment',NULL,'green','active',NULL,NULL,'Premises/equipment tables present.','',130,'2026-07-17 16:11:04','2026-07-17 16:11:04'),(27,3,'sops_reviewed','SOPs complete and reviewed','sops','/sop','green','active',NULL,NULL,'4 SOP(s); 0 overdue review(s).','',10,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(28,3,'documents_current','Controlled documents current','document_controls','/document-control','green','active',NULL,NULL,'0 controlled document(s) overdue review.','',20,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(29,3,'supplier_reviews','Supplier reviews complete','suppliers','/supplier','green','active',NULL,NULL,'0 supplier review/audit(s) overdue.','',30,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(30,3,'customer_reviews','Customer reviews complete','customers','/customer','green','active',NULL,NULL,'0 customer review(s) overdue.','',40,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(31,3,'temperature_records','Temperature excursions controlled','temperature_excursions','/temperature-excursion','green','active',NULL,NULL,'0 open TE(s); 1 in last 90 days.','',50,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(32,3,'capa_overdue','CAPA overdue','capas','/capa','red','active',NULL,NULL,'1 overdue open CAPA(s).','Close or re-baseline overdue CAPA.',60,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(33,3,'change_controls_open','Change controls open','change_controls','/change-control','green','active',NULL,NULL,'1 open change control(s).','',70,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(34,3,'recalls_tested','Recalls tested / open recalls controlled','recalls','/recall','amber','active',NULL,NULL,'2 open recall workflow(s).','Close recall contact logs and closure evidence.',80,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(35,3,'falsified_closed','Falsified medicine cases controlled','falsified_medicines','/falsified-medicine','amber','active',NULL,NULL,'1 open suspected falsified medicine case(s).','Complete RP/MHRA decision and closure.',90,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(36,3,'defective_stock_closed','Defective stock controlled','defective_stock','/defective-stock','green','active',NULL,NULL,'0 active defective stock record(s).','',100,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(37,3,'audits_completed','Audits completed','audits','/audit','green','active',NULL,NULL,'0 audit(s) overdue next due; 0 open critical audit(s).','',110,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(38,3,'training_read_sign','Staff training and read-and-sign complete','training_matrix','/training-matrix','amber','active',NULL,NULL,'0 training matrix item(s) pending/overdue. 2 pending SOP signoff(s).','Complete overdue training and pending SOP signoffs.',120,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(39,3,'premises_equipment','Calibration, mapping and premises checks current','premises_equipment','/premises-equipment','green','active',NULL,NULL,'0 calibration(s) past next due. 0 mapping(s) overdue. 0 premises check(s) need follow-up.','',130,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(40,3,'deviations_open','Open deviations controlled','deviations','/deviation','green','active',NULL,NULL,'2 open deviation(s).','',140,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(41,3,'workflow_tasks','Workflow tasks on track','workflow_tasks','/workflow-tasks','green','active',NULL,NULL,'0 overdue workflow task(s).','',150,'2026-07-18 06:40:14','2026-07-18 06:40:14'),(42,3,'evidence_register','Evidence register in use','evidence_attachments','/evidence-attachment','green','active',NULL,NULL,'1 active/superseded evidence attachment(s).','',160,'2026-07-18 06:40:14','2026-07-18 06:40:14');
/*!40000 ALTER TABLE `gdp_gap_analysis_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `goods_receiving_items`
--

DROP TABLE IF EXISTS `goods_receiving_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `goods_receiving_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `goods_receiving_id` int unsigned NOT NULL,
  `purchase_request_item_id` int unsigned DEFAULT NULL COMMENT 'FK purchase_request_items.id',
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Snapshot',
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity_ordered` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_received` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_accepted` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_rejected` decimal(12,2) NOT NULL DEFAULT '0.00',
  `rejection_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `storage_location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_gri_receiving` (`goods_receiving_id`),
  KEY `idx_gri_pr_item` (`purchase_request_item_id`),
  KEY `idx_gri_product` (`product_id`),
  KEY `idx_gri_batch_number` (`batch_number`),
  KEY `idx_gri_status` (`status`),
  CONSTRAINT `fk_gri_pr_item` FOREIGN KEY (`purchase_request_item_id`) REFERENCES `purchase_request_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gri_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gri_receiving` FOREIGN KEY (`goods_receiving_id`) REFERENCES `goods_receivings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `goods_receiving_items`
--

LOCK TABLES `goods_receiving_items` WRITE;
/*!40000 ALTER TABLE `goods_receiving_items` DISABLE KEYS */;
INSERT INTO `goods_receiving_items` VALUES (1,1,1,1,'Paracetamol 500mg Tablets x 100','BATCH-2026-001','2027-06-30',50.00,50.00,50.00,0.00,NULL,'Ambient Shelf A1 - Zone 1','Accepted - no discrepancy, batch created via goods receiving, QA inspected','active',NULL),(2,2,2,2,'Ibuprofen 400mg Tablets x 84','BATCH-2026-012','2026-12-15',30.00,15.00,15.00,0.00,NULL,'Ambient Shelf B2','Partial - 15 received, 15 pending, short delivery noted, supplier confirmation pending for remaining','active',NULL),(3,3,4,11,'Insulin Glargine 100IU/mL Cartridge x 5','BATCH-2026-010','2026-10-15',1.00,1.00,1.00,0.00,NULL,'Fridge 1 - 2-8C Validated, Logger SN999','Cold chain accepted - 2-8C maintained, logger validated, Fridge 1','active',NULL);
/*!40000 ALTER TABLE `goods_receiving_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `goods_receivings`
--

DROP TABLE IF EXISTS `goods_receivings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `goods_receivings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `receiving_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'GRN-YYYY-0001 auto-generated',
  `purchase_request_id` int unsigned NOT NULL COMMENT 'FK purchase_requests.id',
  `supplier_id` int unsigned NOT NULL COMMENT 'FK suppliers.id - denormalized from PR',
  `received_date` date NOT NULL,
  `received_by` int unsigned DEFAULT NULL COMMENT 'FK users.id - who received',
  `supplier_invoice_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','inspected','accepted','rejected','quarantined','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `discrepancy_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Short/over-delivery notes',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receiving_number` (`receiving_number`),
  KEY `idx_gr_purchase_request` (`purchase_request_id`),
  KEY `idx_gr_supplier` (`supplier_id`),
  KEY `idx_gr_status` (`status`),
  KEY `idx_gr_date` (`received_date`),
  KEY `idx_gr_received_by` (`received_by`),
  KEY `idx_gr_created_by` (`created_by`),
  KEY `idx_gr_site_id` (`site_id`),
  CONSTRAINT `fk_goods_receivings_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gr_purchase_request` FOREIGN KEY (`purchase_request_id`) REFERENCES `purchase_requests` (`id`),
  CONSTRAINT `fk_gr_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gr_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `goods_receivings`
--

LOCK TABLES `goods_receivings` WRITE;
/*!40000 ALTER TABLE `goods_receivings` DISABLE KEYS */;
INSERT INTO `goods_receivings` VALUES (1,'GRN-2026-0001',1,1,'2026-06-17',1,'INV-SUPP-0001','accepted',NULL,NULL,NULL,'Seed: Goods received for PR-2026-0001 - Paracetamol 50 packs, batch BATCH-2026-001 expiry 2027-06-30, no discrepancy, QA inspected, accepted',1,2,'2026-06-17 10:00:00','2026-07-18 11:08:52'),(2,'GRN-2026-0002',2,2,'2026-06-19',1,'INV-SUPP-0002','accepted',NULL,NULL,'Short delivery: ordered 30, received 15 - 15 pending','Seed: Partial receipt for PR-2026-0002 - Ibuprofen 15 packs received of 30 ordered, 15 short, supplier informed, remaining expected 2026-06-25',1,2,'2026-06-19 11:00:00','2026-07-18 11:08:52'),(3,'GRN-2026-0003',4,4,'2026-07-09',1,'INV-SUPP-0010','accepted',NULL,NULL,NULL,'Seed: Cold chain goods received - Insulin Glargine 1 pack, batch BATCH-2026-010, Fridge 1, logger SN999 validated 2-8C, QA accepted',1,2,'2026-07-09 09:30:00','2026-07-18 11:08:52');
/*!40000 ALTER TABLE `goods_receivings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inspection_report_pack_items`
--

DROP TABLE IF EXISTS `inspection_report_pack_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inspection_report_pack_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pack_id` int unsigned NOT NULL,
  `section_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `included` tinyint(1) NOT NULL DEFAULT '1',
  `evidence_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_route` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `export_format` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'view',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_irpi_pack` (`pack_id`),
  KEY `idx_irpi_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inspection_report_pack_items`
--

LOCK TABLES `inspection_report_pack_items` WRITE;
/*!40000 ALTER TABLE `inspection_report_pack_items` DISABLE KEYS */;
INSERT INTO `inspection_report_pack_items` VALUES (1,1,'company','Company/Sites',1,'Company profile, WDA licence, sites and emergency contacts','/company-sites','view',10,'active',NULL,NULL,'2026-07-10 23:59:30','2026-07-10 23:59:30'),(2,1,'qms','QMS Summary',1,'Deviations, CAPA, SOPs, documents and GDP Gap Analysis','/gdp-gap-analysis','view',20,'active',NULL,NULL,'2026-07-10 23:59:30','2026-07-10 23:59:30'),(3,1,'stock','Stock/Recall Traceability',1,'Batch/Stock, Recall, Returns and Non-saleable Stock','/recall','view',30,'active',NULL,NULL,'2026-07-10 23:59:30','2026-07-18 06:31:55');
/*!40000 ALTER TABLE `inspection_report_pack_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inspection_report_packs`
--

DROP TABLE IF EXISTS `inspection_report_packs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inspection_report_packs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pack_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `inspection_context` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `prepared_by` int unsigned DEFAULT NULL,
  `mhra_inspection_id` int unsigned DEFAULT NULL,
  `status` enum('draft','prepared','reviewed','issued','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pack_number` (`pack_number`),
  KEY `idx_irp_mhra` (`mhra_inspection_id`),
  KEY `idx_irp_site_id` (`site_id`),
  CONSTRAINT `fk_inspection_report_packs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inspection_report_packs`
--

LOCK TABLES `inspection_report_packs` WRITE;
/*!40000 ALTER TABLE `inspection_report_packs` DISABLE KEYS */;
INSERT INTO `inspection_report_packs` VALUES (1,'IRP-2026-0001','GDP Inspection Evidence Pack','Seed MHRA/internal inspection pack','2026-07-01','2026-07-10',1,NULL,'draft',NULL,NULL,'Seed inspection report pack; review sections before issue.',1,2,'2026-07-10 23:59:30','2026-07-18 12:43:14');
/*!40000 ALTER TABLE `inspection_report_packs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` int unsigned NOT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `list_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `net_unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `idx_ii_status` (`status`),
  CONSTRAINT `fk_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,'Paracetamol 500mg Tablets x 100',50.00,0.00,18.50,0.00,0.0000,0.0000,20.00,925.00,'active',NULL),(2,1,'Ibuprofen 400mg Tablets x 84',40.00,0.00,14.75,0.00,0.0000,0.0000,20.00,590.00,'active',NULL),(3,1,'Amoxicillin 500mg Capsules x 21',30.00,0.00,22.00,0.00,0.0000,0.0000,20.00,660.00,'active',NULL),(4,1,'Omeprazole 20mg Capsules x 28',20.00,0.00,16.25,0.00,0.0000,0.0000,20.00,325.00,'active',NULL),(5,2,'Co-codamol 30/500 Tablets x 100',25.00,0.00,28.80,0.00,0.0000,0.0000,20.00,720.00,'active',NULL),(6,2,'Tramadol 50mg Capsules x 30',20.00,0.00,24.00,0.00,0.0000,0.0000,20.00,480.00,'active',NULL),(7,2,'Dihydrocodeine 30mg Tablets x 28',15.00,0.00,16.00,0.00,0.0000,0.0000,20.00,240.00,'active',NULL),(8,2,'Codeine Phosphate 30mg x 28',15.00,0.00,24.00,0.00,0.0000,0.0000,20.00,360.00,'active',NULL),(9,3,'Vitamin C 1000mg Tablets x 60',100.00,0.00,8.50,0.00,0.0000,0.0000,0.00,850.00,'active',NULL),(10,3,'Antihistamine 10mg Tablets x 30',80.00,0.00,12.00,0.00,0.0000,0.0000,20.00,960.00,'active',NULL),(11,3,'Cold & Flu Relief Capsules x 24',70.00,0.00,10.50,0.00,0.0000,0.0000,20.00,735.00,'active',NULL),(12,3,'Antacid Tablets x 72',60.00,0.00,10.92,0.00,0.0000,0.0000,20.00,655.00,'active',NULL),(13,4,'Flucloxacillin 500mg x 28',20.00,0.00,19.00,0.00,0.0000,0.0000,20.00,380.00,'active',NULL),(14,4,'Cefalexin 500mg Capsules x 28',15.00,0.00,22.00,0.00,0.0000,0.0000,20.00,330.00,'active',NULL),(15,4,'Erythromycin 250mg Tablets x 28',15.00,0.00,16.00,0.00,0.0000,0.0000,20.00,240.00,'active',NULL),(16,5,'Atorvastatin 40mg Tablets x 28',30.00,0.00,14.00,0.00,0.0000,0.0000,20.00,420.00,'active',NULL),(17,5,'Amlodipine 5mg Tablets x 28',25.00,0.00,12.00,0.00,0.0000,0.0000,20.00,300.00,'active',NULL),(18,5,'Metformin 500mg Tablets x 84',30.00,0.00,16.00,0.00,0.0000,0.0000,20.00,480.00,'active',NULL),(19,6,'Vitamin D3 1000 IU x 100',100.00,0.00,3.90,0.00,0.0000,0.0000,0.00,390.00,'active',NULL),(20,6,'Omega-3 Fish Oil 1000mg x 60',50.00,0.00,7.80,0.00,0.0000,0.0000,0.00,390.00,'active',NULL),(21,7,'amlodipine 10mg tabs',1000.00,0.00,0.12,0.00,0.0000,0.0000,20.00,120.00,'active',NULL),(22,7,'freestyle libre plus 2',1200.00,0.00,37.50,0.00,0.0000,0.0000,20.00,45000.00,'active',NULL);
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('draft','pending','paid','overdue','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `supplier_id` (`supplier_id`),
  KEY `status` (`status`),
  KEY `created_by` (`created_by`),
  KEY `idx_inv_site_id` (`site_id`),
  CONSTRAINT `fk_invoice_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_invoice_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-0001',1,'2025-06-01','2025-06-30','paid',NULL,NULL,'Regular monthly stock order',2500.00,500.00,3000.00,1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(2,'INV-0002',2,'2025-06-05','2025-07-05','draft',NULL,NULL,'Controlled drugs order - see attached',1800.00,360.00,2160.00,1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(3,'INV-0003',3,'2025-06-10','2025-07-10','pending',NULL,NULL,'OTC product restocking',3200.00,640.00,3840.00,2,0,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(4,'INV-0004',4,'2025-05-15','2025-06-15','overdue',NULL,NULL,'Antibiotics batch — urgent',950.00,190.00,1140.00,1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(5,'INV-0005',1,'2025-06-15','2025-07-15','draft',NULL,NULL,'Provisional order',1200.00,240.00,1440.00,2,0,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(6,'INV-0006',5,'2025-06-18','2025-07-18','pending',NULL,NULL,'Vitamins and supplements',780.00,156.00,936.00,3,0,'2026-06-21 11:45:10','2026-07-18 12:43:14'),(7,'INV-0007',2,'2026-07-03','2026-08-02','draft',NULL,NULL,'',45120.00,9024.00,54144.00,1,2,'2026-07-03 19:34:10','2026-07-18 12:43:14');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `it_portal_settings`
--

DROP TABLE IF EXISTS `it_portal_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `it_portal_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `hosting_provider` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hosting_account_ref` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `backup_schedule` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_policy` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `system_version` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `it_portal_settings`
--

LOCK TABLES `it_portal_settings` WRITE;
/*!40000 ALTER TABLE `it_portal_settings` DISABLE KEYS */;
INSERT INTO `it_portal_settings` VALUES (1,'cPanel / shared hosting',NULL,'Daily database + weekly full file backup','Minimum 12 chars recommended; named users only','v14.3','Seed IT/Portal admin settings.','2026-07-16 12:00:19');
/*!40000 ALTER TABLE `it_portal_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mhra_inspections`
--

DROP TABLE IF EXISTS `mhra_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mhra_inspections` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `inspection_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `inspection_type` enum('routine','for_cause','follow_up','remote','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'routine',
  `inspection_date` date NOT NULL,
  `inspector_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `authority_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `critical_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `major_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `minor_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `capa_id` int unsigned DEFAULT NULL,
  `closure_status` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `closure_date` date DEFAULT NULL,
  `evidence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_inspection_prep_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `responsible_user_id` int unsigned DEFAULT NULL,
  `status` enum('planned','completed','findings_open','capa_in_progress','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inspection_number` (`inspection_number`),
  KEY `idx_mhra_status` (`status`),
  KEY `idx_mhra_site_id` (`site_id`),
  CONSTRAINT `fk_mhra_inspections_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mhra_inspections`
--

LOCK TABLES `mhra_inspections` WRITE;
/*!40000 ALTER TABLE `mhra_inspections` DISABLE KEYS */;
INSERT INTO `mhra_inspections` VALUES (1,'MHRA-2026-0001',1,'routine','2026-07-10','Internal QA Mock Inspector','PREP-2026-001','Mock MHRA inspection readiness review covering QMS, batch traceability, recalls, CAPA, training and premises/equipment.','Minor findings only: ensure full PHP/MySQL regression is completed before production deployment.',NULL,NULL,'Complete staging regression checklist and retain evidence.',2,'Open action tracked through CAPA-2026-0002 and System Health checklist.',NULL,NULL,'Run full release checklist before live MHRA-facing use.',1,'findings_open',NULL,NULL,1,'2026-07-10 23:10:00','2026-07-18 07:06:11');
/*!40000 ALTER TABLE `mhra_inspections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modules`
--

DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modules` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'box',
  `sort_order` int DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modules`
--

LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES (1,'Dashboard','dashboard','Main dashboard and KPIs','speedometer2',1),(2,'Suppliers','suppliers','Manage wholesale suppliers','building',2),(3,'Invoices','invoices','Create and manage invoices','receipt',3),(4,'Users','users','Manage system users','people',4),(5,'Activity Log','activity_log','View audit trail and activity logs','clock-history',5),(6,'Permissions','permissions','Manage user module access','shield-lock',6),(7,'Site Settings','site_settings','Manage site name, logo, tagline, contact & footer details','gear',7),(8,'Batch / Stock','stock_batches','GDP batch and stock traceability register','boxes',8),(9,'Customers','customers','GDP Compliance Portal Customer Master','people',9),(10,'Sales Orders','sales_orders','GDP Sales Orders - Customer PO lives here','cart4',10),(11,'Dispatch','dispatches','GDP Dispatch - outbound handover-evidence record','truck',11),(12,'Purchase Requests','purchase_requests','GDP Purchase Request / Internal PO - phone/email/text/web portal order traceability','cart-plus',12),(13,'Goods Receiving','goods_receivings','GDP Goods Receiving - turns Purchase Request into Batch/Stock','box-arrow-in-down',13),(14,'Deviations','deviations','GDP Deviations - anything that went wrong, links to CAPA','exclamation-triangle',14),(15,'CAPA','capas','GDP CAPA - Corrective and Preventive Actions hub','wrench',15),(16,'Change Control','change_controls','GDP Change Control - planned changes, new fridge workflow','arrow-repeat',16),(17,'SOPs','sops','GDP SOP Master - controlled SOP library with version control','file-earmark-text',17),(18,'Document Control','document_controls','GDP Document Control - controlled document library','file-earmark',18),(19,'Risk Assessments','risk_assessments','GDP Risk Assessments - risk controls by site/process','shield-exclamation',19),(20,'Complaints','complaints','GDP Complaints - source, product/batch, investigation','chat-dots',20),(21,'Forms & Templates','forms_templates','GDP reusable controlled forms and templates','ui-checks-grid',21),(22,'Recalls','recalls','GDP Recall workflow - batch trace, customer contact and closure','megaphone',22),(23,'Falsified Medicines','falsified_medicines','GDP suspected falsified/counterfeit medicines control','shield-slash',23),(24,'Defective Stock','defective_stock','GDP defective/damaged stock quarantine and disposal control','box-seam',24),(25,'Audits','audits','GDP internal audits and inspection preparation','clipboard-check',25),(26,'GDP Gap Analysis','gdp_gap_analysis','GDP inspection readiness green/amber/red checklist','clipboard-data',26),(27,'Training Matrix','training_matrix','GDP staff training requirements matrix','diagram-3',27),(28,'SOP Read & Sign','sop_signoffs','GDP SOP read and sign evidence','pen',28),(29,'Training Records','training_records','GDP delivered training evidence records','journal-check',29),(30,'Premises & Equipment','premises_equipment','GDP asset register, calibration and contractors','building-gear',30),(31,'Premises Checks','premises_checks','GDP premises condition checklist','building-check',31),(32,'Cleaning Logs','cleaning_logs','GDP cleaning checklist records','stars',32),(33,'Pest Control','pest_control_logs','GDP pest-control visit reports','bug',33),(34,'Fire & Safety','fire_safety_records','GDP fire and safety records','fire',34),(35,'Accounts & Tax','accounts_finance','Accounts finance dashboard, payment tracker and VAT report','cash-coin',35),(36,'Credit Notes','credit_notes','Accounts credit notes','arrow-counterclockwise',36),(37,'Contact Directory','contact_directory','Global customer supplier contractor contact search','person-lines-fill',37),(38,'Communication Log','communication_logs','Global party communication log','chat-left-text',38),(39,'Advanced Tools','advanced_tools','Stage 4 AI report writer and advanced helpers','magic',39),(40,'Accounting Integrations','accounting_integrations','Xero QuickBooks accounting API stubs','plug',40),(41,'Cold-chain Imports','cold_chain_imports','Cold-chain logger CSV/API import workflow','cloud-arrow-down',41),(42,'System Health','system_health','Release readiness and regression checklist','shield-check',42),(43,'Technical Agreements','technical_agreements','GDP technical agreements and responsibility matrix','file-earmark-check',43),(44,'Returns','returns','GDP returns quarantine credit note and CAPA workflow','arrow-return-left',44),(45,'Qualifications','qualifications','Customer and supplier qualification workflows','patch-check',45),(46,'MHRA Inspections','mhra_inspections','MHRA inspection history and preparation','bank',46),(47,'Account Reopening','account_reopenings','Customer account reopening workflow','unlock',47),(48,'Company & Sites','company_sites','Company profile, site profiles, WDA licence and continuity','buildings',48),(49,'External Certificates','external_certificates','External staff certificate register','award',49),(50,'Temperature Mapping','temperature_mappings','Fridge and cold-chain temperature mapping records','thermometer-snow',50),(51,'Temperature Reviews','temperature_reviews','Cold-chain temperature review and sign-off workflow','thermometer-half',51),(52,'Stock Transfers','stock_transfers','GDP stock transfer between sites/workflows','arrow-left-right',52),(53,'Expired / Dead Stock','non_saleable_stock','Expired damaged and dead stock workflow','slash-circle',53),(54,'Transport / 3PL','transport_providers','GDP transport and 3PL approval records','truck-front',54),(55,'Customer Invoices','customer_invoices','Customer proforma and final invoices','receipt-cutoff',55),(56,'Supplier Invoices','supplier_invoices','Supplier purchase invoices and VAT reclaim','receipt',56),(57,'Contractor Invoices','contractor_invoices','Contractor/service provider invoices and expenses','receipt',57),(58,'Tax Categories','tax_categories','Shared tax categories for accounts exports','tags',58),(59,'Asset Purchases','asset_purchases','Asset purchase register for accounts depreciation','pc-display',59),(60,'IT / Portal Admin','it_portal_admin','Hosting backup developer access and system change log','hdd-network',60),(61,'Inspection Packs','inspection_packs','Inspection evidence report packs','file-earmark-zip',61),(62,'Email Reminders','email_reminders','Automated reminder queue and dry-run log','envelope-bell',62),(63,'Dashboard Analytics','dashboard_analytics','Management analytics and snapshots','graph-up-arrow',63),(64,'AI Assistant','ai_assistant','Role-based local GDP assistant','robot',64),(65,'Data Imports','data_imports','CSV migration dry-run validation jobs','upload',65),(66,'Secure Credentials','secure_credentials','Integration credential metadata and access log','key',66),(67,'QR Trace','qr_trace','QR scan landing pages and scan logs','qr-code-scan',67),(68,'Email Templates','email_templates','Email templates and SMTP metadata','envelope-paper',68),(69,'Scheduled Jobs','scheduled_jobs','Cron and scheduled task definitions','calendar2-week',69),(70,'Export History','export_history','Audit history of generated exports','download',70),(71,'Recall Finder','recall_finder','Automated batch recall finder','search-heart',71),(72,'Account Statements','account_statements','Customer and supplier account statements','file-text',72),(73,'Evidence Attachments','evidence_attachments','Central evidence and correspondence attachments','paperclip',73),(74,'Electronic Signatures','electronic_signatures','Staff e-signatures and approval audit','pen',74),(75,'Products','products','Product master','capsule',20),(76,'Supplier Categories','supplier_categories','Supplier category management','tags',11),(77,'Notifications','notifications','Notifications and reminder settings','bell',124),(78,'Reports','reports','Reports dashboard and exports','bar-chart-line',125),(79,'Purchase Orders','purchase_orders','Legacy purchase orders','cart-check',39),(80,'Deliveries','deliveries','Legacy deliveries','truck',40),(81,'Contracts','contracts','Legacy contracts','file-earmark-text',41),(82,'Temperature Logs','temperature_logs','Manual temperature logs','thermometer-half',42),(90,'Global Search','search','Global permission-filtered search','search',2),(91,'Temperature Excursions','temperature_excursions','GDP temperature excursion investigation, quarantine and RP disposition','thermometer-sun',50),(92,'Workflow Tasks','workflow_tasks','GDP workflow tasks — create, assign, complete, void','list-task',54),(93,'Validation Packs','validation_packs','URS / IQ / OQ / PQ-UAT validation evidence packs','shield-check',67),(94,'Production Releases','production_releases','RP-controlled production release gate','rocket-takeoff',68);
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `non_saleable_stock`
--

DROP TABLE IF EXISTS `non_saleable_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `non_saleable_stock` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `record_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_type` enum('expired','damaged','dead_stock') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `days_in_stock` int unsigned NOT NULL DEFAULT '0',
  `last_sold_date` date DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `suggested_action` enum('quarantine','dispose','return_to_supplier','discount_review','transfer_review','no_action') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quarantine',
  `action_taken` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `disposal_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deviation_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('open','quarantined','disposed','returned','reviewed','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_number` (`record_number`),
  KEY `idx_nss_batch` (`batch_id`),
  KEY `idx_nss_type` (`record_type`),
  KEY `idx_nss_status` (`status`),
  KEY `idx_nss_site_id` (`site_id`),
  CONSTRAINT `fk_nss_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `non_saleable_stock`
--

LOCK TABLES `non_saleable_stock` WRITE;
/*!40000 ALTER TABLE `non_saleable_stock` DISABLE KEYS */;
INSERT INTO `non_saleable_stock` VALUES (1,'NS-2026-0001','dead_stock',9,8,'BATCH-2026-008','2027-08-01',1,20.00,30,'2026-06-10','Seed dead-stock review for slow-moving Vitamin D stock.','transfer_review','Review transfer to Grovehill or promotional reorder adjustment.',NULL,NULL,NULL,'reviewed',NULL,NULL,1,'2026-07-10 23:58:00','2026-07-18 10:16:08');
/*!40000 ALTER TABLE `non_saleable_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_settings`
--

DROP TABLE IF EXISTS `notification_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `licence_expiry_days` int NOT NULL DEFAULT '30',
  `contract_expiry_days` int NOT NULL DEFAULT '60',
  `audit_due_days` int NOT NULL DEFAULT '14',
  `low_stock_alerts_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `email_notifications_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_settings`
--

LOCK TABLES `notification_settings` WRITE;
/*!40000 ALTER TABLE `notification_settings` DISABLE KEYS */;
INSERT INTO `notification_settings` VALUES (1,30,60,14,1,0,'2026-06-22 04:29:37');
/*!40000 ALTER TABLE `notification_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `alert_type` enum('licence_expiry','capa_overdue','stock_low','stock_out','po_overdue','delivery_overdue','contract_expiry','audit_due','payment_overdue') COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `priority` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `is_dismissed` tinyint(1) NOT NULL DEFAULT '0',
  `reference_id` int unsigned DEFAULT NULL COMMENT 'ID of linked record',
  `reference_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Type: supplier, product, contract, etc.',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL,
  `dismissed_at` datetime DEFAULT NULL,
  `dismiss_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_notif_type` (`alert_type`),
  KEY `idx_notif_priority` (`priority`),
  KEY `idx_notif_read` (`is_read`),
  KEY `idx_notif_dismissed` (`is_dismissed`),
  KEY `idx_notif_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-06-23 01:38:24',NULL,NULL,NULL),(2,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-06-26 19:23:47',NULL,NULL,NULL),(3,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-06-27 17:06:24',NULL,NULL,NULL),(4,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-07-01 15:00:10',NULL,NULL,NULL),(5,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-07-02 01:46:30',NULL,NULL,NULL),(6,'stock_out','Out of Stock: amlodipine','Product \'amlodipine\' is completely out of stock. Reorder immediately.','product_view.php?id=2','high',0,0,2,'product','2026-07-03 19:17:43',NULL,NULL,NULL),(7,'stock_out','Out of Stock: FREESTYLE LIBRE PLUS','Product \'FREESTYLE LIBRE PLUS\' is completely out of stock. Reorder immediately.','/product/13','high',0,0,13,'product','2026-07-16 15:30:43',NULL,NULL,NULL),(8,'stock_out','Out of Stock: DEPO PROVERA','Product \'DEPO PROVERA\' is completely out of stock. Reorder immediately.','/product/14','high',0,0,14,'product','2026-07-16 15:30:43',NULL,NULL,NULL),(9,'payment_overdue','Payment overdue: INV-0004','Sigma Pharmaceuticals · due 15/06/2025 · £1,140.00','/supplier-invoice/6','high',0,0,6,'supplier_invoice','2026-07-16 15:30:43',NULL,NULL,NULL),(10,'payment_overdue','Payment overdue: INV-0002','AAH Pharmaceuticals · due 05/07/2025 · £2,160.00','/supplier-invoice/4','high',0,0,4,'supplier_invoice','2026-07-16 15:30:43',NULL,NULL,NULL),(11,'payment_overdue','Payment overdue: INV-0003','Phoenix Medical Supplies · due 10/07/2025 · £3,840.00','/supplier-invoice/5','high',0,0,5,'supplier_invoice','2026-07-16 15:30:43',NULL,NULL,NULL),(12,'payment_overdue','Payment overdue: INV-0006','HealthFirst Distribution · due 18/07/2025 · £936.00','/supplier-invoice/8','high',0,0,8,'supplier_invoice','2026-07-16 15:30:43',NULL,NULL,NULL),(13,'stock_out','Out of Stock: FREESTYLE LIBRE PLUS','Product \'FREESTYLE LIBRE PLUS\' is completely out of stock. Reorder immediately.','/product/13','high',0,0,13,'product','2026-07-17 13:57:48',NULL,NULL,NULL),(14,'stock_out','Out of Stock: DEPO PROVERA','Product \'DEPO PROVERA\' is completely out of stock. Reorder immediately.','/product/14','high',0,0,14,'product','2026-07-17 13:57:48',NULL,NULL,NULL),(15,'payment_overdue','Payment overdue: INV-0004','Sigma Pharmaceuticals · due 15/06/2025 · £1,140.00','/supplier-invoice/6','high',0,0,6,'supplier_invoice','2026-07-17 13:57:48',NULL,NULL,NULL),(16,'payment_overdue','Payment overdue: INV-0002','AAH Pharmaceuticals · due 05/07/2025 · £2,160.00','/supplier-invoice/4','high',0,0,4,'supplier_invoice','2026-07-17 13:57:48',NULL,NULL,NULL),(17,'payment_overdue','Payment overdue: INV-0003','Phoenix Medical Supplies · due 10/07/2025 · £3,840.00','/supplier-invoice/5','high',0,0,5,'supplier_invoice','2026-07-17 13:57:48',NULL,NULL,NULL),(18,'payment_overdue','Payment overdue: INV-0006','HealthFirst Distribution · due 18/07/2025 · £936.00','/supplier-invoice/8','high',0,0,8,'supplier_invoice','2026-07-17 13:57:48',NULL,NULL,NULL),(19,'stock_out','Out of Stock: FREESTYLE LIBRE PLUS','Product \'FREESTYLE LIBRE PLUS\' is completely out of stock. Reorder immediately.','/product/13','high',0,0,13,'product','2026-07-18 04:32:41',NULL,NULL,NULL),(20,'stock_out','Out of Stock: DEPO PROVERA','Product \'DEPO PROVERA\' is completely out of stock. Reorder immediately.','/product/14','high',0,0,14,'product','2026-07-18 04:32:41',NULL,NULL,NULL),(21,'payment_overdue','Payment overdue: INV-0004','Sigma Pharmaceuticals · due 15/06/2025 · £1,140.00','/supplier-invoice/6','high',0,0,6,'supplier_invoice','2026-07-18 04:32:41',NULL,NULL,NULL),(22,'payment_overdue','Payment overdue: INV-0002','AAH Pharmaceuticals · due 05/07/2025 · £2,160.00','/supplier-invoice/4','high',0,0,4,'supplier_invoice','2026-07-18 04:32:41',NULL,NULL,NULL),(23,'payment_overdue','Payment overdue: INV-0003','Phoenix Medical Supplies · due 10/07/2025 · £3,840.00','/supplier-invoice/5','high',0,0,5,'supplier_invoice','2026-07-18 04:32:41',NULL,NULL,NULL),(24,'payment_overdue','Payment overdue: INV-0006','HealthFirst Distribution · due 18/07/2025 · £936.00','/supplier-invoice/8','high',0,0,8,'supplier_invoice','2026-07-18 04:32:41',NULL,NULL,NULL),(25,'stock_out','Out of Stock: Paracetamol 500mg Tablets x 100','Product \'Paracetamol 500mg Tablets x 100\' has no available batch quantity. Reorder / receive stock.','/product/1','high',0,0,1,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(26,'stock_out','Out of Stock: Ibuprofen 400mg Tablets x 84','Product \'Ibuprofen 400mg Tablets x 84\' has no available batch quantity. Reorder / receive stock.','/product/2','high',0,0,2,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(27,'stock_out','Out of Stock: Omeprazole 20mg Capsules x 28','Product \'Omeprazole 20mg Capsules x 28\' has no available batch quantity. Reorder / receive stock.','/product/4','high',0,0,4,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(28,'stock_out','Out of Stock: Amlodipine 10mg Tablets x 28','Product \'Amlodipine 10mg Tablets x 28\' has no available batch quantity. Reorder / receive stock.','/product/7','high',0,0,7,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(29,'stock_out','Out of Stock: Metformin 500mg Tablets x 84','Product \'Metformin 500mg Tablets x 84\' has no available batch quantity. Reorder / receive stock.','/product/8','high',0,0,8,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(30,'stock_out','Out of Stock: Vitamin D3 1000 IU Tablets x 100','Product \'Vitamin D3 1000 IU Tablets x 100\' has no available batch quantity. Reorder / receive stock.','/product/9','high',0,0,9,'product','2026-07-18 09:51:52',NULL,NULL,NULL),(31,'stock_out','Out of Stock: Salbutamol 100mcg Inhaler x 1','Product \'Salbutamol 100mcg Inhaler x 1\' has no available batch quantity. Reorder / receive stock.','/product/10','high',0,0,10,'product','2026-07-18 09:51:52',NULL,NULL,NULL);
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `outbound_communications`
--

DROP TABLE IF EXISTS `outbound_communications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `outbound_communications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `communication_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_type` enum('customer','supplier','transport') COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_id` int unsigned DEFAULT NULL,
  `sales_order_id` int unsigned DEFAULT NULL,
  `customer_invoice_id` int unsigned DEFAULT NULL,
  `supplier_invoice_id` int unsigned DEFAULT NULL,
  `dispatch_id` int unsigned DEFAULT NULL,
  `credit_note_id` int unsigned DEFAULT NULL,
  `recipient_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','queued','sent','failed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `failure_message` text COLLATE utf8mb4_unicode_ci,
  `sent_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_outbound_communication_number` (`communication_number`),
  KEY `idx_outbound_sales_order` (`sales_order_id`),
  KEY `idx_outbound_dispatch` (`dispatch_id`),
  KEY `idx_outbound_customer_invoice` (`customer_invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `outbound_communications`
--

LOCK TABLES `outbound_communications` WRITE;
/*!40000 ALTER TABLE `outbound_communications` DISABLE KEYS */;
/*!40000 ALTER TABLE `outbound_communications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `party_categories`
--

DROP TABLE IF EXISTS `party_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `party_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `color` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '#0d6efd',
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tag',
  `requires_licence` tinyint(1) NOT NULL DEFAULT '0',
  `licence_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `applies_to` enum('customer','supplier','both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `party_categories`
--

LOCK TABLES `party_categories` WRITE;
/*!40000 ALTER TABLE `party_categories` DISABLE KEYS */;
INSERT INTO `party_categories` VALUES (1,'Wholesaler','wholesaler','Wholesale distribution','#0d6efd','tag',1,'WDA(H)',10,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(2,'Pharmacy','pharmacy','Community / retail pharmacy','#0d6efd','tag',1,'GPhC / Pharmacy',20,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(3,'Hospital / NHS','hospital','Hospital or NHS trust','#0d6efd','tag',1,'Hospital / NHS',30,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(4,'Manufacturer','manufacturer','MAH / manufacturer','#0d6efd','tag',1,'MIA / Manufacturer',40,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(5,'Specials','specials','Specials / unlicensed','#0d6efd','tag',1,'Specials',50,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(6,'Healthcare Professional','hcp','Named HCP / clinic','#0d6efd','tag',0,NULL,60,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(7,'Transport / 3PL','transport','Logistics / cold-chain carrier','#0d6efd','tag',0,NULL,70,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(8,'Other','other','Other trading party','#0d6efd','tag',0,NULL,99,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(16,'Licensed Wholesaler','licensed_wholesaler','Holds a valid Wholesale Dealer Authorisation (WDA(H))','#0d6efd','tag',1,'WDA(H)',1,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(17,'Licensed Manufacturer','licensed_manufacturer','Holds a Manufacturers Authorisation (MA) and GMP certificate','#198754','tag',1,'GMP/MA',2,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(18,'Pharmacy (Retail)','pharmacy_retail','Registered retail pharmacy (GPhC registered)','#6f42c1','tag',1,'GPhC',3,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(19,'Specials Manufacturer','specials_manufacturer','Holds a Specials (MS) licence for unlicensed medicines','#fd7e14','tag',1,'MS Licence',4,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(20,'Importer','importer','Licensed importer of medicines into the UK','#20c997','tag',1,'Import Licence',5,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(21,'Broker','broker','Registered medicines broker (MHRA registered)','#6c757d','tag',1,'MHRA Broker',6,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(22,'NHS Framework','nhs_framework','Approved NHS Supply Chain / framework supplier','#0dcaf0','tag',0,NULL,7,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(23,'Controlled Drugs','controlled_drugs','Licensed to supply Schedule 2/3 controlled drugs','#dc3545','tag',1,'CD Licence',8,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(24,'Medical Devices','medical_devices','Registered medical device manufacturer/distributor','#ffc107','tag',1,'UKCA/CE',9,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(25,'Cold Chain','cold_chain','Provides temperature-controlled cold chain storage/delivery','#0dcaf0','tag',0,NULL,10,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(26,'Distributor','distributor','General pharmaceutical distributor','#495057','tag',0,NULL,11,'active',NULL,NULL,'both','2026-07-16 08:37:41'),(27,'Hospital Supplier','hospital_supplier','Specialist supplier to NHS/private hospitals','#6610f2','tag',0,NULL,12,'active',NULL,NULL,'both','2026-07-16 08:37:41');
/*!40000 ALTER TABLE `party_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `party_contacts`
--

DROP TABLE IF EXISTS `party_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `party_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `party_type` enum('customer','supplier','contractor') NOT NULL,
  `party_id` int unsigned NOT NULL,
  `department` enum('main','orders','accounts','quality_recall','delivery','emergency','rp','qp','other') NOT NULL DEFAULT 'main',
  `contact_name` varchar(150) DEFAULT NULL,
  `job_title` varchar(120) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(50) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text,
  `notes` text,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_party_contacts_party` (`party_type`,`party_id`,`status`),
  KEY `idx_party_contacts_dept` (`party_type`,`party_id`,`department`,`status`),
  KEY `idx_party_contacts_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `party_contacts`
--

LOCK TABLES `party_contacts` WRITE;
/*!40000 ALTER TABLE `party_contacts` DISABLE KEYS */;
INSERT INTO `party_contacts` VALUES (1,'customer',1,'main','Alice Turner - Procurement Manager',NULL,NULL,'0115 950 6111',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(2,'customer',2,'main','Mark Ellison - Hub Manager',NULL,NULL,'0113 244 7788',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(3,'customer',3,'main','Sarah Weldrick - Superintendent',NULL,NULL,'01302 342 999',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(4,'customer',4,'main','James Lewis - Operations Director',NULL,NULL,'023 8033 4455',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(5,'customer',5,'main','Bal Jhooti - Director',NULL,NULL,'0121 456 7890',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(6,'customer',7,'main','MANOJ',NULL,NULL,'42342323234',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(8,'customer',1,'orders',NULL,NULL,'orders@bootspharmacy.nhs.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(9,'customer',2,'orders',NULL,NULL,'regional.orders@lloydspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(10,'customer',3,'orders',NULL,NULL,'purchasing@weldricks.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(11,'customer',4,'orders',NULL,NULL,'orders@daylewis.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(12,'customer',5,'orders',NULL,NULL,'orders@jhootspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(13,'customer',7,'orders',NULL,NULL,'MAK@123.COM',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(15,'customer',1,'accounts',NULL,NULL,'accounts@bootspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(16,'customer',2,'accounts',NULL,NULL,'regional.accounts@lloydspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(17,'customer',3,'accounts',NULL,NULL,'accounts@weldricks.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(18,'customer',4,'accounts',NULL,NULL,'accounts@daylewis.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(19,'customer',5,'accounts',NULL,NULL,'accounts@jhootspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(22,'customer',1,'quality_recall',NULL,NULL,'quality.recall@boots.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(23,'customer',2,'quality_recall',NULL,NULL,'regional.recall@lloydspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(24,'customer',3,'quality_recall',NULL,NULL,'quality@weldricks.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(25,'customer',4,'quality_recall',NULL,NULL,'recall@daylewis.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(26,'customer',5,'quality_recall',NULL,NULL,'quality@jhootspharmacy.co.uk',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(29,'customer',1,'delivery','Warehouse Gate 2, ask for Dave - 24hr access',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(30,'customer',2,'delivery','Loading bay B, ring bell twice, Mon-Fri 08:00-18:00',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(31,'customer',3,'delivery','Main warehouse reception, ask for pharmacy team',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(32,'customer',4,'delivery','Rear delivery entrance, code 4521, contact James on arrival',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(33,'customer',5,'delivery','Front entrance only, no rear access',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(36,'customer',1,'emergency','Alice Turner',NULL,NULL,'0115 950 6111',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(37,'customer',2,'emergency','Mark Ellison',NULL,NULL,'0113 244 7788',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(38,'customer',3,'emergency','Sarah Weldrick',NULL,NULL,'01302 342 999',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(39,'customer',4,'emergency','James Lewis',NULL,NULL,'023 8033 4455',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(40,'customer',5,'emergency','Bal Jhooti',NULL,NULL,'0121 456 7890',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(43,'customer',7,'rp','JOE ROW',NULL,NULL,NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(44,'supplier',1,'main','David Clarke',NULL,'david.clarke@alliancehealthcare.co.uk','020 7946 0123',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(45,'supplier',2,'main','Emma Wilson',NULL,'emma.wilson@aah.co.uk','0121 456 7890',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(46,'supplier',3,'main','Robert Hughes',NULL,'r.hughes@phoenix-medical.co.uk','01788 821 821',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(47,'supplier',4,'main','Linda Patel',NULL,'l.patel@sigmap.co.uk','0116 234 5678',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(48,'supplier',5,'main','Tom Bannister',NULL,'tbannister@healthfirst.co.uk','01274 123 456',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(49,'supplier',6,'main','Caroline Frost',NULL,'cfrost@medexpress.co.uk','0113 456 7890',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(51,'supplier',1,'emergency','Emergency contact name',NULL,NULL,'4455223366',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(52,'supplier',1,'rp','David',NULL,'david@nhs.com','4422663355',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(53,'supplier',6,'rp','Caroline',NULL,'caroline@gmail.com',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(55,'contractor',1,'main','Paul Engineer',NULL,'service@cooltech.example','020 7000 1111',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(56,'contractor',2,'main','Sonia Calibrator',NULL,'certs@calibrateuk.example','020 7000 2222',NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(57,'contractor',3,'main','Duty Desk',NULL,NULL,NULL,NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(58,'contractor',4,'main','Duty Desk',NULL,NULL,NULL,NULL,1,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(62,'contractor',1,'accounts',NULL,NULL,'accounts@cooltech.example',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(63,'contractor',2,'accounts',NULL,NULL,'accounts@calibrateuk.example',NULL,NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(65,'contractor',1,'emergency',NULL,NULL,NULL,'07700 900111',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL),(66,'contractor',2,'emergency',NULL,NULL,NULL,'07700 900222',NULL,0,'active',NULL,NULL,NULL,NULL,'2026-07-18 08:55:24',NULL);
/*!40000 ALTER TABLE `party_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `module_slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `can_view` tinyint(1) NOT NULL DEFAULT '1',
  `can_create` tinyint(1) NOT NULL DEFAULT '0',
  `can_edit` tinyint(1) NOT NULL DEFAULT '0',
  `can_delete` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_module` (`user_id`,`module_slug`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_permissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=138 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,4,'accounting_integrations',1,1,1,0,'2026-07-16 13:08:33'),(2,4,'accounts_finance',1,1,1,0,'2026-07-16 13:08:33'),(3,4,'account_reopenings',1,1,1,1,'2026-07-16 14:19:32'),(4,4,'account_statements',1,1,1,0,'2026-07-16 13:08:33'),(5,4,'activity_log',1,1,1,1,'2026-07-16 14:19:32'),(6,4,'advanced_tools',1,1,1,0,'2026-07-16 13:08:33'),(7,4,'ai_assistant',1,1,1,0,'2026-07-16 13:08:33'),(8,4,'asset_purchases',1,1,1,0,'2026-07-16 13:08:33'),(9,4,'audits',1,1,1,1,'2026-07-16 14:19:32'),(10,4,'capas',1,1,1,1,'2026-07-16 14:19:32'),(11,4,'change_controls',1,1,1,1,'2026-07-16 14:19:32'),(12,4,'cleaning_logs',1,1,1,1,'2026-07-16 14:19:32'),(13,4,'cold_chain_imports',1,1,1,0,'2026-07-16 13:08:33'),(14,4,'communication_logs',1,1,1,1,'2026-07-16 14:19:32'),(15,4,'company_sites',1,1,1,1,'2026-07-16 14:19:32'),(16,4,'complaints',1,1,1,1,'2026-07-16 14:19:32'),(17,4,'contact_directory',1,1,1,1,'2026-07-16 14:19:32'),(18,4,'contractor_invoices',1,1,1,0,'2026-07-16 13:08:33'),(19,4,'contracts',1,1,1,0,'2026-07-16 13:08:33'),(20,4,'credit_notes',1,1,1,0,'2026-07-16 13:08:33'),(21,4,'customers',1,1,1,1,'2026-07-16 14:19:32'),(22,4,'customer_invoices',1,1,1,0,'2026-07-16 13:08:33'),(23,4,'dashboard',1,1,1,1,'2026-07-16 14:19:32'),(24,4,'dashboard_analytics',1,1,1,1,'2026-07-16 14:19:32'),(25,4,'data_imports',1,1,1,0,'2026-07-16 13:08:33'),(26,4,'defective_stock',1,1,1,1,'2026-07-16 14:19:32'),(27,4,'deliveries',1,1,1,0,'2026-07-16 13:08:33'),(28,4,'deviations',1,1,1,1,'2026-07-16 14:19:32'),(29,4,'dispatches',1,1,1,1,'2026-07-16 14:19:32'),(30,4,'document_controls',1,1,1,1,'2026-07-16 14:19:32'),(31,4,'electronic_signatures',1,1,1,1,'2026-07-16 14:19:32'),(32,4,'email_reminders',1,1,1,0,'2026-07-16 13:08:33'),(33,4,'email_templates',1,1,1,0,'2026-07-16 13:08:33'),(34,4,'evidence_attachments',1,1,1,1,'2026-07-16 14:19:32'),(35,4,'export_history',1,1,1,1,'2026-07-16 14:19:32'),(36,4,'external_certificates',1,1,1,1,'2026-07-16 14:19:32'),(37,4,'falsified_medicines',1,1,1,1,'2026-07-16 14:19:32'),(38,4,'fire_safety_records',1,1,1,1,'2026-07-16 14:19:32'),(39,4,'forms_templates',1,1,1,1,'2026-07-16 14:19:32'),(40,4,'gdp_gap_analysis',1,1,1,1,'2026-07-16 14:19:32'),(41,4,'goods_receivings',1,1,1,1,'2026-07-16 14:19:32'),(42,4,'inspection_packs',1,1,1,1,'2026-07-16 14:19:32'),(43,4,'invoices',1,1,1,0,'2026-07-16 13:08:33'),(44,4,'it_portal_admin',1,1,1,0,'2026-07-16 13:08:33'),(45,4,'mhra_inspections',1,1,1,1,'2026-07-16 14:19:32'),(46,4,'non_saleable_stock',1,1,1,1,'2026-07-16 14:19:32'),(47,4,'notifications',1,1,1,1,'2026-07-16 14:19:32'),(48,4,'permissions',1,1,1,0,'2026-07-16 13:08:33'),(49,4,'pest_control_logs',1,1,1,1,'2026-07-16 14:19:32'),(50,4,'premises_checks',1,1,1,1,'2026-07-16 14:19:32'),(51,4,'premises_equipment',1,1,1,1,'2026-07-16 14:19:32'),(52,4,'products',1,1,1,1,'2026-07-16 14:19:32'),(53,4,'purchase_orders',1,1,1,0,'2026-07-16 13:08:33'),(54,4,'purchase_requests',1,1,1,1,'2026-07-16 14:19:32'),(55,4,'qr_trace',1,1,1,0,'2026-07-16 13:08:33'),(56,4,'qualifications',1,1,1,1,'2026-07-16 14:19:32'),(57,4,'recalls',1,1,1,1,'2026-07-16 14:19:32'),(58,4,'recall_finder',1,1,1,1,'2026-07-16 14:19:32'),(59,4,'reports',1,1,1,1,'2026-07-16 14:19:32'),(60,4,'returns',1,1,1,1,'2026-07-16 14:19:32'),(61,4,'risk_assessments',1,1,1,1,'2026-07-16 14:19:32'),(62,4,'sales_orders',1,1,1,1,'2026-07-16 14:19:32'),(63,4,'scheduled_jobs',1,1,1,0,'2026-07-16 13:08:33'),(64,4,'search',1,1,1,1,'2026-07-16 14:19:32'),(65,4,'secure_credentials',1,1,1,0,'2026-07-16 13:08:33'),(66,4,'site_settings',1,1,1,0,'2026-07-16 13:08:33'),(67,4,'sops',1,1,1,1,'2026-07-16 14:19:32'),(68,4,'sop_signoffs',1,1,1,1,'2026-07-16 14:19:32'),(69,4,'stock_batches',1,1,1,1,'2026-07-16 14:19:32'),(70,4,'stock_transfers',1,1,1,1,'2026-07-16 14:19:32'),(71,4,'suppliers',1,1,1,1,'2026-07-16 14:19:32'),(72,4,'supplier_categories',1,1,1,0,'2026-07-16 13:08:33'),(73,4,'supplier_invoices',1,1,1,0,'2026-07-16 13:08:33'),(74,4,'system_health',1,1,1,0,'2026-07-16 13:08:33'),(75,4,'tax_categories',1,1,1,0,'2026-07-16 13:08:33'),(76,4,'technical_agreements',1,1,1,1,'2026-07-16 14:19:32'),(77,4,'temperature_logs',1,1,1,0,'2026-07-16 13:08:33'),(78,4,'temperature_mappings',1,1,1,1,'2026-07-16 14:19:32'),(79,4,'temperature_reviews',1,1,1,1,'2026-07-16 14:19:32'),(80,4,'training_matrix',1,1,1,1,'2026-07-16 14:19:32'),(81,4,'training_records',1,1,1,1,'2026-07-16 14:19:32'),(82,4,'transport_providers',1,1,1,1,'2026-07-16 14:19:32'),(83,4,'users',1,1,1,0,'2026-07-16 13:08:33'),(84,2,'dashboard',1,1,1,0,'2026-07-16 14:19:32'),(85,2,'search',1,1,1,0,'2026-07-16 14:19:32'),(86,2,'suppliers',1,1,1,0,'2026-07-16 14:19:32'),(87,2,'customers',1,1,1,0,'2026-07-16 14:19:32'),(88,2,'products',1,1,1,0,'2026-07-16 14:19:32'),(89,2,'stock_batches',1,1,1,0,'2026-07-16 14:19:32'),(90,2,'purchase_requests',1,1,1,0,'2026-07-16 14:19:32'),(91,2,'goods_receivings',1,1,1,0,'2026-07-16 14:19:32'),(92,2,'sales_orders',1,1,1,0,'2026-07-16 14:19:32'),(93,2,'dispatches',1,1,1,0,'2026-07-16 14:19:32'),(94,2,'transport_providers',1,1,1,0,'2026-07-16 14:19:32'),(95,2,'returns',1,1,1,0,'2026-07-16 14:19:32'),(96,2,'deviations',1,1,1,0,'2026-07-16 14:19:32'),(97,2,'capas',1,1,1,0,'2026-07-16 14:19:32'),(98,2,'complaints',1,1,1,0,'2026-07-16 14:19:32'),(99,2,'recalls',1,1,1,0,'2026-07-16 14:19:32'),(100,2,'customer_invoices',1,1,1,0,'2026-07-16 14:19:32'),(101,2,'supplier_invoices',1,1,1,0,'2026-07-16 14:19:32'),(102,2,'reports',1,1,1,0,'2026-07-16 14:19:32'),(103,2,'notifications',1,1,1,0,'2026-07-16 14:19:32'),(104,2,'temperature_mappings',1,1,1,0,'2026-07-16 14:19:32'),(105,2,'temperature_reviews',1,1,1,0,'2026-07-16 14:19:32'),(106,2,'premises_equipment',1,1,1,0,'2026-07-16 14:19:32'),(107,2,'qualifications',1,1,1,0,'2026-07-16 14:19:32'),(108,2,'technical_agreements',1,1,1,0,'2026-07-16 14:19:32'),(109,2,'training_records',1,1,1,0,'2026-07-16 14:19:32'),(110,3,'dashboard',1,1,1,0,'2026-07-16 14:19:32'),(111,3,'search',1,1,1,0,'2026-07-16 14:19:32'),(112,3,'products',1,1,1,0,'2026-07-16 14:19:32'),(113,3,'stock_batches',1,1,1,0,'2026-07-16 14:19:32'),(114,3,'purchase_requests',1,1,1,0,'2026-07-16 14:19:32'),(115,3,'goods_receivings',1,1,1,0,'2026-07-16 14:19:32'),(116,3,'sales_orders',1,1,1,0,'2026-07-16 14:19:32'),(117,3,'dispatches',1,1,1,0,'2026-07-16 14:19:32'),(118,3,'returns',1,1,1,0,'2026-07-16 14:19:32'),(119,3,'temperature_reviews',1,1,1,0,'2026-07-16 14:19:32'),(120,3,'notifications',1,1,1,0,'2026-07-16 14:19:32'),(121,3,'sop_signoffs',1,1,1,0,'2026-07-16 14:19:32'),(122,3,'training_records',1,1,1,0,'2026-07-16 14:19:32'),(123,2,'temperature_excursions',1,1,1,0,'2026-07-16 14:31:01'),(124,3,'temperature_excursions',1,1,1,0,'2026-07-16 14:31:01'),(125,4,'temperature_excursions',1,1,1,1,'2026-07-16 14:31:01'),(126,2,'workflow_tasks',1,1,1,0,'2026-07-18 13:55:24'),(127,3,'workflow_tasks',1,1,1,0,'2026-07-18 13:55:24'),(128,4,'workflow_tasks',1,1,1,1,'2026-07-18 13:55:24'),(129,4,'validation_packs',1,1,1,1,'2026-07-18 13:55:24'),(130,4,'production_releases',1,1,1,1,'2026-07-18 13:55:24'),(131,2,'storage_profiles',1,1,1,0,'2026-07-18 15:47:32'),(132,4,'storage_profiles',1,1,1,1,'2026-07-18 15:47:32'),(134,2,'party_contacts',1,1,1,0,'2026-07-18 15:55:24'),(135,4,'party_contacts',1,1,1,1,'2026-07-18 15:55:24'),(137,2,'contact_directory',1,1,1,0,'2026-07-18 17:21:50');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pest_control_logs`
--

DROP TABLE IF EXISTS `pest_control_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pest_control_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `log_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `visit_date` date NOT NULL,
  `report_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `actions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `next_visit_date` date DEFAULT NULL,
  `trends` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('pass','issue_found','follow_up_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pass',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `log_number` (`log_number`),
  KEY `idx_pcl_site` (`site_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pest_control_logs`
--

LOCK TABLES `pest_control_logs` WRITE;
/*!40000 ALTER TABLE `pest_control_logs` DISABLE KEYS */;
INSERT INTO `pest_control_logs` VALUES (1,'PST-2026-0001',1,NULL,'2026-07-10','PST-REPORT-0710','No pest activity observed.','Continue routine monitoring.','2026-10-10','No trend.','pass',NULL,NULL,1,'2026-07-10 20:10:00','2026-07-18 04:54:07'),(2,'PST-2026-0002',2,NULL,'2026-07-18','P3C','Clear',NULL,'2026-10-16',NULL,'pass',NULL,NULL,1,'2026-07-18 04:54:07','2026-07-18 04:54:07');
/*!40000 ALTER TABLE `pest_control_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `premises_checks`
--

DROP TABLE IF EXISTS `premises_checks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `premises_checks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `check_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `area` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `check_date` date NOT NULL,
  `checked_by` int unsigned DEFAULT NULL,
  `storage_condition` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cleanliness` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `security` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pest_signs` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fire_exits` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lighting` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `damage` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pass','issue_found','follow_up_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pass',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `follow_up_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `check_number` (`check_number`),
  KEY `idx_pc_site` (`site_id`),
  CONSTRAINT `fk_premises_checks_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `premises_checks`
--

LOCK TABLES `premises_checks` WRITE;
/*!40000 ALTER TABLE `premises_checks` DISABLE KEYS */;
INSERT INTO `premises_checks` VALUES (1,'PC-2026-0001',1,'Main Warehouse','2026-07-10',1,'Pass','Pass','Pass','None','Clear','Pass','None','pass',NULL,NULL,NULL,1,'2026-07-10 20:00:00','2026-07-18 04:54:07'),(2,'PC-2026-0002',2,'Cold store','2026-07-18',1,'Pass','Pass','Pass','None','Clear','Pass','None','pass',NULL,NULL,NULL,1,'2026-07-18 04:54:07','2026-07-18 04:54:07');
/*!40000 ALTER TABLE `premises_checks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_releases`
--

DROP TABLE IF EXISTS `production_releases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_releases` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `release_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AARJAY GDP Compliance Portal',
  `target_environment` enum('staging','production','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'production',
  `version_label` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `validation_pack_id` int unsigned DEFAULT NULL,
  `gap_analysis_id` int unsigned DEFAULT NULL,
  `change_control_id` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `checklist_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `release_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `known_limitations` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','pending_rp','approved','rejected','released','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `requested_by` int unsigned DEFAULT NULL,
  `rp_user_id` int unsigned DEFAULT NULL,
  `rp_decision` enum('pending','approve','reject') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rp_decision_at` datetime DEFAULT NULL,
  `rp_comments` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `released_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_number` (`release_number`),
  KEY `idx_pr_status` (`status`),
  KEY `idx_pr_val` (`validation_pack_id`),
  KEY `idx_pr_gap` (`gap_analysis_id`),
  KEY `fk_production_releases_site` (`site_id`),
  CONSTRAINT `fk_production_releases_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_releases`
--

LOCK TABLES `production_releases` WRITE;
/*!40000 ALTER TABLE `production_releases` DISABLE KEYS */;
INSERT INTO `production_releases` VALUES (1,'REL-2026-0001','GDP Portal — controlled production release request','AARJAY GDP Compliance Portal','staging','local / Phase 4d',1,NULL,NULL,2,'{\"rollback_plan\": false, \"system_health_ok\": false, \"backups_confirmed\": false, \"gap_analysis_final\": false, \"non_claim_acknowledged\": false, \"validation_pack_approved\": false}','Seed release request for staging validation. Do not treat as live MHRA/production authorization.','Feature flags, cold-chain live API, and site-scoped permissions may still be incomplete.','draft',NULL,NULL,1,NULL,'pending',NULL,NULL,NULL,1,'2026-07-18 06:45:43','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `production_releases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `generic_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manufacturer` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` enum('tablet','capsule','liquid','injection','topical','inhaler','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `form` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `strength` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` enum('each','box','pack','bottle') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'each',
  `sku` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barcode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `reorder_level` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reorder_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `max_stock` decimal(12,2) DEFAULT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `controlled_drug_schedule` enum('none','1','2','3','4','5') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `refrigeration_required` tinyint(1) NOT NULL DEFAULT '0',
  `cold_chain_required` tinyint(1) NOT NULL DEFAULT '0',
  `storage_profile_id` int unsigned DEFAULT NULL,
  `min_temp_celsius` decimal(5,2) DEFAULT NULL,
  `max_temp_celsius` decimal(5,2) DEFAULT NULL,
  `status` enum('active','inactive','discontinued','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `last_batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_expiry_date` date DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  KEY `idx_products_supplier` (`supplier_id`),
  KEY `idx_products_category` (`category`),
  KEY `idx_products_status` (`status`),
  KEY `idx_prod_storage_profile` (`storage_profile_id`),
  CONSTRAINT `fk_products_storage_profile` FOREIGN KEY (`storage_profile_id`) REFERENCES `storage_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Paracetamol 500mg Tablets x 100','Paracetamol','Generic','Bristol Laboratories','','tablet','500mg','pack','PARA500-100','5012345000011',1,50.00,100.00,1000.00,8.50,12.50,20.00,'PL 12345/0001','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-001','2027-06-30',1,'2026-06-22 11:16:26','2026-07-18 08:41:40'),(2,'Ibuprofen 400mg Tablets x 84','Ibuprofen','Generic','Sandoz','','tablet','400mg','pack','IBU400-84','5012345000028',1,20.00,50.00,500.00,9.20,14.00,20.00,'PL 12345/0002','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-045','2026-09-01',1,'2026-06-23 01:22:25','2026-07-18 08:41:40'),(3,'Amoxicillin 500mg Capsules x 21','Amoxicillin','Generic','Teva UK','','capsule','500mg','pack','AMOX500-21','5012345000035',2,30.00,60.00,400.00,11.00,16.50,20.00,'PL 12345/0003','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-002','2027-03-15',1,'2026-06-24 09:00:00','2026-07-18 08:41:40'),(4,'Omeprazole 20mg Capsules x 28','Omeprazole','Generic','Actavis','','capsule','20mg','pack','OME20-28','5012345000042',2,25.00,50.00,300.00,12.00,18.00,20.00,'PL 12345/0004','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-003','2027-01-20',1,'2026-06-24 09:05:00','2026-07-18 08:41:40'),(5,'Co-codamol 30/500 Tablets x 100','Co-codamol','Generic','Almus','','tablet','30/500mg','pack','COCO30-100','5012345000059',1,15.00,30.00,200.00,14.50,21.00,20.00,'PL 12345/0005','5',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-004','2026-11-30',1,'2026-06-24 09:10:00','2026-07-18 08:41:40'),(6,'Atorvastatin 20mg Tablets x 28','Atorvastatin','Generic','Accord Healthcare','','tablet','20mg','pack','ATOR20-28','5012345000066',3,40.00,80.00,600.00,6.80,10.50,20.00,'PL 12345/0006','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-005','2027-02-28',1,'2026-06-24 09:15:00','2026-07-18 08:41:40'),(7,'Amlodipine 10mg Tablets x 28','Amlodipine','Generic','Sandoz','','tablet','10mg','pack','AMLO10-28','5012345000073',3,30.00,60.00,500.00,5.90,9.20,20.00,'PL 12345/0007','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-006','2027-04-10',1,'2026-06-24 09:20:00','2026-07-18 08:41:40'),(8,'Metformin 500mg Tablets x 84','Metformin','Generic','Milpharm','','tablet','500mg','pack','MET500-84','5012345000080',4,20.00,50.00,400.00,7.20,11.00,20.00,'PL 12345/0008','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-007','2027-05-15',1,'2026-06-24 09:25:00','2026-07-18 08:41:40'),(9,'Vitamin D3 1000 IU Tablets x 100','Colecalciferol','Generic','Thornton & Ross','','tablet','1000 IU','pack','VITD1000-100','5012345000097',5,50.00,100.00,800.00,4.50,7.50,0.00,'PL 12345/0009','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-008','2027-08-01',1,'2026-06-24 09:30:00','2026-07-18 08:41:40'),(10,'Salbutamol 100mcg Inhaler x 1','Salbutamol','Ventolin','GSK','','inhaler','100mcg','each','SALB100-1','5012345000103',2,15.00,30.00,200.00,18.00,26.00,20.00,'PL 12345/0010','none',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-009','2026-12-31',1,'2026-06-24 09:35:00','2026-07-18 08:41:40'),(11,'Insulin Glargine 100IU/mL Cartridge x 5','Insulin Glargine','Lantus','Sanofi','','cartridge','100IU/mL','pack','INSGLAR-5','5012345000110',4,10.00,20.00,100.00,45.00,62.00,20.00,'PL 12345/0011','none',1,1,4,2.00,8.00,'active',NULL,NULL,'BATCH-2026-010','2026-10-15',1,'2026-06-24 09:40:00','2026-07-18 08:41:40'),(12,'Tramadol 50mg Capsules x 30','Tramadol','Generic','Mylan','','capsule','50mg','pack','TRAM50-30','5012345000127',1,10.00,20.00,100.00,12.50,19.00,20.00,'PL 12345/0012','3',0,0,1,NULL,NULL,'active',NULL,NULL,'BATCH-2026-011','2027-01-31',1,'2026-06-24 09:45:00','2026-07-17 17:37:48'),(13,'FREESTYLE LIBRE PLUS',NULL,'ABOTTE',NULL,'other',NULL,'2','pack',NULL,NULL,NULL,0.00,0.00,NULL,0.00,0.00,20.00,NULL,'none',0,0,1,NULL,NULL,'active',NULL,NULL,NULL,NULL,1,'2026-07-16 14:12:02','2026-07-17 17:37:48'),(14,'DEPO PROVERA',NULL,NULL,NULL,'injection',NULL,'150MG/ML','pack',NULL,NULL,NULL,0.00,0.00,NULL,0.00,0.00,5.00,NULL,'none',0,0,1,NULL,NULL,'active',NULL,NULL,NULL,NULL,1,'2026-07-16 14:30:48','2026-07-17 17:37:48');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_order_items`
--

DROP TABLE IF EXISTS `purchase_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_order_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `purchase_order_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity_ordered` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_received` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_poi_po` (`purchase_order_id`),
  KEY `idx_poi_product` (`product_id`),
  KEY `idx_poi_status` (`status`),
  CONSTRAINT `fk_poi_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_order_items`
--

LOCK TABLES `purchase_order_items` WRITE;
/*!40000 ALTER TABLE `purchase_order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_orders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `po_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned NOT NULL,
  `po_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `actual_delivery_date` date DEFAULT NULL,
  `status` enum('draft','submitted','acknowledged','partially_received','received','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordered_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approved_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_number` (`po_number`),
  KEY `idx_po_supplier` (`supplier_id`),
  KEY `idx_po_status` (`status`),
  KEY `idx_po_date` (`po_date`),
  KEY `fk_po_ordered_by` (`ordered_by`),
  KEY `fk_po_approved_by` (`approved_by`),
  KEY `idx_po_site_id` (`site_id`),
  CONSTRAINT `fk_po_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_po_ordered_by` FOREIGN KEY (`ordered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_purchase_orders_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_request_items`
--

DROP TABLE IF EXISTS `purchase_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_request_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `purchase_request_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Snapshot copy of product name',
  `quantity_ordered` decimal(12,2) NOT NULL DEFAULT '1.00',
  `quantity_received` decimal(12,2) NOT NULL DEFAULT '0.00',
  `list_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Expected price',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `net_unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_pr_items_request` (`purchase_request_id`),
  KEY `idx_pr_items_product` (`product_id`),
  KEY `idx_pri_status` (`status`),
  CONSTRAINT `fk_pr_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pr_items_request` FOREIGN KEY (`purchase_request_id`) REFERENCES `purchase_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_request_items`
--

LOCK TABLES `purchase_request_items` WRITE;
/*!40000 ALTER TABLE `purchase_request_items` DISABLE KEYS */;
INSERT INTO `purchase_request_items` VALUES (1,1,1,'Paracetamol 500mg Tablets x 100',50.00,0.00,0.00,18.50,0.00,0.0000,0.0000,20.00,925.00,NULL,'active',NULL),(2,2,2,'Ibuprofen 400mg Tablets x 84',30.00,15.00,0.00,15.00,0.00,0.0000,0.0000,20.00,450.00,NULL,'active',NULL),(3,3,6,'Atorvastatin 20mg Tablets x 28',100.00,0.00,0.00,6.80,0.00,0.0000,0.0000,20.00,680.00,NULL,'active',NULL),(4,4,11,'Insulin Glargine 100IU/mL Cartridge x 5',1.00,1.00,0.00,45.00,0.00,0.0000,0.0000,20.00,45.00,NULL,'active',NULL),(5,5,9,'Vitamin D3 1000 IU Tablets x 100',50.00,0.00,0.00,4.50,0.00,0.0000,0.0000,0.00,225.00,NULL,'active',NULL),(7,7,13,'FREESTYLE LIBRE PLUS',1500.00,0.00,0.00,37.50,0.00,0.0000,37.5000,20.00,56250.00,'','active',NULL);
/*!40000 ALTER TABLE `purchase_request_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_requests`
--

DROP TABLE IF EXISTS `purchase_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'PR-YYYY-0001 auto-generated',
  `supplier_id` int unsigned NOT NULL COMMENT 'FK suppliers.id',
  `sales_order_id` int unsigned DEFAULT NULL,
  `order_method` enum('phone','email','text','web_portal','sales_rep','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'email' COMMENT 'How order was actually placed',
  `order_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` enum('draft','ordered','part_received','fully_received','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'net_30',
  `payment_terms_days` smallint unsigned NOT NULL DEFAULT '30',
  `payment_terms_label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '30 days',
  `payment_due_date` date DEFAULT NULL,
  `ordered_by` int unsigned DEFAULT NULL COMMENT 'FK users.id',
  `supplier_confirmation_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Upload: supplier confirmation',
  `supplier_invoice_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Upload: supplier invoice',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_number` (`request_number`),
  KEY `idx_pr_supplier` (`supplier_id`),
  KEY `idx_pr_status` (`status`),
  KEY `idx_pr_method` (`order_method`),
  KEY `idx_pr_date` (`order_date`),
  KEY `idx_pr_ordered_by` (`ordered_by`),
  KEY `idx_pr_created_by` (`created_by`),
  KEY `idx_pr_sales_order` (`sales_order_id`),
  KEY `idx_purchase_payment_due` (`payment_due_date`,`status`),
  KEY `idx_pr_site_id` (`site_id`),
  CONSTRAINT `fk_pr_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pr_ordered_by` FOREIGN KEY (`ordered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pr_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_purchase_requests_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_requests`
--

LOCK TABLES `purchase_requests` WRITE;
/*!40000 ALTER TABLE `purchase_requests` DISABLE KEYS */;
INSERT INTO `purchase_requests` VALUES (1,'PR-2026-0001',1,NULL,'email','2026-06-10','2026-06-17','ordered',NULL,NULL,'net_30',30,'30 days',NULL,1,NULL,NULL,925.00,185.00,1110.00,'Routine stock request via email to Alliance Healthcare - Paracetamol 50 packs, awaiting delivery confirmation. Supplier resp: David Clarke.',1,2,'2026-06-10 09:00:00','2026-07-18 12:32:23'),(2,'PR-2026-0002',2,NULL,'phone','2026-06-12','2026-06-19','part_received',NULL,NULL,'net_30',30,'30 days',NULL,1,NULL,NULL,450.00,90.00,540.00,'Phone order to AAH Pharma - Ibuprofen 30 packs, 50% received (15 packs), 15 pending. Confirmation via phone log ref PH-2026-045.',1,2,'2026-06-12 10:00:00','2026-07-18 12:32:23'),(3,'PR-2026-0003',3,NULL,'web_portal','2026-07-01','2026-07-08','ordered',NULL,NULL,'net_30',30,'30 days',NULL,2,NULL,NULL,680.00,136.00,816.00,'Web portal order via Phoenix Medical Supplies portal - Atorvastatin 100 packs, order ref WEB-78912, portal screenshot saved as confirmation.',2,1,'2026-07-01 11:00:00','2026-07-18 12:32:23'),(4,'PR-2026-0004',4,NULL,'email','2026-07-03','2026-07-10','fully_received',NULL,NULL,'net_30',30,'30 days',NULL,1,NULL,NULL,45.00,9.00,54.00,'Cold chain - Insulin Glargine 1 pack via email to Sigma Pharma - fully received 2026-07-09, batch BATCH-2026-010, Fridge 1, logger SN999.',1,2,'2026-07-03 09:30:00','2026-07-18 12:32:23'),(5,'PR-2026-0005',5,NULL,'sales_rep','2026-07-05','2026-07-12','draft',NULL,NULL,'net_30',30,'30 days',NULL,1,NULL,NULL,225.00,45.00,270.00,'Sales rep visit from HealthFirst - Vitamin D3 50 packs quoted, draft awaiting RP approval before ordering. Rep: Lisa Morgan.',1,2,'2026-07-05 14:00:00','2026-07-18 12:32:23'),(7,'PR-2026-0006',1,NULL,'email','2026-07-16','2026-07-23','draft',NULL,NULL,'net_30',30,'30 days','2026-08-15',1,NULL,NULL,56250.00,11250.00,67500.00,NULL,1,2,'2026-07-16 14:18:13','2026-07-18 12:32:23');
/*!40000 ALTER TABLE `purchase_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qr_scan_logs`
--

DROP TABLE IF EXISTS `qr_scan_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qr_scan_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `target_type` enum('batch','asset','recall') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qr_target` (`target_type`,`target_id`),
  KEY `idx_qr_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qr_scan_logs`
--

LOCK TABLES `qr_scan_logs` WRITE;
/*!40000 ALTER TABLE `qr_scan_logs` DISABLE KEYS */;
INSERT INTO `qr_scan_logs` VALUES (1,'batch',1,1,'127.0.0.1','Seed QR scan log','active',NULL,NULL,'2026-07-10 23:59:59'),(2,'batch',1,1,NULL,'','void','2026-07-18 11:06:38','test void for migration 160','2026-07-18 11:06:38'),(3,'asset',1,1,NULL,'','active',NULL,NULL,'2026-07-18 11:06:38');
/*!40000 ALTER TABLE `qr_scan_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qualification_checklist_items`
--

DROP TABLE IF EXISTS `qualification_checklist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qualification_checklist_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `qualification_id` int unsigned NOT NULL,
  `item_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('not_started','received','verified','overdue','na') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `row_status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `status_changed_at` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `verified_by` int unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qual_item` (`qualification_id`,`item_code`),
  KEY `idx_qci_status` (`status`),
  KEY `idx_qci_row_status` (`row_status`),
  CONSTRAINT `fk_qci_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qualification_checklist_items`
--

LOCK TABLES `qualification_checklist_items` WRITE;
/*!40000 ALTER TABLE `qualification_checklist_items` DISABLE KEYS */;
INSERT INTO `qualification_checklist_items` VALUES (1,2,'account_opening','Account opening form','Completed account opening / customer-supplier application with contacts and activities.',1,10,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(2,2,'company_identity','Company identity checks','Companies House / VAT / trading name verification.',1,20,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(3,2,'licences','Licences & authorisations','WDA / pharmacy / manufacturer / specials licences as applicable; copies held.',1,30,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(4,2,'due_diligence','Due diligence questionnaire','Questionnaire, references, MHRA/GDP status checks.',1,40,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(5,2,'risk_assessment','Risk assessment','Documented risk rating and rationale.',1,50,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(6,2,'technical_agreement','Technical / quality agreement','Signed GDP responsibilities agreement (both parties).',1,60,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(7,2,'competency_contacts','Key contacts & competency','Named quality/RP/recall contacts and competency notes.',1,70,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(8,2,'communication','Direct email / communication trail','Quality, recall and accounts email evidence.',1,80,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(9,2,'signature_pack','Signed agreements pack','Wet-ink or e-signed agreements uploaded.',1,90,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39'),(10,2,'rp_approval','RP approval to trade','Responsible Person approval after dossier completeness check.',1,100,'not_started','active',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 08:59:39','2026-07-16 08:59:39');
/*!40000 ALTER TABLE `qualification_checklist_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qualification_documents`
--

DROP TABLE IF EXISTS `qualification_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qualification_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `qualification_id` int unsigned NOT NULL,
  `checklist_item_id` int unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'evidence',
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` int unsigned NOT NULL DEFAULT '0',
  `file_extension` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `status` enum('active','superseded','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qd_qual` (`qualification_id`),
  KEY `idx_qd_item` (`checklist_item_id`),
  CONSTRAINT `fk_qd_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qualification_documents`
--

LOCK TABLES `qualification_documents` WRITE;
/*!40000 ALTER TABLE `qualification_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `qualification_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qualification_licence_reviews`
--

DROP TABLE IF EXISTS `qualification_licence_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qualification_licence_reviews` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `qualification_id` int unsigned NOT NULL,
  `review_date` date NOT NULL,
  `review_type` enum('monthly_licence','annual','requalification','ad_hoc') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly_licence',
  `licence_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `licence_expiry` date DEFAULT NULL,
  `outcome` enum('satisfactory','concern','expired','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'satisfactory',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `evidence_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` int unsigned DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qlr_qual` (`qualification_id`),
  KEY `idx_qlr_status` (`status`),
  CONSTRAINT `fk_qlr_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qualification_licence_reviews`
--

LOCK TABLES `qualification_licence_reviews` WRITE;
/*!40000 ALTER TABLE `qualification_licence_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `qualification_licence_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qualifications`
--

DROP TABLE IF EXISTS `qualifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qualifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `qualification_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_type` enum('customer','supplier') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` int unsigned DEFAULT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `account_opening_form` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `licence_check` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `questionnaire` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `risk_assessment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approval_decision` enum('pending','approved','conditional','rejected','suspended') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `dossier_status` enum('draft','in_progress','pending_rp','approved','conditional','rejected','suspended','under_review') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `risk_rating` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `rp_approved_by` int unsigned DEFAULT NULL,
  `rp_approval_date` date DEFAULT NULL,
  `review_cycle_months` int unsigned NOT NULL DEFAULT '12',
  `review_due_date` date DEFAULT NULL,
  `evidence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `technical_agreement_id` int unsigned DEFAULT NULL,
  `last_licence_review_date` date DEFAULT NULL,
  `next_licence_review_date` date DEFAULT NULL,
  `dossier_complete_pct` tinyint unsigned NOT NULL DEFAULT '0',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qualification_number` (`qualification_number`),
  KEY `idx_qual_type` (`party_type`),
  KEY `idx_qual_customer` (`customer_id`),
  KEY `idx_qual_supplier` (`supplier_id`),
  KEY `idx_qual_dossier` (`dossier_status`),
  KEY `idx_qual_ta` (`technical_agreement_id`),
  KEY `idx_qual_status` (`status`),
  KEY `idx_qual_site_id` (`site_id`),
  CONSTRAINT `fk_qualifications_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qualifications`
--

LOCK TABLES `qualifications` WRITE;
/*!40000 ALTER TABLE `qualifications` DISABLE KEYS */;
INSERT INTO `qualifications` VALUES (1,'CQ-2026-0001','customer',1,NULL,'Account opening form reviewed and accepted.','WDA(H) 45012 verified; recall/quality contacts confirmed.','Customer GDP questionnaire complete.','Low risk established customer chain.','approved','draft','active',NULL,NULL,'low',1,'2026-07-10',12,'2027-07-10',NULL,NULL,NULL,NULL,0,'Seed customer qualification.',1,2,'2026-07-10 23:00:00','2026-07-18 12:32:24'),(2,'SQ-2026-0001','supplier',NULL,1,'Supplier onboarding pack reviewed.','Supplier WDA/GDP licences verified against public register.','Supplier questionnaire complete.','Medium risk due to annual review cycle; approved supplier.','approved','draft','active',NULL,NULL,'medium',1,'2026-07-10',12,'2027-07-10',NULL,NULL,NULL,NULL,0,'Seed supplier qualification.',1,2,'2026-07-10 23:05:00','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `qualifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recall_customer_contacts`
--

DROP TABLE IF EXISTS `recall_customer_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recall_customer_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `recall_id` int unsigned NOT NULL,
  `customer_id` int unsigned DEFAULT NULL,
  `sales_order_id` int unsigned DEFAULT NULL,
  `dispatch_id` int unsigned DEFAULT NULL,
  `dispatch_date` date DEFAULT NULL,
  `quantity_supplied` decimal(12,2) NOT NULL DEFAULT '0.00',
  `contact_status` enum('pending','contacted','acknowledged','no_stock','returned','escalated') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `contacted_at` datetime DEFAULT NULL,
  `returned_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `remaining_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rcc_recall` (`recall_id`),
  KEY `idx_rcc_customer` (`customer_id`),
  KEY `idx_rcc_sales_order` (`sales_order_id`),
  KEY `idx_rcc_dispatch` (`dispatch_id`),
  KEY `idx_rcc_status` (`contact_status`),
  KEY `idx_rcc_row_status` (`status`),
  CONSTRAINT `fk_rcc_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rcc_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `dispatches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rcc_recall` FOREIGN KEY (`recall_id`) REFERENCES `recalls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rcc_sales_order` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recall_customer_contacts`
--

LOCK TABLES `recall_customer_contacts` WRITE;
/*!40000 ALTER TABLE `recall_customer_contacts` DISABLE KEYS */;
INSERT INTO `recall_customer_contacts` VALUES (1,1,1,1,1,'2026-06-24',180.00,'contacted','2026-07-10 15:15:00',0.00,180.00,'Recall email sent to Boots quality recall contact; awaiting stock check response.','active',NULL,NULL,'2026-07-10 15:15:00','2026-07-10 15:15:00');
/*!40000 ALTER TABLE `recall_customer_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recall_finder_runs`
--

DROP TABLE IF EXISTS `recall_finder_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recall_finder_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `run_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `search_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `results_json` mediumtext COLLATE utf8mb4_unicode_ci,
  `batch_count` int unsigned NOT NULL DEFAULT '0',
  `customer_count` int unsigned NOT NULL DEFAULT '0',
  `recall_id` int unsigned DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `run_number` (`run_number`),
  KEY `idx_rfr_recall` (`recall_id`),
  KEY `idx_rfr_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recall_finder_runs`
--

LOCK TABLES `recall_finder_runs` WRITE;
/*!40000 ALTER TABLE `recall_finder_runs` DISABLE KEYS */;
INSERT INTO `recall_finder_runs` VALUES (1,'RF-2026-0001','{\"batch_number\":\"BATCH-2026-001\"}',NULL,1,1,NULL,'active',NULL,NULL,1,'2026-07-10 23:59:59'),(2,'RF-2026-0002','{\"product_id\":3,\"batch_number\":\"BATCH-2026-002\",\"expiry_from\":\"\",\"expiry_to\":\"\"}','[{\"batch_id\":4,\"product_id\":3,\"batch_number\":\"BATCH-2026-002\",\"dispatch_count\":0},{\"batch_id\":11,\"product_id\":3,\"batch_number\":\"BATCH-2026-002\",\"dispatch_count\":0}]',2,0,2,'active',NULL,NULL,1,'2026-07-18 04:46:01');
/*!40000 ALTER TABLE `recall_finder_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recalls`
--

DROP TABLE IF EXISTS `recalls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recalls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `recall_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `recall_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `recall_class` enum('class_1','class_2','class_3','company_led','mock') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'class_2',
  `source_of_recall` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_received` date NOT NULL,
  `quantity_in_stock` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_purchased` decimal(12,2) NOT NULL DEFAULT '0.00',
  `supplier_id` int unsigned DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `status` enum('open','tracing','customer_contact','returns_pending','capa_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `returned_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `remaining_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `final_closure` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `capa_id` int unsigned DEFAULT NULL,
  `finder_run_id` int unsigned DEFAULT NULL,
  `assigned_to` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `recall_number` (`recall_number`),
  KEY `idx_recall_product` (`product_id`),
  KEY `idx_recall_batch` (`batch_id`),
  KEY `idx_recall_supplier` (`supplier_id`),
  KEY `idx_recall_class` (`recall_class`),
  KEY `idx_recall_status` (`status`),
  KEY `idx_recall_date` (`date_received`),
  KEY `idx_recall_capa` (`capa_id`),
  KEY `idx_recall_assigned_to` (`assigned_to`),
  KEY `fk_recall_created_by` (`created_by`),
  KEY `idx_recalls_finder_run` (`finder_run_id`),
  KEY `idx_recall_site` (`site_id`),
  CONSTRAINT `fk_recall_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_recall_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`),
  CONSTRAINT `fk_recall_capa` FOREIGN KEY (`capa_id`) REFERENCES `capas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_recall_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_recall_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_recall_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recalls`
--

LOCK TABLES `recalls` WRITE;
/*!40000 ALTER TABLE `recalls` DISABLE KEYS */;
INSERT INTO `recalls` VALUES (1,'REC-2026-0001','MHRA-DRN-2026-0710',1,1,'BATCH-2026-001','2027-06-30','class_2','Mock MHRA recall test for Paracetamol BATCH-2026-001: verify full batch trace and customer contact workflow.','2026-07-10',320.00,500.00,1,'2026-06-01','customer_contact',NULL,NULL,0.00,180.00,NULL,NULL,NULL,1,1,1,'2026-07-10 15:00:00','2026-07-18 07:02:22'),(2,'REC-2026-0002','P3B-SMOKE',3,11,'BATCH-2026-002','2027-03-15','mock','Phase 3b smoke test — mock recall from finder','2026-07-18',1.00,1.00,2,'2026-05-20','open',NULL,NULL,0.00,0.00,NULL,NULL,2,1,1,1,'2026-07-18 04:46:01','2026-07-18 07:02:22');
/*!40000 ALTER TABLE `recalls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `record_lifecycle_events`
--

DROP TABLE IF EXISTS `record_lifecycle_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `record_lifecycle_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_id` int unsigned NOT NULL,
  `record_ref` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` enum('void','cancel','supersede','obsolete','withdraw','suspend','archive','restore') COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `user_role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_context` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rle_record` (`record_type`,`record_id`),
  KEY `idx_rle_module` (`module`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `record_lifecycle_events`
--

LOCK TABLES `record_lifecycle_events` WRITE;
/*!40000 ALTER TABLE `record_lifecycle_events` DISABLE KEYS */;
INSERT INTO `record_lifecycle_events` VALUES (1,'Cleaning Logs','cleaning_logs',2,'CLN-2026-0002','void','pass','void','Phase 3c smoke void',1,'admin',NULL,NULL,'2026-07-18 04:54:07'),(2,'Cold-chain Imports','cold_chain_import',3,'test','void','processed','void','Phase 3d void smoke',1,'admin',NULL,NULL,'2026-07-18 05:59:15'),(3,'Evidence Attachments','evidence_attachment',2,'ATT-2026-0002','void','active','void','Phase 1f smoke void',1,NULL,NULL,NULL,'2026-07-18 06:18:40'),(4,'QR Trace','qr_scan_log',2,'batch#1','void','active','void','test void for migration 160',NULL,NULL,NULL,NULL,'2026-07-18 11:06:38'),(5,'Premises & Equipment','contractor',5,'VOID_TEST_TMP','void','active','void','migration smoke test',NULL,NULL,NULL,NULL,'2026-07-18 11:14:08');
/*!40000 ALTER TABLE `record_lifecycle_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `returns`
--

DROP TABLE IF EXISTS `returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `returns` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `return_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `return_type` enum('customer','supplier','contractor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `customer_id` int unsigned DEFAULT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `batch_id` int unsigned DEFAULT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `return_date` date NOT NULL,
  `return_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `condition_on_return` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_decision` enum('quarantine','release','dispose','return_to_supplier','credit_only') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quarantine',
  `credit_note_id` int unsigned DEFAULT NULL,
  `deviation_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('open','received','quarantined','qa_review','credited','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_number` (`return_number`),
  KEY `idx_ret_customer` (`customer_id`),
  KEY `idx_ret_batch` (`batch_id`),
  KEY `idx_ret_status` (`status`),
  KEY `idx_returns_contractor` (`contractor_id`),
  KEY `idx_returns_site_id` (`site_id`),
  CONSTRAINT `fk_returns_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `returns`
--

LOCK TABLES `returns` WRITE;
/*!40000 ALTER TABLE `returns` DISABLE KEYS */;
INSERT INTO `returns` VALUES (1,'RET-2026-0001','customer',2,NULL,NULL,2,3,'BATCH-2026-045','2026-06-29','Customer returned damaged Ibuprofen outer pack following complaint COMP-2026-0001.',1.00,'Outer carton torn; blisters intact.','dispose',1,NULL,NULL,'closed',NULL,NULL,1,2,'2026-06-29 10:00:00','2026-07-18 12:32:23');
/*!40000 ALTER TABLE `returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `risk_assessments`
--

DROP TABLE IF EXISTS `risk_assessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `risk_assessments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `change_control_id` int unsigned DEFAULT NULL,
  `risk_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk_area` enum('site','process','product','customer','supplier','equipment','transport','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `likelihood` enum('rare','unlikely','possible','likely','almost_certain') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'possible',
  `impact` enum('negligible','minor','moderate','major','catastrophic') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'moderate',
  `risk_rating` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `mitigation` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `owner` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `status` enum('draft','active','under_review','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `risk_number` (`risk_number`),
  KEY `idx_risk_area` (`risk_area`),
  KEY `idx_risk_rating` (`risk_rating`),
  KEY `idx_risk_status` (`status`),
  KEY `idx_risk_review_date` (`review_date`),
  KEY `idx_risk_cc` (`change_control_id`),
  KEY `idx_risk_site` (`site_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `risk_assessments`
--

LOCK TABLES `risk_assessments` WRITE;
/*!40000 ALTER TABLE `risk_assessments` DISABLE KEYS */;
INSERT INTO `risk_assessments` VALUES (1,2,'RISK-2026-0001','equipment','Fridge Failure - Cold Chain Breach','Risk of fridge failure leading to temperature excursion 2-8C breach, product quality impact, potential recall.','possible','major','high','Mitigation: Daily temp checks 2x/day, validated fridges with logger, alarm monthly checks per CAPA-2026-0001, mapping, calibration, SOP-001, training, RP approval.','QA Manager',2,'2026-12-31','active',NULL,NULL,1,'2026-06-15 09:00:00','2026-07-18 07:06:11'),(2,NULL,'RISK-2026-0002','transport','Buyer-Arranged Transport - Missing GDP Evidence','Risk of missing driver signature, company, date/time evidence for buyer-arranged collections - frequent MHRA audit finding.','likely','moderate','medium','Mitigation: SOP-012 checklist mandatory, Dispatch module enforces evidence file, laminated checklist at bench, retraining, audit next 10 buyer-arranged per CAPA-2026-0002.','Warehouse Manager',2,'2026-09-30','active',NULL,NULL,1,'2026-06-26 10:00:00','2026-07-18 07:06:11'),(3,NULL,'RISK-2026-0003','supplier','Supplier Short Delivery - Stock Out Risk','Risk of supplier short delivery leading to stock out.','possible','moderate','medium','Mitigation: Safety stock, alternative suppliers, Purchase Request tracking, GRN discrepancy, supplier performance review.','Procurement',2,'2026-12-31','active',NULL,NULL,1,'2026-06-19 09:00:00','2026-07-18 07:06:11');
/*!40000 ALTER TABLE `risk_assessments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_order_items`
--

DROP TABLE IF EXISTS `sales_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_order_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `sales_order_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Snapshot copy of product name at order time',
  `batch_id` int unsigned DEFAULT NULL COMMENT 'Allocated batch from stock_batches, if stock reserved',
  `quantity_requested` decimal(12,2) NOT NULL DEFAULT '1.00',
  `quantity_reserved` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_dispatched` decimal(12,2) NOT NULL DEFAULT '0.00',
  `list_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `cost_basis` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `net_unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_so_items_order` (`sales_order_id`),
  KEY `idx_so_items_product` (`product_id`),
  KEY `idx_so_items_batch` (`batch_id`),
  KEY `idx_soi_status` (`status`),
  CONSTRAINT `fk_so_items_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_so_items_order` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_so_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_order_items`
--

LOCK TABLES `sales_order_items` WRITE;
/*!40000 ALTER TABLE `sales_order_items` DISABLE KEYS */;
INSERT INTO `sales_order_items` VALUES (1,1,1,'Paracetamol 500mg Tablets x 100',1,5.00,5.00,5.00,0.00,18.50,0.00,0.0000,0.0000,0.0000,20.00,92.50,NULL,'active',NULL),(2,2,2,'Ibuprofen 400mg Tablets x 84',3,3.00,3.00,3.00,0.00,15.00,0.00,0.0000,0.0000,0.0000,20.00,45.00,NULL,'active',NULL),(3,3,3,'Amoxicillin 500mg Capsules x 21',4,10.00,10.00,0.00,0.00,16.50,0.00,0.0000,0.0000,0.0000,20.00,165.00,NULL,'active',NULL),(4,3,4,'Omeprazole 20mg Capsules x 28',4,2.00,0.00,0.00,0.00,10.00,0.00,0.0000,0.0000,0.0000,20.00,20.00,NULL,'active',NULL),(5,4,11,'Insulin Glargine 100IU/mL Cartridge x 5',7,1.00,1.00,0.00,0.00,62.00,0.00,0.0000,0.0000,0.0000,20.00,62.00,NULL,'active',NULL),(6,5,9,'Vitamin D3 1000 IU Tablets x 100',NULL,10.00,0.00,0.00,0.00,12.50,0.00,0.0000,0.0000,0.0000,0.00,125.00,NULL,'active',NULL);
/*!40000 ALTER TABLE `sales_order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_orders`
--

DROP TABLE IF EXISTS `sales_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_orders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'SO-YYYY-0001 auto-generated',
  `customer_id` int unsigned NOT NULL COMMENT 'FK customers.id - must be approved/active',
  `customer_po_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_po_date` date DEFAULT NULL,
  `customer_po_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Uploaded file path within uploads/sales_orders/',
  `order_date` date NOT NULL,
  `required_delivery_date` date DEFAULT NULL,
  `status` enum('draft','confirmed','reserved','partially_dispatched','dispatched','invoiced','completed','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `payment_status` enum('pending','part_paid','paid','overdue') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'upfront',
  `payment_terms_days` smallint unsigned NOT NULL DEFAULT '0',
  `payment_terms_label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Upfront / Immediate',
  `payment_due_date` date DEFAULT NULL,
  `deal_path` enum('unset','stock_on_hand','buy_to_order','mixed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unset',
  `terms_ok` tinyint(1) NOT NULL DEFAULT '0',
  `payment_terms_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stock_reserved` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Whether stock has been reserved for this order',
  `transport_company` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transport_arrangement` enum('customer_own_vehicle','our_nominated_3pl','customer_nominated_carrier','per_order') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_transport_provider_id` int unsigned DEFAULT NULL,
  `collection_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_date` datetime DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `proforma_invoice_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `idx_sales_orders_customer` (`customer_id`),
  KEY `idx_sales_orders_status` (`status`),
  KEY `idx_sales_orders_payment` (`payment_status`),
  KEY `idx_sales_orders_date` (`order_date`),
  KEY `idx_sales_orders_created_by` (`created_by`),
  KEY `idx_so_deal_path` (`deal_path`),
  KEY `idx_sales_payment_due` (`payment_due_date`,`payment_status`),
  KEY `idx_so_site_id` (`site_id`),
  CONSTRAINT `fk_sales_orders_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_sales_orders_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_orders`
--

LOCK TABLES `sales_orders` WRITE;
/*!40000 ALTER TABLE `sales_orders` DISABLE KEYS */;
INSERT INTO `sales_orders` VALUES (1,'SO-2026-0001',1,'CUST-PO-9001','2026-06-15',NULL,'2026-06-16','2026-06-23','confirmed',NULL,NULL,'pending','upfront',0,'Upfront / Immediate',NULL,'unset',0,NULL,1,'APC Overnight',NULL,NULL,'APC-REF-1001',NULL,NULL,92.50,18.50,111.00,'Boots Pharmacy routine stock order - Paracetamol 5 packs, stock reserved, awaiting dispatch',NULL,1,2,'2026-06-16 09:00:00','2026-07-18 12:32:23'),(2,'SO-2026-0002',2,'CUST-PO-9002','2026-06-18',NULL,'2026-06-19','2026-06-25','dispatched',NULL,NULL,'pending','upfront',0,'Upfront / Immediate',NULL,'unset',0,NULL,1,'Lloyds Own Fleet - Buyer Arranged',NULL,NULL,'LLOYD-FLEET-002',NULL,NULL,45.00,9.00,54.00,'Lloyds Pharmacy regional hub - Ibuprofen 3 packs, buyer own collection, driver Bob Driver - GDP evidence captured',NULL,1,2,'2026-06-19 10:00:00','2026-07-18 12:32:23'),(3,'SO-2026-0003',3,'WELD-PO-2026-115','2026-07-01',NULL,'2026-07-02','2026-07-09','reserved',NULL,NULL,'pending','upfront',0,'Upfront / Immediate',NULL,'unset',0,NULL,1,'APC Overnight - Cold Chain',NULL,NULL,'APC-COLD-003',NULL,NULL,185.00,37.00,222.00,'Weldricks Pharmacy - mixed order Amoxicillin + Omeprazole, stock reserved, cold chain not required, awaiting transport slot',NULL,1,2,'2026-07-02 09:00:00','2026-07-18 12:32:23'),(4,'SO-2026-0004',4,'DAYLEWIS-PO-8841','2026-07-05',NULL,'2026-07-06','2026-07-13','confirmed',NULL,NULL,'part_paid','upfront',0,'Upfront / Immediate',NULL,'unset',0,NULL,1,'Day Lewis Own Van - Buyer Arranged',NULL,NULL,'DL-VAN-004',NULL,NULL,62.00,12.40,74.40,'Day Lewis - Insulin Glargine cold chain order, requires Fridge 1 logger SN123, 2-8C validated transport, driver signature mandatory per GDP',NULL,1,2,'2026-07-06 11:00:00','2026-07-18 12:32:23'),(5,'SO-2026-0005',1,'CUST-PO-9005','2026-07-08',NULL,'2026-07-09','2026-07-16','draft',NULL,NULL,'pending','upfront',0,'Upfront / Immediate',NULL,'unset',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,125.00,25.00,150.00,'Boots Pharmacy - draft order for Vitamin D3 10 packs, pending stock check and QA approval, will reserve once approved',NULL,1,2,'2026-07-09 14:00:00','2026-07-18 12:32:23');
/*!40000 ALTER TABLE `sales_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scheduled_job_runs`
--

DROP TABLE IF EXISTS `scheduled_job_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `scheduled_job_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_id` int unsigned NOT NULL,
  `status` enum('dry_run','success','failed','skipped') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dry_run',
  `status_changed_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  `records_processed` int unsigned NOT NULL DEFAULT '0',
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sjr_job` (`job_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scheduled_job_runs`
--

LOCK TABLES `scheduled_job_runs` WRITE;
/*!40000 ALTER TABLE `scheduled_job_runs` DISABLE KEYS */;
INSERT INTO `scheduled_job_runs` VALUES (1,1,'dry_run',NULL,'2026-07-10 23:59:59','2026-07-10 23:59:59',0,'Seed dry-run log; no email sent.',1,'2026-07-10 23:59:59');
/*!40000 ALTER TABLE `scheduled_job_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scheduled_jobs`
--

DROP TABLE IF EXISTS `scheduled_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `scheduled_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `job_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `job_type` enum('email_reminders','cold_chain_import','accounting_sync','backup_check','dashboard_snapshot','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `frequency_cron` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `next_run_at` datetime DEFAULT NULL,
  `status` enum('active','paused','disabled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `handler` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `config_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `job_number` (`job_number`),
  KEY `idx_sj_status` (`status`),
  KEY `idx_sj_next` (`next_run_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scheduled_jobs`
--

LOCK TABLES `scheduled_jobs` WRITE;
/*!40000 ALTER TABLE `scheduled_jobs` DISABLE KEYS */;
INSERT INTO `scheduled_jobs` VALUES (1,'JOB-2026-0001','Daily email reminder generation','email_reminders','0 8 * * *','2026-07-11 08:00:00','active',NULL,'EmailReminder::generateDue','{}','Seed scheduled job; dry-run only until cron/mail is configured.',1,'2026-07-10 23:59:59','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `scheduled_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schema_migrations_applied`
--

DROP TABLE IF EXISTS `schema_migrations_applied`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations_applied` (
  `migration_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`migration_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schema_migrations_applied`
--

LOCK TABLES `schema_migrations_applied` WRITE;
/*!40000 ALTER TABLE `schema_migrations_applied` DISABLE KEYS */;
INSERT INTO `schema_migrations_applied` VALUES ('012_phase0_master_spec_foundation','2026-07-17 17:16:56'),('013_phase1_core_masters','2026-07-17 17:37:48'),('014_phase2_quality_training','2026-07-17 17:55:33'),('015_phase2b_qms_linkage','2026-07-17 18:06:38'),('016_phase3a_stock_transfers','2026-07-18 04:42:26'),('017_phase3b_recall_finder_linkage','2026-07-18 04:46:01'),('018_phase3c_site_compliance_fks','2026-07-18 04:54:07'),('019_phase3d_cold_chain_upload','2026-07-18 05:59:15'),('020_phase1e_staff_sites_signature','2026-07-18 06:12:14'),('021_phase1f_evidence_complaint_type','2026-07-18 06:22:02'),('022_phase1g_workflow_tasks','2026-07-18 06:31:55'),('023_phase4a_inspection_pack_mhra','2026-07-18 06:31:55'),('024_phase4b_gdp_gap_hardening','2026-07-18 06:39:13'),('025_phase4c_validation_packs','2026-07-18 06:43:49'),('026_phase4d_production_releases','2026-07-18 06:45:43'),('027_phase1h_site_scoped_access','2026-07-18 06:49:59'),('028_phase1h_qms_site_ids','2026-07-18 06:55:23'),('029_phase1h_qms_site_ids_more','2026-07-18 07:02:22'),('030_phase1h_risk_mhra_site_ids','2026-07-18 07:06:11'),('031_phase1h_audits_site_ids','2026-07-18 07:09:56'),('032_phase1h_sop_training_equipment_site_ids','2026-07-18 07:19:40'),('033_phase1g_workflow_auto_emit','2026-07-18 07:25:49'),('034_phase0e_temp_log_batch_void','2026-07-18 07:30:28'),('035_phase0f_commercial_soft_void','2026-07-18 07:49:08'),('036_phase0f_pr_contract_invoice_void','2026-07-18 07:53:30'),('037_phase2e_training_role_site_matrix','2026-07-18 08:01:31'),('038_phase1i_product_batch_stock_source','2026-07-18 08:10:12'),('039_phase1j_esign_hardening','2026-07-18 08:16:08'),('040_phase2f_sop_historic_import','2026-07-18 08:19:44'),('041_phase1k_esign_qms_gates','2026-07-18 08:23:01'),('042_phase1m_esign_close_gates','2026-07-18 08:27:35'),('043_phase1n_esign_audit_risk_close','2026-07-18 08:29:35'),('044_phase1o_esign_returns_close','2026-07-18 08:30:06'),('045_phase0g_admin_soft_void','2026-07-18 08:33:53'),('046_phase1p_site_contractor_freetext_cutover','2026-07-18 08:36:55'),('047_phase1q_stock_cache_pest_fire_seed','2026-07-18 08:41:40'),('048_phase1r_storage_profile_master','2026-07-18 08:47:32'),('049_phase1s_wda_licence_site_activities','2026-07-18 08:50:56'),('050_phase1t_party_contacts','2026-07-18 08:55:24'),('051_phase2g_capa_status_workflow','2026-07-18 09:00:43'),('052_phase2h_deviation_status_workflow','2026-07-18 09:09:31'),('053_phase2i_change_control_status_workflow','2026-07-18 09:12:27'),('054_phase2j_returns_quarantine_workflow','2026-07-18 09:16:59'),('055_phase2k_risk_status_workflow','2026-07-18 09:18:39'),('056_phase3e_stock_batch_site_fk','2026-07-18 09:23:08'),('057_phase2l_complaint_status_workflow','2026-07-18 09:24:59'),('058_phase2m_recall_status_workflow','2026-07-18 09:27:51'),('059_phase2n_audit_status_workflow','2026-07-18 09:32:58'),('060_phase2o_supplier_audit_status_workflow','2026-07-18 09:32:58'),('061_phase2p_falsified_status_workflow','2026-07-18 09:35:12'),('062_phase2q_defective_stock_status_workflow','2026-07-18 09:35:12'),('063_phase2r_document_control_status_workflow','2026-07-18 09:39:11'),('064_phase2s_temperature_excursion_status_workflow','2026-07-18 09:39:11'),('065_phase2t_mhra_inspection_status_workflow','2026-07-18 09:39:11'),('066_phase2u_sop_status_workflow','2026-07-18 09:45:31'),('067_phase2v_technical_agreement_status_workflow','2026-07-18 09:45:31'),('068_phase2w_form_template_status_workflow','2026-07-18 09:45:31'),('069_phase2x_temperature_mapping_status_workflow','2026-07-18 09:45:02'),('070_phase2y_temperature_review_status_workflow','2026-07-18 09:45:02'),('071_phase2z_premises_cleaning_pest_fire_status_workflow','2026-07-18 09:45:02'),('072_phase3f_goods_receiving_status_workflow','2026-07-18 09:50:25'),('073_phase3g_dispatch_status_workflow','2026-07-18 09:50:25'),('074_phase3h_purchase_request_status_workflow','2026-07-18 09:50:25'),('075_phase3i_sales_order_status_workflow','2026-07-18 09:50:26'),('076_phase1u_wda_licence_status_workflow','2026-07-18 09:59:38'),('077_phase3j_equipment_status_workflow','2026-07-18 09:59:38'),('078_phase1v_storage_profile_status_workflow','2026-07-18 09:59:38'),('079_phase2aa_training_status_workflow','2026-07-18 09:59:35'),('080_phase3k_cold_chain_import_status_workflow','2026-07-18 09:59:35'),('081_phase4e_gdp_gap_analysis_status_workflow','2026-07-18 09:59:35'),('082_phase3l_credit_note_status_workflow','2026-07-18 10:00:44'),('083_phase3m_customer_invoice_status_workflow','2026-07-18 10:00:44'),('084_phase3n_supplier_invoice_status_workflow','2026-07-18 10:00:44'),('085_phase1w_workflow_task_status_workflow','2026-07-18 10:08:35'),('086_phase3o_stock_batch_status_workflow','2026-07-18 10:08:35'),('087_phase4f_production_release_status_workflow','2026-07-18 10:08:35'),('088_phase3p_purchase_order_status_workflow','2026-07-18 10:08:26'),('089_phase3q_contract_status_workflow','2026-07-18 10:08:26'),('090_phase3r_delivery_status_workflow','2026-07-18 10:08:26'),('091_phase3s_contractor_invoice_status_workflow','2026-07-18 10:08:50'),('092_phase1x_qualification_status_workflow','2026-07-18 10:08:50'),('093_phase1y_site_profile_status_workflow','2026-07-18 10:08:50'),('094_phase3t_nonsaleable_stock_status_site','2026-07-18 10:16:08'),('095_phase3u_temperature_excursion_site_fk','2026-07-18 10:16:08'),('096_phase3v_temperature_review_site_fk','2026-07-18 10:16:08'),('097_phase1z_external_certificate_status_workflow','2026-07-18 10:16:34'),('098_phase1aa_evidence_status_workflow','2026-07-18 10:16:34'),('099_phase1ab_product_status_workflow','2026-07-18 10:16:35'),('100_phase3w_consignment_document_status_workflow','2026-07-18 10:14:31'),('101_phase1ac_company_profile_status_workflow','2026-07-18 10:14:31'),('102_phase3x_stock_transfer_status_changed_at','2026-07-18 10:14:32'),('103_phase3y_equipment_site_sync','2026-07-18 10:23:38'),('104_phase3z_mhra_inspection_site_sync','2026-07-18 10:23:38'),('105_phase0h_customer_soft_void','2026-07-18 10:23:38'),('106_phase0i_supplier_category_soft_void','2026-07-18 10:23:38'),('107_phase3aa_temperature_log_soft_void','2026-07-18 10:24:52'),('108_phase3ab_accounting_integration_status_workflow','2026-07-18 10:24:52'),('109_phase3ac_asset_purchase_status_workflow','2026-07-18 10:24:52'),('110_phase1ad_site_contractor_assignment_status_workflow','2026-07-18 10:25:12'),('111_phase0j_party_category_status_workflow','2026-07-18 10:25:12'),('112_phase2ab_training_requirement_status_workflow','2026-07-18 10:25:12'),('113_phase1ae_party_contact_status_changed_at','2026-07-18 10:25:12'),('114_phase1af_user_status_workflow','2026-07-18 10:33:03'),('115_phase1ag_user_site_assignment_status_workflow','2026-07-18 10:33:03'),('116_phase1ah_supplier_status_workflow','2026-07-18 10:33:04'),('117_phase3ad_account_reopening_status_workflow','2026-07-18 10:32:58'),('118_phase3ae_account_statement_status_workflow','2026-07-18 10:32:58'),('119_phase3af_email_template_status_workflow','2026-07-18 10:32:58'),('120_phase3ag_data_import_status_workflow','2026-07-18 10:34:03'),('121_phase3ah_secure_credential_status_workflow','2026-07-18 10:34:03'),('122_phase1ai_supplier_licence_status_workflow','2026-07-18 10:34:03'),('123_phase3ai_outbound_communication_status_workflow','2026-07-18 10:34:03'),('124_phase1aj_customer_status_workflow','2026-07-18 10:40:28'),('125_phase1ak_electronic_signature_status_workflow','2026-07-18 10:40:28'),('126_phase0k_supplier_category_status_workflow','2026-07-18 10:40:28'),('127_phase3aj_email_reminder_status_workflow','2026-07-18 10:39:57'),('128_phase3ak_export_history_status_workflow','2026-07-18 10:39:57'),('129_phase3al_scheduled_job_status_workflow','2026-07-18 10:39:57'),('130_phase1al_transport_provider_status_workflow','2026-07-18 10:41:18'),('131_phase2ac_sop_signoff_status_workflow','2026-07-18 10:41:18'),('132_phase4g_validation_pack_status_changed_at','2026-07-18 10:41:18'),('133_phase2ad_training_role_site_rule_status_workflow','2026-07-18 10:41:18'),('134_phase4h_inspection_pack_status_changed_at','2026-07-18 10:41:18'),('135_phase1am_party_contact_status_workflow','2026-07-18 10:46:51'),('136_phase1an_communication_log_status_workflow','2026-07-18 10:46:51'),('137_phase3am_accounts_communication_log_status_workflow','2026-07-18 10:46:51'),('138_phase4i_ai_report_draft_status_workflow','2026-07-18 10:48:31'),('139_phase3an_email_smtp_settings_status_workflow','2026-07-18 10:48:32'),('140_phase3ao_backup_register_status_workflow','2026-07-18 10:48:32'),('141_phase3ap_developer_access_status_workflow','2026-07-18 10:48:32'),('142_phase1ao_tax_category_status_workflow','2026-07-18 10:48:43'),('143_phase1ap_qualification_checklist_status_workflow','2026-07-18 10:48:43'),('144_phase3aq_premises_checks_site_sync','2026-07-18 10:48:43'),('145_phase3ar_legacy_invoice_status_workflow','2026-07-18 10:54:01'),('146_phase1aq_emergency_contact_site_sync','2026-07-18 10:54:02'),('147_phase2ae_training_matrix_site_sync','2026-07-18 10:53:28'),('148_phase1ar_site_contractor_freetext_clear','2026-07-18 10:53:28'),('149_phase4j_gap_item_status_changed_at','2026-07-18 10:53:28'),('150_phase1as_drop_site_pest_fire_freetext','2026-07-18 10:56:47'),('151_phase3as_search_index_site_id','2026-07-18 10:57:40'),('152_phase3at_notification_soft_dismiss','2026-07-18 10:57:40'),('153_phase4k_system_health_gdp_checks','2026-07-18 11:00:38'),('154_phase4l_ai_assistant_thread_soft_void','2026-07-18 11:01:49'),('155_phase3au_recall_finder_run_soft_void','2026-07-18 11:01:50'),('156_phase4m_system_health_sop_site_rule','2026-07-18 11:02:44'),('157_phase3av_goods_receiving_site_id','2026-07-18 11:08:52'),('158_phase3aw_dispatch_site_id','2026-07-18 11:08:53'),('159_phase4n_system_health_transfer_site_fks','2026-07-18 11:06:31'),('160_phase3ax_qr_scan_log_soft_void','2026-07-18 11:06:21'),('161_phase3bc_drop_site_varchar_batch1','2026-07-18 11:18:00'),('162_phase3bd_drop_site_varchar_batch2','2026-07-18 11:18:00'),('163_phase3be_drop_stock_transfer_site_varchars','2026-07-18 11:18:00'),('164_phase3ay_contractors_soft_void','2026-07-18 11:13:49'),('165_phase3az_calibration_certificates_soft_void','2026-07-18 11:13:49'),('166_phase3ba_emergency_contacts_soft_void','2026-07-18 11:14:47'),('167_phase3bb_training_records_void_reason','2026-07-18 11:14:47'),('168_phase3bf_qualifications_soft_void','2026-07-18 11:23:01'),('169_phase3bg_customer_invoices_soft_void','2026-07-18 11:23:23'),('170_phase3bh_supplier_invoices_soft_void','2026-07-18 11:23:23'),('171_phase3bi_communication_logs_soft_void','2026-07-18 11:21:54'),('172_phase3bj_accounts_communication_log_soft_void','2026-07-18 11:25:26'),('173_phase3bk_contractor_invoices_soft_void','2026-07-18 11:25:20'),('174_phase3bl_credit_notes_soft_void','2026-07-18 11:25:14'),('175_phase3bm_outbound_communications_soft_void','2026-07-18 11:29:02'),('176_phase3bn_search_index_site_id_backfill','2026-07-18 11:30:07'),('177_phase3bo_forms_templates_soft_void','2026-07-18 11:30:27'),('178_phase3bp_accounts_payments_soft_void','2026-07-18 11:30:27'),('179_phase3br_goods_receiving_items_soft_void','2026-07-18 11:37:40'),('180_phase3bs_dispatch_items_soft_void','2026-07-18 11:37:40'),('181_phase3bt_sales_order_items_soft_void','2026-07-18 11:37:40'),('182_phase3bu_purchase_request_items_soft_void','2026-07-18 11:37:40'),('183_phase3bv_purchase_order_items_soft_void','2026-07-18 11:37:40'),('184_phase3bw_delivery_items_soft_void','2026-07-18 11:37:40'),('185_phase3bx_invoice_items_soft_void','2026-07-18 11:37:40'),('190_phase3cj_te_batches_soft_void','2026-07-18 12:07:39'),('191_phase3ck_recall_contacts_soft_void','2026-07-18 12:08:23'),('192_phase3cl_wda_licence_sites_soft_void','2026-07-18 12:07:39'),('193_phase3cm_site_profile_activities_soft_void','2026-07-18 12:07:39'),('194_phase3cn_stock_batch_movements_soft_void','2026-07-18 12:07:40'),('195_phase3co_approval_signatures_soft_void','2026-07-18 12:07:40'),('200_phase3bq_qms_void_reason_batch','2026-07-18 11:35:31'),('201_phase3cp_ta_responsibilities_soft_void','2026-07-18 12:17:04'),('202_phase3cq_qual_checklist_items_soft_void','2026-07-18 12:17:04'),('203_phase3cr_gap_analysis_items_soft_void','2026-07-18 12:17:04'),('204_phase3cs_validation_pack_items_soft_void','2026-07-18 12:17:04'),('205_phase3ct_inspection_pack_items_soft_void','2026-07-18 12:17:04'),('206_phase3cu_wda_licence_conditions_soft_void','2026-07-18 12:17:04'),('207_phase3cv_qual_licence_reviews_soft_void','2026-07-18 12:17:04'),('210_phase3cp_customer_category_map_soft_void','2026-07-18 12:16:41'),('211_phase3cq_supplier_party_category_map_soft_void','2026-07-18 12:16:41'),('212_phase3cr_supplier_category_map_soft_void','2026-07-18 12:16:41'),('213_phase3cs_account_statement_lines_soft_void','2026-07-18 12:16:41'),('214_phase3ct_cold_chain_import_rows_soft_void','2026-07-18 12:16:41'),('215_phase3cu_data_import_rows_soft_void','2026-07-18 12:16:41'),('216_phase3cv_backup_register_soft_void','2026-07-18 12:16:41'),('217_phase3cw_business_continuity_plans_soft_void','2026-07-18 12:16:41'),('218_phase3cx_ai_assistant_messages_soft_void','2026-07-18 12:16:41'),('219_phase3cy_returns_site_id','2026-07-18 12:32:23'),('220_phase3cz_sales_orders_site_id','2026-07-18 12:32:23'),('221_phase3da_purchase_requests_site_id','2026-07-18 12:32:23'),('222_phase3db_temperature_logs_site_id','2026-07-18 12:32:23'),('223_phase3dc_temperature_mappings_site_id','2026-07-18 12:32:23'),('224_phase3cy_falsified_defective_site_id','2026-07-18 12:32:24'),('226_phase3dd_document_forms_site_id','2026-07-18 12:32:24'),('227_phase3de_qualification_ta_site_id','2026-07-18 12:32:24'),('228_phase3df_gap_workflow_pr_site_backfill','2026-07-18 12:32:24'),('229_phase3dg_calibration_commercial_site_id','2026-07-18 12:32:24'),('230_phase4o_report_dashboard_void_kpis','2026-07-18 12:28:18'),('231_phase4p_system_health_site_scope_expand','2026-07-18 12:28:18'),('232_phase4q_permission_expected_modules_reconcile','2026-07-18 12:28:18'),('233_phase3dh_cold_chain_imports_site_id','2026-07-18 12:43:14'),('234_phase3di_inspection_report_packs_site_id','2026-07-18 12:43:14'),('235_phase3dj_customer_invoices_site_id','2026-07-18 12:43:14'),('236_phase3dk_supplier_invoices_site_id','2026-07-18 12:43:14'),('237_phase3dl_credit_notes_site_id','2026-07-18 12:43:14'),('238_phase3dm_consignment_documents_site_id','2026-07-18 12:43:14'),('239_phase3dn_legacy_invoices_site_id','2026-07-18 12:43:14'),('240_phase3do_validation_packs_site_id_harden','2026-07-18 12:43:14'),('241_phase1ba_drop_products_current_stock','2026-07-18 12:44:20'),('242_phase4r_settlement_handoff_marker','2026-07-18 12:44:20'),('243_phase4s_system_health_floor_site_expand','2026-07-18 12:44:20');
/*!40000 ALTER TABLE `schema_migrations_applied` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `search_index`
--

DROP TABLE IF EXISTS `search_index`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `search_index` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `permission_slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` int unsigned NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `search_text` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `date_ref` date DEFAULT NULL,
  `rank_score` int unsigned NOT NULL DEFAULT '50',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_search_module` (`module`),
  KEY `idx_search_ref` (`reference`),
  KEY `idx_search_status` (`status`),
  KEY `idx_search_site_id` (`site_id`),
  FULLTEXT KEY `ft_search_text` (`title`,`summary`,`search_text`,`reference`),
  CONSTRAINT `fk_search_index_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `search_index`
--

LOCK TABLES `search_index` WRITE;
/*!40000 ALTER TABLE `search_index` DISABLE KEYS */;
INSERT INTO `search_index` VALUES (1,'customers','customers',1,'Boots Pharmacy Ltd','active Nottingham','1 Boots Pharmacy Ltd WDA(H) 45012 Alice Turner - Procurement Manager orders@bootspharmacy.nhs.uk accounts@bootspharmacy.co.uk quality.recall@boots.co.uk Nottingham active 2027-01-15','/customer/1','WDA(H) 45012','active','Nottingham',NULL,'2027-01-15',90,'2026-07-18 11:02:13'),(2,'customers','customers',2,'Lloyds Pharmacy Regional Hub - Leeds','active Leeds','2 Lloyds Pharmacy Regional Hub - Leeds WDA(H) 51890 Mark Ellison - Hub Manager regional.orders@lloydspharmacy.co.uk regional.accounts@lloydspharmacy.co.uk regional.recall@lloydspharmacy.co.uk Leeds active 2026-09-01','/customer/2','WDA(H) 51890','active','Leeds',NULL,'2026-09-01',90,'2026-07-18 11:02:13'),(3,'customers','customers',3,'Weldricks Pharmacy Ltd','active Doncaster','3 Weldricks Pharmacy Ltd WDA(H) 39201 Sarah Weldrick - Superintendent purchasing@weldricks.co.uk accounts@weldricks.co.uk quality@weldricks.co.uk Doncaster active 2027-03-01','/customer/3','WDA(H) 39201','active','Doncaster',NULL,'2027-03-01',90,'2026-07-18 11:02:13'),(4,'customers','customers',4,'Day Lewis Community Pharmacy Group','active Southampton','4 Day Lewis Community Pharmacy Group WDA(H) 41055 James Lewis - Operations Director orders@daylewis.co.uk accounts@daylewis.co.uk recall@daylewis.co.uk Southampton active 2027-05-01','/customer/4','WDA(H) 41055','active','Southampton',NULL,'2027-05-01',90,'2026-07-18 11:02:13'),(5,'customers','customers',5,'Jhoots Pharmacy UK - Midlands Hub','active Birmingham','5 Jhoots Pharmacy UK - Midlands Hub WDA(H) 38720 Bal Jhooti - Director orders@jhootspharmacy.co.uk accounts@jhootspharmacy.co.uk quality@jhootspharmacy.co.uk Birmingham active 2026-08-15','/customer/5','WDA(H) 38720','active','Birmingham',NULL,'2026-08-15',90,'2026-07-18 11:02:13'),(6,'customers','customers',7,'SMARTWAYS','active LONDON','7 SMARTWAYS 3243434 MANOJ MAK@123.COM   LONDON active ','/customer/7','3243434','active','LONDON',NULL,NULL,90,'2026-07-18 11:02:13'),(7,'suppliers','suppliers',1,'Alliance Healthcare UK','active Hoddesdon','1 Alliance Healthcare UK  David Clarke david.clarke@alliancehealthcare.co.uk Hoddesdon active ','/supplier/1','','active','Hoddesdon',NULL,NULL,90,'2026-07-18 11:02:13'),(8,'suppliers','suppliers',2,'AAH Pharmaceuticals','active Bromsgrove','2 AAH Pharmaceuticals  Emma Wilson emma.wilson@aah.co.uk Bromsgrove active ','/supplier/2','','active','Bromsgrove',NULL,NULL,90,'2026-07-18 11:02:13'),(9,'suppliers','suppliers',3,'Phoenix Medical Supplies','active Rugby','3 Phoenix Medical Supplies  Robert Hughes r.hughes@phoenix-medical.co.uk Rugby active ','/supplier/3','','active','Rugby',NULL,NULL,90,'2026-07-18 11:02:13'),(10,'suppliers','suppliers',4,'Sigma Pharmaceuticals','active Coventry','4 Sigma Pharmaceuticals  Linda Patel l.patel@sigmap.co.uk Coventry active 2026-07-23','/supplier/4','','active','Coventry',NULL,'2026-07-23',90,'2026-07-18 11:02:13'),(11,'suppliers','suppliers',5,'HealthFirst Distribution','active Bradford','5 HealthFirst Distribution  Tom Bannister tbannister@healthfirst.co.uk Bradford active ','/supplier/5','','active','Bradford',NULL,NULL,90,'2026-07-18 11:02:13'),(12,'suppliers','suppliers',6,'MedExpress UK Ltd','inactive Cleckheaton','6 MedExpress UK Ltd  Caroline Frost cfrost@medexpress.co.uk Cleckheaton inactive ','/supplier/6','','inactive','Cleckheaton',NULL,NULL,90,'2026-07-18 11:02:13'),(13,'contractors','premises_equipment',1,'CoolTech Refrigeration Ltd','fridge_engineer','1 CoolTech Refrigeration Ltd fridge_engineer Paul Engineer service@cooltech.example 020 7000 1111 paid','/premises-equipment','','paid','',NULL,NULL,70,'2026-07-18 11:02:13'),(14,'contractors','premises_equipment',2,'Calibrate UK Ltd','calibration','2 Calibrate UK Ltd calibration Sonia Calibrator certs@calibrateuk.example 020 7000 2222 paid','/premises-equipment','','paid','',NULL,NULL,70,'2026-07-18 11:02:13'),(15,'contractors','premises_equipment',3,'Guardian Pest Control Ltd','pest_control','3 Guardian Pest Control Ltd pest_control Duty Desk   pending','/premises-equipment','','pending','',NULL,NULL,70,'2026-07-18 11:02:13'),(16,'contractors','premises_equipment',4,'SafeGuard Fire & Safety Ltd','fire_safety','4 SafeGuard Fire & Safety Ltd fire_safety Duty Desk   pending','/premises-equipment','','pending','',NULL,NULL,70,'2026-07-18 11:02:13'),(17,'products','products',1,'Paracetamol 500mg Tablets x 100','PARA500-100','1 Paracetamol 500mg Tablets x 100 PARA500-100 Paracetamol Generic Bristol Laboratories active','/product/1','PARA500-100','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(18,'products','products',2,'Ibuprofen 400mg Tablets x 84','IBU400-84','2 Ibuprofen 400mg Tablets x 84 IBU400-84 Ibuprofen Generic Sandoz active','/product/2','IBU400-84','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(19,'products','products',3,'Amoxicillin 500mg Capsules x 21','AMOX500-21','3 Amoxicillin 500mg Capsules x 21 AMOX500-21 Amoxicillin Generic Teva UK active','/product/3','AMOX500-21','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(20,'products','products',4,'Omeprazole 20mg Capsules x 28','OME20-28','4 Omeprazole 20mg Capsules x 28 OME20-28 Omeprazole Generic Actavis active','/product/4','OME20-28','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(21,'products','products',5,'Co-codamol 30/500 Tablets x 100','COCO30-100','5 Co-codamol 30/500 Tablets x 100 COCO30-100 Co-codamol Generic Almus active','/product/5','COCO30-100','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(22,'products','products',6,'Atorvastatin 20mg Tablets x 28','ATOR20-28','6 Atorvastatin 20mg Tablets x 28 ATOR20-28 Atorvastatin Generic Accord Healthcare active','/product/6','ATOR20-28','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(23,'products','products',7,'Amlodipine 10mg Tablets x 28','AMLO10-28','7 Amlodipine 10mg Tablets x 28 AMLO10-28 Amlodipine Generic Sandoz active','/product/7','AMLO10-28','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(24,'products','products',8,'Metformin 500mg Tablets x 84','MET500-84','8 Metformin 500mg Tablets x 84 MET500-84 Metformin Generic Milpharm active','/product/8','MET500-84','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(25,'products','products',9,'Vitamin D3 1000 IU Tablets x 100','VITD1000-100','9 Vitamin D3 1000 IU Tablets x 100 VITD1000-100 Colecalciferol Generic Thornton & Ross active','/product/9','VITD1000-100','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(26,'products','products',10,'Salbutamol 100mcg Inhaler x 1','SALB100-1','10 Salbutamol 100mcg Inhaler x 1 SALB100-1 Salbutamol Ventolin GSK active','/product/10','SALB100-1','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(27,'products','products',11,'Insulin Glargine 100IU/mL Cartridge x 5','INSGLAR-5','11 Insulin Glargine 100IU/mL Cartridge x 5 INSGLAR-5 Insulin Glargine Lantus Sanofi active','/product/11','INSGLAR-5','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(28,'products','products',12,'Tramadol 50mg Capsules x 30','TRAM50-30','12 Tramadol 50mg Capsules x 30 TRAM50-30 Tramadol Generic Mylan active','/product/12','TRAM50-30','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(29,'products','products',13,'FREESTYLE LIBRE PLUS','','13 FREESTYLE LIBRE PLUS   ABOTTE  active','/product/13','','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(30,'products','products',14,'DEPO PROVERA','','14 DEPO PROVERA     active','/product/14','','active','',NULL,NULL,85,'2026-07-18 11:02:13'),(31,'stock_batches','stock_batches',1,'BATCH-2026-001','Paracetamol 500mg Tablets x 100 exp 2027-06-30','1 BATCH-2026-001 2027-06-30 recalled Woodhall 1 Ambient Shelf A1 - Zone 1 Woodhall Paracetamol 500mg Tablets x 100 Alliance Healthcare UK','/batch/1','BATCH-2026-001','recalled','Woodhall',1,'2027-06-30',100,'2026-07-18 11:02:13'),(32,'stock_batches','stock_batches',2,'BATCH-2025-118','Paracetamol 500mg Tablets x 100 exp 2026-08-15','2 BATCH-2025-118 2026-08-15 sold Woodhall 1 Ambient Shelf A1 - Zone 1 Woodhall Paracetamol 500mg Tablets x 100 Alliance Healthcare UK','/batch/2','BATCH-2025-118','sold','Woodhall',1,'2026-08-15',100,'2026-07-18 11:02:13'),(33,'stock_batches','stock_batches',3,'BATCH-2026-045','Ibuprofen 400mg Tablets x 84 exp 2026-09-01','3 BATCH-2026-045 2026-09-01 damaged Grovehill 2 Quarantine Cage Grovehill Ibuprofen 400mg Tablets x 84 Alliance Healthcare UK','/batch/3','BATCH-2026-045','damaged','Grovehill',2,'2026-09-01',100,'2026-07-18 11:02:13'),(34,'stock_batches','stock_batches',4,'BATCH-2026-002','Amoxicillin 500mg Capsules x 21 exp 2027-03-15','4 BATCH-2026-002 2027-03-15 available Woodhall 1 Ambient Shelf C1 Woodhall Amoxicillin 500mg Capsules x 21 AAH Pharmaceuticals','/batch/4','BATCH-2026-002','available','Woodhall',1,'2027-03-15',100,'2026-07-18 11:02:13'),(35,'stock_batches','stock_batches',5,'BATCH-2026-004','Co-codamol 30/500 Tablets x 100 exp 2026-11-30','5 BATCH-2026-004 2026-11-30 available Woodhall 1 Controlled Drugs Cabinet - Schedule 5 Woodhall Co-codamol 30/500 Tablets x 100 Alliance Healthcare UK','/batch/5','BATCH-2026-004','available','Woodhall',1,'2026-11-30',100,'2026-07-18 11:02:13'),(36,'stock_batches','stock_batches',6,'BATCH-2026-005','Atorvastatin 20mg Tablets x 28 exp 2027-02-28','6 BATCH-2026-005 2027-02-28 available Grovehill 2 Ambient Shelf D1 Grovehill Atorvastatin 20mg Tablets x 28 Phoenix Medical Supplies','/batch/6','BATCH-2026-005','available','Grovehill',2,'2027-02-28',100,'2026-07-18 11:02:13'),(37,'stock_batches','stock_batches',7,'BATCH-2026-010','Insulin Glargine 100IU/mL Cartridge x 5 exp 2026-10-15','7 BATCH-2026-010 2026-10-15 available Grovehill 2 Fridge 1 - 2-8C Validated, Logger SN123 Grovehill Insulin Glargine 100IU/mL Cartridge x 5 Sigma Pharmaceuticals','/batch/7','BATCH-2026-010','available','Grovehill',2,'2026-10-15',100,'2026-07-18 11:02:13'),(38,'stock_batches','stock_batches',8,'BATCH-2026-008','Vitamin D3 1000 IU Tablets x 100 exp 2027-08-01','8 BATCH-2026-008 2027-08-01 quarantined Woodhall 1 Ambient Shelf E1 - Vitamins Woodhall Vitamin D3 1000 IU Tablets x 100 HealthFirst Distribution','/batch/8','BATCH-2026-008','quarantined','Woodhall',1,'2027-08-01',100,'2026-07-18 11:02:13'),(39,'stock_batches','stock_batches',9,'BATCH-2026-003','Omeprazole 20mg Capsules x 28 exp 2027-01-20','9 BATCH-2026-003 2027-01-20 quarantined Woodhall 1 Ambient Shelf C2 Woodhall Omeprazole 20mg Capsules x 28 AAH Pharmaceuticals','/batch/9','BATCH-2026-003','quarantined','Woodhall',1,'2027-01-20',100,'2026-07-18 11:02:13'),(40,'stock_batches','stock_batches',10,'BATCH-2026-011','Tramadol 50mg Capsules x 30 exp 2027-01-31','10 BATCH-2026-011 2027-01-31 available Woodhall 1 Controlled Drugs Cabinet - Schedule 3 Woodhall Tramadol 50mg Capsules x 30 Alliance Healthcare UK','/batch/10','BATCH-2026-011','available','Woodhall',1,'2027-01-31',100,'2026-07-18 11:02:13'),(41,'stock_batches','stock_batches',11,'BATCH-2026-002','Amoxicillin 500mg Capsules x 21 exp 2027-03-15','11 BATCH-2026-002 2027-03-15 recalled Woodhall 1 Transfer receipt Woodhall Amoxicillin 500mg Capsules x 21 AAH Pharmaceuticals','/batch/11','BATCH-2026-002','recalled','Woodhall',1,'2027-03-15',100,'2026-07-18 11:02:13'),(42,'sales_orders','sales_orders',1,'SO-2026-0001','PO CUST-PO-9001 · Upfront / Immediate · due  · £111.00','1 SO-2026-0001 CUST-PO-9001 confirmed 2026-06-16 Upfront / Immediate  111.00','/sales-order/1','SO-2026-0001','confirmed','',NULL,'2026-06-16',80,'2026-07-18 11:02:13'),(43,'sales_orders','sales_orders',2,'SO-2026-0002','PO CUST-PO-9002 · Upfront / Immediate · due  · £54.00','2 SO-2026-0002 CUST-PO-9002 dispatched 2026-06-19 Upfront / Immediate  54.00','/sales-order/2','SO-2026-0002','dispatched','',NULL,'2026-06-19',80,'2026-07-18 11:02:13'),(44,'sales_orders','sales_orders',3,'SO-2026-0003','PO WELD-PO-2026-115 · Upfront / Immediate · due  · £222.00','3 SO-2026-0003 WELD-PO-2026-115 reserved 2026-07-02 Upfront / Immediate  222.00','/sales-order/3','SO-2026-0003','reserved','',NULL,'2026-07-02',80,'2026-07-18 11:02:13'),(45,'sales_orders','sales_orders',4,'SO-2026-0004','PO DAYLEWIS-PO-8841 · Upfront / Immediate · due  · £74.40','4 SO-2026-0004 DAYLEWIS-PO-8841 confirmed 2026-07-06 Upfront / Immediate  74.40','/sales-order/4','SO-2026-0004','confirmed','',NULL,'2026-07-06',80,'2026-07-18 11:02:13'),(46,'sales_orders','sales_orders',5,'SO-2026-0005','PO CUST-PO-9005 · Upfront / Immediate · due  · £150.00','5 SO-2026-0005 CUST-PO-9005 draft 2026-07-09 Upfront / Immediate  150.00','/sales-order/5','SO-2026-0005','draft','',NULL,'2026-07-09',80,'2026-07-18 11:02:13'),(47,'purchase_requests','purchase_requests',1,'PR-2026-0001','30 days · due  · £1110.00','1 PR-2026-0001 ordered 2026-06-10 30 days  1110.00','/purchase-request/1','PR-2026-0001','ordered','',NULL,'2026-06-10',80,'2026-07-18 11:02:13'),(48,'purchase_requests','purchase_requests',2,'PR-2026-0002','30 days · due  · £540.00','2 PR-2026-0002 part_received 2026-06-12 30 days  540.00','/purchase-request/2','PR-2026-0002','part_received','',NULL,'2026-06-12',80,'2026-07-18 11:02:13'),(49,'purchase_requests','purchase_requests',3,'PR-2026-0003','30 days · due  · £816.00','3 PR-2026-0003 ordered 2026-07-01 30 days  816.00','/purchase-request/3','PR-2026-0003','ordered','',NULL,'2026-07-01',80,'2026-07-18 11:02:13'),(50,'purchase_requests','purchase_requests',4,'PR-2026-0004','30 days · due  · £54.00','4 PR-2026-0004 fully_received 2026-07-03 30 days  54.00','/purchase-request/4','PR-2026-0004','fully_received','',NULL,'2026-07-03',80,'2026-07-18 11:02:13'),(51,'purchase_requests','purchase_requests',5,'PR-2026-0005','30 days · due  · £270.00','5 PR-2026-0005 draft 2026-07-05 30 days  270.00','/purchase-request/5','PR-2026-0005','draft','',NULL,'2026-07-05',80,'2026-07-18 11:02:13'),(52,'purchase_requests','purchase_requests',7,'PR-2026-0006','30 days · due 2026-08-15 · £67500.00','7 PR-2026-0006 draft 2026-07-16 30 days 2026-08-15 67500.00','/purchase-request/7','PR-2026-0006','draft','',NULL,'2026-07-16',80,'2026-07-18 11:02:13'),(53,'dispatches','dispatches',1,'DISP-2026-0001','APC Overnight','1 DISP-2026-0001 delivered 2026-06-24 APC-123456789 APC Overnight','/dispatch/1','DISP-2026-0001','delivered','Woodhall',1,'2026-06-24',75,'2026-07-18 11:30:07'),(54,'dispatches','dispatches',2,'DISP-2026-0002','Lloyds Pharmacy Own Fleet - Buyer Arranged','2 DISP-2026-0002 collected 2026-06-25 LLOYD-FLEET-002 Lloyds Pharmacy Own Fleet - Buyer Arranged','/dispatch/2','DISP-2026-0002','collected','Grovehill',2,'2026-06-25',75,'2026-07-18 11:30:07'),(55,'dispatches','dispatches',3,'DISP-2026-0003','APC Overnight - Cold Chain Validated','3 DISP-2026-0003 dispatched 2026-07-07 APC-COLD-003 APC Overnight - Cold Chain Validated','/dispatch/3','DISP-2026-0003','dispatched','Grovehill',2,'2026-07-07',75,'2026-07-18 11:30:07'),(56,'customer_invoices','customer_invoices',1,'PRO-2026-0001','sent · Upfront / Immediate · due 2026-07-16 · £111.00','1 PRO-2026-0001 proforma sent 2026-06-16 2026-07-16 Upfront / Immediate 111.00 CUST-PO-9001','/customer-invoice/1','PRO-2026-0001','sent','',NULL,'2026-06-16',82,'2026-07-18 11:02:13'),(57,'customer_invoices','customer_invoices',2,'CI-2026-0001','pending · Upfront / Immediate · due 2026-07-24 · £111.00','2 CI-2026-0001 final pending 2026-06-24 2026-07-24 Upfront / Immediate 111.00 CUST-PO-9001','/customer-invoice/2','CI-2026-0001','pending','',NULL,'2026-06-24',82,'2026-07-18 11:02:13'),(58,'customer_invoices','customer_invoices',4,'PRO-2026-0002','draft · Upfront / Immediate · due 2026-07-16 · £68760.00','4 PRO-2026-0002 proforma draft 2026-07-16 2026-07-16 Upfront / Immediate 68760.00 fjdjf','/customer-invoice/4','PRO-2026-0002','draft','',NULL,'2026-07-16',82,'2026-07-18 11:02:13'),(59,'customer_invoices','customer_invoices',5,'PRO-2026-0003','pending · Upfront / Immediate · due 2026-07-16 · £69337.50','5 PRO-2026-0003 proforma pending 2026-07-16 2026-07-16 Upfront / Immediate 69337.50 ','/customer-invoice/5','PRO-2026-0003','pending','',NULL,'2026-07-16',82,'2026-07-18 11:02:13'),(60,'supplier_invoices','supplier_invoices',1,'SI-2026-0001','SUP-INV-9001 · 30 days · due 2026-07-18 · £222.00','1 SI-2026-0001 SUP-INV-9001 pending 2026-06-18 2026-07-18 30 days 222.00','/supplier-invoice/1','SI-2026-0001','pending','',NULL,'2026-06-18',82,'2026-07-18 11:02:13'),(61,'supplier_invoices','supplier_invoices',3,'LEG-1','INV-0001 · Legacy due date · due 2025-06-30 · £3000.00','3 LEG-1 INV-0001 paid 2025-06-01 2025-06-30 Legacy due date 3000.00','/supplier-invoice/3','LEG-1','paid','',NULL,'2025-06-01',82,'2026-07-18 11:02:13'),(62,'supplier_invoices','supplier_invoices',4,'LEG-2','INV-0002 · Legacy due date · due 2025-07-05 · £2160.00','4 LEG-2 INV-0002 pending 2025-06-05 2025-07-05 Legacy due date 2160.00','/supplier-invoice/4','LEG-2','pending','',NULL,'2025-06-05',82,'2026-07-18 11:02:13'),(63,'supplier_invoices','supplier_invoices',5,'LEG-3','INV-0003 · Legacy due date · due 2025-07-10 · £3840.00','5 LEG-3 INV-0003 pending 2025-06-10 2025-07-10 Legacy due date 3840.00','/supplier-invoice/5','LEG-3','pending','',NULL,'2025-06-10',82,'2026-07-18 11:02:13'),(64,'supplier_invoices','supplier_invoices',6,'LEG-4','INV-0004 · Legacy due date · due 2025-06-15 · £1140.00','6 LEG-4 INV-0004 overdue 2025-05-15 2025-06-15 Legacy due date 1140.00','/supplier-invoice/6','LEG-4','overdue','',NULL,'2025-05-15',82,'2026-07-18 11:02:13'),(65,'supplier_invoices','supplier_invoices',7,'LEG-5','INV-0005 · Legacy due date · due 2025-07-15 · £1440.00','7 LEG-5 INV-0005 draft 2025-06-15 2025-07-15 Legacy due date 1440.00','/supplier-invoice/7','LEG-5','draft','',NULL,'2025-06-15',82,'2026-07-18 11:02:13'),(66,'supplier_invoices','supplier_invoices',8,'LEG-6','INV-0006 · Legacy due date · due 2025-07-18 · £936.00','8 LEG-6 INV-0006 pending 2025-06-18 2025-07-18 Legacy due date 936.00','/supplier-invoice/8','LEG-6','pending','',NULL,'2025-06-18',82,'2026-07-18 11:02:13'),(67,'supplier_invoices','supplier_invoices',9,'LEG-7','INV-0007 · Legacy due date · due 2026-08-02 · £54144.00','9 LEG-7 INV-0007 draft 2026-07-03 2026-08-02 Legacy due date 54144.00','/supplier-invoice/9','LEG-7','draft','',NULL,'2026-07-03',82,'2026-07-18 11:02:13'),(68,'contractor_invoices','contractor_invoices',1,'COOL-INV-2026-001','£540.00','1 COOL-INV-2026-001 pending 2026-07-01 540.00','/contractor-invoice/1','COOL-INV-2026-001','pending','',NULL,'2026-07-01',78,'2026-07-18 11:02:13'),(69,'contractor_invoices','contractor_invoices',2,'CAL-INV-2026-001','£144.00','2 CAL-INV-2026-001 paid 2026-07-01 144.00','/contractor-invoice/2','CAL-INV-2026-001','paid','',NULL,'2026-07-01',78,'2026-07-18 11:02:13'),(70,'sops','sops',1,'SOP-001 Cold Chain Management and Temperature Monitoring','v2.1','1 SOP-001 Cold Chain Management and Temperature Monitoring 2.1 effective 2027-07-10','/sop/1','SOP-001','effective','',NULL,'2027-07-10',88,'2026-07-18 11:02:13'),(71,'sops','sops',2,'SOP-012 Premises and Equipment Maintenance','v1.2','2 SOP-012 Premises and Equipment Maintenance 1.2 superseded 2027-06-01','/sop/2','SOP-012','superseded','',NULL,'2027-06-01',88,'2026-07-18 11:02:13'),(72,'sops','sops',3,'SOP-005 Goods Receiving and Batch Traceability','v1.0','3 SOP-005 Goods Receiving and Batch Traceability 1.0 effective 2027-06-15','/sop/3','SOP-005','effective','',NULL,'2027-06-15',88,'2026-07-18 11:02:13'),(73,'sops','sops',4,'SOP-012 Premises and Equipment Maintenance','v1.2-p2test-ce42','4 SOP-012 Premises and Equipment Maintenance 1.2-p2test-ce42 draft 2027-07-18','/sop/4','SOP-012','draft','',NULL,'2027-07-18',88,'2026-07-18 11:02:13'),(74,'capas','capas',1,'CAPA-2026-0001 Fridge 2 Door Alarm Maintenance & Staff Retraining','high closed','1 CAPA-2026-0001 Fridge 2 Door Alarm Maintenance & Staff Retraining closed high 2026-06-27','/capa/1','CAPA-2026-0001','closed','Grovehill',2,'2026-06-27',92,'2026-07-18 11:30:07'),(75,'capas','capas',2,'CAPA-2026-0002 Driver Signature SOP & Retraining','medium effectiveness_check','2 CAPA-2026-0002 Driver Signature SOP & Retraining effectiveness_check medium 2026-07-03','/capa/2','CAPA-2026-0002','effectiveness_check','Grovehill',2,'2026-07-03',92,'2026-07-18 11:30:07'),(76,'capas','capas',3,'CAPA-2026-0003 P2b smoke CAPA from complaint','medium open','3 CAPA-2026-0003 P2b smoke CAPA from complaint open medium 2026-07-25','/capa/3','CAPA-2026-0003','open','Grovehill',2,'2026-07-25',92,'2026-07-18 11:30:07'),(77,'deviations','deviations',1,'DEV-2026-0001 Temperature Excursion - Fridge 2','major closed','1 DEV-2026-0001 Temperature Excursion - Fridge 2 closed major 2026-06-20','/deviation/1','DEV-2026-0001','closed','Grovehill',2,'2026-06-20',90,'2026-07-18 11:30:07'),(78,'deviations','deviations',2,'DEV-2026-0002 Dispatch Documentation Error - Missing Driver Signature','minor pending_capa','2 DEV-2026-0002 Dispatch Documentation Error - Missing Driver Signature pending_capa minor 2026-06-26','/deviation/2','DEV-2026-0002','pending_capa','Grovehill',2,'2026-06-26',90,'2026-07-18 11:30:07'),(79,'deviations','deviations',3,'DEV-2026-0003 Supplier Invoice Mismatch - Quantity Short','minor open','3 DEV-2026-0003 Supplier Invoice Mismatch - Quantity Short open minor 2026-06-19','/deviation/3','DEV-2026-0003','open','Woodhall',1,'2026-06-19',90,'2026-07-18 11:30:07'),(80,'recalls','recalls',1,'REC-2026-0001 BATCH-2026-001','customer_contact','1 REC-2026-0001 MHRA-DRN-2026-0710 BATCH-2026-001 customer_contact 2026-07-10 Mock MHRA recall test for Paracetamol BATCH-2026-001: verify full batch trace and customer contact workflow.','/recall/1','REC-2026-0001','customer_contact','Woodhall',1,'2026-07-10',95,'2026-07-18 11:30:07'),(81,'recalls','recalls',2,'REC-2026-0002 BATCH-2026-002','open','2 REC-2026-0002 P3B-SMOKE BATCH-2026-002 open 2026-07-18 Phase 3b smoke test — mock recall from finder','/recall/2','REC-2026-0002','open','Woodhall',1,'2026-07-18',95,'2026-07-18 11:30:07'),(82,'documents','document_controls',1,'DOC-2026-0001 GDP Quality Policy','policy','1 DOC-2026-0001 GDP Quality Policy policy effective 2027-01-01','/document-control/1','DOC-2026-0001','effective','',NULL,'2027-01-01',78,'2026-07-18 11:02:13'),(83,'documents','document_controls',2,'DOC-2026-0002 WDA(H) Licence Certificate - Alliance Healthcare','certificate','2 DOC-2026-0002 WDA(H) Licence Certificate - Alliance Healthcare certificate effective 2027-03-31','/document-control/2','DOC-2026-0002','effective','',NULL,'2027-03-31',78,'2026-07-18 11:02:13'),(84,'documents','document_controls',3,'DOC-2026-0003 Technical Agreement - APC Overnight GDP','agreement','3 DOC-2026-0003 Technical Agreement - APC Overnight GDP agreement effective 2027-06-01','/document-control/3','DOC-2026-0003','effective','',NULL,'2027-06-01',78,'2026-07-18 11:02:13'),(85,'evidence_attachments','evidence_attachments',1,'ATT-2026-0001 Seed GDP evidence placeholder','evidence placeholder.txt','1 ATT-2026-0001 Seed GDP evidence placeholder other evidence placeholder.txt active 2026-07-10 23:59:59','/evidence-attachment/1','ATT-2026-0001','active','',NULL,'2026-07-10',65,'2026-07-18 11:02:13'),(86,'evidence_attachments','evidence_attachments',2,'ATT-2026-0002 Phase 1f smoke evidence','evidence ATT_SMOKE_dba519.txt','2 ATT-2026-0002 Phase 1f smoke evidence capa evidence ATT_SMOKE_dba519.txt void 2026-07-18 06:18:40','/evidence-attachment/2','ATT-2026-0002','void','',NULL,'2026-07-18',65,'2026-07-18 11:02:13'),(87,'communication_logs','communication_logs',1,'Fridge 1 service confirmation','contractor CoolTech Refrigeration Ltd','1 2026-07-10 14:00:00 contractor CoolTech Refrigeration Ltd phone service_request Fridge 1 service confirmation Confirmed next routine fridge service and emergency call-out contact details. closed','/communication-log','Fridge 1 service confirmation','closed','',NULL,'2026-07-10',60,'2026-07-18 11:02:13');
/*!40000 ALTER TABLE `search_index` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `secure_credential_access_log`
--

DROP TABLE IF EXISTS `secure_credential_access_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `secure_credential_access_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `credential_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_scal_credential` (`credential_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `secure_credential_access_log`
--

LOCK TABLES `secure_credential_access_log` WRITE;
/*!40000 ALTER TABLE `secure_credential_access_log` DISABLE KEYS */;
INSERT INTO `secure_credential_access_log` VALUES (1,1,1,'create','Seed credential metadata; no raw secret stored.','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `secure_credential_access_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `secure_credentials`
--

DROP TABLE IF EXISTS `secure_credentials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `secure_credentials` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `credential_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_type` enum('xero','quickbooks','smtp','supplier_portal','cold_chain_api','ai_api','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `environment` enum('sandbox','production','staging','development') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sandbox',
  `public_identifier` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secret_fingerprint` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encrypted_secret` longtext COLLATE utf8mb4_unicode_ci,
  `secret_nonce` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encryption_hint` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('placeholder','configured','rotation_due','disabled','revoked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'placeholder',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `last_rotated_at` date DEFAULT NULL,
  `rotation_due_date` date DEFAULT NULL,
  `access_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sc_service` (`service_type`),
  KEY `idx_sc_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `secure_credentials`
--

LOCK TABLES `secure_credentials` WRITE;
/*!40000 ALTER TABLE `secure_credentials` DISABLE KEYS */;
INSERT INTO `secure_credentials` VALUES (1,'Xero Sandbox Client','xero','sandbox','YOUR_XERO_CLIENT_ID',NULL,NULL,NULL,NULL,'placeholder',NULL,NULL,NULL,'2027-01-10','Placeholder only. Store real secrets only after encrypted secret storage is configured.',1,1,'2026-07-10 23:59:59','2026-07-10 23:59:59'),(2,'SMTP Mailbox','smtp','production','smtp.example.com',NULL,NULL,NULL,NULL,'placeholder',NULL,NULL,NULL,'2027-01-10','Placeholder metadata for future email reminder sending.',1,1,'2026-07-10 23:59:59','2026-07-10 23:59:59');
/*!40000 ALTER TABLE `secure_credentials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_contractor_assignments`
--

DROP TABLE IF EXISTS `site_contractor_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_contractor_assignments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `site_id` int unsigned NOT NULL,
  `contractor_id` int unsigned NOT NULL,
  `service_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `scope` text COLLATE utf8mb4_unicode_ci,
  `contract_reference` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expiry_review_date` date DEFAULT NULL,
  `service_frequency` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_status` enum('unknown','valid','expired','not_required') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `approval_status` enum('draft','pending','approved','suspended','expired','terminated') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `last_service_date` date DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `internal_owner_id` int unsigned DEFAULT NULL,
  `sla_notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','suspended','expired','terminated','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_contractor_service` (`site_id`,`contractor_id`,`service_type`),
  KEY `idx_sca_contractor` (`contractor_id`),
  KEY `idx_sca_next_due` (`next_due_date`),
  KEY `idx_sca_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_contractor_assignments`
--

LOCK TABLES `site_contractor_assignments` WRITE;
/*!40000 ALTER TABLE `site_contractor_assignments` DISABLE KEYS */;
INSERT INTO `site_contractor_assignments` VALUES (1,1,1,'fridge_engineer','Phase 1 demo assignment — replace with real contract scope',NULL,'2026-07-17',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Seeded for Site Profile visibility',1,'2026-07-17 17:38:03','2026-07-17 17:38:03'),(2,2,1,'calibration','Verification assignment',NULL,'2026-07-18',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Auto-verify',1,'2026-07-17 17:48:36','2026-07-17 17:48:36'),(3,1,2,'waste','verify-temp',NULL,NULL,NULL,NULL,NULL,NULL,'unknown','draft',NULL,NULL,NULL,NULL,'void',NULL,NULL,NULL,1,'2026-07-17 17:49:12','2026-07-17 17:49:12'),(4,1,3,'pest_control','Seeded from Phase 1q',NULL,'2026-07-18',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Auto-assigned pest control — confirm TA/contract',1,'2026-07-18 08:41:40','2026-07-18 08:41:40'),(5,1,4,'fire_safety','Seeded from Phase 1q',NULL,'2026-07-18',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Auto-assigned fire & safety — confirm TA/contract',1,'2026-07-18 08:41:40','2026-07-18 08:41:40'),(6,2,3,'pest_control','Seeded from Phase 1q',NULL,'2026-07-18',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Auto-assigned pest control — confirm TA/contract',1,'2026-07-18 08:42:36','2026-07-18 08:42:36'),(7,2,4,'fire_safety','Seeded from Phase 1q',NULL,'2026-07-18',NULL,NULL,NULL,NULL,'unknown','approved',NULL,NULL,NULL,NULL,'active',NULL,NULL,'Auto-assigned fire & safety — confirm TA/contract',1,'2026-07-18 08:42:36','2026-07-18 08:42:36');
/*!40000 ALTER TABLE `site_contractor_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_profile_activities`
--

DROP TABLE IF EXISTS `site_profile_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_profile_activities` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `site_id` int unsigned NOT NULL,
  `activity_code` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spa_site_code` (`site_id`,`activity_code`),
  KEY `idx_spa_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_profile_activities`
--

LOCK TABLES `site_profile_activities` WRITE;
/*!40000 ALTER TABLE `site_profile_activities` DISABLE KEYS */;
INSERT INTO `site_profile_activities` VALUES (1,1,'cold_chain','active',NULL,NULL),(2,1,'holding','active',NULL,NULL),(3,1,'procurement','active',NULL,NULL),(4,1,'returns','active',NULL,NULL),(5,1,'supply','active',NULL,NULL),(6,2,'cold_chain','active',NULL,NULL),(7,2,'holding','active',NULL,NULL),(8,2,'procurement','active',NULL,NULL),(9,2,'returns','active',NULL,NULL),(10,2,'supply','active',NULL,NULL);
/*!40000 ALTER TABLE `site_profile_activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_profiles`
--

DROP TABLE IF EXISTS `site_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int unsigned DEFAULT NULL,
  `site_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `postcode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_type` enum('ambient','fridge','both','office','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `storage_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `responsible_user_id` int unsigned DEFAULT NULL,
  `fridge_available` tinyint(1) NOT NULL DEFAULT '0',
  `logger_available` tinyint(1) NOT NULL DEFAULT '0',
  `cleaning_responsibility` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `security_details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive','under_review') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_code` (`site_code`),
  KEY `idx_site_company` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_profiles`
--

LOCK TABLES `site_profiles` WRITE;
/*!40000 ALTER TABLE `site_profiles` DISABLE KEYS */;
INSERT INTO `site_profiles` VALUES (1,1,'Woodhall','SITE-001','Woodhall site address',NULL,'both','Ambient warehouse and validated 2-8C fridge storage.',1,1,1,'Warehouse team daily cleaning','Access controlled; visitor sign-in required.','active',NULL,1,'2026-07-10 23:30:00','2026-07-18 08:36:55'),(2,1,'Grovehill','SITE-002','Grovehill site address',NULL,'ambient','Ambient storage and future fridge expansion area.',1,0,0,'Warehouse team daily cleaning','Access controlled.','under_review',NULL,1,'2026-07-10 23:35:00','2026-07-18 08:36:55');
/*!40000 ALTER TABLE `site_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `id` int unsigned NOT NULL,
  `site_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PharmaWholesale',
  `tagline` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `favicon_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_address` text COLLATE utf8mb4_unicode_ci,
  `support_hours` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linkedin_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instagram_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `footer_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `copyright_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (1,'PharmaWholesale','UK Pharmaceutical Wholesale Management',NULL,NULL,'https://www.pharmawholesale.co.uk','info@pharmawholesale.co.uk','+44 20 1234 5678','Unit 4, Wholesale House, London, EC1A 1AA, United Kingdom','Mon–Fri, 9:00–17:30 GMT',NULL,NULL,NULL,NULL,'GDP/MHRA Compliant Pharmaceutical Distribution','© 2026 PharmaWholesale UK. All rights reserved.','2026-07-16 12:00:19');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sop_signoffs`
--

DROP TABLE IF EXISTS `sop_signoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sop_signoffs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `sop_id` int unsigned NOT NULL,
  `matrix_id` int unsigned DEFAULT NULL,
  `sop_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sop_version` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sop_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sop_content_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `read_date` date DEFAULT NULL,
  `electronic_signature` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_id` int unsigned DEFAULT NULL,
  `quiz_score` decimal(5,2) DEFAULT NULL,
  `status` enum('pending','completed','overdue','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ss_user` (`user_id`),
  KEY `idx_ss_sop` (`sop_id`),
  KEY `idx_ss_status` (`status`),
  KEY `idx_ss_due` (`due_date`),
  KEY `fk_ss_created_by` (`created_by`),
  KEY `idx_signoff_matrix` (`matrix_id`),
  KEY `idx_ss_signature` (`signature_id`),
  CONSTRAINT `fk_ss_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ss_sop` FOREIGN KEY (`sop_id`) REFERENCES `sops` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ss_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sop_signoffs`
--

LOCK TABLES `sop_signoffs` WRITE;
/*!40000 ALTER TABLE `sop_signoffs` DISABLE KEYS */;
INSERT INTO `sop_signoffs` VALUES (1,1,1,NULL,'SOP-001','2.1','Cold Chain Handling',NULL,'2026-07-17','2026-07-10','Admin User e-signature',NULL,95.00,'completed',NULL,NULL,1,'2026-07-10 18:40:00','2026-07-10 18:40:00'),(2,2,1,NULL,'SOP-001','2.1','Cold Chain Handling',NULL,'2026-07-17',NULL,NULL,NULL,NULL,'pending',NULL,NULL,1,'2026-07-10 18:45:00','2026-07-10 18:45:00'),(3,1,1,1,'SOP-001','2.1','Cold Chain Management and Temperature Monitoring','8709c6955d44fd0af85cf213cdf6a48be909ff45c87810c2a7e62e621ebd2c56','2026-07-17',NULL,NULL,NULL,NULL,'pending',NULL,NULL,1,'2026-07-17 17:55:50','2026-07-17 17:55:50');
/*!40000 ALTER TABLE `sop_signoffs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sops`
--

DROP TABLE IF EXISTS `sops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sops` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `sop_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'SOP-XXX-001',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0' COMMENT 'Version e.g. 1.0, 2.1',
  `effective_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL COMMENT 'Next review due',
  `author` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL COMMENT 'FK users.id - RP',
  `applicable_site` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Woodhall, Grovehill, Both, All',
  `site_id` int unsigned DEFAULT NULL,
  `applicable_roles` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Comma separated roles',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'PDF/Word upload path',
  `content_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL COMMENT 'FK sops.id - which SOP supersedes this',
  `supersedes_id` int unsigned DEFAULT NULL,
  `change_history` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','under_review','approved','effective','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sop_number_version` (`sop_number`,`version`),
  KEY `idx_sop_number` (`sop_number`),
  KEY `idx_sop_status` (`status`),
  KEY `idx_sop_effective_date` (`effective_date`),
  KEY `idx_sop_review_date` (`review_date`),
  KEY `idx_sop_approved_by` (`approved_by`),
  KEY `idx_sop_superseded_by` (`superseded_by_id`),
  KEY `fk_sop_created_by` (`created_by`),
  KEY `idx_sop_supersedes` (`supersedes_id`),
  KEY `idx_sop_site_id` (`site_id`),
  CONSTRAINT `fk_sop_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sop_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sop_superseded_by` FOREIGN KEY (`superseded_by_id`) REFERENCES `sops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sops`
--

LOCK TABLES `sops` WRITE;
/*!40000 ALTER TABLE `sops` DISABLE KEYS */;
INSERT INTO `sops` VALUES (1,'SOP-001','Cold Chain Management and Temperature Monitoring','2.1','2026-07-10','2027-07-10','QA Manager',1,'Both',NULL,'warehouse,qa,rp,driver',NULL,'8709c6955d44fd0af85cf213cdf6a48be909ff45c87810c2a7e62e621ebd2c56',NULL,NULL,'v2.1 - Added Fridge 3 at Grovehill, updated mapping procedure, added door alarm monthly checks (was quarterly) per CAPA-2026-0001. v2.0 - Initial GDP compliant version effective 2026-01-01. v1.0 - Draft.','effective',NULL,NULL,1,'2026-07-10 09:00:00','2026-07-17 17:55:33'),(2,'SOP-012','Premises and Equipment Maintenance','1.2','2026-06-01','2027-06-01','Engineering',1,'Both',NULL,'warehouse,engineering,qa',NULL,'2717e45eb033b5ec42f433776e8f6ca57c005b8e5868d583eebd87f98e09e27f',4,NULL,'v1.2 - Added monthly door alarm battery checks per CAPA-2026-0001. v1.1 - Added Fridge 2 maintenance schedule. v1.0 - Initial.','superseded',NULL,NULL,1,'2026-06-01 09:00:00','2026-07-17 17:55:50'),(3,'SOP-005','Goods Receiving and Batch Traceability','1.0','2026-06-15','2027-06-15','QA Manager',1,'Both',NULL,'warehouse,qa',NULL,'481222fa3076f12b672b44cea70728943faa5d589ea17009b6f1da4de722326b',NULL,NULL,'v1.0 - Initial GDP version - batch number, expiry, quantity, supplier traceability, FEFO, quarantine procedure.','effective',NULL,NULL,1,'2026-06-15 09:00:00','2026-07-17 17:55:33'),(4,'SOP-012','Premises and Equipment Maintenance','1.2-p2test-ce42','2026-07-18','2027-07-18','Engineering',1,'Both',NULL,'warehouse,engineering,qa',NULL,'430adbdf57b186b8b3af8afccc6efceb87de900f9bf2c66910ecde91a97c4f97',NULL,2,'v1.2 - Added monthly door alarm battery checks per CAPA-2026-0001. v1.1 - Added Fridge 2 maintenance schedule. v1.0 - Initial.\n2026-07-18 — Issued v1.2-p2test-ce42 from v1.2: Phase 2 smoke test version','draft',NULL,NULL,1,'2026-07-17 17:55:50','2026-07-17 17:55:50');
/*!40000 ALTER TABLE `sops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_batch_movements`
--

DROP TABLE IF EXISTS `stock_batch_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_batch_movements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` int unsigned NOT NULL,
  `movement_type` enum('receipt','sale','transfer','adjustment','quarantine','release','write_off','recall') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity_change` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Positive = added back to available, negative = removed from available',
  `reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. dispatch ref, transfer ref, sales invoice number',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `voided_by_movement_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_batch_movements_batch` (`batch_id`),
  KEY `idx_batch_movements_type` (`movement_type`),
  KEY `fk_batch_movements_created_by` (`created_by`),
  KEY `idx_sbm_status` (`status`),
  KEY `idx_sbm_void_rev` (`voided_by_movement_id`),
  CONSTRAINT `fk_batch_movements_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_batch_movements_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_batch_movements`
--

LOCK TABLES `stock_batch_movements` WRITE;
/*!40000 ALTER TABLE `stock_batch_movements` DISABLE KEYS */;
INSERT INTO `stock_batch_movements` VALUES (1,1,'receipt',500.00,'INV-SUPP-0001','Initial receipt from Alliance Healthcare UK - 500 units Paracetamol','active',NULL,NULL,NULL,1,'2026-06-01 09:00:00'),(2,1,'sale',-180.00,'DISP-2026-0001','Dispatched to Boots Pharmacy Ltd via SO-2026-0001 - 180 units','active',NULL,NULL,NULL,1,'2026-06-24 14:00:00'),(3,2,'receipt',200.00,'INV-SUPP-0002','Receipt - 200 units Paracetamol batch BATCH-2025-118','active',NULL,NULL,NULL,1,'2025-11-10 10:00:00'),(4,2,'sale',-200.00,'DISP-2026-0001','Fully sold to Boots Pharmacy Ltd - batch retained for traceability','active',NULL,NULL,NULL,1,'2026-01-20 11:00:00'),(5,3,'receipt',150.00,'INV-SUPP-0003','Receipt - 150 units Ibuprofen from Alliance Healthcare','active',NULL,NULL,NULL,1,'2026-05-15 09:00:00'),(6,3,'sale',-110.00,'SALE-0140','110 units sold to various customers - see sales orders','active',NULL,NULL,NULL,1,'2026-06-10 10:00:00'),(7,3,'sale',-10.00,'DISP-2026-0003','Dispatched to Lloyds Pharmacy Regional Hub via DISP-2026-0003 - 10 units - buyer own collection','active',NULL,NULL,NULL,1,'2026-07-10 11:00:00'),(8,4,'receipt',300.00,'INV-SUPP-0004','Receipt - 300 units Amoxicillin from AAH Pharma','active',NULL,NULL,NULL,1,'2026-05-20 09:00:00'),(9,4,'sale',-50.00,'SO-2026-0002','Reserved for Lloyds Pharmacy - SO-2026-0002','active',NULL,NULL,NULL,1,'2026-06-19 10:00:00'),(10,5,'receipt',100.00,'INV-SUPP-0005','Receipt - 100 units Co-codamol Schedule 5 from Alliance - CD register #12345','active',NULL,NULL,NULL,1,'2026-06-05 14:00:00'),(11,5,'sale',-40.00,'CD-DISP-001','Dispensed with CD register witness - 40 units to Day Lewis','active',NULL,NULL,NULL,1,'2026-06-15 09:30:00'),(12,6,'receipt',400.00,'INV-SUPP-0006','Receipt - 400 units Atorvastatin from Phoenix Medical','active',NULL,NULL,NULL,1,'2026-06-08 10:30:00'),(13,7,'receipt',80.00,'INV-SUPP-0007','Receipt - 80 units Insulin Glargine cold chain 2-8C - Fridge 1 validated','active',NULL,NULL,NULL,1,'2026-06-12 09:15:00'),(14,7,'sale',-45.00,'DISP-COLD-001','45 units dispatched via cold-chain validated transport - logger SN123','active',NULL,NULL,NULL,1,'2026-06-20 10:00:00'),(15,8,'receipt',500.00,'INV-SUPP-0008','Receipt - 500 units Vitamin D3 from HealthFirst','active',NULL,NULL,NULL,1,'2026-06-10 11:00:00'),(16,9,'receipt',200.00,'INV-SUPP-0009','Receipt - 200 units Omeprazole','active',NULL,NULL,NULL,1,'2026-05-25 09:00:00'),(17,9,'quarantine',0.00,'DEV-2026-001','Quarantined due to temp excursion 12C in Fridge 2 - QA deviation raised','active',NULL,NULL,NULL,1,'2026-06-20 15:00:00'),(18,10,'receipt',60.00,'INV-SUPP-0010','Receipt - 60 units Tramadol Schedule 3 - CD register #12346','active',NULL,NULL,NULL,1,'2026-06-15 15:30:00'),(19,10,'sale',-45.00,'CD-DISP-002','45 units dispensed with witness to Weldricks Pharmacy','active',NULL,NULL,NULL,1,'2026-06-25 11:00:00'),(20,1,'recall',0.00,'REC-2026-0001','Batch marked recalled by formal Recall workflow seed data.','active',NULL,NULL,NULL,1,'2026-07-10 15:00:00'),(21,8,'quarantine',0.00,'FM-2026-0001','Batch quarantined by falsified/counterfeit medicines workflow seed data.','active',NULL,NULL,NULL,1,'2026-07-10 16:00:00'),(22,3,'write_off',0.00,'DEF-2026-0001','Damaged outer pack disposed/written off under defective stock workflow seed data.','active',NULL,NULL,NULL,1,'2026-06-29 12:00:00'),(23,3,'quarantine',0.00,'TE-2026-0001','Temperature excursion quarantine: TE-2026-0001','active',NULL,NULL,NULL,1,'2026-07-16 07:33:09'),(24,3,'write_off',0.00,'TE-2026-0001','RP write-off after TE disposition','active',NULL,NULL,NULL,1,'2026-07-16 07:33:09'),(25,4,'transfer',-1.00,'ST-2026-0002','Transfer from Grovehill to Woodhall','active',NULL,NULL,NULL,1,'2026-07-18 04:42:26'),(26,11,'receipt',1.00,'ST-2026-0002','Transfer receipt from Grovehill','active',NULL,NULL,NULL,1,'2026-07-18 04:42:26'),(27,11,'recall',0.00,'REC-2026-0002','Batch marked recalled: Phase 3b smoke test — mock recall from finder','active',NULL,NULL,NULL,1,'2026-07-18 04:46:01');
/*!40000 ALTER TABLE `stock_batch_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_batches`
--

DROP TABLE IF EXISTS `stock_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_batches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date NOT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `purchase_order_id` int unsigned DEFAULT NULL,
  `delivery_id` int unsigned DEFAULT NULL,
  `goods_receiving_item_id` int unsigned DEFAULT NULL,
  `goods_receiving_id` int unsigned DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `storage_location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity_received` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity_available` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('available','quarantined','sold','transferred','expired','damaged','dead_stock','recalled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `status_changed_at` datetime DEFAULT NULL,
  `status_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `linked_purchase_invoice` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linked_sales_invoice` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linked_dispatch_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sold_to_customer` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Interim free-text customer name - retained for historic traceability, prefer customer_id FK',
  `customer_id` int unsigned DEFAULT NULL COMMENT 'FK to customers.id - proper link added after Customer Master built',
  `sales_order_id` int unsigned DEFAULT NULL COMMENT 'FK to sales_orders.id - proper link added with Sales Order module',
  `dispatch_id` int unsigned DEFAULT NULL COMMENT 'FK to dispatches.id - placeholder for future Dispatch module',
  `sale_date` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_batches_product` (`product_id`),
  KEY `idx_batches_supplier` (`supplier_id`),
  KEY `idx_batches_status` (`status`),
  KEY `idx_batches_expiry` (`expiry_date`),
  KEY `idx_batches_batch_number` (`batch_number`),
  KEY `idx_batches_po` (`purchase_order_id`),
  KEY `idx_batches_delivery` (`delivery_id`),
  KEY `idx_batches_customer` (`customer_id`),
  KEY `idx_batches_sales_order` (`sales_order_id`),
  KEY `idx_batches_dispatch` (`dispatch_id`),
  KEY `fk_batches_created_by` (`created_by`),
  KEY `idx_sb_grn_item` (`goods_receiving_item_id`),
  KEY `idx_sb_grn` (`goods_receiving_id`),
  KEY `idx_stock_batches_site_id` (`site_id`),
  CONSTRAINT `fk_batches_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_delivery` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `dispatches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_batches_sales_order` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_batches_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_stock_batches_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_batches`
--

LOCK TABLES `stock_batches` WRITE;
/*!40000 ALTER TABLE `stock_batches` DISABLE KEYS */;
INSERT INTO `stock_batches` VALUES (1,1,'BATCH-2026-001','2027-06-30',1,NULL,NULL,NULL,NULL,'2026-06-01',1,'Ambient Shelf A1 - Zone 1',500.00,320.00,'recalled',NULL,'Recall REC-2026-0001: Mock MHRA recall test for Paracetamol BATCH-2026-001',NULL,'INV-SUPP-0001',NULL,NULL,NULL,1,1,1,NULL,'Paracetamol - initial GDP traceability seed. Received from Alliance Healthcare, 500 units, 180 sold via SO-2026-0001/DISP-2026-0001. 320 remaining. FEFO expiry Jun 2027.',1,'2026-06-01 09:00:00','2026-07-18 09:23:08'),(2,1,'BATCH-2025-118','2026-08-15',1,NULL,NULL,NULL,NULL,'2025-11-10',1,'Ambient Shelf A1 - Zone 1',200.00,0.00,'sold',NULL,'Fully sold and dispatched',NULL,'INV-SUPP-0002','INV-SALE-0091','DISP-2026-0001','Boots Pharmacy Ltd',1,1,1,'2026-01-20','Fully sold batch kept for traceability - 200 units sold to Boots Pharmacy via SO-2026-0001. Retained per GDP 5-year rule.',1,'2025-11-10 10:00:00','2026-07-18 09:23:08'),(3,2,'BATCH-2026-045','2026-09-01',1,NULL,NULL,NULL,NULL,'2026-05-15',2,'Quarantine Cage',150.00,40.00,'damaged',NULL,'TE quarantine TE-2026-0001',NULL,'INV-SUPP-0003',NULL,NULL,NULL,2,2,2,NULL,'Ibuprofen - cold-chain not required, 150 received, 110 dispatched/sold, 40 remaining. Stored at Grovehill ambient.',1,'2026-05-15 09:00:00','2026-07-18 09:23:08'),(4,3,'BATCH-2026-002','2027-03-15',2,NULL,NULL,NULL,NULL,'2026-05-20',1,'Ambient Shelf C1',300.00,249.00,'available',NULL,NULL,NULL,'INV-SUPP-0004',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Amoxicillin 500mg - antibiotic, requires prescription, 300 received, 50 reserved for Lloyds Pharmacy regional hub.',1,'2026-05-20 09:00:00','2026-07-18 09:23:08'),(5,5,'BATCH-2026-004','2026-11-30',1,NULL,NULL,NULL,NULL,'2026-06-05',1,'Controlled Drugs Cabinet - Schedule 5',100.00,60.00,'available',NULL,NULL,NULL,'INV-SUPP-0005',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Co-codamol Schedule 5 - controlled drug, locked cabinet, register entry #12345. 100 received, 40 dispensed with CD register.',1,'2026-06-05 14:00:00','2026-07-18 09:23:08'),(6,6,'BATCH-2026-005','2027-02-28',3,NULL,NULL,NULL,NULL,'2026-06-08',2,'Ambient Shelf D1',400.00,400.00,'available',NULL,NULL,NULL,'INV-SUPP-0006',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Atorvastatin - statin, high demand, 400 received, full stock available for next large order run.',1,'2026-06-08 10:30:00','2026-07-18 09:23:08'),(7,11,'BATCH-2026-010','2026-10-15',4,NULL,NULL,NULL,NULL,'2026-06-12',2,'Fridge 1 - 2-8C Validated, Logger SN123',80.00,35.00,'available',NULL,NULL,NULL,'INV-SUPP-0007',NULL,NULL,NULL,4,4,3,NULL,'Insulin Glargine - cold chain 2-8C, Fridge 1 validated, logger SN123, daily temp checks 2x/day, 80 received, 45 sold via cold-chain dispatch.',1,'2026-06-12 09:15:00','2026-07-18 09:23:08'),(8,9,'BATCH-2026-008','2027-08-01',5,NULL,NULL,NULL,NULL,'2026-06-10',1,'Ambient Shelf E1 - Vitamins',500.00,480.00,'quarantined',NULL,'Falsified medicine case FM-2026-0001: suspicious packaging / tamper-evident seal',NULL,'INV-SUPP-0008',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Vitamin D3 - OTC, high turnover, 500 received, 20 sold, 480 remaining, no refrigeration.',1,'2026-06-10 11:00:00','2026-07-18 09:23:08'),(9,4,'BATCH-2026-003','2027-01-20',2,NULL,NULL,NULL,NULL,'2026-05-25',1,'Ambient Shelf C2',200.00,0.00,'quarantined',NULL,'Temperature excursion 12C in Fridge 2 on 2026-06-20 - quarantined pending QA review',NULL,'INV-SUPP-0009',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Omeprazole - quarantined due to temp excursion 12°C in Fridge 2 (limit 2-8C). QA deviation DEV-2026-001 raised, awaiting RP decision. Do not dispatch.',1,'2026-05-25 09:00:00','2026-07-18 09:23:08'),(10,12,'BATCH-2026-011','2027-01-31',1,NULL,NULL,NULL,NULL,'2026-06-15',1,'Controlled Drugs Cabinet - Schedule 3',60.00,15.00,'available',NULL,NULL,NULL,'INV-SUPP-0010',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Tramadol Schedule 3 - CD register entry #12346, 60 received, 45 dispensed with witness, 15 remaining, monthly CD audit due.',1,'2026-06-15 15:30:00','2026-07-18 09:23:08'),(11,3,'BATCH-2026-002','2027-03-15',2,NULL,NULL,NULL,NULL,'2026-05-20',1,'Transfer receipt',1.00,1.00,'recalled',NULL,'Recall REC-2026-0002: Phase 3b smoke test — mock recall from finder',NULL,'INV-SUPP-0004',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Created by stock transfer ST-2026-0002',1,'2026-07-18 04:42:26','2026-07-18 09:23:08');
/*!40000 ALTER TABLE `stock_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `transfer_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_site_id` int unsigned DEFAULT NULL,
  `to_site_id` int unsigned DEFAULT NULL,
  `product_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `batch_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `transport_method` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature_requirement` enum('ambient','cold_chain_2_8','frozen','controlled_drug','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ambient',
  `requested_by` int unsigned DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `dispatched_by` int unsigned DEFAULT NULL,
  `received_by` int unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `destination_batch_id` int unsigned DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `status` enum('draft','pending_approval','approved','sent','received','completed','cancelled','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_number` (`transfer_number`),
  KEY `idx_st_batch` (`batch_id`),
  KEY `idx_st_status` (`status`),
  KEY `idx_st_from_site` (`from_site_id`),
  KEY `idx_st_to_site` (`to_site_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
INSERT INTO `stock_transfers` VALUES (1,'ST-2026-0001',1,2,9,8,'BATCH-2026-008','2027-08-01',10.00,'Seed transfer for Grovehill stock balancing / future site setup.','Internal controlled transfer','ambient',1,1,'2026-07-10',1,1,'2026-07-10 10:00:00','2026-07-10 12:00:00',NULL,NULL,'completed',NULL,NULL,1,'2026-07-10 09:30:00','2026-07-18 04:42:26'),(2,'ST-2026-0002',2,1,3,4,'BATCH-2026-002','2027-03-15',1.00,'Phase 3a smoke transfer','Van','ambient',1,1,'2026-07-18',1,1,'2026-07-18 12:42:26','2026-07-18 12:42:26',11,'2026-07-18 04:42:26','completed',NULL,NULL,1,'2026-07-18 04:42:26','2026-07-18 04:42:26');
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `storage_profiles`
--

DROP TABLE IF EXISTS `storage_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `storage_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thermometer-half',
  `colour` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#0d6efd',
  `min_temp_celsius` decimal(5,2) DEFAULT NULL,
  `max_temp_celsius` decimal(5,2) DEFAULT NULL,
  `alarm_low_celsius` decimal(5,2) DEFAULT NULL,
  `alarm_high_celsius` decimal(5,2) DEFAULT NULL,
  `special_instructions` text COLLATE utf8mb4_unicode_ci,
  `source_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_storage_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `storage_profiles`
--

LOCK TABLES `storage_profiles` WRITE;
/*!40000 ALTER TABLE `storage_profiles` DISABLE KEYS */;
INSERT INTO `storage_profiles` VALUES (1,'ambient','Ambient','sun','#6c757d',NULL,NULL,NULL,NULL,'Protect from extremes; follow labelled storage.','Company SOP / product SmPC',10,'active',NULL,NULL,'2026-07-17 17:37:48'),(2,'crt','Controlled Room Temperature','thermometer-half','#198754',15.00,25.00,14.00,26.00,'Monitor as CRT where required by product.','Product SmPC / GDP',20,'active',NULL,NULL,'2026-07-17 17:37:48'),(3,'cool','Cool','snow','#0dcaf0',8.00,15.00,7.00,16.00,'Cool storage band.','Product SmPC',30,'active',NULL,NULL,'2026-07-17 17:37:48'),(4,'refrigerated','Refrigerated (2–8 °C)','snow2','#0d6efd',2.00,8.00,1.50,8.50,'Cold chain; calibrated monitoring required.','GDP / product SmPC',40,'active',NULL,NULL,'2026-07-17 17:37:48'),(5,'frozen','Frozen','moisture','#6610f2',-25.00,-15.00,-26.00,-14.00,'Frozen storage; do not thaw/refreeze unless authorised.','Product SmPC',50,'active',NULL,NULL,'2026-07-17 17:37:48'),(6,'protect_light','Protect from light','brightness-high','#ffc107',NULL,NULL,NULL,NULL,'Keep in original packaging / protected from light.','Product SmPC',60,'active',NULL,NULL,'2026-07-17 17:37:48'),(7,'protect_moisture','Protect from moisture','droplet-half','#20c997',NULL,NULL,NULL,NULL,'Keep container tightly closed.','Product SmPC',70,'active',NULL,NULL,'2026-07-17 17:37:48'),(8,'do_not_freeze','Do not freeze','slash-circle','#dc3545',NULL,NULL,NULL,NULL,'Must not be frozen.','Product SmPC',80,'active',NULL,NULL,'2026-07-17 17:37:48'),(9,'product_specific','Product-specific','file-medical','#fd7e14',NULL,NULL,NULL,NULL,'Use limits from SmPC / MAH instruction only.','Product SmPC',90,'active',NULL,NULL,'2026-07-17 17:37:48');
/*!40000 ALTER TABLE `storage_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_audits`
--

DROP TABLE IF EXISTS `supplier_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_audits` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int unsigned NOT NULL,
  `audit_type` enum('initial_qualification','periodic','for_cause','remote','desk_based','follow_up') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `audit_date` date NOT NULL,
  `next_audit_date` date DEFAULT NULL,
  `auditor_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Name of person conducting audit',
  `auditor_role` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit_scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'What areas were audited',
  `gdp_compliance_score` decimal(5,2) DEFAULT NULL COMMENT 'Percentage score 0-100',
  `gmp_compliance_score` decimal(5,2) DEFAULT NULL,
  `overall_rating` enum('satisfactory','conditional','unsatisfactory','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `findings_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Key findings from audit',
  `critical_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Critical non-conformances (CNCs)',
  `major_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Major non-conformances',
  `minor_findings` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `capa_required` tinyint(1) DEFAULT '0' COMMENT 'Corrective and Preventive Action required?',
  `capa_details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `capa_due_date` date DEFAULT NULL,
  `capa_completed_date` date DEFAULT NULL,
  `capa_status` enum('not_required','open','in_progress','completed','overdue') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'not_required',
  `status` enum('planned','in_progress','report_draft','capa_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'report_draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `closure_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `report_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Internal audit report reference number',
  `follow_up_required` tinyint(1) DEFAULT '0',
  `follow_up_date` date DEFAULT NULL,
  `created_by` int unsigned NOT NULL COMMENT 'user_id',
  `site_id` int unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_sa_site` (`site_id`),
  KEY `idx_sa_status` (`status`),
  CONSTRAINT `supplier_audits_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_audits_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_audits`
--

LOCK TABLES `supplier_audits` WRITE;
/*!40000 ALTER TABLE `supplier_audits` DISABLE KEYS */;
INSERT INTO `supplier_audits` VALUES (1,4,'periodic','2026-06-21','2026-07-23','Gunjan','NHS Admin','test audit',100.00,NULL,'satisfactory','good','none',NULL,NULL,0,NULL,NULL,NULL,'not_required','closed',NULL,NULL,NULL,'Aud-2026-06-21',0,NULL,1,2,'2026-06-21 12:45:02','2026-07-18 16:32:58');
/*!40000 ALTER TABLE `supplier_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_categories`
--

DROP TABLE IF EXISTS `supplier_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '#0d6efd',
  `icon` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'tag',
  `requires_licence` tinyint(1) DEFAULT '0' COMMENT 'Does this category require licence verification?',
  `licence_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. WDA(H), GMP, Specials',
  `sort_order` int DEFAULT '0',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_categories`
--

LOCK TABLES `supplier_categories` WRITE;
/*!40000 ALTER TABLE `supplier_categories` DISABLE KEYS */;
INSERT INTO `supplier_categories` VALUES (1,'Licensed Wholesaler','licensed_wholesaler','Holds a valid Wholesale Dealer Authorisation (WDA(H))','#0d6efd','building',1,'WDA(H)',1,'active',NULL,NULL,'2026-06-21 12:07:19'),(2,'Licensed Manufacturer','licensed_manufacturer','Holds a Manufacturers Authorisation (MA) and GMP certificate','#198754','gear',1,'GMP/MA',2,'active',NULL,NULL,'2026-06-21 12:07:19'),(3,'Pharmacy (Retail)','pharmacy_retail','Registered retail pharmacy (GPhC registered)','#6f42c1','hospital',1,'GPhC',3,'active',NULL,NULL,'2026-06-21 12:07:19'),(4,'Specials Manufacturer','specials_manufacturer','Holds a Specials (MS) licence for unlicensed medicines','#fd7e14','flask',1,'MS Licence',4,'active',NULL,NULL,'2026-06-21 12:07:19'),(5,'Importer','importer','Licensed importer of medicines into the UK','#20c997','arrow-down-circle',1,'Import Licence',5,'active',NULL,NULL,'2026-06-21 12:07:19'),(6,'Broker','broker','Registered medicines broker (MHRA registered)','#6c757d','person-lines-fill',1,'MHRA Broker',6,'active',NULL,NULL,'2026-06-21 12:07:19'),(7,'NHS Framework','nhs_framework','Approved NHS Supply Chain / framework supplier','#0dcaf0','heart-pulse',0,NULL,7,'active',NULL,NULL,'2026-06-21 12:07:19'),(8,'Controlled Drugs','controlled_drugs','Licensed to supply Schedule 2/3 controlled drugs','#dc3545','exclamation-triangle',1,'CD Licence',8,'active',NULL,NULL,'2026-06-21 12:07:19'),(9,'Medical Devices','medical_devices','Registered medical device manufacturer/distributor','#ffc107','activity',1,'UKCA/CE',9,'active',NULL,NULL,'2026-06-21 12:07:19'),(10,'Cold Chain','cold_chain','Provides temperature-controlled cold chain storage/delivery','#0dcaf0','thermometer-snow',0,NULL,10,'active',NULL,NULL,'2026-06-21 12:07:19'),(11,'Distributor','distributor','General pharmaceutical distributor','#495057','truck',0,NULL,11,'active',NULL,NULL,'2026-06-21 12:07:19'),(12,'Hospital Supplier','hospital_supplier','Specialist supplier to NHS/private hospitals','#6610f2','hospital-fill',0,NULL,12,'active',NULL,NULL,'2026-06-21 12:07:19');
/*!40000 ALTER TABLE `supplier_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_category_map`
--

DROP TABLE IF EXISTS `supplier_category_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_category_map` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_scm_supp_cat` (`supplier_id`,`category_id`),
  KEY `category_id` (`category_id`),
  KEY `idx_scm_status` (`status`),
  CONSTRAINT `supplier_category_map_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_category_map_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `supplier_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_category_map`
--

LOCK TABLES `supplier_category_map` WRITE;
/*!40000 ALTER TABLE `supplier_category_map` DISABLE KEYS */;
INSERT INTO `supplier_category_map` VALUES (1,1,1,'active','2026-07-18 12:16:41',NULL),(2,1,2,'active','2026-07-18 12:16:41',NULL),(3,6,3,'active',NULL,NULL),(4,6,4,'active',NULL,NULL),(5,6,10,'active',NULL,NULL),(6,6,12,'active',NULL,NULL);
/*!40000 ALTER TABLE `supplier_category_map` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_invoice_items`
--

DROP TABLE IF EXISTS `supplier_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_invoice_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_mode` enum('stock','manual','pending') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `stock_batch_id` int unsigned DEFAULT NULL,
  `batch_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `list_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `discount_rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `net_unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `legacy_invoice_item_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_invoice_item_legacy` (`legacy_invoice_item_id`),
  KEY `idx_si_items_invoice` (`supplier_invoice_id`),
  KEY `idx_si_items_product` (`product_id`),
  KEY `idx_si_items_batch` (`stock_batch_id`),
  KEY `idx_si_items_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_invoice_items`
--

LOCK TABLES `supplier_invoice_items` WRITE;
/*!40000 ALTER TABLE `supplier_invoice_items` DISABLE KEYS */;
INSERT INTO `supplier_invoice_items` VALUES (1,3,NULL,'Paracetamol 500mg Tablets x 100','pending',NULL,NULL,NULL,50.00,18.50,18.50,0.00,0.0000,0.0000,18.5000,20.00,185.00,925.00,1110.00,NULL,'active',1),(2,3,NULL,'Ibuprofen 400mg Tablets x 84','pending',NULL,NULL,NULL,40.00,14.75,14.75,0.00,0.0000,0.0000,14.7500,20.00,118.00,590.00,708.00,NULL,'active',2),(3,3,NULL,'Amoxicillin 500mg Capsules x 21','pending',NULL,NULL,NULL,30.00,22.00,22.00,0.00,0.0000,0.0000,22.0000,20.00,132.00,660.00,792.00,NULL,'active',3),(4,3,NULL,'Omeprazole 20mg Capsules x 28','pending',NULL,NULL,NULL,20.00,16.25,16.25,0.00,0.0000,0.0000,16.2500,20.00,65.00,325.00,390.00,NULL,'active',4),(5,4,NULL,'Co-codamol 30/500 Tablets x 100','pending',NULL,NULL,NULL,25.00,28.80,28.80,0.00,0.0000,0.0000,28.8000,20.00,144.00,720.00,864.00,NULL,'active',5),(6,4,NULL,'Tramadol 50mg Capsules x 30','pending',NULL,NULL,NULL,20.00,24.00,24.00,0.00,0.0000,0.0000,24.0000,20.00,96.00,480.00,576.00,NULL,'active',6),(7,4,NULL,'Dihydrocodeine 30mg Tablets x 28','pending',NULL,NULL,NULL,15.00,16.00,16.00,0.00,0.0000,0.0000,16.0000,20.00,48.00,240.00,288.00,NULL,'active',7),(8,4,NULL,'Codeine Phosphate 30mg x 28','pending',NULL,NULL,NULL,15.00,24.00,24.00,0.00,0.0000,0.0000,24.0000,20.00,72.00,360.00,432.00,NULL,'active',8),(9,5,NULL,'Vitamin C 1000mg Tablets x 60','pending',NULL,NULL,NULL,100.00,8.50,8.50,0.00,0.0000,0.0000,8.5000,0.00,0.00,850.00,850.00,NULL,'active',9),(10,5,NULL,'Antihistamine 10mg Tablets x 30','pending',NULL,NULL,NULL,80.00,12.00,12.00,0.00,0.0000,0.0000,12.0000,20.00,192.00,960.00,1152.00,NULL,'active',10),(11,5,NULL,'Cold & Flu Relief Capsules x 24','pending',NULL,NULL,NULL,70.00,10.50,10.50,0.00,0.0000,0.0000,10.5000,20.00,147.00,735.00,882.00,NULL,'active',11),(12,5,NULL,'Antacid Tablets x 72','pending',NULL,NULL,NULL,60.00,10.92,10.92,0.00,0.0000,0.0000,10.9200,20.00,131.00,655.00,786.00,NULL,'active',12),(13,6,NULL,'Flucloxacillin 500mg x 28','pending',NULL,NULL,NULL,20.00,19.00,19.00,0.00,0.0000,0.0000,19.0000,20.00,76.00,380.00,456.00,NULL,'active',13),(14,6,NULL,'Cefalexin 500mg Capsules x 28','pending',NULL,NULL,NULL,15.00,22.00,22.00,0.00,0.0000,0.0000,22.0000,20.00,66.00,330.00,396.00,NULL,'active',14),(15,6,NULL,'Erythromycin 250mg Tablets x 28','pending',NULL,NULL,NULL,15.00,16.00,16.00,0.00,0.0000,0.0000,16.0000,20.00,48.00,240.00,288.00,NULL,'active',15),(16,7,NULL,'Atorvastatin 40mg Tablets x 28','pending',NULL,NULL,NULL,30.00,14.00,14.00,0.00,0.0000,0.0000,14.0000,20.00,84.00,420.00,504.00,NULL,'active',16),(17,7,NULL,'Amlodipine 5mg Tablets x 28','pending',NULL,NULL,NULL,25.00,12.00,12.00,0.00,0.0000,0.0000,12.0000,20.00,60.00,300.00,360.00,NULL,'active',17),(18,7,NULL,'Metformin 500mg Tablets x 84','pending',NULL,NULL,NULL,30.00,16.00,16.00,0.00,0.0000,0.0000,16.0000,20.00,96.00,480.00,576.00,NULL,'active',18),(19,8,NULL,'Vitamin D3 1000 IU x 100','pending',NULL,NULL,NULL,100.00,3.90,3.90,0.00,0.0000,0.0000,3.9000,0.00,0.00,390.00,390.00,NULL,'active',19),(20,8,NULL,'Omega-3 Fish Oil 1000mg x 60','pending',NULL,NULL,NULL,50.00,7.80,7.80,0.00,0.0000,0.0000,7.8000,0.00,0.00,390.00,390.00,NULL,'active',20),(21,9,NULL,'amlodipine 10mg tabs','pending',NULL,NULL,NULL,1000.00,0.12,0.12,0.00,0.0000,0.0000,0.1200,20.00,24.00,120.00,144.00,NULL,'active',21),(22,9,NULL,'freestyle libre plus 2','pending',NULL,NULL,NULL,1200.00,37.50,37.50,0.00,0.0000,0.0000,37.5000,20.00,9000.00,45000.00,54000.00,NULL,'active',22);
/*!40000 ALTER TABLE `supplier_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_invoices`
--

DROP TABLE IF EXISTS `supplier_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned NOT NULL,
  `purchase_request_id` int unsigned DEFAULT NULL,
  `goods_receiving_id` int unsigned DEFAULT NULL,
  `supplier_invoice_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'net_30',
  `payment_terms_days` smallint unsigned NOT NULL DEFAULT '30',
  `payment_terms_label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '30 days',
  `received_at` datetime DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `match_status` enum('unmatched','matched','variance','approved_variance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unmatched',
  `expected_net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `variance_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_status` enum('draft','received','pending','part_paid','paid','overdue','cancelled','sent_to_accountant','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `paid_date` date DEFAULT NULL,
  `bank_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_category_id` int unsigned DEFAULT NULL,
  `attachment_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `legacy_invoice_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  UNIQUE KEY `uq_supplier_invoice_legacy` (`legacy_invoice_id`),
  KEY `idx_sinv_supplier` (`supplier_id`),
  KEY `idx_sinv_pr` (`purchase_request_id`),
  KEY `idx_sinv_status` (`payment_status`),
  KEY `idx_supplier_invoice_grn` (`goods_receiving_id`),
  KEY `idx_supplier_invoice_due` (`due_date`,`payment_status`),
  KEY `idx_sinv_site_id` (`site_id`),
  CONSTRAINT `fk_supplier_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_invoices`
--

LOCK TABLES `supplier_invoices` WRITE;
/*!40000 ALTER TABLE `supplier_invoices` DISABLE KEYS */;
INSERT INTO `supplier_invoices` VALUES (1,'SI-2026-0001',1,1,NULL,'SUP-INV-9001','2026-06-18',NULL,'2026-07-18','net_30',30,'30 days',NULL,NULL,185.00,37.00,222.00,'unmatched',0.00,0.00,'pending',NULL,NULL,NULL,'BACS-SUP-9001',2,NULL,'Seed supplier invoice linked to PR-2026-0001.',1,2,'2026-06-18 12:00:00','2026-07-18 12:43:14',NULL),(3,'LEG-1',1,NULL,NULL,'INV-0001','2025-06-01',NULL,'2025-06-30','custom',29,'Legacy due date','2026-06-21 11:45:10',NULL,2500.00,500.00,3000.00,'unmatched',0.00,0.00,'paid',NULL,NULL,NULL,NULL,NULL,NULL,'Regular monthly stock order',1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14',1),(4,'LEG-2',2,NULL,NULL,'INV-0002','2025-06-05',NULL,'2025-07-05','custom',30,'Legacy due date','2026-06-21 11:45:10',NULL,1800.00,360.00,2160.00,'unmatched',0.00,0.00,'pending',NULL,NULL,NULL,NULL,NULL,NULL,'Controlled drugs order - see attached',1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14',2),(5,'LEG-3',3,NULL,NULL,'INV-0003','2025-06-10',NULL,'2025-07-10','custom',30,'Legacy due date','2026-06-21 11:45:10',NULL,3200.00,640.00,3840.00,'unmatched',0.00,0.00,'pending',NULL,NULL,NULL,NULL,NULL,NULL,'OTC product restocking',2,0,'2026-06-21 11:45:10','2026-07-18 12:43:14',3),(6,'LEG-4',4,NULL,NULL,'INV-0004','2025-05-15',NULL,'2025-06-15','custom',31,'Legacy due date','2026-06-21 11:45:10',NULL,950.00,190.00,1140.00,'unmatched',0.00,0.00,'overdue',NULL,NULL,NULL,NULL,NULL,NULL,'Antibiotics batch — urgent',1,2,'2026-06-21 11:45:10','2026-07-18 12:43:14',4),(7,'LEG-5',1,NULL,NULL,'INV-0005','2025-06-15',NULL,'2025-07-15','custom',30,'Legacy due date',NULL,NULL,1200.00,240.00,1440.00,'unmatched',0.00,0.00,'draft',NULL,NULL,NULL,NULL,NULL,NULL,'Provisional order',2,0,'2026-06-21 11:45:10','2026-07-18 12:43:14',5),(8,'LEG-6',5,NULL,NULL,'INV-0006','2025-06-18',NULL,'2025-07-18','custom',30,'Legacy due date','2026-06-21 11:45:10',NULL,780.00,156.00,936.00,'unmatched',0.00,0.00,'pending',NULL,NULL,NULL,NULL,NULL,NULL,'Vitamins and supplements',3,0,'2026-06-21 11:45:10','2026-07-18 12:43:14',6),(9,'LEG-7',2,NULL,NULL,'INV-0007','2026-07-03',NULL,'2026-08-02','custom',30,'Legacy due date',NULL,NULL,45120.00,9024.00,54144.00,'unmatched',0.00,0.00,'draft',NULL,NULL,NULL,NULL,NULL,NULL,'',1,2,'2026-07-03 19:34:10','2026-07-18 12:43:14',7);
/*!40000 ALTER TABLE `supplier_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_licences`
--

DROP TABLE IF EXISTS `supplier_licences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_licences` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int unsigned NOT NULL,
  `licence_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. WDA(H), GMP, GDP, Specials, Import, CD, ISO',
  `licence_number` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `issuing_authority` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. MHRA, Home Office, ISO body',
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `document_ref` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Reference to uploaded document path',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `verified_by` int unsigned DEFAULT NULL COMMENT 'user_id',
  `verified_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `supplier_licences_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_licences`
--

LOCK TABLES `supplier_licences` WRITE;
/*!40000 ALTER TABLE `supplier_licences` DISABLE KEYS */;
/*!40000 ALTER TABLE `supplier_licences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_party_category_map`
--

DROP TABLE IF EXISTS `supplier_party_category_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_party_category_map` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spcm_supp_cat` (`supplier_id`,`category_id`),
  KEY `idx_scm_cat` (`category_id`),
  KEY `idx_spcm_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_party_category_map`
--

LOCK TABLES `supplier_party_category_map` WRITE;
/*!40000 ALTER TABLE `supplier_party_category_map` DISABLE KEYS */;
INSERT INTO `supplier_party_category_map` VALUES (1,1,16,'active','2026-07-18 12:16:41',NULL),(2,1,17,'active','2026-07-18 12:16:41',NULL),(3,6,18,'active',NULL,NULL),(4,6,19,'active',NULL,NULL),(5,6,25,'active',NULL,NULL),(6,6,27,'active',NULL,NULL);
/*!40000 ALTER TABLE `supplier_party_category_map` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trading_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Trading name if different from legal name',
  `contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `postcode` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'United Kingdom',
  `supplier_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'wholesaler',
  `vat_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `company_reg_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Companies House registration number',
  `wda_licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Wholesale Dealers Authorisation (WDA(H)) number',
  `wda_expiry_date` date DEFAULT NULL COMMENT 'WDA licence expiry date',
  `mhra_registration` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'MHRA registration/site number',
  `gmp_certificate_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'GMP certificate number (manufacturers)',
  `gmp_expiry_date` date DEFAULT NULL,
  `gdp_certificate_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'GDP certificate number',
  `gdp_expiry_date` date DEFAULT NULL,
  `specials_licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Specials (MS) licence if applicable',
  `import_licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Import licence number if applicable',
  `controlled_drugs_licence` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Home Office CD licence if applicable',
  `responsible_person_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Named Responsible Person (RP) under HMR 2012',
  `responsible_person_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsible_person_phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualified_person_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Named Qualified Person (QP) - manufacturers only',
  `qualified_person_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registered_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Full registered address (may differ from trading address)',
  `trading_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_credential_id` int unsigned DEFAULT NULL,
  `eudragmdp_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'EudraGMDP database reference',
  `duns_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'D&B DUNS number',
  `iso_certifications` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. ISO 9001, ISO 13485',
  `bank_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_sort_code` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_terms` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '30 days' COMMENT 'e.g. 30 days, 60 days, COD',
  `default_payment_terms_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'net_30',
  `credit_limit` decimal(12,2) DEFAULT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'GBP',
  `approved_status` enum('pending','approved','suspended','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending' COMMENT 'Supplier qualification status',
  `approved_by` int unsigned DEFAULT NULL COMMENT 'user_id who approved',
  `approved_date` date DEFAULT NULL,
  `risk_level` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `risk_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_audit_date` date DEFAULT NULL,
  `next_audit_due` date DEFAULT NULL,
  `nhs_supplier` tinyint(1) DEFAULT '0' COMMENT 'Is this an NHS accredited supplier?',
  `nhs_framework_ref` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blacklisted` tinyint(1) DEFAULT '0',
  `blacklist_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `transport_arrangement` enum('customer_own_vehicle','our_nominated_3pl','customer_nominated_carrier','per_order') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'per_order',
  `preferred_transport_provider_id` int unsigned DEFAULT NULL,
  `transport_ta_id` int unsigned DEFAULT NULL,
  `transport_notes` text COLLATE utf8mb4_unicode_ci,
  `linked_customer_id` int unsigned DEFAULT NULL,
  `onboarding_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `idx_supp_linked_cust` (`linked_customer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Alliance Healthcare UK',NULL,'David Clarke','david.clarke@alliancehealthcare.co.uk','020 7946 0123','1 Vestry Road','Hoddesdon','EN11 0DE','United Kingdom','wholesaler','GB123456789','active',NULL,NULL,'2026-06-21 11:45:10','2026-06-22 03:28:45',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'David','david@nhs.com','4422663355',NULL,NULL,'Emergency contact name','4455223366','emergency@gmail.com','Register address',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','approved',NULL,NULL,'medium',NULL,NULL,NULL,0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL),(2,'AAH Pharmaceuticals',NULL,'Emma Wilson','emma.wilson@aah.co.uk','0121 456 7890','2 Sapphire Park','Bromsgrove','B60 4BN','United Kingdom','wholesaler','GB987654321','active',NULL,NULL,'2026-06-21 11:45:10','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','pending',NULL,NULL,'medium',NULL,NULL,NULL,0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL),(3,'Phoenix Medical Supplies',NULL,'Robert Hughes','r.hughes@phoenix-medical.co.uk','01788 821 821','Unit 1 Phoenix Park','Rugby','CV21 1QN','United Kingdom','wholesaler','GB456123789','active',NULL,NULL,'2026-06-21 11:45:10','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','pending',NULL,NULL,'medium',NULL,NULL,NULL,0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL),(4,'Sigma Pharmaceuticals',NULL,'Linda Patel','l.patel@sigmap.co.uk','0116 234 5678','45 Business Park Drive','Coventry','CV1 2TT','United Kingdom','wholesaler','GB321654987','active',NULL,NULL,'2026-06-21 11:45:10','2026-06-21 18:15:02',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','pending',NULL,NULL,'medium',NULL,'2026-06-21','2026-07-23',0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL),(5,'HealthFirst Distribution',NULL,'Tom Bannister','tbannister@healthfirst.co.uk','01274 123 456','12 Arkwright Way','Bradford','BD1 3PX','United Kingdom','wholesaler','GB654987321','active',NULL,NULL,'2026-06-21 11:45:10','2026-06-21 11:45:10',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','pending',NULL,NULL,'medium',NULL,NULL,NULL,0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL),(6,'MedExpress UK Ltd',NULL,'Caroline Frost','cfrost@medexpress.co.uk','0113 456 7890','7 Interchange 26','Cleckheaton','BD19 4TZ','United Kingdom','wholesaler',NULL,'inactive',NULL,NULL,'2026-06-21 11:45:10','2026-06-22 03:30:49',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Caroline','caroline@gmail.com',NULL,NULL,NULL,NULL,NULL,NULL,'Register address',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'30 days','net_30',NULL,'GBP','approved',NULL,NULL,'low',NULL,NULL,NULL,0,NULL,0,NULL,NULL,'per_order',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_change_logs`
--

DROP TABLE IF EXISTS `system_change_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_change_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `change_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `change_date` date NOT NULL,
  `change_type` enum('feature','bugfix','security','config','deployment','data_fix') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `modules_affected` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `risk_level` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'low',
  `test_evidence` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `change_number` (`change_number`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_change_logs`
--

LOCK TABLES `system_change_logs` WRITE;
/*!40000 ALTER TABLE `system_change_logs` DISABLE KEYS */;
INSERT INTO `system_change_logs` VALUES (1,'CHG-2026-0001','2026-07-10','deployment','Initial GDP portal build handoff','Initial MVC GDP portal modules prepared for staging regression.','All modules','medium','Static preflight pass; PHP/MySQL staging regression pending.',1,'2026-07-10','planned',1,'2026-07-10 23:59:00');
/*!40000 ALTER TABLE `system_change_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tax_categories`
--

DROP TABLE IF EXISTS `tax_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tax_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tax_categories`
--

LOCK TABLES `tax_categories` WRITE;
/*!40000 ALTER TABLE `tax_categories` DISABLE KEYS */;
INSERT INTO `tax_categories` VALUES (1,'Sales income','sales_income','Customer sales income',1,'active',NULL,NULL),(2,'Stock purchase','stock_purchase','Purchases for resale / COGS',2,'active',NULL,NULL),(3,'Repairs and maintenance','repairs_maintenance','Repairs and maintenance',3,'active',NULL,NULL),(4,'IT / hosting','it_hosting','IT hosting and development',4,'active',NULL,NULL),(5,'Transport / courier','transport_courier','Courier and transport',5,'active',NULL,NULL),(6,'Calibration','calibration','Calibration certificates and services',6,'active',NULL,NULL),(7,'Fire safety','fire_safety','Fire safety services',7,'active',NULL,NULL),(8,'Pest control','pest_control','Pest control services',8,'active',NULL,NULL),(9,'Cleaning','cleaning','Cleaning services',9,'active',NULL,NULL),(10,'Equipment / asset purchase','equipment_asset_purchase','Asset purchases',10,'active',NULL,NULL);
/*!40000 ALTER TABLE `tax_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `technical_agreement_responsibilities`
--

DROP TABLE IF EXISTS `technical_agreement_responsibilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `technical_agreement_responsibilities` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `technical_agreement_id` int unsigned NOT NULL,
  `responsibility_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsibility_label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsible_party` enum('aarjay','counterparty','shared','not_applicable') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_applicable',
  `obligation_detail` text COLLATE utf8mb4_unicode_ci,
  `applicable_site_id` int unsigned DEFAULT NULL,
  `applicable_activity` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `required_evidence` text COLLATE utf8mb4_unicode_ci,
  `sla_timescale` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `escalation_contact` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit_right` tinyint(1) NOT NULL DEFAULT '0',
  `acknowledged` tinyint(1) NOT NULL DEFAULT '0',
  `comments` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ta_resp` (`technical_agreement_id`,`responsibility_code`),
  KEY `idx_tar_party` (`responsible_party`),
  KEY `idx_tar_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `technical_agreement_responsibilities`
--

LOCK TABLES `technical_agreement_responsibilities` WRITE;
/*!40000 ALTER TABLE `technical_agreement_responsibilities` DISABLE KEYS */;
INSERT INTO `technical_agreement_responsibilities` VALUES (1,1,'cold_chain_storage','Cold chain storage conditions','aarjay','Maintain qualified storage and temperature control at licensed sites.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,10,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(2,1,'cold_chain_transport','Cold chain transport','counterparty','Provide GDP transport with validated cold chain where contracted.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,20,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(3,1,'temperature_monitoring','Temperature monitoring & excursion notification','shared','Monitor continuously; notify the other party of excursions within agreed SLA.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,30,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(4,1,'goods_receipt','Goods receipt / handover checks','shared','Perform identity, quantity, condition and temperature checks at handover.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,40,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(5,1,'recall_coordination','Recall coordination','shared','Support product recall / withdraw within agreed timescales.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,50,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(6,1,'returns_handling','Returns handling','aarjay','Control authorised returns and quarantine decisions.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,60,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(7,1,'complaint_handling','Complaint handling','shared','Investigate and communicate quality complaints with documented outcome.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,70,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(8,1,'documentation','Documentation & records','shared','Retain attributable GDP records; provide on request for inspection.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,80,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(9,1,'training_competency','Training & competency','aarjay','Ensure staff performing GDP activities are trained and assessed.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,90,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(10,1,'deviation_notification','Deviation / change notification','shared','Notify material deviations and changes affecting product quality.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,100,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(11,1,'falsified_medicines','Falsified medicine suspicion','shared','Quarantine and escalate suspected falsified medicines immediately.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,110,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33'),(12,1,'audit_right','Audit / inspection access','aarjay','Right to audit counterparty GDP activities relevant to this agreement.',NULL,NULL,NULL,NULL,NULL,0,0,NULL,120,'active',NULL,NULL,'2026-07-17 17:55:33','2026-07-17 17:55:33');
/*!40000 ALTER TABLE `technical_agreement_responsibilities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `technical_agreements`
--

DROP TABLE IF EXISTS `technical_agreements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `technical_agreements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `agreement_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `agreement_type` enum('supplier','customer','transport','contractor','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'supplier',
  `party_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int unsigned DEFAULT NULL,
  `customer_id` int unsigned DEFAULT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `signed_copy_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gdp_responsibility_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cold_chain_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `third_party_collection_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `recall_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `returns_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `complaint_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `status` enum('draft','under_review','active','expired','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `agreement_number` (`agreement_number`),
  KEY `idx_ta_type` (`agreement_type`),
  KEY `idx_ta_status` (`status`),
  KEY `idx_ta_site_id` (`site_id`),
  CONSTRAINT `fk_technical_agreements_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `technical_agreements`
--

LOCK TABLES `technical_agreements` WRITE;
/*!40000 ALTER TABLE `technical_agreements` DISABLE KEYS */;
INSERT INTO `technical_agreements` VALUES (1,'TA-2026-0001','transport','APC Overnight GDP Transport',NULL,NULL,1,'2026-07-10','2027-07-10','2028-07-10',NULL,'Customer or AARJAY-arranged GDP-compliant transport responsibilities must be documented at dispatch. Collection date, time, driver/company and consignment evidence are mandatory for buyer-arranged transport.','Validated 2-8C transport required for cold-chain products; logger evidence retained where applicable.','3PL/driver identity and collection evidence recorded on Dispatch.','Contractor must support urgent recall contact and shipment traceability.','Returns must be pre-authorised and quarantined pending QA review.','Transport complaints escalated through Complaints/CAPA where GDP impact exists.',1,'2026-07-10','active',NULL,NULL,1,2,'2026-07-10 22:45:00','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `technical_agreements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `temperature_excursion_batches`
--

DROP TABLE IF EXISTS `temperature_excursion_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `temperature_excursion_batches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `excursion_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `quantity_affected` decimal(12,2) NOT NULL DEFAULT '0.00',
  `storage_location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_status` enum('pending','quarantined','released','destroyed','returned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teb_excursion` (`excursion_id`),
  KEY `idx_teb_batch` (`batch_id`),
  KEY `idx_teb_status` (`status`),
  CONSTRAINT `fk_teb_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_teb_excursion` FOREIGN KEY (`excursion_id`) REFERENCES `temperature_excursions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `temperature_excursion_batches`
--

LOCK TABLES `temperature_excursion_batches` WRITE;
/*!40000 ALTER TABLE `temperature_excursion_batches` DISABLE KEYS */;
INSERT INTO `temperature_excursion_batches` VALUES (1,1,3,2,40.00,'Ambient Shelf B2','Quarantine Cage','destroyed','active',NULL,NULL,NULL,'2026-07-16 07:33:09');
/*!40000 ALTER TABLE `temperature_excursion_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `temperature_excursions`
--

DROP TABLE IF EXISTS `temperature_excursions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `temperature_excursions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `excursion_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `area_equipment` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Room/fridge/vehicle/shipment',
  `asset_id` int unsigned DEFAULT NULL,
  `logger_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_serial` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_calibrated` tinyint(1) NOT NULL DEFAULT '0',
  `storage_requirement` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '2-8C',
  `alarm_threshold_low` decimal(5,2) DEFAULT NULL,
  `alarm_threshold_high` decimal(5,2) DEFAULT NULL,
  `detected_at` datetime NOT NULL,
  `excursion_start` datetime NOT NULL,
  `excursion_end` datetime DEFAULT NULL,
  `duration_minutes` int unsigned DEFAULT NULL,
  `min_temp` decimal(5,2) NOT NULL,
  `max_temp` decimal(5,2) NOT NULL,
  `affected_readings` int unsigned NOT NULL DEFAULT '0',
  `detection_method` enum('logger_alarm','manual','review','mapping','transport','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `recorded_by` int unsigned DEFAULT NULL,
  `immediate_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `suspected_cause` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `root_cause` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `manufacturer_contacted` tinyint(1) NOT NULL DEFAULT '0',
  `supplier_contacted` tinyint(1) NOT NULL DEFAULT '0',
  `stability_evidence` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `quality_impact` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `patient_safety_impact` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `disposition` enum('pending','saleable','not_saleable','mixed','return_to_supplier','destroy') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `disposition_rationale` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `disposition_by` int unsigned DEFAULT NULL,
  `disposition_at` datetime DEFAULT NULL,
  `quarantine_applied` tinyint(1) NOT NULL DEFAULT '0',
  `deviation_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `temperature_review_id` int unsigned DEFAULT NULL,
  `status` enum('open','investigating','pending_rp','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `excursion_number` (`excursion_number`),
  KEY `idx_te_status` (`status`),
  KEY `idx_te_deviation` (`deviation_id`),
  KEY `idx_te_asset` (`asset_id`),
  KEY `idx_te_site_id` (`site_id`),
  CONSTRAINT `fk_te_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `temperature_excursions`
--

LOCK TABLES `temperature_excursions` WRITE;
/*!40000 ALTER TABLE `temperature_excursions` DISABLE KEYS */;
INSERT INTO `temperature_excursions` VALUES (1,'TE-2026-0001',1,'Fridge 1',NULL,'L-TEST',NULL,1,'2-8C',2.00,8.00,'2026-07-16 15:33:09','2026-07-16 13:33:09','2026-07-16 15:33:09',120,1.20,9.50,3,'logger_alarm',1,'Moved stock to backup fridge','Door left ajar',NULL,0,0,'None','Potency risk','Do not supply','not_saleable','No stability data.',1,'2026-07-16 07:33:09',1,NULL,NULL,NULL,'closed',NULL,NULL,'Smoke test',1,'2026-07-16 07:33:09','2026-07-18 10:16:08');
/*!40000 ALTER TABLE `temperature_excursions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `temperature_logs`
--

DROP TABLE IF EXISTS `temperature_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `temperature_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `log_date` date NOT NULL,
  `log_time` time NOT NULL,
  `location` enum('warehouse','cold_room','fridge_1','fridge_2','vehicle','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'warehouse',
  `location_label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_celsius` decimal(5,2) NOT NULL,
  `humidity_percent` decimal(5,2) DEFAULT NULL,
  `recorded_by` int unsigned DEFAULT NULL,
  `equipment_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `out_of_range` tinyint(1) NOT NULL DEFAULT '0',
  `deviation_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_temp_date` (`log_date`),
  KEY `idx_temp_location` (`location`),
  KEY `idx_temp_oor` (`out_of_range`),
  KEY `idx_temp_recorded_by` (`recorded_by`),
  KEY `idx_tl_status` (`status`),
  KEY `idx_tl_site_id` (`site_id`),
  CONSTRAINT `fk_temp_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_temperature_logs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `temperature_logs`
--

LOCK TABLES `temperature_logs` WRITE;
/*!40000 ALTER TABLE `temperature_logs` DISABLE KEYS */;
INSERT INTO `temperature_logs` VALUES (1,'2026-07-18','09:00:00','fridge_1','Fridge 1',5.10,NULL,1,'LOG-1',2,0,'ok','active',NULL,NULL,'2026-07-18 05:59:15'),(2,'2026-07-18','10:00:00','fridge_1','Fridge 1',9.20,NULL,1,'LOG-1',2,1,'DOOR WAS LEFT OPEN FOR WHILE','active',NULL,NULL,'2026-07-18 05:59:15'),(3,'2026-07-18','11:00:00','warehouse','Warehouse',4.00,NULL,1,'LOG-2',2,0,'file','active',NULL,NULL,'2026-07-18 05:59:15');
/*!40000 ALTER TABLE `temperature_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `temperature_mappings`
--

DROP TABLE IF EXISTS `temperature_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `temperature_mappings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `mapping_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_id` int unsigned NOT NULL,
  `fridge_area` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mapping_date` date NOT NULL,
  `mapping_report_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `result` enum('pass','fail','conditional','pending') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `next_mapping_due` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `status` enum('draft','under_review','approved','failed','superseded','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mapping_number` (`mapping_number`),
  KEY `idx_tm_asset` (`asset_id`),
  KEY `idx_tm_due` (`next_mapping_due`),
  KEY `idx_tm_site_id` (`site_id`),
  CONSTRAINT `fk_temperature_mappings_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `temperature_mappings`
--

LOCK TABLES `temperature_mappings` WRITE;
/*!40000 ALTER TABLE `temperature_mappings` DISABLE KEYS */;
INSERT INTO `temperature_mappings` VALUES (1,'MAP-2026-0001',1,'Woodhall Fridge 1','2026-07-01',NULL,1,'pass','2027-07-01','Seed mapping record for Woodhall Fridge 1; report retained in Document Control.',1,'2026-07-10','approved',NULL,NULL,1,1,'2026-07-10 23:50:00','2026-07-18 12:32:23');
/*!40000 ALTER TABLE `temperature_mappings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `temperature_reviews`
--

DROP TABLE IF EXISTS `temperature_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `temperature_reviews` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `review_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `asset_id` int unsigned DEFAULT NULL,
  `logger_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_date` date NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `min_temp` decimal(5,2) NOT NULL DEFAULT '0.00',
  `max_temp` decimal(5,2) NOT NULL DEFAULT '0.00',
  `alarm_count` int unsigned NOT NULL DEFAULT '0',
  `report_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_source` enum('manual','cold_chain_portal','pdf_upload','csv_upload','api_import') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `reviewed_by` int unsigned DEFAULT NULL,
  `reviewed_date` date DEFAULT NULL,
  `deviation_required` tinyint(1) NOT NULL DEFAULT '0',
  `deviation_id` int unsigned DEFAULT NULL,
  `capa_id` int unsigned DEFAULT NULL,
  `status` enum('draft','reviewed','deviation_required','closed','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `review_number` (`review_number`),
  KEY `idx_tr_asset` (`asset_id`),
  KEY `idx_tr_review_date` (`review_date`),
  KEY `idx_tr_deviation` (`deviation_id`),
  KEY `idx_trv_site_id` (`site_id`),
  CONSTRAINT `fk_trv_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `temperature_reviews`
--

LOCK TABLES `temperature_reviews` WRITE;
/*!40000 ALTER TABLE `temperature_reviews` DISABLE KEYS */;
INSERT INTO `temperature_reviews` VALUES (1,'TRV-2026-0001',1,1,'LOG-WH-001','2026-07-10','2026-07-01','2026-07-10',2.80,5.10,0,NULL,'csv_upload',1,'2026-07-10',0,NULL,NULL,'reviewed',NULL,NULL,'Seed cold-chain review for Woodhall Fridge 1.',1,'2026-07-10 23:55:00','2026-07-18 10:16:08');
/*!40000 ALTER TABLE `temperature_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `training_matrix`
--

DROP TABLE IF EXISTS `training_matrix`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `training_matrix` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `role_snapshot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `requirement_type` enum('sop','training','certificate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'training',
  `sop_id` int unsigned DEFAULT NULL,
  `requirement_id` int unsigned DEFAULT NULL,
  `source_rule_id` int unsigned DEFAULT NULL,
  `training_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `refresher_due_date` date DEFAULT NULL,
  `training_provider` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certificate_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certificate_expiry` date DEFAULT NULL,
  `status` enum('required','scheduled','completed','overdue','not_applicable','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'required',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tm_user` (`user_id`),
  KEY `idx_tm_sop` (`sop_id`),
  KEY `idx_tm_status` (`status`),
  KEY `idx_tm_due` (`due_date`),
  KEY `fk_tm_created_by` (`created_by`),
  KEY `idx_tm_site_id` (`site_id`),
  KEY `idx_tm_requirement` (`requirement_id`),
  KEY `idx_tm_source_rule` (`source_rule_id`),
  CONSTRAINT `fk_tm_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tm_sop` FOREIGN KEY (`sop_id`) REFERENCES `sops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_training_matrix_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_matrix`
--

LOCK TABLES `training_matrix` WRITE;
/*!40000 ALTER TABLE `training_matrix` DISABLE KEYS */;
INSERT INTO `training_matrix` VALUES (1,1,'Admin/RP',1,'sop',1,NULL,NULL,'Cold Chain Handling SOP Read & Sign','2026-07-17','2026-07-10','2027-07-10','Internal QA',NULL,NULL,'completed',NULL,NULL,1,'2026-07-10 18:30:00','2026-07-18 07:19:40'),(2,2,'Warehouse Staff',2,'training',NULL,NULL,NULL,'GDP Goods-In and Defective Stock Handling','2026-07-24','2026-07-18','2027-07-24','Internal QA',NULL,NULL,'completed',NULL,NULL,1,'2026-07-10 18:35:00','2026-07-18 07:19:40');
/*!40000 ALTER TABLE `training_matrix` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `training_records`
--

DROP TABLE IF EXISTS `training_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `training_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `matrix_id` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `training_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `training_date` date NOT NULL,
  `trainer_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `training_type` enum('internal','external') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'internal',
  `certificate_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_review_date` date DEFAULT NULL,
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tr_user` (`user_id`),
  KEY `idx_tr_matrix` (`matrix_id`),
  KEY `idx_tr_date` (`training_date`),
  KEY `fk_tr_created_by` (`created_by`),
  KEY `idx_tr_site_id` (`site_id`),
  CONSTRAINT `fk_tr_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tr_matrix` FOREIGN KEY (`matrix_id`) REFERENCES `training_matrix` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_records`
--

LOCK TABLES `training_records` WRITE;
/*!40000 ALTER TABLE `training_records` DISABLE KEYS */;
INSERT INTO `training_records` VALUES (1,1,1,1,'Cold Chain Handling SOP Read & Sign','2026-07-10','QA Manager','internal',NULL,'Admin User e-signature','2027-07-10','completed',NULL,NULL,1,'2026-07-10 18:50:00','2026-07-18 07:19:40'),(2,2,2,2,'GDP Goods-In and Defective Stock Handling','2026-07-18','Internal QA','internal',NULL,NULL,'2027-07-24','completed',NULL,NULL,1,'2026-07-17 17:55:50','2026-07-18 07:19:40');
/*!40000 ALTER TABLE `training_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `training_requirements`
--

DROP TABLE IF EXISTS `training_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `training_requirements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `requirement_type` enum('sop','training','certificate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'training',
  `sop_id` int unsigned DEFAULT NULL,
  `default_due_days` int unsigned NOT NULL DEFAULT '30',
  `refresher_days` int unsigned DEFAULT NULL,
  `status` enum('active','inactive','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tr_req_code` (`code`),
  KEY `idx_tr_req_status` (`status`),
  KEY `idx_tr_req_sop` (`sop_id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_requirements`
--

LOCK TABLES `training_requirements` WRITE;
/*!40000 ALTER TABLE `training_requirements` DISABLE KEYS */;
INSERT INTO `training_requirements` VALUES (1,'GDP-IND','GDP Induction Training','training',NULL,14,365,'active',NULL,NULL,'Initial GDP awareness for all warehouse/office staff',NULL,'2026-07-18 08:01:31','2026-07-18 08:01:31'),(2,'COLD-CHAIN','Cold Chain Handling Awareness','training',NULL,30,365,'active',NULL,NULL,'Required where refrigerated/cold-chain product is handled',NULL,'2026-07-18 08:01:31','2026-07-18 08:01:31'),(3,'SOP-READ','Assigned SOP Read & Sign','sop',NULL,14,NULL,'active',NULL,NULL,'Link a specific SOP when creating the rule/matrix row',NULL,'2026-07-18 08:01:31','2026-07-18 08:01:31');
/*!40000 ALTER TABLE `training_requirements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `training_role_site_rules`
--

DROP TABLE IF EXISTS `training_role_site_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `training_role_site_rules` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'users.role value e.g. staff, rp, manager, admin',
  `site_id` int unsigned DEFAULT NULL COMMENT 'NULL = all sites for this role',
  `requirement_id` int unsigned NOT NULL,
  `status` enum('active','inactive','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tr_rule_role_site_req` (`role_key`,`site_id`,`requirement_id`),
  KEY `idx_tr_rule_req` (`requirement_id`),
  KEY `idx_tr_rule_site` (`site_id`),
  KEY `idx_tr_rule_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_role_site_rules`
--

LOCK TABLES `training_role_site_rules` WRITE;
/*!40000 ALTER TABLE `training_role_site_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `training_role_site_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transport_providers`
--

DROP TABLE IF EXISTS `transport_providers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transport_providers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `provider_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contractor_id` int unsigned DEFAULT NULL,
  `contact_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portal_link` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` enum('pending','approved','conditional','suspended','rejected','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `gdp_declaration_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `licence_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature_capability` enum('ambient','cold_chain_2_8','frozen','controlled_drug','mixed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ambient',
  `collection_responsibility` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `technical_agreement_id` int unsigned DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_number` (`provider_number`),
  KEY `idx_tp_status` (`approval_status`),
  KEY `idx_tp_agreement` (`technical_agreement_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transport_providers`
--

LOCK TABLES `transport_providers` WRITE;
/*!40000 ALTER TABLE `transport_providers` DISABLE KEYS */;
INSERT INTO `transport_providers` VALUES (1,'3PL-2026-0001','APC Overnight GDP Transport',1,'Paul Engineer','service@cooltech.example','020 7000 1111','07700 900111','https://cooltech.example',NULL,'approved',NULL,NULL,NULL,NULL,NULL,'cold_chain_2_8','GDP-compliant collection evidence and temperature-controlled transport required where applicable.',1,'2027-07-10',1,'2026-07-10','Seed transport/3PL record linked to technical agreement.',1,'2026-07-10 23:59:00','2026-07-10 23:59:00');
/*!40000 ALTER TABLE `transport_providers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_site_assignments`
--

DROP TABLE IF EXISTS `user_site_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_site_assignments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `site_id` int unsigned NOT NULL,
  `role_at_site` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','suspended','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_site` (`user_id`,`site_id`),
  KEY `idx_usa_site` (`site_id`),
  KEY `idx_usa_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_site_assignments`
--

LOCK TABLES `user_site_assignments` WRITE;
/*!40000 ALTER TABLE `user_site_assignments` DISABLE KEYS */;
INSERT INTO `user_site_assignments` VALUES (1,1,2,'admin',1,'active',NULL,NULL,NULL,1,'2026-07-18 06:12:14','2026-07-18 06:12:14'),(2,1,1,'rp',0,'active',NULL,NULL,NULL,1,'2026-07-18 06:12:14','2026-07-18 06:12:14'),(3,2,1,'manager',1,'active',NULL,NULL,'Backfilled by migration 027 (site-scoped access).',2,'2026-07-18 06:49:59','2026-07-18 06:49:59'),(4,3,1,'staff',1,'active',NULL,NULL,'Backfilled by migration 027 (site-scoped access).',3,'2026-07-18 06:49:59','2026-07-18 06:49:59'),(5,4,1,'rp',1,'active',NULL,NULL,'Backfilled by migration 027 (site-scoped access).',4,'2026-07-18 06:49:59','2026-07-18 06:49:59');
/*!40000 ALTER TABLE `user_site_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','rp','manager','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin@pharma.com','$2y$12$K.Vv1ACBWmkkz.g3K5aGN.Gz/4gretkerHzJqUvj4Sv9cb3.uzNr6','admin','active',NULL,NULL,0,'2026-06-21 11:45:10'),(2,'Sarah Johnson','sarah@pharma.com','$2y$12$PC8w/Q6vVQ2yXmud7.NC8O6NqK8YCbQTCq/vdNMCfFiDLge9o1Iue','manager','active',NULL,NULL,0,'2026-06-21 11:45:10'),(3,'James Mitchell','james@pharma.com','$2y$12$PC8w/Q6vVQ2yXmud7.NC8O6NqK8YCbQTCq/vdNMCfFiDLge9o1Iue','staff','active',NULL,NULL,0,'2026-06-21 11:45:10'),(4,'Responsible Person','rp@pharma.com','$2y$12$PC8w/Q6vVQ2yXmud7.NC8O6NqK8YCbQTCq/vdNMCfFiDLge9o1Iue','rp','active',NULL,NULL,0,'2026-07-16 06:08:33');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `validation_pack_items`
--

DROP TABLE IF EXISTS `validation_pack_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `validation_pack_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pack_id` int unsigned NOT NULL,
  `section_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `included` tinyint(1) NOT NULL DEFAULT '1',
  `result` enum('pending','pass','fail','na') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `evidence_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_route` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vpi_pack` (`pack_id`),
  KEY `idx_vpi_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `validation_pack_items`
--

LOCK TABLES `validation_pack_items` WRITE;
/*!40000 ALTER TABLE `validation_pack_items` DISABLE KEYS */;
INSERT INTO `validation_pack_items` VALUES (1,1,'urs','URS — User Requirements',1,'pending','Document / link approved URS for the system under test.','/document-control',10,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(2,1,'risk','GxP / GDP risk assessment',1,'pending','Risk rating and controls for computerized system impact on GDP.','/risk-assessment',20,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(3,1,'iq','IQ — Installation Qualification',1,'pending','Environment, config, dependencies and install evidence.','/system-health',30,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(4,1,'oq','OQ — Operational Qualification',1,'pending','Functional tests of critical GDP workflows (QMS, stock, recall, e-sign).','/gdp-gap-analysis',40,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(5,1,'pq','PQ / UAT — Performance / User Acceptance',1,'pending','Business UAT scripts and sign-off evidence.','/workflow-tasks',50,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(6,1,'trace','Requirements traceability matrix',1,'pending','URS IDs mapped to OQ/UAT cases and evidence.','/evidence-attachment',60,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(7,1,'defects','Deviation / defect log',1,'pending','Open defects closed or accepted with rationale before approval.','/deviation',70,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(8,1,'training','Training / SOP impact',1,'pending','Affected SOPs updated and staff trained / signed.','/training-matrix',80,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49'),(9,1,'rp','RP review / release recommendation',1,'pending','Responsible Person review of validation pack (internal).','/mhra-inspection',90,'active',NULL,NULL,'2026-07-18 06:43:49','2026-07-18 06:43:49');
/*!40000 ALTER TABLE `validation_pack_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `validation_packs`
--

DROP TABLE IF EXISTS `validation_packs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `validation_packs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pack_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `validation_type` enum('computerized_system','process','premises','equipment','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'computerized_system',
  `scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `version_under_test` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `change_control_id` int unsigned DEFAULT NULL,
  `prepared_by` int unsigned DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `status` enum('draft','in_progress','reviewed','approved','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vp_number` (`pack_number`),
  KEY `idx_vp_status` (`status`),
  KEY `idx_vp_site` (`site_id`),
  KEY `idx_vp_cc` (`change_control_id`),
  CONSTRAINT `fk_validation_packs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `validation_packs`
--

LOCK TABLES `validation_packs` WRITE;
/*!40000 ALTER TABLE `validation_packs` DISABLE KEYS */;
INSERT INTO `validation_packs` VALUES (1,'VAL-2026-0001','AARJAY GDP Portal — Validation Evidence Pack','AARJAY GDP Compliance Portal','computerized_system','Internal computerized-system validation evidence register covering URS through UAT for the GDP portal. Not a claim of MHRA approval.','v13 / local staging','2026-07-18','2026-07-18',2,NULL,1,NULL,NULL,'draft',NULL,NULL,'Seed pack — complete section results and finalize before any production release gate.',1,'2026-07-18 06:43:49','2026-07-18 12:43:14');
/*!40000 ALTER TABLE `validation_packs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wda_licence_conditions`
--

DROP TABLE IF EXISTS `wda_licence_conditions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wda_licence_conditions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `licence_id` int unsigned NOT NULL,
  `condition_code` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `condition_label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applies` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wda_cond` (`licence_id`,`condition_code`),
  KEY `idx_wda_cond_licence` (`licence_id`),
  KEY `idx_wlc_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wda_licence_conditions`
--

LOCK TABLES `wda_licence_conditions` WRITE;
/*!40000 ALTER TABLE `wda_licence_conditions` DISABLE KEYS */;
INSERT INTO `wda_licence_conditions` VALUES (1,1,'named_sites','Operations limited to named licensed sites',0,NULL,10,'active',NULL,NULL),(2,1,'named_rp','Named Responsible Person / Deputy RP on licence',0,NULL,20,'active',NULL,NULL),(3,1,'procurement','Procurement of medicinal products authorised',0,NULL,30,'active',NULL,NULL),(4,1,'holding','Holding / storage authorised',0,NULL,40,'active',NULL,NULL),(5,1,'supply','Supply / wholesale distribution authorised',0,NULL,50,'active',NULL,NULL),(6,1,'export','Export authorised (if applicable)',0,NULL,60,'active',NULL,NULL),(7,1,'import','Import authorised (if applicable)',0,NULL,70,'active',NULL,NULL),(8,1,'brokering','Brokering authorised (if applicable)',0,NULL,80,'active',NULL,NULL),(9,1,'cold_chain','Cold-chain / refrigerated storage covered',0,NULL,90,'active',NULL,NULL),(10,1,'transport','Transport arrangements under GDP control',0,NULL,100,'active',NULL,NULL),(11,1,'returns','Returns handling authorised',0,NULL,110,'active',NULL,NULL),(12,1,'documentation','Documentation / record-keeping conditions apply',0,NULL,120,'active',NULL,NULL);
/*!40000 ALTER TABLE `wda_licence_conditions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wda_licence_sites`
--

DROP TABLE IF EXISTS `wda_licence_sites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wda_licence_sites` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `licence_id` int unsigned NOT NULL,
  `site_id` int unsigned NOT NULL,
  `status` enum('active','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wda_lic_site` (`licence_id`,`site_id`),
  KEY `idx_wda_lic_site` (`site_id`),
  KEY `idx_wls_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wda_licence_sites`
--

LOCK TABLES `wda_licence_sites` WRITE;
/*!40000 ALTER TABLE `wda_licence_sites` DISABLE KEYS */;
INSERT INTO `wda_licence_sites` VALUES (1,1,1,'active',NULL,NULL),(2,1,2,'active',NULL,NULL);
/*!40000 ALTER TABLE `wda_licence_sites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wda_licences`
--

DROP TABLE IF EXISTS `wda_licences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wda_licences` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int unsigned DEFAULT NULL,
  `licence_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `licence_holder` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `issuing_authority` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `named_rp` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `licence_document` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `conditions_notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','under_variation','suspended','expired','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_wda_company` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wda_licences`
--

LOCK TABLES `wda_licences` WRITE;
/*!40000 ALTER TABLE `wda_licences` DISABLE KEYS */;
INSERT INTO `wda_licences` VALUES (1,1,'WDA(H)-AARJAY-001','AARJAY Healthcare Ltd','MHRA',NULL,'2026-01-01','2027-01-01','2027-01-01',NULL,'Wholesale distribution authorisation scope to be confirmed from licence document.',NULL,'active',NULL,NULL);
/*!40000 ALTER TABLE `wda_licences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workflow_tasks`
--

DROP TABLE IF EXISTS `workflow_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workflow_tasks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `task_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `priority` enum('low','medium','high','critical') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','in_progress','completed','cancelled','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `assigned_to` int unsigned DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `record_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` int unsigned DEFAULT NULL,
  `site_id` int unsigned DEFAULT NULL,
  `completion_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int unsigned DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `auto_emitted` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wt_number` (`task_number`),
  KEY `idx_wt_status` (`status`),
  KEY `idx_wt_assigned` (`assigned_to`),
  KEY `idx_wt_due` (`due_date`),
  KEY `idx_wt_record` (`record_type`,`record_id`),
  KEY `idx_wt_auto` (`auto_emitted`),
  KEY `fk_workflow_tasks_site` (`site_id`),
  CONSTRAINT `fk_workflow_tasks_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workflow_tasks`
--

LOCK TABLES `workflow_tasks` WRITE;
/*!40000 ALTER TABLE `workflow_tasks` DISABLE KEYS */;
INSERT INTO `workflow_tasks` VALUES (1,'TASK-2026-0001','Review My Tasks inbox and assign follow-ups','Seed workflow task — confirm assignees can see this on My Tasks and complete with notes.','medium','open',NULL,NULL,1,'2026-07-25',NULL,NULL,2,NULL,NULL,NULL,'Seeded by migration 022.',0,1,'2026-07-18 06:31:55','2026-07-18 12:32:24'),(2,'TASK-2026-0002','Follow up test CAPA synced','Auto-created follow-up for CAPA TEST.','high','open',NULL,NULL,1,'2026-07-25','capa',1,2,NULL,NULL,NULL,'Auto-emitted by WorkflowTaskEmitter.',1,1,'2026-07-18 07:25:49','2026-07-18 12:32:24');
/*!40000 ALTER TABLE `workflow_tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'aarjay_gdp'
--

--
-- Dumping routines for database 'aarjay_gdp'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-18 12:47:59
