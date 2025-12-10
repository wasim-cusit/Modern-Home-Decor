<?php
/**
 * Database Compatibility Fix Script
 * This script fixes database issues that might occur due to MySQL version differences
 * Run this script once to ensure your database is properly configured
 */

require_once 'db.php';

if (!$conn) {
    die("Database connection failed!");
}

echo "<h2>Database Fix Script</h2>";
echo "<pre>";

// Function to check if column exists
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

// Function to check if index exists
function indexExists($conn, $table, $index) {
    $result = $conn->query("SHOW INDEX FROM `$table` WHERE Key_name = '$index'");
    return $result && $result->num_rows > 0;
}

// Function to check if foreign key exists
function foreignKeyExists($conn, $table, $fk_name) {
    $result = $conn->query("
        SELECT CONSTRAINT_NAME 
        FROM information_schema.TABLE_CONSTRAINTS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = '$table' 
        AND CONSTRAINT_NAME = '$fk_name'
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ");
    return $result && $result->num_rows > 0;
}

$errors = [];
$success = [];

try {
    // 1. Fix quotation_items table
    echo "1. Checking quotation_items table...\n";
    if (!columnExists($conn, 'quotation_items', 'calculation_id')) {
        $conn->query("ALTER TABLE `quotation_items` ADD COLUMN `calculation_id` int(11) DEFAULT NULL AFTER `window_type`");
        $success[] = "Added calculation_id column to quotation_items";
    } else {
        echo "   ✓ calculation_id column already exists\n";
    }
    
    if (!indexExists($conn, 'quotation_items', 'idx_calculation_id')) {
        $conn->query("ALTER TABLE `quotation_items` ADD INDEX `idx_calculation_id` (`calculation_id`)");
        $success[] = "Added index for calculation_id";
    } else {
        echo "   ✓ calculation_id index already exists\n";
    }
    
    // 2. Add missing status and discount columns to quotations
    echo "\n2. Checking quotations table...\n";
    if (!columnExists($conn, 'quotations', 'status')) {
        $conn->query("ALTER TABLE `quotations` ADD COLUMN `status` varchar(20) DEFAULT 'draft' AFTER `window_types`");
        $conn->query("UPDATE `quotations` SET `status` = 'completed' WHERE `status` IS NULL OR `status` = ''");
        $success[] = "Added status column to quotations";
    } else {
        echo "   ✓ status column already exists\n";
    }
    
    if (!columnExists($conn, 'quotations', 'discount')) {
        $conn->query("ALTER TABLE `quotations` ADD COLUMN `discount` decimal(10,2) DEFAULT 0.00 AFTER `total_amount`");
        $conn->query("UPDATE `quotations` SET `discount` = 0.00 WHERE `discount` IS NULL");
        $success[] = "Added discount column to quotations";
    } else {
        echo "   ✓ discount column already exists\n";
    }
    
    // 3. Add indexes for performance
    echo "\n3. Adding indexes...\n";
    $indexes = [
        ['quotations', 'idx_quotation_date', 'date'],
        ['quotations', 'idx_quotation_number', 'quotation_number'],
        ['window_calculation_details', 'idx_window_calc_client', 'client_id'],
        ['window_calculation_details', 'idx_window_calc_company', 'company_id'],
        ['window_calculation_details', 'idx_window_calc_quotation', 'quotation_id'],
        ['window_calculation_details', 'idx_window_calc_type', 'window_type'],
        ['calculation_records', 'idx_calc_records_client', 'client_id'],
        ['calculation_records', 'idx_calc_records_company', 'company_id'],
        ['calculation_records', 'idx_calc_records_type', 'window_type'],
        ['calculation_records', 'idx_calc_records_date', 'created_at'],
        ['clients', 'idx_clients_company', 'company_id'],
        ['clients', 'idx_clients_name', 'name'],
        ['materials', 'idx_materials_company', 'company_id'],
        ['materials', 'idx_materials_name', 'name'],
        ['hardware', 'idx_hardware_company', 'company_id'],
        ['hardware', 'idx_hardware_name', 'name'],
        ['purchases', 'idx_purchases_date', 'purchase_date'],
        ['purchases', 'idx_purchases_supplier', 'supplier_id'],
        ['supplier_ledger', 'idx_ledger_date', 'date'],
        ['supplier_ledger', 'idx_ledger_supplier', 'supplier_id'],
    ];
    
    foreach ($indexes as $index) {
        list($table, $index_name, $column) = $index;
        if (!indexExists($conn, $table, $index_name)) {
            try {
                $conn->query("ALTER TABLE `$table` ADD INDEX `$index_name` (`$column`)");
                $success[] = "Added index $index_name to $table";
            } catch (Exception $e) {
                $errors[] = "Failed to add index $index_name: " . $e->getMessage();
            }
        } else {
            echo "   ✓ Index $index_name already exists on $table\n";
        }
    }
    
    // 4. Clean up orphaned records
    echo "\n4. Cleaning up orphaned records...\n";
    
    // Remove orphaned quotation items
    $result = $conn->query("DELETE FROM `quotation_items` WHERE `quotation_id` NOT IN (SELECT `id` FROM `quotations`)");
    if ($result) {
        $deleted = $conn->affected_rows;
        if ($deleted > 0) {
            $success[] = "Removed $deleted orphaned quotation items";
        } else {
            echo "   ✓ No orphaned quotation items found\n";
        }
    }
    
    // Remove orphaned expense items
    $result = $conn->query("DELETE FROM `expense_items` WHERE `expense_id` NOT IN (SELECT `id` FROM `expenses`)");
    if ($result) {
        $deleted = $conn->affected_rows;
        if ($deleted > 0) {
            $success[] = "Removed $deleted orphaned expense items";
        } else {
            echo "   ✓ No orphaned expense items found\n";
        }
    }
    
    // Remove orphaned purchase details
    $result = $conn->query("DELETE FROM `purchase_details` WHERE `purchase_id` NOT IN (SELECT `purchase_id` FROM `purchases`)");
    if ($result) {
        $deleted = $conn->affected_rows;
        if ($deleted > 0) {
            $success[] = "Removed $deleted orphaned purchase details";
        } else {
            echo "   ✓ No orphaned purchase details found\n";
        }
    }
    
    // 5. Verify table structures
    echo "\n5. Verifying table structures...\n";
    $tables = [
        'users', 'companies', 'clients', 'materials', 'hardware',
        'quotations', 'quotation_items', 'window_calculation_details',
        'calculation_records', 'purchases', 'purchase_details',
        'suppliers', 'supplier_ledger', 'expenses', 'expense_items'
    ];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "   ✓ Table $table exists\n";
        } else {
            $errors[] = "Table $table does not exist!";
        }
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "SUMMARY\n";
    echo str_repeat("=", 60) . "\n";
    
    if (count($success) > 0) {
        echo "\n✓ SUCCESS:\n";
        foreach ($success as $msg) {
            echo "  - $msg\n";
        }
    }
    
    if (count($errors) > 0) {
        echo "\n✗ ERRORS:\n";
        foreach ($errors as $error) {
            echo "  - $error\n";
        }
    } else {
        echo "\n✓ All checks passed! Database is properly configured.\n";
    }
    
} catch (Exception $e) {
    echo "\n✗ FATAL ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "</pre>";
$conn->close();
?>
