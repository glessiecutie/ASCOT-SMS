-- =====================================================================
-- PHASE 1: AUDIT & COMPLIANCE MIGRATION
-- Database Restructuring - Part 1
-- Date: 2025-12-03
-- Purpose: Add audit trail, soft deletes, and workflow tracking
-- Downtime: NONE (additive changes only)
-- =====================================================================

USE `new_ascotinv_db`;

-- =====================================================================
-- 1. AUDIT LOG TABLE
-- Track all changes to critical tables
-- =====================================================================

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `table_name` varchar(100) NOT NULL COMMENT 'Table being audited',
  `record_id` int unsigned NOT NULL COMMENT 'Primary key of the record',
  `action` enum('CREATE','UPDATE','DELETE','RESTORE') NOT NULL,
  `user_id` int unsigned NOT NULL COMMENT 'User who performed the action',
  `old_values` json DEFAULT NULL COMMENT 'Previous values (for UPDATE/DELETE)',
  `new_values` json DEFAULT NULL COMMENT 'New values (for CREATE/UPDATE)',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IPv4 or IPv6 address',
  `user_agent` varchar(255) DEFAULT NULL COMMENT 'Browser user agent string',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_table_record` (`table_name`, `record_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Comprehensive audit trail for all table changes';

-- =====================================================================
-- 2. RIS HISTORY TRACKING TABLE
-- Comprehensive history of every RIS movement/status change
-- =====================================================================

