-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for new_ascotinv_db
CREATE DATABASE IF NOT EXISTS `new_ascotinv_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `new_ascotinv_db`;

-- Dumping structure for table new_ascotinv_db.audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `table_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Table being audited',
  `record_id` int unsigned NOT NULL COMMENT 'Primary key of the record',
  `action` enum('CREATE','UPDATE','DELETE','RESTORE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL COMMENT 'User who performed the action',
  `old_values` json DEFAULT NULL COMMENT 'Previous values (for UPDATE/DELETE)',
  `new_values` json DEFAULT NULL COMMENT 'New values (for CREATE/UPDATE)',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IPv4 or IPv6 address',
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Browser user agent string',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_table_record` (`table_name`,`record_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Comprehensive audit trail for all table changes';

-- Dumping data for table new_ascotinv_db.audit_logs: ~0 rows (approximately)
DELETE FROM `audit_logs`;

-- Dumping structure for table new_ascotinv_db.disposal_reports
CREATE TABLE IF NOT EXISTS `disposal_reports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `iirup_number` varchar(50) NOT NULL,
  `wmr_number` varchar(50) NOT NULL,
  `report_date` date NOT NULL,
  `disposal_method` varchar(100) NOT NULL,
  `disposal_approved_by` varchar(100) NOT NULL,
  `certified_inspection_by` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.disposal_reports: ~0 rows (approximately)
DELETE FROM `disposal_reports`;

-- Dumping structure for table new_ascotinv_db.fund_clusters
CREATE TABLE IF NOT EXISTS `fund_clusters` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.fund_clusters: ~3 rows (approximately)
DELETE FROM `fund_clusters`;
INSERT INTO `fund_clusters` (`id`, `code`, `description`) VALUES
	(1, '101', 'Office Funds'),
	(2, '102', 'School Funds');

-- Dumping structure for table new_ascotinv_db.ics_items
CREATE TABLE IF NOT EXISTS `ics_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ics_id` int unsigned NOT NULL,
  `item_id` int unsigned DEFAULT NULL,
  `description` text,
  `property_number` varchar(100) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `unit_cost` decimal(15,2) DEFAULT NULL,
  `total_cost` decimal(15,2) DEFAULT NULL,
  `estimated_useful_life` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ics_id` (`ics_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.ics_items: ~7 rows (approximately)
DELETE FROM `ics_items`;

-- Dumping structure for table new_ascotinv_db.inspections
CREATE TABLE IF NOT EXISTS `inspections` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `inspection_number` varchar(50) DEFAULT NULL,
  `inspection_date` date DEFAULT NULL,
  `inspector_id` int unsigned DEFAULT NULL,
  `inspector_name` varchar(255) DEFAULT NULL,
  `remarks` text,
  `status` varchar(50) DEFAULT 'completed',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_inspector_id` (`inspector_id`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inspections: ~3 rows (approximately)
DELETE FROM `inspections`;
INSERT INTO `inspections` (`id`, `request_id`, `inspection_number`, `inspection_date`, `inspector_id`, `inspector_name`, `remarks`, `status`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 2, NULL, '2025-12-18', NULL, 'Inspector Name', '', 'completed', '2025-12-18 18:20:25', '2025-12-18 18:20:25', NULL, NULL);

-- Dumping structure for table new_ascotinv_db.inspection_acceptance
CREATE TABLE IF NOT EXISTS `inspection_acceptance` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pr_id` int unsigned NOT NULL,
  `iar_number` varchar(50) DEFAULT NULL,
  `supplier_name` varchar(255) DEFAULT NULL,
  `date_received` datetime DEFAULT CURRENT_TIMESTAMP,
  `inspection_status` enum('Pending','Inspected','Accepted','Rejected') DEFAULT 'Pending',
  `sub_inspector` text,
  `inspected_by` int unsigned DEFAULT NULL,
  `accepted_by` int unsigned DEFAULT NULL,
  `rejection_reason` text COMMENT 'Reason for IAR rejection',
  `rejected_by` int unsigned DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `iar_number` (`iar_number`),
  KEY `pr_id` (`pr_id`),
  KEY `inspected_by` (`inspected_by`),
  KEY `accepted_by` (`accepted_by`),
  KEY `idx_iar_rejected_by` (`rejected_by`),
  KEY `idx_deleted_iar` (`deleted_at`),
  KEY `fk_iar_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_iar_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_iar_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inspection_acceptance_ibfk_1` FOREIGN KEY (`pr_id`) REFERENCES `purchase_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inspection_acceptance_ibfk_2` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`id`),
  CONSTRAINT `inspection_acceptance_ibfk_3` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inspection_acceptance: ~10 rows (approximately)
DELETE FROM `inspection_acceptance`;
INSERT INTO `inspection_acceptance` (`id`, `pr_id`, `iar_number`, `supplier_name`, `date_received`, `inspection_status`, `sub_inspector`, `inspected_by`, `accepted_by`, `rejection_reason`, `rejected_by`, `rejected_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 2, 'IAR-2025-0002', 'Test Supplier', '2025-12-18 00:00:00', 'Accepted', NULL, 502, NULL, NULL, NULL, NULL, NULL, NULL);

-- Dumping structure for table new_ascotinv_db.inspection_acceptance_reports
CREATE TABLE IF NOT EXISTS `inspection_acceptance_reports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `iar_number` varchar(50) DEFAULT NULL,
  `iar_date` date DEFAULT NULL,
  `inspector_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inspection_acceptance_reports: ~0 rows (approximately)
DELETE FROM `inspection_acceptance_reports`;

-- Dumping structure for table new_ascotinv_db.inspection_items
CREATE TABLE IF NOT EXISTS `inspection_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `inspection_acceptance_id` int unsigned DEFAULT NULL,
  `iar_id` int unsigned NOT NULL,
  `item_id` int unsigned NOT NULL,
  `pr_item_id` int unsigned DEFAULT NULL,
  `description` text,
  `unit` varchar(20) DEFAULT NULL,
  `quantity_ordered` int NOT NULL DEFAULT '0',
  `quantity_delivered` int NOT NULL DEFAULT '0',
  `quantity_accepted` int DEFAULT NULL,
  `acceptance_status` enum('Accepted','Defective','Rejected') DEFAULT 'Accepted',
  `condition` text,
  `remarks` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inspection_items: ~27 rows (approximately)
DELETE FROM `inspection_items`;
INSERT INTO `inspection_items` (`id`, `inspection_acceptance_id`, `iar_id`, `item_id`, `pr_item_id`, `description`, `unit`, `quantity_ordered`, `quantity_delivered`, `quantity_accepted`, `acceptance_status`, `condition`, `remarks`) VALUES
	(1, 1, 0, 2, NULL, '', '', 0, 1, 1, '', 'Good', '');

-- Dumping structure for table new_ascotinv_db.inspection_scar
CREATE TABLE IF NOT EXISTS `inspection_scar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `inspection_acceptance_id` int unsigned NOT NULL,
  `pr_item_id` int unsigned NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `quantity_delivered` int DEFAULT NULL,
  `quantity_defective` int DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `issued_by` int DEFAULT NULL,
  `status` enum('Pending','Issued') DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inspection_scar: ~1 rows (approximately)
DELETE FROM `inspection_scar`;

-- Dumping structure for table new_ascotinv_db.inventory_custodian_slips
CREATE TABLE IF NOT EXISTS `inventory_custodian_slips` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `ics_number` varchar(50) DEFAULT NULL,
  `ics_date` date DEFAULT NULL,
  `custodian_name` varchar(255) DEFAULT NULL,
  `custodian_position` varchar(255) DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_office_id` (`office_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inventory_custodian_slips: ~5 rows (approximately)
DELETE FROM `inventory_custodian_slips`;

-- Dumping structure for table new_ascotinv_db.inventory_master
CREATE TABLE IF NOT EXISTS `inventory_master` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ris_id` int unsigned NOT NULL DEFAULT '0',
  `description` text NOT NULL,
  `unit_cost` decimal(15,2) DEFAULT NULL,
  `is_ppe` tinyint(1) NOT NULL DEFAULT '0',
  `total_stock` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_deleted_inventory` (`deleted_at`),
  KEY `fk_inventory_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_inventory_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.inventory_master: ~0 rows (approximately)
DELETE FROM `inventory_master`;

-- Dumping structure for table new_ascotinv_db.offices
CREATE TABLE IF NOT EXISTS `offices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `division` varchar(50) DEFAULT 'admin',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.offices: ~37 rows (approximately)
DELETE FROM `offices`;
INSERT INTO `offices` (`id`, `name`, `division`) VALUES
	(1, 'End User Department - IT Office', 'admin'),
	(6, 'Office of the President', 'admin'),
	(7, 'Office of Vice President for Administration, Planning, and Finance', 'admin'),
	(8, 'Office of Vice President for Academic Affairs', 'admin'),
	(9, 'Chief Administrative Office', 'admin'),
	(10, 'Supervising Administrative Office', 'admin'),
	(11, 'Office of Board Secretary', 'admin'),
	(12, 'International, External, & Alumni Services Office', 'admin'),
	(13, 'Legal Affairs Unit', 'admin'),
	(14, 'Office of the College Registrar', 'admin'),
	(15, 'Budget Unit', 'admin'),
	(16, 'Human and Resource Management Unit', 'admin'),
	(17, 'General Services Unit', 'admin'),
	(18, 'Planning Unit', 'admin'),
	(19, 'Internal Auditor Unit', 'admin'),
	(20, 'Accounting Unit', 'admin'),
	(21, 'Cash Unit', 'admin'),
	(22, 'Procurement Unit', 'admin'),
	(23, 'Project Management Unit', 'admin'),
	(24, 'Information Unit', 'admin'),
	(25, 'Information Technology Unit', 'admin'),
	(26, 'Supply Unit', 'admin'),
	(27, 'Casiguran Campus Coordinator', 'admin'),
	(28, 'Guidance and Counseling Office', 'admin'),
	(29, 'Health Services Unit', 'admin'),
	(30, 'College Library', 'admin'),
	(31, 'Extension and Development Office', 'admin'),
	(32, 'Quality Assurance Management Office', 'admin'),
	(33, 'Socio-Cultural Affairs Unit', 'admin'),
	(34, 'National Service Training Program Office', 'admin'),
	(35, 'Gender and Development Office', 'admin'),
	(36, 'Sports Development Office', 'admin'),
	(37, 'Motorpool Unit', 'admin'),
	(38, 'Data Protection Office', 'admin'),
	(39, 'Disaster Risk Reduction Management Office', 'admin'),
	(40, 'Center for Educational Research and Resources Development Services Officer', 'admin'),
	(41, 'Testing and Evaluation Center Officer', 'admin'),
	(42, 'SCHOOL OF FORESTRY AND ENVIRONMENTAL SCIENCE', 'academic');

-- Dumping structure for table new_ascotinv_db.par_items
CREATE TABLE IF NOT EXISTS `par_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `par_id` int unsigned NOT NULL,
  `item_id` int unsigned DEFAULT NULL,
  `description` text,
  `property_number` varchar(100) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `unit_cost` decimal(15,2) DEFAULT NULL,
  `total_cost` decimal(15,2) DEFAULT NULL,
  `date_acquired` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_par_id` (`par_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.par_items: ~3 rows (approximately)
DELETE FROM `par_items`;
INSERT INTO `par_items` (`id`, `par_id`, `item_id`, `description`, `property_number`, `quantity`, `unit`, `unit_cost`, `total_cost`, `date_acquired`, `created_at`) VALUES
	(1, 1, 2, '', 'PAR-2025-0002-001', 1, '', 100000.00, 100000.00, '2025-12-19', '2025-12-19 09:34:26');

-- Dumping structure for table new_ascotinv_db.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used` tinyint(1) DEFAULT '0',
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_email` (`email`),
  KEY `idx_token` (`token`),
  KEY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.password_reset_tokens: ~0 rows (approximately)
DELETE FROM `password_reset_tokens`;

-- Dumping structure for table new_ascotinv_db.property_acknowledgement_receipts
CREATE TABLE IF NOT EXISTS `property_acknowledgement_receipts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `location` text NOT NULL,
  `par_number` varchar(50) DEFAULT NULL,
  `par_date` date DEFAULT NULL,
  `received_by` varchar(255) DEFAULT NULL,
  `issued_by` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `issued_by_position` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.property_acknowledgement_receipts: ~1 rows (approximately)
DELETE FROM `property_acknowledgement_receipts`;
INSERT INTO `property_acknowledgement_receipts` (`id`, `request_id`, `location`, `par_number`, `par_date`, `received_by`, `issued_by`, `issued_by_position`, `office_id`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(1, 2, '1. Test Location', 'PAR-1766107867497', '2025-12-19', '', 'JUNE DL. ESPINOSA ', 'Administrative Officer V ', 11, 'issued', '2025-12-19 09:34:26', '2025-12-19 09:34:26', NULL);

-- Dumping structure for table new_ascotinv_db.property_return_slips
CREATE TABLE IF NOT EXISTS `property_return_slips` (
  `id` int NOT NULL AUTO_INCREMENT,
  `prs_no` varchar(64) NOT NULL,
  `office_id` int NOT NULL,
  `fund_cluster` varchar(64) DEFAULT NULL,
  `place_of_storage` varchar(128) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `purpose` varchar(32) DEFAULT NULL,
  `returned_by` varchar(128) DEFAULT NULL,
  `received_by` varchar(128) DEFAULT NULL,
  `status` varchar(32) DEFAULT 'Pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_id` (`office_id`),
  KEY `prs_no` (`prs_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.property_return_slips: ~0 rows (approximately)
DELETE FROM `property_return_slips`;

-- Dumping structure for table new_ascotinv_db.property_tags
CREATE TABLE IF NOT EXISTS `property_tags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `property_number` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `item_type` enum('ics','par') COLLATE utf8mb4_general_ci NOT NULL COMMENT 'Type of item - ICS or PAR',
  `item_id` int NOT NULL COMMENT 'ID from ics_items or par_items table',
  `request_id` int NOT NULL COMMENT 'Purchase request ID',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `property_number` (`property_number`),
  KEY `idx_property_number` (`property_number`),
  KEY `idx_item_type_id` (`item_type`,`item_id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table new_ascotinv_db.property_tags: ~26 rows (approximately)
DELETE FROM `property_tags`;
INSERT INTO `property_tags` (`id`, `property_number`, `item_type`, `item_id`, `request_id`, `created_at`, `updated_at`) VALUES
	(1, 'PAR-2025-0002-001', 'par', 1, 2, '2025-12-18 17:44:21', '2025-12-18 17:44:21');

-- Dumping structure for table new_ascotinv_db.property_transfer_requests
CREATE TABLE IF NOT EXISTS `property_transfer_requests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ptr_no` varchar(64) DEFAULT NULL,
  `item_id` int DEFAULT NULL,
  `fund_cluster` varchar(64) DEFAULT NULL,
  `from_user_id` int NOT NULL,
  `to_user_id` int NOT NULL,
  `date` date DEFAULT NULL,
  `transfer_type` varchar(32) DEFAULT NULL,
  `transfer_type_others` varchar(128) DEFAULT NULL,
  `status` varchar(32) DEFAULT 'Pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `from_user_id` (`from_user_id`),
  KEY `to_user_id` (`to_user_id`),
  KEY `ptr_no` (`ptr_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.property_transfer_requests: ~1 rows (approximately)
DELETE FROM `property_transfer_requests`;

-- Dumping structure for table new_ascotinv_db.property_transfer_request_items
CREATE TABLE IF NOT EXISTS `property_transfer_request_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ptr_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity` int NOT NULL,
  `condition` varchar(128) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ptr_id` (`ptr_id`),
  CONSTRAINT `property_transfer_request_items_ibfk_1` FOREIGN KEY (`ptr_id`) REFERENCES `property_transfer_requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.property_transfer_request_items: ~0 rows (approximately)
DELETE FROM `property_transfer_request_items`;

-- Dumping structure for table new_ascotinv_db.purchase_requests
CREATE TABLE IF NOT EXISTS `purchase_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `pr_number` varchar(50) DEFAULT NULL,
  `canvassed_total_cost` decimal(15,2) DEFAULT NULL,
  `status` enum('Draft','Pending_Approval','Approved','Declined','Canvassed','Verified','Declined_Cost_High') NOT NULL DEFAULT 'Draft',
  `prepared_by` int unsigned DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `initial_total_cost` decimal(15,2) DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL COMMENT 'Payment terms for PR',
  `supplier_name` varchar(255) DEFAULT NULL,
  `delivery_terms` varchar(255) DEFAULT NULL COMMENT 'Delivery terms for PR',
  `mode_of_procurement` varchar(100) DEFAULT NULL COMMENT 'Mode of procurement method',
  `rejection_reason` text COMMENT 'Reason for PR rejection',
  `remarks` text,
  `rejected_by` int unsigned DEFAULT NULL COMMENT 'User who rejected',
  `rejected_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pr_number` (`pr_number`),
  KEY `request_id` (`request_id`),
  KEY `prepared_by` (`prepared_by`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_rejected_by` (`rejected_by`),
  KEY `idx_deleted_pr` (`deleted_at`),
  KEY `fk_purchase_requests_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_pr_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_requests_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_requests_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_requests_ibfk_2` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`id`),
  CONSTRAINT `purchase_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.purchase_requests: ~23 rows (approximately)
DELETE FROM `purchase_requests`;
INSERT INTO `purchase_requests` (`id`, `request_id`, `pr_number`, `canvassed_total_cost`, `status`, `prepared_by`, `approved_by`, `approved_at`, `created_at`, `initial_total_cost`, `payment_terms`, `supplier_name`, `delivery_terms`, `mode_of_procurement`, `rejection_reason`, `remarks`, `rejected_by`, `rejected_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 3, 'PR-2025-00001', NULL, 'Pending_Approval', 201, NULL, NULL, '2025-12-18 16:41:11', NULL, 'Upon delivery and acceptance', '', '30 days upon receipt of Purchase Order', 'Public Bidding', NULL, '', NULL, NULL, NULL, NULL),
	(2, 2, 'PR-2025-00002', 100000.00, 'Verified', 201, 507, '2025-12-18 17:08:16', '2025-12-18 16:41:24', NULL, 'Upon delivery and acceptance', 'Test Supplier', '30 days upon receipt of Purchase Order', 'Public Bidding', NULL, 'Procurement Verified: Actual cost (₱100000.00) is within budget estimate (₱100000.00). Awaiting delivery.', NULL, NULL, NULL, NULL);

-- Dumping structure for table new_ascotinv_db.receiving_reports
CREATE TABLE IF NOT EXISTS `receiving_reports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pr_id` int unsigned NOT NULL,
  `iar_number` varchar(50) DEFAULT NULL,
  `supplier_name` varchar(255) DEFAULT NULL,
  `date_received` datetime DEFAULT CURRENT_TIMESTAMP,
  `inspection_status` enum('Pending','Inspected','Accepted','Rejected') DEFAULT 'Pending',
  `inspected_by` int unsigned DEFAULT NULL,
  `accepted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `iar_number` (`iar_number`),
  KEY `pr_id` (`pr_id`),
  KEY `inspected_by` (`inspected_by`),
  KEY `accepted_by` (`accepted_by`),
  CONSTRAINT `receiving_reports_ibfk_1` FOREIGN KEY (`pr_id`) REFERENCES `purchase_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `receiving_reports_ibfk_2` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`id`),
  CONSTRAINT `receiving_reports_ibfk_3` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.receiving_reports: ~0 rows (approximately)
DELETE FROM `receiving_reports`;

-- Dumping structure for table new_ascotinv_db.report_of_physical_count_inventory
CREATE TABLE IF NOT EXISTS `report_of_physical_count_inventory` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rpci_number` varchar(50) DEFAULT NULL,
  `count_date` date DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.report_of_physical_count_inventory: ~0 rows (approximately)
DELETE FROM `report_of_physical_count_inventory`;

-- Dumping structure for table new_ascotinv_db.report_of_physical_count_ppe
CREATE TABLE IF NOT EXISTS `report_of_physical_count_ppe` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rpcppe_number` varchar(50) DEFAULT NULL,
  `count_date` date DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.report_of_physical_count_ppe: ~0 rows (approximately)
DELETE FROM `report_of_physical_count_ppe`;

-- Dumping structure for table new_ascotinv_db.report_of_semi_expendable_property_issued
CREATE TABLE IF NOT EXISTS `report_of_semi_expendable_property_issued` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rsepi_number` varchar(50) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `issued_to` varchar(255) DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.report_of_semi_expendable_property_issued: ~0 rows (approximately)
DELETE FROM `report_of_semi_expendable_property_issued`;

-- Dumping structure for table new_ascotinv_db.report_of_supplies_materials_issued
CREATE TABLE IF NOT EXISTS `report_of_supplies_materials_issued` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rsmi_number` varchar(50) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `issued_to` varchar(255) DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `fund_cluster` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.report_of_supplies_materials_issued: ~0 rows (approximately)
DELETE FROM `report_of_supplies_materials_issued`;

-- Dumping structure for table new_ascotinv_db.requests
CREATE TABLE IF NOT EXISTS `requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ris_number` varchar(50) DEFAULT NULL,
  `user_id` int unsigned NOT NULL,
  `office_id` int unsigned NOT NULL,
  `fund_cluster` varchar(50) DEFAULT NULL,
  `purpose` text,
  `status` varchar(50) NOT NULL DEFAULT 'Submitted',
  `division` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'admin',
  `approved_by` int unsigned DEFAULT NULL,
  `validated_by` int unsigned DEFAULT NULL,
  `budget_approved_by` int unsigned DEFAULT NULL,
  `vpaa_approved_by` int unsigned DEFAULT NULL,
  `issued_by` int unsigned DEFAULT NULL,
  `received_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `decline_reason` text COMMENT 'Reason for decline/rejection',
  `declined_by` int unsigned DEFAULT NULL COMMENT 'User who declined',
  `declined_at` datetime DEFAULT NULL COMMENT 'When declined',
  `deleted_at` datetime DEFAULT NULL COMMENT 'Soft delete timestamp',
  `deleted_by` int unsigned DEFAULT NULL COMMENT 'User who deleted',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ris_number` (`ris_number`),
  KEY `user_id` (`user_id`),
  KEY `office_id` (`office_id`),
  KEY `approved_by` (`approved_by`),
  KEY `requests_ibfk_validated_by` (`validated_by`),
  KEY `requests_ibfk_budget_approved_by` (`budget_approved_by`),
  KEY `requests_ibfk_vpaa_approved_by` (`vpaa_approved_by`),
  KEY `idx_declined_by` (`declined_by`),
  KEY `idx_deleted_requests` (`deleted_at`),
  KEY `fk_requests_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_requests_declined_by` FOREIGN KEY (`declined_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_requests_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`),
  CONSTRAINT `requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `requests_ibfk_budget_approved_by` FOREIGN KEY (`budget_approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `requests_ibfk_validated_by` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`),
  CONSTRAINT `requests_ibfk_vpaa_approved_by` FOREIGN KEY (`vpaa_approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.requests: ~3 rows (approximately)
DELETE FROM `requests`;
INSERT INTO `requests` (`id`, `ris_number`, `user_id`, `office_id`, `fund_cluster`, `purpose`, `status`, `division`, `approved_by`, `validated_by`, `budget_approved_by`, `vpaa_approved_by`, `issued_by`, `received_by`, `created_at`, `updated_at`, `decline_reason`, `declined_by`, `declined_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 'RIS-20251218-001', 506, 42, '102', 'for academic purpose', 'Validated', 'academic', NULL, 401, NULL, NULL, NULL, NULL, '2025-12-18 16:01:51', '2025-12-18 16:07:16', NULL, NULL, NULL, NULL, NULL),
	(2, 'RIS-20251218-002', 506, 11, '101', 'the purpose of the stry', 'Items_Issued', 'admin', NULL, 401, NULL, NULL, 401, NULL, '2025-12-18 16:02:47', '2025-12-19 02:13:32', NULL, NULL, NULL, NULL, NULL),
	(3, 'RIS-20251218-003', 506, 42, '102', 'sdsadasdadasdads', 'PR_Created', 'academic', NULL, 401, NULL, NULL, NULL, NULL, '2025-12-18 16:03:09', '2025-12-18 16:41:11', NULL, NULL, NULL, NULL, NULL);

-- Dumping structure for table new_ascotinv_db.request_activities
CREATE TABLE IF NOT EXISTS `request_activities` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `activity_type` varchar(100) DEFAULT NULL,
  `activity_description` text,
  `performed_by` int unsigned DEFAULT NULL,
  `performed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.request_activities: ~0 rows (approximately)
DELETE FROM `request_activities`;

-- Dumping structure for table new_ascotinv_db.request_items
CREATE TABLE IF NOT EXISTS `request_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `description` text NOT NULL,
  `specification` text NOT NULL,
  `unit` varchar(20) NOT NULL,
  `quantity_requested` int NOT NULL,
  `quantity_issued` int DEFAULT '0',
  `quantity_delivered` int DEFAULT NULL,
  `quantity_accepted` int DEFAULT NULL,
  `item_condition` varchar(50) DEFAULT NULL,
  `inspection_remarks` text,
  `estimated_unit_cost` decimal(15,2) DEFAULT NULL,
  `actual_unit_cost` decimal(15,2) DEFAULT NULL,
  `stock_available` enum('Yes','No','Pending') DEFAULT 'Pending',
  `canvassed_unit_cost` decimal(15,2) DEFAULT NULL,
  `is_ppe` tinyint(1) DEFAULT '0',
  `form_type` varchar(50) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  KEY `idx_deleted_items` (`deleted_at`),
  KEY `fk_request_items_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_request_items_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `request_items_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.request_items: ~90 rows (approximately)
DELETE FROM `request_items`;
INSERT INTO `request_items` (`id`, `request_id`, `description`, `specification`, `unit`, `quantity_requested`, `quantity_issued`, `quantity_delivered`, `quantity_accepted`, `item_condition`, `inspection_remarks`, `estimated_unit_cost`, `actual_unit_cost`, `stock_available`, `canvassed_unit_cost`, `is_ppe`, `form_type`, `deleted_at`, `deleted_by`) VALUES
	(1, 1, 'TV', '31 inches', 'pc', 1, 0, NULL, NULL, NULL, NULL, 34000.00, NULL, 'Pending', NULL, 0, NULL, NULL, NULL),
	(2, 2, 'asdad', 'adsadasd', 'pc', 1, 0, 1, 1, 'Good', '', 100000.00, 100000.00, 'Pending', 100000.00, 0, 'PAR', NULL, NULL),
	(3, 3, 'sadasda', 'asdadasdsadas', 'pc', 1, 0, NULL, NULL, NULL, NULL, 3000.00, NULL, 'Pending', NULL, 0, 'ICS', NULL, NULL);

-- Dumping structure for table new_ascotinv_db.request_status_history
CREATE TABLE IF NOT EXISTS `request_status_history` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) DEFAULT NULL,
  `changed_by` int unsigned DEFAULT NULL,
  `changed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `remarks` text,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.request_status_history: ~24 rows (approximately)
DELETE FROM `request_status_history`;
INSERT INTO `request_status_history` (`id`, `request_id`, `old_status`, `new_status`, `changed_by`, `changed_at`, `remarks`) VALUES
	(1, 2, 'Forwarded_to_SPMU', 'Documents_Issued', 401, '2025-12-19 09:34:26', 'SPMU Head processed items and issued documents: PAR'),
	(2, 2, 'Documents_Issued', 'Items_Issued', 401, '2025-12-19 02:13:32', 'Items issued to end user');

-- Dumping structure for table new_ascotinv_db.ris_history
CREATE TABLE IF NOT EXISTS `ris_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL COMMENT 'RIS request ID',
  `from_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Previous status',
  `to_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'New status',
  `action_by` int unsigned NOT NULL COMMENT 'User who performed the action',
  `action_type` enum('STATUS_CHANGE','VALIDATION','APPROVAL','DECLINE','ISSUANCE','TRANSFER','COMPLETION','ARCHIVE','RESTORE','EDIT') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'STATUS_CHANGE',
  `remarks` text COLLATE utf8mb4_unicode_ci COMMENT 'Action remarks/reason (REQUIRED for decline/negative actions)',
  `metadata` json DEFAULT NULL COMMENT 'Additional action metadata (changed fields, attachments, etc)',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_request` (`request_id`),
  KEY `idx_action_by` (`action_by`),
  KEY `idx_to_status` (`to_status`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_ris_history_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ris_history_user` FOREIGN KEY (`action_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Complete history of all RIS movements and status changes';

-- Dumping data for table new_ascotinv_db.ris_history: ~0 rows (approximately)
DELETE FROM `ris_history`;

-- Dumping structure for table new_ascotinv_db.ris_requirements
CREATE TABLE IF NOT EXISTS `ris_requirements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(255) NOT NULL,
  `uploaded_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  CONSTRAINT `ris_requirements_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.ris_requirements: ~9 rows (approximately)
DELETE FROM `ris_requirements`;
INSERT INTO `ris_requirements` (`id`, `request_id`, `filename`, `filepath`, `uploaded_at`) VALUES
	(1, 1, '1766073712_dad5488c367bb8c011c1.pdf', 'uploads/ris_requirements/1766073712_dad5488c367bb8c011c1.pdf', '2025-12-18 16:01:52'),
	(2, 1, '1766073712_8287dff9c8fce7816111.pdf', 'uploads/ris_requirements/1766073712_8287dff9c8fce7816111.pdf', '2025-12-18 16:01:52'),
	(3, 2, '1766073767_5a4c2bee9d8690aac4d8.pdf', 'uploads/ris_requirements/1766073767_5a4c2bee9d8690aac4d8.pdf', '2025-12-18 16:02:47'),
	(4, 2, '1766073767_6ff2b232e7870af1503b.pdf', 'uploads/ris_requirements/1766073767_6ff2b232e7870af1503b.pdf', '2025-12-18 16:02:47'),
	(5, 2, '1766073768_b0910ddbdd71d61227f5.pdf', 'uploads/ris_requirements/1766073768_b0910ddbdd71d61227f5.pdf', '2025-12-18 16:02:48'),
	(6, 2, '1766073768_0c0012dac683c632147c.pdf', 'uploads/ris_requirements/1766073768_0c0012dac683c632147c.pdf', '2025-12-18 16:02:48'),
	(7, 3, '1766073789_323fd46f1785c3b82071.pdf', 'uploads/ris_requirements/1766073789_323fd46f1785c3b82071.pdf', '2025-12-18 16:03:09'),
	(8, 3, '1766073789_35675fbb9b19b72fa9e6.pdf', 'uploads/ris_requirements/1766073789_35675fbb9b19b72fa9e6.pdf', '2025-12-18 16:03:09'),
	(9, 3, '1766073789_9d33e29ee216846619dc.pdf', 'uploads/ris_requirements/1766073789_9d33e29ee216846619dc.pdf', '2025-12-18 16:03:09'),
	(10, 3, '1766073790_ffb7e7b5a761a6239693.pdf', 'uploads/ris_requirements/1766073790_ffb7e7b5a761a6239693.pdf', '2025-12-18 16:03:10'),
	(11, 3, '1766073790_ce5a8371664da3e0a733.pdf', 'uploads/ris_requirements/1766073790_ce5a8371664da3e0a733.pdf', '2025-12-18 16:03:10'),
	(12, 3, '1766073790_532b80fb6eb5b7ad7d83.pdf', 'uploads/ris_requirements/1766073790_532b80fb6eb5b7ad7d83.pdf', '2025-12-18 16:03:10');

-- Dumping structure for table new_ascotinv_db.rpcis
CREATE TABLE IF NOT EXISTS `rpcis` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rpci_no` varchar(50) DEFAULT NULL,
  `fund_cluster` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rpcis: ~1 rows (approximately)
DELETE FROM `rpcis`;
INSERT INTO `rpcis` (`id`, `request_id`, `rpci_no`, `fund_cluster`, `date`, `status`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 2, NULL, NULL, '2025-12-18', 'draft', '2025-12-18 18:08:35', '2025-12-18 18:08:35', NULL, NULL);

-- Dumping structure for table new_ascotinv_db.rpci_items
CREATE TABLE IF NOT EXISTS `rpci_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `rpci_id` int unsigned NOT NULL,
  `item_id` int unsigned NOT NULL,
  `quantity` int unsigned DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `description` text,
  `unit_cost` decimal(15,2) DEFAULT NULL,
  `total_cost` decimal(15,2) DEFAULT NULL,
  `balance_per_card` int DEFAULT NULL,
  `on_hand_per_count` int DEFAULT NULL,
  `shortage_overage_qty` int DEFAULT NULL,
  `remarks` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rpci_id` (`rpci_id`),
  KEY `idx_item_id` (`item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rpci_items: ~11 rows (approximately)
DELETE FROM `rpci_items`;
INSERT INTO `rpci_items` (`id`, `rpci_id`, `item_id`, `quantity`, `unit`, `description`, `unit_cost`, `total_cost`, `balance_per_card`, `on_hand_per_count`, `shortage_overage_qty`, `remarks`, `created_at`) VALUES
	(1, 1, 2, 1, 'pc', 'asdad', 100000.00, 100000.00, 0, 0, 0, NULL, '2025-12-19 02:08:35');

-- Dumping structure for table new_ascotinv_db.rsepi
CREATE TABLE IF NOT EXISTS `rsepi` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rsepi_number` varchar(50) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `issued_to` varchar(255) DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rsepi: ~3 rows (approximately)
DELETE FROM `rsepi`;

-- Dumping structure for table new_ascotinv_db.rsepi_items
CREATE TABLE IF NOT EXISTS `rsepi_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `rsepi_id` int unsigned NOT NULL,
  `item_id` int unsigned DEFAULT NULL,
  `description` text,
  `property_number` varchar(100) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `unit_cost` decimal(15,2) DEFAULT NULL,
  `total_cost` decimal(15,2) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rsepi_id` (`rsepi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rsepi_items: ~7 rows (approximately)
DELETE FROM `rsepi_items`;

-- Dumping structure for table new_ascotinv_db.rsmi
CREATE TABLE IF NOT EXISTS `rsmi` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `rsmi_no` varchar(50) DEFAULT NULL,
  `office_id` int unsigned DEFAULT NULL,
  `fund_cluster_id` int unsigned DEFAULT NULL,
  `date` date DEFAULT NULL,
  `issued_by` int unsigned DEFAULT NULL,
  `issued_by_name` varchar(255) DEFAULT NULL,
  `issued_by_position` varchar(255) DEFAULT NULL,
  `received_by_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_issued_by` (`issued_by`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rsmi: ~1 rows (approximately)
DELETE FROM `rsmi`;
INSERT INTO `rsmi` (`id`, `request_id`, `rsmi_no`, `office_id`, `fund_cluster_id`, `date`, `issued_by`, `issued_by_name`, `issued_by_position`, `received_by_name`, `status`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
	(1, 2, 'RSMI-1766081299621', 11, NULL, '2025-12-18', 201, 'Mark Smith (Admin Aide)', 'Admin Aide Officer', 'Mark Smith (Admin Aide)', 'draft', '2025-12-18 18:08:35', '2025-12-18 18:08:35', NULL, NULL);

-- Dumping structure for table new_ascotinv_db.rsmi_items
CREATE TABLE IF NOT EXISTS `rsmi_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `rsmi_id` int unsigned NOT NULL,
  `item_id` int unsigned NOT NULL,
  `quantity` int unsigned DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `description` text,
  `remarks` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rsmi_id` (`rsmi_id`),
  KEY `idx_item_id` (`item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.rsmi_items: ~11 rows (approximately)
DELETE FROM `rsmi_items`;
INSERT INTO `rsmi_items` (`id`, `rsmi_id`, `item_id`, `quantity`, `unit`, `description`, `remarks`, `created_at`) VALUES
	(1, 1, 2, 1, 'pc', 'asdad', NULL, '2025-12-19 02:08:35');

-- Dumping structure for table new_ascotinv_db.scars
CREATE TABLE IF NOT EXISTS `scars` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL,
  `inspection_id` int unsigned DEFAULT NULL,
  `scar_number` varchar(50) DEFAULT NULL,
  `scar_date` date DEFAULT NULL,
  `supplier_name` varchar(255) DEFAULT NULL,
  `invoice_number` varchar(100) DEFAULT NULL,
  `delivery_receipt` varchar(100) DEFAULT NULL,
  `issue_description` text,
  `action_taken` text,
  `resolved` tinyint(1) DEFAULT '0',
  `resolved_date` date DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_inspection_id` (`inspection_id`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.scars: ~0 rows (approximately)
DELETE FROM `scars`;

-- Dumping structure for table new_ascotinv_db.scar_items
CREATE TABLE IF NOT EXISTS `scar_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `scar_id` int unsigned NOT NULL,
  `item_id` int unsigned DEFAULT NULL,
  `description` text,
  `issue_type` varchar(100) DEFAULT NULL,
  `issue_detail` text,
  `action_required` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_scar_id` (`scar_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.scar_items: ~1 rows (approximately)
DELETE FROM `scar_items`;

-- Dumping structure for table new_ascotinv_db.system_modules
CREATE TABLE IF NOT EXISTS `system_modules` (
  `module_code` varchar(50) NOT NULL,
  `module_name` varchar(100) NOT NULL,
  PRIMARY KEY (`module_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.system_modules: ~6 rows (approximately)
DELETE FROM `system_modules`;
INSERT INTO `system_modules` (`module_code`, `module_name`) VALUES
	('ADMIN_OFFICER', 'Print and issue property tags for the procured items & Issue (IIRUP and WMR)'),
	('BUDGET', 'Budget Office Final Submission'),
	('INSPECTION', 'Inspection & Acceptance Report'),
	('INVENTORY', 'Inventory & Issuance (ICS/PAR/RSMI)'),
	('PROCUREMENT', 'Purchase Request & Approval'),
	('RIS', 'Requisition & Issue Slip'),
	('USER_MGMT', 'User Management (Admin Only)');

-- Dumping structure for table new_ascotinv_db.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `position` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `role` enum('SuperAdmin','VPAA','VPAF','SPMU_Head','AdminAide','Admin_Officer','Procurement','Inspector','Budget','EndUser') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `first_login` tinyint(1) DEFAULT '1' COMMENT 'Flag to check if user is logging in for first time',
  `email_verified` tinyint(1) DEFAULT '0' COMMENT 'Flag to check if email is verified via OTP',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_deleted_users` (`deleted_at`),
  KEY `fk_users_deleted_by` (`deleted_by`),
  KEY `idx_email` (`email`),
  CONSTRAINT `fk_users_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=508 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.users: ~14 rows (approximately)
DELETE FROM `users`;
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `position`, `role`, `is_active`, `created_at`, `deleted_at`, `deleted_by`, `first_login`, `email_verified`, `updated_at`) VALUES
	(100, 'superadmin', 'superadmin@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'System Administrator', 'Administrator', 'SuperAdmin', 1, '2025-11-22 22:27:22', NULL, NULL, 0, 1, '2025-12-18 16:14:14'),
	(101, 'jane.doe', 'jane.doe@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'Jane Doe (End User)', NULL, 'EndUser', 1, '2025-11-22 22:27:22', NULL, NULL, 0, 1, '2025-12-04 15:12:52'),
	(102, 'newuser', NULL, 'test123', 'Test EndUser', NULL, 'EndUser', 1, '2025-12-10 14:02:30', NULL, NULL, 1, 0, '2025-12-10 06:02:30'),
	(103, 'newuser2', NULL, 'test123', 'Test EndUser 2', NULL, 'EndUser', 1, '2025-12-10 14:04:55', NULL, NULL, 1, 0, '2025-12-10 06:04:55'),
	(201, 'mark.smith', 'mark.smith@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'Mark Smith (Admin Aide)', 'Admin Aide Officer', 'AdminAide', 1, '2025-11-22 22:27:22', NULL, NULL, 0, 1, '2025-12-18 16:14:05'),
	(301, 'vpaa.test', 'vpaa.test@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'Dr. Rotaquio (VPAA)', 'VPAA Head', 'VPAA', 1, '2025-11-22 22:27:22', NULL, NULL, 0, 1, '2025-12-18 16:13:49'),
	(401, 'sheryl.t', 'sheryl.t@ascot.edu.ph', '$2y$10$JOqNL6uqzNuwDVBVFlhdzu.47o25zqgxkhISy6Mim8bEbPkxVAzZm', 'Sheryl Tecuico', 'AO (Supply/Property Officer)', 'SPMU_Head', 1, '2025-11-22 22:27:22', NULL, NULL, 0, 1, '2025-12-18 16:11:49'),
	(402, 'budget_officer', 'budget_officer@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'Budget Officer', 'Accountant', 'Budget', 1, '2025-11-24 18:30:40', NULL, NULL, 0, 1, '2025-12-18 16:13:41'),
	(403, 'lor.doe', 'lor.doe@ascot.edu.ph', '$2y$10$7.awohlrB.Gjv7gzpvV0t.kPxnRvG5T8S0bdcveuzBemKqKDrjlt2', 'Loralyn Doe', NULL, 'EndUser', 1, '2025-11-24 23:10:09', NULL, NULL, 0, 1, '2025-12-04 15:12:52'),
	(501, 'procurement', 'procurement@ascot.edu.ph', '$2y$10$7.awohlrB.Gjv7gzpvV0t.kPxnRvG5T8S0bdcveuzBemKqKDrjlt2', 'Procurement Officer', 'Head of Procurment', 'Procurement', 1, '2025-12-03 22:43:21', NULL, NULL, 0, 1, '2025-12-18 16:13:17'),
	(502, 'inspector', 'inspector@ascot.edu.ph', '$2y$10$7.awohlrB.Gjv7gzpvV0t.kPxnRvG5T8S0bdcveuzBemKqKDrjlt2', 'Inspector Name', 'Inspector Team Head', 'Inspector', 1, '2025-12-03 22:43:21', NULL, NULL, 0, 1, '2025-12-18 16:13:04'),
	(505, 'adminoffice@mail.com', 'adminoffice@mail.com', '$2y$10$7.awohlrB.Gjv7gzpvV0t.kPxnRvG5T8S0bdcveuzBemKqKDrjlt2', 'test admin officer', 'Admin Office Head', 'Admin_Officer', 1, '2025-12-06 20:19:32', NULL, NULL, 0, 1, '2025-12-18 16:12:46'),
	(506, 'jommelcabiles.dev', 'jommelcabiles.dev@gmail.com', '$2y$10$QGCg7eNMts8tqrCnHwHYIea2EBAtJl9BThEkRe2K75veZJF3lcKWq', 'jommel cabiles', 'IT Professor Faculty', 'EndUser', 1, '2025-12-10 21:57:21', NULL, NULL, 0, 1, '2025-12-18 16:12:10'),
	(507, 'vpaf.test', 'vpaf@ascot.edu.ph', '$2y$10$64JaQLadx3BNNN3YkxaNJunURrjKU4/9Qm6T4t1bvY6gXQkv9Bu8G', 'Test Vpaf', 'VPAF Staff', 'VPAF', 1, '2025-12-18 23:53:51', NULL, NULL, 0, 1, '2025-12-18 16:12:35');

-- Dumping structure for table new_ascotinv_db.user_login_history
CREATE TABLE IF NOT EXISTS `user_login_history` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `email` varchar(255) NOT NULL,
  `login_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `status` enum('success','failed','otp_pending') DEFAULT 'success',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_email` (`email`),
  CONSTRAINT `user_login_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.user_login_history: ~0 rows (approximately)
DELETE FROM `user_login_history`;

-- Dumping structure for table new_ascotinv_db.user_otps
CREATE TABLE IF NOT EXISTS `user_otps` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `purpose` enum('email_verification','password_reset','first_login') DEFAULT 'first_login',
  `expires_at` timestamp NOT NULL,
  `verified` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_otp_code` (`otp_code`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `user_otps_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.user_otps: ~2 rows (approximately)
DELETE FROM `user_otps`;

-- Dumping structure for table new_ascotinv_db.user_permissions
CREATE TABLE IF NOT EXISTS `user_permissions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `module_code` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `module_code` (`module_code`),
  CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_permissions_ibfk_2` FOREIGN KEY (`module_code`) REFERENCES `system_modules` (`module_code`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table new_ascotinv_db.user_permissions: ~19 rows (approximately)
DELETE FROM `user_permissions`;
INSERT INTO `user_permissions` (`id`, `user_id`, `module_code`) VALUES
	(1, 201, 'PROCUREMENT'),
	(2, 201, 'INSPECTION'),
	(3, 201, 'INVENTORY'),
	(4, 301, 'PROCUREMENT'),
	(8, 101, 'RIS'),
	(9, 100, 'RIS'),
	(10, 100, 'PROCUREMENT'),
	(11, 100, 'INSPECTION'),
	(12, 100, 'INVENTORY'),
	(13, 100, 'BUDGET'),
	(14, 100, 'USER_MGMT'),
	(15, 402, 'BUDGET'),
	(16, 403, 'RIS'),
	(23, 401, 'RIS'),
	(24, 401, 'PROCUREMENT'),
	(25, 401, 'INSPECTION'),
	(26, 401, 'INVENTORY'),
	(27, 401, 'BUDGET'),
	(28, 401, 'USER_MGMT'),
	(29, 505, 'ADMIN_OFFICER');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
