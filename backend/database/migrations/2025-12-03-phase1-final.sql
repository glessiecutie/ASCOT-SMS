-- =====================================================================
-- PHASE 1: FINAL MIGRATION (adds ONLY what's actually missing)
-- Database Restructuring - Part 1 (Final Execution)
-- Date: 2025-12-03
-- =====================================================================

USE `new_ascotinv_db`;

-- Current state verified:
-- - audit_logs: EXISTS ✓
-- - ris_history: EXISTS ✓
-- - requests: ALL columns exist (decline_reason, declined_by, declined_at, deleted_at, deleted_by) ✓
-- - purchase_requests: Has rejection_* columns but MISSING deleted_at/deleted_by ✗
-- - inspection_acceptance: MISSING all 5 columns ✗
-- - Other tables: MISSING soft delete columns ✗
-- - Workflow tables: DO NOT EXIST ✗

-- =====================================================================
-- ADD MISSING SOFT DELETE TO PURCHASE_REQUESTS
-- =====================================================================

ALTER TABLE `purchase_requests` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;

ALTER TABLE `purchase_requests`
  ADD KEY `idx_deleted_pr` (`deleted_at`);
  
ALTER TABLE `purchase_requests`
  ADD CONSTRAINT `fk_purchase_requests_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- =====================================================================
-- ADD REMARKS AND SOFT DELETE TO INSPECTION_ACCEPTANCE
-- =====================================================================

ALTER TABLE `inspection_acceptance` 
  ADD COLUMN `rejection_reason` text DEFAULT NULL COMMENT 'Reason for IAR rejection',
  ADD COLUMN `rejected_by` int unsigned DEFAULT NULL,
  ADD COLUMN `rejected_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;

ALTER TABLE `inspection_acceptance`
  ADD KEY `idx_iar_rejected_by` (`rejected_by`),
  ADD KEY `idx_deleted_iar` (`deleted_at`);
  
ALTER TABLE `inspection_acceptance`
  ADD CONSTRAINT `fk_iar_rejected_by` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_iar_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- =====================================================================
-- ADD SOFT DELETE TO OTHER TABLES
-- =====================================================================

-- Add soft delete to request_items table
ALTER TABLE `request_items` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;
  
ALTER TABLE `request_items`
  ADD KEY `idx_deleted_items` (`deleted_at`);
  
ALTER TABLE `request_items`
  ADD CONSTRAINT `fk_request_items_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to inventory_master table
ALTER TABLE `inventory_master` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;
  
ALTER TABLE `inventory_master`
  ADD KEY `idx_deleted_inventory` (`deleted_at`);
  
ALTER TABLE `inventory_master`
  ADD CONSTRAINT `fk_inventory_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to rsmi_reports table
ALTER TABLE `rsmi_reports` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;
  
ALTER TABLE `rsmi_reports`
  ADD KEY `idx_deleted_rsmi` (`deleted_at`);
  
ALTER TABLE `rsmi_reports`
  ADD CONSTRAINT `fk_rsmi_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to property_slips table (ICS+PAR combined)
ALTER TABLE `property_slips` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;
  
ALTER TABLE `property_slips`
  ADD KEY `idx_deleted_property` (`deleted_at`);
  
ALTER TABLE `property_slips`
  ADD CONSTRAINT `fk_property_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Add soft delete to users table
ALTER TABLE `users` 
  ADD COLUMN `deleted_at` datetime DEFAULT NULL,
  ADD COLUMN `deleted_by` int unsigned DEFAULT NULL;
  
ALTER TABLE `users`
  ADD KEY `idx_deleted_users` (`deleted_at`);
  
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- =====================================================================
-- WORKFLOW MANAGEMENT TABLES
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
-- SEED INITIAL WORKFLOW DATA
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

-- =====================================================================
-- VERIFICATION QUERIES
-- =====================================================================

SELECT 'Phase 1 Migration Completed Successfully!' as Status;
SELECT '=======================================' as Separator;

SELECT 'Table Status:' as Info;
SELECT COUNT(*) as audit_logs_count FROM audit_logs;
SELECT COUNT(*) as ris_history_count FROM ris_history;
SELECT COUNT(*) as workflow_definitions_count FROM workflow_definitions;
SELECT COUNT(*) as workflow_states_count FROM workflow_states;

SELECT '=======================================' as Separator;
SELECT 'Schema Verification:' as Info;

SELECT 'requests' as table_name, 
       GROUP_CONCAT(COLUMN_NAME ORDER BY COLUMN_NAME) as phase1_columns
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA='new_ascotinv_db' 
  AND TABLE_NAME='requests' 
  AND COLUMN_NAME IN ('decline_reason','declined_by','declined_at','deleted_at','deleted_by')
UNION ALL
SELECT 'purchase_requests' as table_name,
       GROUP_CONCAT(COLUMN_NAME ORDER BY COLUMN_NAME) as phase1_columns
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA='new_ascotinv_db' 
  AND TABLE_NAME='purchase_requests' 
  AND COLUMN_NAME IN ('rejection_reason','rejected_by','rejected_at','deleted_at','deleted_by')
UNION ALL
SELECT 'inspection_acceptance' as table_name,
       GROUP_CONCAT(COLUMN_NAME ORDER BY COLUMN_NAME) as phase1_columns
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA='new_ascotinv_db' 
  AND TABLE_NAME='inspection_acceptance' 
  AND COLUMN_NAME IN ('rejection_reason','rejected_by','rejected_at','deleted_at','deleted_by');