CREATE TABLE IF NOT EXISTS `ris_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int unsigned NOT NULL COMMENT 'RIS request ID',
  `from_status` varchar(50) DEFAULT NULL COMMENT 'Previous status',
  `to_status` varchar(50) NOT NULL COMMENT 'New status',
  `action_by` int unsigned NOT NULL COMMENT 'User who performed the action',
  `action_type` enum('STATUS_CHANGE','VALIDATION','APPROVAL','DECLINE','ISSUANCE','TRANSFER','COMPLETION','ARCHIVE','RESTORE','EDIT') NOT NULL DEFAULT 'STATUS_CHANGE',
  `remarks` text DEFAULT NULL COMMENT 'Action remarks/reason (REQUIRED for decline/negative actions)',
  `metadata` json DEFAULT NULL COMMENT 'Additional action metadata (changed fields, attachments, etc)',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_request` (`request_id`),
  KEY `idx_action_by` (`action_by`),
  KEY `idx_to_status` (`to_status`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_ris_history_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ris_history_user` FOREIGN KEY (`action_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Complete history of all RIS movements and status changes';

-- =====================================================================
-- 3. ADD REMARKS AND SOFT DELETE COLUMNS TO CRITICAL TABLES
-- =====================================================================

-- Add decline remarks AND soft delete to requests table (combined to avoid duplicate ALTER)
ALTER TABLE `requests` 
  ADD COLUMN `decline_reason` text DEFAULT NULL COMMENT 'Reason for decline/rejection',
  ADD COLUMN `declined_by` int unsigned DEFAULT NULL COMMENT 'User who declined',
  ADD COLUMN `declined_at` datetime DEFAULT NULL COMMENT 'When declined',
  ADD COLUMN `deleted_at` datetime DEFAULT NULL COMMENT 'Soft delete timestamp',
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL COMMENT 'User who deleted';

ALTER TABLE `requests`
  ADD KEY `idx_declined_by` (`declined_by`),
  ADD KEY `idx_deleted_requests` (`deleted_at`);
  
ALTER TABLE `requests`
  ADD CONSTRAINT `fk_requests_declined_by` FOREIGN KEY (`declined_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_requests_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add rejection remarks AND soft delete to purchase_requests table (combined)
ALTER TABLE `purchase_requests` 
  ADD COLUMN `rejection_reason` text DEFAULT NULL COMMENT 'Reason for PR rejection',
  ADD COLUMN `rejected_by` int unsigned DEFAULT NULL COMMENT 'User who rejected',
  ADD COLUMN `rejected_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;

ALTER TABLE `purchase_requests`
  ADD KEY `idx_rejected_by` (`rejected_by`),
  ADD KEY `idx_deleted_pr` (`deleted_at`);
  
ALTER TABLE `purchase_requests`
  ADD CONSTRAINT `fk_pr_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_purchase_requests_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add rejection remarks AND soft delete to inspection_acceptance_reports table (combined)
ALTER TABLE `inspection_acceptance_reports` 
  ADD COLUMN `rejection_reason` text DEFAULT NULL COMMENT 'Reason for IAR rejection',
  ADD COLUMN `rejected_by` int unsigned DEFAULT NULL,
  ADD COLUMN `rejected_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;

ALTER TABLE `inspection_acceptance_reports`
  ADD KEY `idx_iar_rejected_by` (`rejected_by`),
  ADD KEY `idx_deleted_iar` (`deleted_at`);
  
ALTER TABLE `inspection_acceptance_reports`
  ADD CONSTRAINT `fk_iar_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_iar_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- =====================================================================
-- 4. ADD SOFT DELETE COLUMNS TO OTHER TABLES
-- =====================================================================

-- Add soft delete to request_items table
ALTER TABLE `request_items` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_items` (`deleted_at`);
  
ALTER TABLE `request_items`
  ADD CONSTRAINT `fk_request_items_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to inventory_master table
ALTER TABLE `inventory_master` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_inventory` (`deleted_at`);
  
ALTER TABLE `inventory_master`
  ADD CONSTRAINT `fk_inventory_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to rsmi table
ALTER TABLE `rsmi` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_rsmi` (`deleted_at`);
  
ALTER TABLE `rsmi`
  ADD CONSTRAINT `fk_rsmi_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to inventory_custodian_slips table
ALTER TABLE `inventory_custodian_slips` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_ics` (`deleted_at`);
  
ALTER TABLE `inventory_custodian_slips`
  ADD CONSTRAINT `fk_ics_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to property_acknowledgement_receipts table
ALTER TABLE `property_acknowledgement_receipts` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_par` (`deleted_at`);
  
ALTER TABLE `property_acknowledgement_receipts`
  ADD CONSTRAINT `fk_par_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to users table
ALTER TABLE `users` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL,
  ADD KEY `idx_deleted_users` (`deleted_at`);
  
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- =====================================================================
-- 5. WORKFLOW MANAGEMENT TABLES
-- Centralized workflow state machine
-- =====================================================================

CREATE TABLE IF NOT EXISTS `workflow_definitions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `workflow_code` varchar(50) NOT NULL COMMENT 'RIS, PR, IAR, etc.',
  `workflow_name` varchar(100) NOT NULL,
  `description` text,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_workflow_code` (`workflow_code`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Workflow type definitions';

CREATE TABLE IF NOT EXISTS `workflow_states` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `workflow_id` int unsigned NOT NULL,
  `state_code` varchar(50) NOT NULL COMMENT 'Submitted, Validated, etc.',
  `state_name` varchar(100) NOT NULL,
  `description` text,
  `is_initial` tinyint(1) DEFAULT 0 COMMENT 'Starting state',
  `is_final` tinyint(1) DEFAULT 0 COMMENT 'Ending state',
  `color` varchar(20) DEFAULT NULL COMMENT 'UI display color',
  `icon` varchar(50) DEFAULT NULL COMMENT 'UI display icon',
  `sort_order` int DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_workflow_state` (`workflow_id`, `state_code`),
  KEY `idx_workflow` (`workflow_id`),
  KEY `idx_initial` (`is_initial`),
  KEY `idx_final` (`is_final`),
  CONSTRAINT `fk_states_workflow` FOREIGN KEY (`workflow_id`) 
    REFERENCES `workflow_definitions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Workflow state definitions';

CREATE TABLE IF NOT EXISTS `workflow_transitions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `workflow_id` int unsigned NOT NULL,
  `from_state_id` int unsigned NOT NULL,
  `to_state_id` int unsigned NOT NULL,
  `action_name` varchar(100) NOT NULL COMMENT 'Validate, Approve, Reject, etc.',
  `required_role` varchar(50) DEFAULT NULL COMMENT 'Role required to perform action',
  `requires_reason` tinyint(1) DEFAULT 0 COMMENT 'Must provide reason/note',
  `is_automatic` tinyint(1) DEFAULT 0 COMMENT 'System-triggered transition',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_transition` (`workflow_id`, `from_state_id`, `to_state_id`, `action_name`),
  KEY `idx_workflow` (`workflow_id`),
  KEY `idx_from` (`from_state_id`),
  KEY `idx_to` (`to_state_id`),
  CONSTRAINT `fk_transitions_workflow` FOREIGN KEY (`workflow_id`) 
    REFERENCES `workflow_definitions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transitions_from` FOREIGN KEY (`from_state_id`) 
    REFERENCES `workflow_states` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transitions_to` FOREIGN KEY (`to_state_id`) 
    REFERENCES `workflow_states` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Valid workflow state transitions';

CREATE TABLE IF NOT EXISTS `workflow_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `workflow_id` int unsigned NOT NULL,
  `record_table` varchar(100) NOT NULL COMMENT 'requests, purchase_requests, etc.',
  `record_id` int unsigned NOT NULL,
  `from_state_id` int unsigned DEFAULT NULL,
  `to_state_id` int unsigned NOT NULL,
  `transition_id` int unsigned DEFAULT NULL,
  `action_by` int unsigned NOT NULL,
  `action_reason` text,
  `action_date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_record` (`record_table`, `record_id`),
  KEY `idx_workflow` (`workflow_id`),
  KEY `idx_states` (`from_state_id`, `to_state_id`),
  KEY `idx_action_by` (`action_by`),
  KEY `idx_date` (`action_date`),
  CONSTRAINT `fk_history_workflow` FOREIGN KEY (`workflow_id`) 
    REFERENCES `workflow_definitions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_from` FOREIGN KEY (`from_state_id`) 
    REFERENCES `workflow_states` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_history_to` FOREIGN KEY (`to_state_id`) 
    REFERENCES `workflow_states` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_action_by` FOREIGN KEY (`action_by`) 
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Historical record of all workflow state changes';

-- =====================================================================
-- 4. SEED INITIAL WORKFLOW DATA
-- =====================================================================

-- Insert workflow definitions
INSERT INTO `workflow_definitions` (`workflow_code`, `workflow_name`, `description`) VALUES
('RIS', 'Requisition & Issue Slip', 'End-to-end RIS workflow from submission to completion'),
('PR', 'Purchase Request', 'Purchase request approval workflow'),
('IAR', 'Inspection & Acceptance Report', 'Item inspection and acceptance workflow'),
('ISSUANCE', 'Item Issuance', 'RSMI/ICS/PAR issuance workflow'),
('PROPERTY', 'Property Management', 'Property transfer and return workflow'),
('DISPOSAL', 'Disposal Management', 'Unserviceable property disposal workflow')
ON DUPLICATE KEY UPDATE `workflow_name` = VALUES(`workflow_name`);

-- Insert RIS workflow states
INSERT INTO `workflow_states` (`workflow_id`, `state_code`, `state_name`, `is_initial`, `is_final`, `color`, `icon`, `sort_order`) 
SELECT id, 'Submitted', 'Submitted', 1, 0, 'blue', 'send', 1 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Validated', 'Validated', 0, 0, 'teal', 'verified', 2 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'PR_Created', 'PR Created', 0, 0, 'purple', 'description', 3 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'VPAA_Signed', 'VPAA Signed', 0, 0, 'deep-purple', 'approval', 4 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Proceed_to_Purchase', 'Proceed to Purchase', 0, 0, 'indigo', 'shopping_cart', 5 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'For_Inspection', 'For Inspection', 0, 0, 'orange', 'search', 6 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Items_Preparation', 'Items Preparation', 0, 0, 'amber', 'inventory_2', 7 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Documents_Issued', 'Documents Issued', 0, 0, 'lime', 'assignment_turned_in', 8 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Items_Issued', 'Items Issued', 0, 0, 'green', 'local_shipping', 9 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Sent_to_Budget', 'Sent to Budget', 0, 0, 'cyan', 'send', 10 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Received_by_Budget', 'Received by Budget', 0, 0, 'light-blue', 'receipt_long', 11 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Completed', 'Completed', 0, 1, 'green', 'check_circle', 12 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
UNION ALL
SELECT id, 'Declined', 'Declined', 0, 1, 'red', 'cancel', 13 FROM `workflow_definitions` WHERE `workflow_code` = 'RIS'
ON DUPLICATE KEY UPDATE `state_name` = VALUES(`state_name`);

-- Insert PR workflow states
INSERT INTO `workflow_states` (`workflow_id`, `state_code`, `state_name`, `is_initial`, `is_final`, `color`, `icon`, `sort_order`) 
SELECT id, 'Draft', 'Draft', 1, 0, 'grey', 'edit', 1 FROM `workflow_definitions` WHERE `workflow_code` = 'PR'
UNION ALL
SELECT id, 'Pending_Approval', 'Pending Approval', 0, 0, 'amber', 'pending', 2 FROM `workflow_definitions` WHERE `workflow_code` = 'PR'
UNION ALL
SELECT id, 'Approved', 'Approved', 0, 1, 'green', 'check_circle', 3 FROM `workflow_definitions` WHERE `workflow_code` = 'PR'
UNION ALL
SELECT id, 'Declined', 'Declined', 0, 1, 'red', 'cancel', 4 FROM `workflow_definitions` WHERE `workflow_code` = 'PR'
UNION ALL
SELECT id, 'Cancelled', 'Cancelled', 0, 1, 'grey', 'block', 5 FROM `workflow_definitions` WHERE `workflow_code` = 'PR'
ON DUPLICATE KEY UPDATE `state_name` = VALUES(`state_name`);

-- Insert IAR workflow states
INSERT INTO `workflow_states` (`workflow_id`, `state_code`, `state_name`, `is_initial`, `is_final`, `color`, `icon`, `sort_order`) 
SELECT id, 'Pending', 'Pending', 1, 0, 'grey', 'schedule', 1 FROM `workflow_definitions` WHERE `workflow_code` = 'IAR'
UNION ALL
SELECT id, 'Inspected', 'Inspected', 0, 0, 'blue', 'fact_check', 2 FROM `workflow_definitions` WHERE `workflow_code` = 'IAR'
UNION ALL
SELECT id, 'Accepted', 'Accepted', 0, 1, 'green', 'verified_user', 3 FROM `workflow_definitions` WHERE `workflow_code` = 'IAR'
UNION ALL
SELECT id, 'Partial', 'Partial Acceptance', 0, 0, 'orange', 'warning', 4 FROM `workflow_definitions` WHERE `workflow_code` = 'IAR'
UNION ALL
SELECT id, 'Rejected', 'Rejected', 0, 1, 'red', 'error', 5 FROM `workflow_definitions` WHERE `workflow_code` = 'IAR'
ON DUPLICATE KEY UPDATE `state_name` = VALUES(`state_name`);

-- =====================================================================
-- 5. CREATE INDEXES FOR PERFORMANCE
-- =====================================================================

-- Optimize audit log queries
ALTER TABLE `audit_logs` ADD INDEX `idx_table_user_date` (`table_name`, `user_id`, `created_at`);

-- Optimize workflow history queries
ALTER TABLE `workflow_history` ADD INDEX `idx_workflow_record_date` (`workflow_id`, `record_table`, `record_id`, `action_date`);

-- =====================================================================
-- MIGRATION COMPLETE
-- =====================================================================

-- Verify table creation
SELECT 
    'audit_logs' as table_name, 
    COUNT(*) as record_count 
FROM audit_logs
UNION ALL
SELECT 'workflow_definitions', COUNT(*) FROM workflow_definitions
UNION ALL
SELECT 'workflow_states', COUNT(*) FROM workflow_states
UNION ALL
SELECT 'workflow_history', COUNT(*) FROM workflow_history;

-- Show soft delete columns added
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    DATA_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'new_ascotinv_db'
    AND COLUMN_NAME IN ('deleted_at', 'deleted_by')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- =====================================================================
-- ROLLBACK SCRIPT (if needed)
-- =====================================================================

-- To rollback this migration, run:
/*
ALTER TABLE `requests` DROP FOREIGN KEY `fk_requests_deleted_by`;
ALTER TABLE `requests` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;

ALTER TABLE `request_items` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `purchase_requests` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `inspection_acceptance_reports` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `inventory_master` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `rsmi` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `inventory_custodian_slips` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `property_acknowledgement_receipts` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;
ALTER TABLE `users` DROP COLUMN `deleted_at`, DROP COLUMN `deleted_by`;

DROP TABLE IF EXISTS `workflow_history`;
DROP TABLE IF EXISTS `workflow_transitions`;
DROP TABLE IF EXISTS `workflow_states`;
DROP TABLE IF EXISTS `workflow_definitions`;
DROP TABLE IF EXISTS `audit_logs`;
*/
