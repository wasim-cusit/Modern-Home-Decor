-- ============================================
-- DATABASE FIXES AND IMPROVEMENTS
-- ============================================
-- This script fixes missing columns, adds constraints, and improves database structure
-- Run this script to ensure all tables are properly configured

-- ============================================
-- 1. FIX QUOTATION_ITEMS TABLE
-- ============================================
-- Add calculation_id column if it doesn't exist
ALTER TABLE `quotation_items` 
ADD COLUMN IF NOT EXISTS `calculation_id` int(11) DEFAULT NULL AFTER `window_type`;

-- Add index for calculation_id
ALTER TABLE `quotation_items` 
ADD INDEX IF NOT EXISTS `idx_calculation_id` (`calculation_id`);

-- ============================================
-- 2. ADD FOREIGN KEY CONSTRAINTS
-- ============================================

-- Clients -> Companies
ALTER TABLE `clients` 
ADD CONSTRAINT IF NOT EXISTS `fk_clients_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Quotations -> Companies
ALTER TABLE `quotations` 
ADD CONSTRAINT IF NOT EXISTS `fk_quotations_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Quotations -> Clients
ALTER TABLE `quotations` 
ADD CONSTRAINT IF NOT EXISTS `fk_quotations_client` 
FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Quotation Items -> Quotations
ALTER TABLE `quotation_items` 
ADD CONSTRAINT IF NOT EXISTS `fk_quotation_items_quotation` 
FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Quotation Items -> Calculation Records (if calculation_id exists)
ALTER TABLE `quotation_items` 
ADD CONSTRAINT IF NOT EXISTS `fk_quotation_items_calculation` 
FOREIGN KEY (`calculation_id`) REFERENCES `calculation_records` (`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Window Calculation Details -> Clients
ALTER TABLE `window_calculation_details` 
ADD CONSTRAINT IF NOT EXISTS `fk_window_calc_client` 
FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Window Calculation Details -> Companies
ALTER TABLE `window_calculation_details` 
ADD CONSTRAINT IF NOT EXISTS `fk_window_calc_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Window Calculation Details -> Quotations
ALTER TABLE `window_calculation_details` 
ADD CONSTRAINT IF NOT EXISTS `fk_window_calc_quotation` 
FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Calculation Records -> Clients
ALTER TABLE `calculation_records` 
ADD CONSTRAINT IF NOT EXISTS `fk_calc_records_client` 
FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Calculation Records -> Companies
ALTER TABLE `calculation_records` 
ADD CONSTRAINT IF NOT EXISTS `fk_calc_records_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Materials -> Companies
ALTER TABLE `materials` 
ADD CONSTRAINT IF NOT EXISTS `fk_materials_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Hardware -> Companies
ALTER TABLE `hardware` 
ADD CONSTRAINT IF NOT EXISTS `fk_hardware_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Expenses -> Companies
ALTER TABLE `expenses` 
ADD CONSTRAINT IF NOT EXISTS `fk_expenses_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Expense Items -> Expenses
ALTER TABLE `expense_items` 
ADD CONSTRAINT IF NOT EXISTS `fk_expense_items_expense` 
FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Purchases -> Suppliers
ALTER TABLE `purchases` 
ADD CONSTRAINT IF NOT EXISTS `fk_purchases_supplier` 
FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) 
ON DELETE RESTRICT ON UPDATE CASCADE;

-- Purchase Details -> Purchases
ALTER TABLE `purchase_details` 
ADD CONSTRAINT IF NOT EXISTS `fk_purchase_details_purchase` 
FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`purchase_id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Supplier Ledger -> Suppliers
ALTER TABLE `supplier_ledger` 
ADD CONSTRAINT IF NOT EXISTS `fk_supplier_ledger_supplier` 
FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) 
ON DELETE CASCADE ON UPDATE CASCADE;

-- Supplier Ledger -> Purchases
ALTER TABLE `supplier_ledger` 
ADD CONSTRAINT IF NOT EXISTS `fk_supplier_ledger_purchase` 
FOREIGN KEY (`related_purchase_id`) REFERENCES `purchases` (`purchase_id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- ============================================
-- 3. ADD MISSING INDEXES FOR PERFORMANCE
-- ============================================

