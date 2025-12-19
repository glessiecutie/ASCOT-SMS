-- =====================================================================
-- ROLLBACK PHASE 1 MIGRATION
-- Run this to undo Phase 1 changes if needed
-- =====================================================================

USE `new_ascotinv_db`;

-- Drop foreign keys first
ALTER TABLE `requests` DROP FOREIGN KEY IF EXISTS `fk_requests_declined_by`;
ALTER TABLE `requests` DROP FOREIGN KEY IF EXISTS `fk_requests_deleted_by`;
ALTER TABLE `purchase_requests` DROP FOREIGN KEY IF EXISTS `fk_pr_rejected_by`;
ALTER TABLE `purchase_requests` DROP FOREIGN KEY IF EXISTS `fk_purchase_requests_deleted_by`;
ALTER TABLE `inspection_acceptance_reports` DROP FOREIGN KEY IF EXISTS `fk_iar_rejected_by`;
ALTER TABLE `inspection_acceptance_reports` DROP FOREIGN KEY IF EXISTS `fk_iar_deleted_by`;
ALTER TABLE `request_items` DROP FOREIGN KEY IF EXISTS `fk_request_items_deleted_by`;
ALTER TABLE `inventory_master` DROP FOREIGN KEY IF EXISTS `fk_inventory_deleted_by`;
ALTER TABLE `rsmi` DROP FOREIGN KEY IF EXISTS `fk_rsmi_deleted_by`;
ALTER TABLE `inventory_custodian_slips` DROP FOREIGN KEY IF EXISTS `fk_ics_deleted_by`;
ALTER TABLE `property_acknowledgement_receipts` DROP FOREIGN KEY IF EXISTS `fk_par_deleted_by`;
ALTER TABLE `users` DROP FOREIGN KEY IF EXISTS `fk_users_deleted_by`;

-- Drop indexes
ALTER TABLE `requests` DROP INDEX IF EXISTS `idx_declined_by`;
ALTER TABLE `requests` DROP INDEX IF EXISTS `idx_deleted_requests`;
ALTER TABLE `purchase_requests` DROP INDEX IF EXISTS `idx_rejected_by`;
ALTER TABLE `purchase_requests` DROP INDEX IF EXISTS `idx_deleted_pr`;
ALTER TABLE `inspection_acceptance_reports` DROP INDEX IF EXISTS `idx_iar_rejected_by`;
ALTER TABLE `inspection_acceptance_reports` DROP INDEX IF EXISTS `idx_deleted_iar`;
ALTER TABLE `request_items` DROP INDEX IF EXISTS `idx_deleted_items`;
ALTER TABLE `inventory_master` DROP INDEX IF EXISTS `idx_deleted_inventory`;
ALTER TABLE `rsmi` DROP INDEX IF EXISTS `idx_deleted_rsmi`;
ALTER TABLE `inventory_custodian_slips` DROP INDEX IF EXISTS `idx_deleted_ics`;
ALTER TABLE `property_acknowledgement_receipts` DROP INDEX IF EXISTS `idx_deleted_par`;
ALTER TABLE `users` DROP INDEX IF EXISTS `idx_deleted_users`;

-- Drop columns from requests
ALTER TABLE `requests` 
  DROP COLUMN IF EXISTS `decline_reason`,
  DROP COLUMN IF EXISTS `declined_by`,
  DROP COLUMN IF EXISTS `declined_at`,
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from purchase_requests
ALTER TABLE `purchase_requests` 
  DROP COLUMN IF EXISTS `rejection_reason`,
  DROP COLUMN IF EXISTS `rejected_by`,
  DROP COLUMN IF EXISTS `rejected_at`,
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from inspection_acceptance_reports
ALTER TABLE `inspection_acceptance_reports` 
  DROP COLUMN IF EXISTS `rejection_reason`,
  DROP COLUMN IF EXISTS `rejected_by`,
  DROP COLUMN IF EXISTS `rejected_at`,
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from request_items
ALTER TABLE `request_items` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from inventory_master
ALTER TABLE `inventory_master` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from rsmi
ALTER TABLE `rsmi` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from inventory_custodian_slips
ALTER TABLE `inventory_custodian_slips` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from property_acknowledgement_receipts
ALTER TABLE `property_acknowledgement_receipts` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop columns from users
ALTER TABLE `users` 
  DROP COLUMN IF EXISTS `deleted_at`,
  DROP COLUMN IF EXISTS `deleted_by`;

-- Drop new tables
DROP TABLE IF EXISTS `workflow_history`;
DROP TABLE IF EXISTS `workflow_transitions`;
DROP TABLE IF EXISTS `workflow_states`;
DROP TABLE IF EXISTS `workflow_definitions`;
DROP TABLE IF EXISTS `ris_history`;
DROP TABLE IF EXISTS `audit_logs`;

SELECT 'Phase 1 rollback completed successfully!' as status;