-- Quotations indexes
ALTER TABLE `quotations` 
ADD INDEX IF NOT EXISTS `idx_quotation_date` (`date`),
ADD INDEX IF NOT EXISTS `idx_quotation_number` (`quotation_number`);

-- Window Calculation Details indexes
ALTER TABLE `window_calculation_details` 
ADD INDEX IF NOT EXISTS `idx_window_calc_client` (`client_id`),
ADD INDEX IF NOT EXISTS `idx_window_calc_company` (`company_id`),
ADD INDEX IF NOT EXISTS `idx_window_calc_quotation` (`quotation_id`),
ADD INDEX IF NOT EXISTS `idx_window_calc_type` (`window_type`);

-- Calculation Records indexes
ALTER TABLE `calculation_records` 
ADD INDEX IF NOT EXISTS `idx_calc_records_client` (`client_id`),
ADD INDEX IF NOT EXISTS `idx_calc_records_company` (`company_id`),
ADD INDEX IF NOT EXISTS `idx_calc_records_type` (`window_type`),
ADD INDEX IF NOT EXISTS `idx_calc_records_date` (`created_at`);

-- Clients indexes
ALTER TABLE `clients` 
ADD INDEX IF NOT EXISTS `idx_clients_company` (`company_id`),
ADD INDEX IF NOT EXISTS `idx_clients_name` (`name`);

-- Materials indexes
ALTER TABLE `materials` 
ADD INDEX IF NOT EXISTS `idx_materials_company` (`company_id`),
ADD INDEX IF NOT EXISTS `idx_materials_name` (`name`);

-- Hardware indexes
ALTER TABLE `hardware` 
ADD INDEX IF NOT EXISTS `idx_hardware_company` (`company_id`),
ADD INDEX IF NOT EXISTS `idx_hardware_name` (`name`);

-- Purchases indexes
ALTER TABLE `purchases` 
ADD INDEX IF NOT EXISTS `idx_purchases_date` (`purchase_date`),
ADD INDEX IF NOT EXISTS `idx_purchases_supplier` (`supplier_id`);

-- Supplier Ledger indexes
ALTER TABLE `supplier_ledger` 
ADD INDEX IF NOT EXISTS `idx_ledger_date` (`date`),
ADD INDEX IF NOT EXISTS `idx_ledger_supplier` (`supplier_id`);

-- ============================================
-- 4. ADD MISSING COLUMNS (if needed)
-- ============================================

-- Add status column to quotations if missing
ALTER TABLE `quotations` 
ADD COLUMN IF NOT EXISTS `status` varchar(20) DEFAULT 'draft' AFTER `window_types`;

-- Add discount column to quotations if missing
ALTER TABLE `quotations` 
ADD COLUMN IF NOT EXISTS `discount` decimal(10,2) DEFAULT 0.00 AFTER `total_amount`;

-- ============================================
-- 5. SET DEFAULT VALUES
-- ============================================

-- Set default status for existing quotations
UPDATE `quotations` SET `status` = 'completed' WHERE `status` IS NULL OR `status` = '';

-- Set default discount for existing quotations
UPDATE `quotations` SET `discount` = 0.00 WHERE `discount` IS NULL;

-- ============================================
-- 6. DATA INTEGRITY CHECKS
-- ============================================

-- Remove orphaned quotation items (items without quotations)
DELETE FROM `quotation_items` 
WHERE `quotation_id` NOT IN (SELECT `id` FROM `quotations`);

-- Remove orphaned expense items
DELETE FROM `expense_items` 
WHERE `expense_id` NOT IN (SELECT `id` FROM `expenses`);

-- Remove orphaned purchase details
DELETE FROM `purchase_details` 
WHERE `purchase_id` NOT IN (SELECT `purchase_id` FROM `purchases`);

-- Remove orphaned supplier ledger entries (keep only those with valid suppliers)
DELETE FROM `supplier_ledger` 
WHERE `supplier_id` NOT IN (SELECT `supplier_id` FROM `suppliers`);

-- ============================================
-- 7. ADD AUTO_INCREMENT TO PRIMARY KEYS (if missing)
-- ============================================

-- Ensure all primary keys have AUTO_INCREMENT
ALTER TABLE `calculation_records` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `clients` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `companies` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `expenses` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `expense_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `hardware` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `materials` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `quotations` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `quotation_items` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `window_calculation_details` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ============================================
-- END OF FIXES
-- ============================================
