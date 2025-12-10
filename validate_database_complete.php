<?php
/**
 * Complete Database Validation Script
 * Checks database structure, data saving, and formats
 */

session_start();
require_once __DIR__ . '/db.php';

$test_results = [];
$errors = [];
$warnings = [];

function logResult($test_name, $status, $message = '', $data = null) {
    global $test_results;
    $test_results[] = [
        'test' => $test_name,
        'status' => $status, // 'PASS', 'FAIL', 'WARNING'
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

// 1. Check Database Connection
if (!$conn || $conn->connect_error) {
    logResult('Database Connection', 'FAIL', 'Cannot connect to database: ' . ($conn->connect_error ?? 'Unknown error'));
    die('Database connection failed');
} else {
    logResult('Database Connection', 'PASS', 'Database connection successful', [
        'host' => $conn->host_info,
        'database' => $conn->query("SELECT DATABASE()")->fetch_row()[0]
    ]);
}

// 2. Check All Required Tables Exist
$required_tables = [
    'users', 'companies', 'clients', 'materials', 'hardware',
    'quotations', 'quotation_items', 'window_calculation_details',
    'calculation_records', 'purchases', 'purchase_details', 'suppliers',
    'supplier_ledger', 'expenses', 'expense_items'
];

$existing_tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    $existing_tables[] = $row[0];
}

foreach ($required_tables as $table) {
    if (in_array($table, $existing_tables)) {
        logResult("Table: $table", 'PASS', 'Table exists');
    } else {
        logResult("Table: $table", 'FAIL', 'Table does not exist');
    }
}

// 3. Check Table Structures and Column Types
$table_structures = [
    'quotations' => [
        'id' => ['type' => 'int', 'null' => false, 'key' => 'PRI'],
        'company_id' => ['type' => 'int', 'null' => false],
        'client_id' => ['type' => 'int', 'null' => false],
        'quotation_number' => ['type' => 'varchar', 'null' => false],
        'date' => ['type' => 'date', 'null' => false],
        'total_amount' => ['type' => 'decimal', 'null' => false],
        'window_types' => ['type' => 'varchar', 'null' => true],
        'status' => ['type' => 'varchar', 'null' => true],
        'discount' => ['type' => 'decimal', 'null' => true],
        'notes' => ['type' => 'text', 'null' => true],
        'terms' => ['type' => 'text', 'null' => true]
    ],
    'quotation_items' => [
        'id' => ['type' => 'int', 'null' => false, 'key' => 'PRI'],
        'quotation_id' => ['type' => 'int', 'null' => false],
        'description' => ['type' => 'text', 'null' => true],
        'unit' => ['type' => 'varchar', 'null' => true],
        'area' => ['type' => 'decimal', 'null' => true],
        'rate_per_sft' => ['type' => 'decimal', 'null' => true],
        'amount' => ['type' => 'decimal', 'null' => true],
        'quantity' => ['type' => 'int', 'null' => true],
        'height' => ['type' => 'decimal', 'null' => true],
        'width' => ['type' => 'decimal', 'null' => true],
        'window_type' => ['type' => 'varchar', 'null' => true],
        'calculation_id' => ['type' => 'int', 'null' => true]
    ],
    'window_calculation_details' => [
        'id' => ['type' => 'int', 'null' => false, 'key' => 'PRI'],
        'client_id' => ['type' => 'int', 'null' => false],
        'company_id' => ['type' => 'int', 'null' => false],
        'window_type' => ['type' => 'varchar', 'null' => false],
        'quotation_id' => ['type' => 'int', 'null' => true],
        'quotation_number' => ['type' => 'varchar', 'null' => true],
        'height' => ['type' => 'decimal', 'null' => false, 'precision' => '10,2'],
        'width' => ['type' => 'decimal', 'null' => false, 'precision' => '10,2'],
        'quantity' => ['type' => 'int', 'null' => false],
        'total_area' => ['type' => 'decimal', 'null' => false, 'precision' => '10,2'],
        'material_cost' => ['type' => 'decimal', 'null' => false, 'precision' => '12,2'],
        'hardware_cost' => ['type' => 'decimal', 'null' => false, 'precision' => '12,2'],
        'glass_cost' => ['type' => 'decimal', 'null' => false, 'precision' => '12,2'],
        'total_cost' => ['type' => 'decimal', 'null' => false, 'precision' => '12,2']
    ]
];

foreach ($table_structures as $table => $expected_columns) {
    if (!in_array($table, $existing_tables)) {
        continue;
    }
    
    $result = $conn->query("DESCRIBE `$table`");
    $actual_columns = [];
    while ($row = $result->fetch_assoc()) {
        $actual_columns[$row['Field']] = [
            'type' => $row['Type'],
            'null' => $row['Null'] === 'YES',
            'key' => $row['Key'],
            'default' => $row['Default']
        ];
    }
    
    foreach ($expected_columns as $column => $expected) {
        if (isset($actual_columns[$column])) {
            $actual = $actual_columns[$column];
            
            // Check type
            $type_match = false;
            if (isset($expected['precision'])) {
                $type_match = strpos($actual['type'], $expected['type']) !== false && 
                             strpos($actual['type'], $expected['precision']) !== false;
            } else {
                $type_match = strpos($actual['type'], $expected['type']) !== false;
            }
            
            if ($type_match) {
                logResult("Table: $table, Column: $column", 'PASS', 
                    "Type: {$actual['type']}, Null: " . ($actual['null'] ? 'YES' : 'NO'));
            } else {
                logResult("Table: $table, Column: $column", 'WARNING', 
                    "Type mismatch. Expected: {$expected['type']}, Got: {$actual['type']}");
            }
        } else {
            logResult("Table: $table, Column: $column", 'FAIL', 'Column does not exist');
        }
    }
}

// 4. Check Data Format and Integrity
// Check quotations table
$result = $conn->query("SELECT * FROM quotations ORDER BY id DESC LIMIT 10");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $issues = [];
        
        // Check quotation_number format
        if (empty($row['quotation_number'])) {
            $issues[] = 'quotation_number is empty';
        } elseif (!preg_match('/^[A-Z0-9\-]+$/', $row['quotation_number'])) {
            $issues[] = 'quotation_number format invalid: ' . $row['quotation_number'];
        }
        
        // Check date format
        if (!empty($row['date']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])) {
            $issues[] = 'date format invalid: ' . $row['date'];
        }
        
        // Check total_amount is numeric
        if (!is_numeric($row['total_amount'])) {
            $issues[] = 'total_amount is not numeric: ' . $row['total_amount'];
        }
        
        // Check window_types format (should be comma-separated lowercase)
        if (!empty($row['window_types']) && !preg_match('/^[a-z0-9,\s]+$/', strtolower($row['window_types']))) {
            $issues[] = 'window_types format may be invalid: ' . $row['window_types'];
        }
        
        if (empty($issues)) {
            logResult("Quotation #{$row['quotation_number']} - Data Format", 'PASS', 
                "All formats correct");
        } else {
            logResult("Quotation #{$row['quotation_number']} - Data Format", 'FAIL', 
                implode(', ', $issues), $row);
        }
    }
} else {
    logResult('Quotations Data Check', 'WARNING', 'No quotations found in database');
}

// 5. Check window_calculation_details data format
$result = $conn->query("SELECT * FROM window_calculation_details ORDER BY id DESC LIMIT 10");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $issues = [];
        
        // Check height/width are decimal with 2 decimal places
        if (isset($row['height']) && !is_numeric($row['height'])) {
            $issues[] = 'height is not numeric: ' . $row['height'];
        }
        if (isset($row['width']) && !is_numeric($row['width'])) {
            $issues[] = 'width is not numeric: ' . $row['width'];
        }
        
        // Check costs are numeric
        $cost_fields = ['material_cost', 'hardware_cost', 'glass_cost', 'total_cost'];
        foreach ($cost_fields as $field) {
            if (isset($row[$field]) && !is_numeric($row[$field])) {
                $issues[] = "$field is not numeric: " . $row[$field];
            }
        }
        
        // Check total_cost calculation
        if (isset($row['material_cost'], $row['hardware_cost'], $row['glass_cost'], $row['total_cost'])) {
            $expected_total = (float)$row['material_cost'] + (float)$row['hardware_cost'] + (float)$row['glass_cost'];
            $actual_total = (float)$row['total_cost'];
            if (abs($expected_total - $actual_total) > 0.01) {
                $issues[] = "total_cost mismatch. Expected: $expected_total, Got: $actual_total";
            }
        }
        
        // Check area calculation
        if (isset($row['height'], $row['width'], $row['quantity'], $row['total_area'])) {
            $expected_area = (float)$row['height'] * (float)$row['width'] * (int)$row['quantity'];
            $actual_area = (float)$row['total_area'];
            if (abs($expected_area - $actual_area) > 0.01) {
                $issues[] = "total_area mismatch. Expected: $expected_area, Got: $actual_area";
            }
        }
        
        if (empty($issues)) {
            logResult("Calculation #{$row['id']} - Data Format & Integrity", 'PASS', 
                "All formats and calculations correct");
        } else {
            logResult("Calculation #{$row['id']} - Data Format & Integrity", 'FAIL', 
                implode(', ', $issues), $row);
        }
    }
} else {
    logResult('Calculation Details Data Check', 'WARNING', 'No calculation details found');
}

// 6. Check Foreign Key Relationships
$relationships = [
    ['table' => 'quotations', 'column' => 'company_id', 'ref_table' => 'companies', 'ref_column' => 'id'],
    ['table' => 'quotations', 'column' => 'client_id', 'ref_table' => 'clients', 'ref_column' => 'id'],
    ['table' => 'quotation_items', 'column' => 'quotation_id', 'ref_table' => 'quotations', 'ref_column' => 'id'],
    ['table' => 'window_calculation_details', 'column' => 'quotation_id', 'ref_table' => 'quotations', 'ref_column' => 'id'],
    ['table' => 'window_calculation_details', 'column' => 'client_id', 'ref_table' => 'clients', 'ref_column' => 'id'],
    ['table' => 'window_calculation_details', 'column' => 'company_id', 'ref_table' => 'companies', 'ref_column' => 'id']
];

foreach ($relationships as $rel) {
    if (!in_array($rel['table'], $existing_tables) || !in_array($rel['ref_table'], $existing_tables)) {
        continue;
    }
    
    $sql = "SELECT COUNT(*) as orphaned FROM `{$rel['table']}` t 
            LEFT JOIN `{$rel['ref_table']}` r ON t.`{$rel['column']}` = r.`{$rel['ref_column']}` 
            WHERE t.`{$rel['column']}` IS NOT NULL AND r.`{$rel['ref_column']}` IS NULL";
    
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        if ($row['orphaned'] > 0) {
            logResult("Foreign Key: {$rel['table']}.{$rel['column']} → {$rel['ref_table']}.{$rel['ref_column']}", 
                'FAIL', "Found {$row['orphaned']} orphaned records");
        } else {
            logResult("Foreign Key: {$rel['table']}.{$rel['column']} → {$rel['ref_table']}.{$rel['ref_column']}", 
                'PASS', 'No orphaned records');
        }
    }
}

// 7. Test Data Saving (Insert Test Record)
$test_save_ok = true;
$conn->begin_transaction();
try {
    // Get test company and client
    $company = $conn->query("SELECT id FROM companies LIMIT 1")->fetch_assoc();
    $client = null;
    if ($company) {
        $stmt = $conn->prepare("SELECT id FROM clients WHERE company_id = ? LIMIT 1");
        $stmt->bind_param("i", $company['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $client = $result->fetch_assoc();
        $stmt->close();
    }
    
    if ($company && $client) {
        // Test quotation insert
        $test_quotation_number = 'TEST-VALIDATE-' . date('YmdHis');
        $test_date = date('Y-m-d');
        $test_total = 1000.50;
        $test_window_types = '2psl,3psl';
        
        $stmt = $conn->prepare("INSERT INTO quotations (company_id, client_id, quotation_number, date, total_amount, window_types) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissss", $company['id'], $client['id'], $test_quotation_number, $test_date, $test_total, $test_window_types);
        
        if ($stmt->execute()) {
            $test_quotation_id = $conn->insert_id;
            $stmt->close();
            
            // Test calculation details insert
            $calc_stmt = $conn->prepare("INSERT INTO window_calculation_details (
                client_id, company_id, window_type, quotation_id, quotation_number,
                height, width, quantity, total_area,
                material_cost, hardware_cost, glass_cost, total_cost
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $test_height = 5.5;
            $test_width = 4.5;
            $test_quantity = 1;
            $test_area = $test_height * $test_width * $test_quantity;
            $test_material = 500.25;
            $test_hardware = 300.15;
            $test_glass = 200.10;
            $test_total_cost = $test_material + $test_hardware + $test_glass;
            
            $calc_stmt->bind_param("iisisiddddddd",
                $client['id'],
                $company['id'],
                '2PSL',
                $test_quotation_id,
                $test_quotation_number,
                $test_height,
                $test_width,
                $test_quantity,
                $test_area,
                $test_material,
                $test_hardware,
                $test_glass,
                $test_total_cost
            );
            
            if ($calc_stmt->execute()) {
                $test_calc_id = $conn->insert_id;
                $calc_stmt->close();
                
                // Verify saved data
                $verify = $conn->prepare("SELECT * FROM window_calculation_details WHERE id = ?");
                $verify->bind_param("i", $test_calc_id);
                $verify->execute();
                $saved = $verify->get_result()->fetch_assoc();
                $verify->close();
                
                if ($saved) {
                    // Check all values match
                    $save_issues = [];
                    if (abs((float)$saved['height'] - $test_height) > 0.01) {
                        $save_issues[] = "height: Expected $test_height, Got {$saved['height']}";
                    }
                    if (abs((float)$saved['width'] - $test_width) > 0.01) {
                        $save_issues[] = "width: Expected $test_width, Got {$saved['width']}";
                    }
                    if ((int)$saved['quantity'] !== $test_quantity) {
                        $save_issues[] = "quantity: Expected $test_quantity, Got {$saved['quantity']}";
                    }
                    if (abs((float)$saved['total_area'] - $test_area) > 0.01) {
                        $save_issues[] = "total_area: Expected $test_area, Got {$saved['total_area']}";
                    }
                    if (abs((float)$saved['material_cost'] - $test_material) > 0.01) {
                        $save_issues[] = "material_cost: Expected $test_material, Got {$saved['material_cost']}";
                    }
                    if (abs((float)$saved['hardware_cost'] - $test_hardware) > 0.01) {
                        $save_issues[] = "hardware_cost: Expected $test_hardware, Got {$saved['hardware_cost']}";
                    }
                    if (abs((float)$saved['glass_cost'] - $test_glass) > 0.01) {
                        $save_issues[] = "glass_cost: Expected $test_glass, Got {$saved['glass_cost']}";
                    }
                    if (abs((float)$saved['total_cost'] - $test_total_cost) > 0.01) {
                        $save_issues[] = "total_cost: Expected $test_total_cost, Got {$saved['total_cost']}";
                    }
                    
                    if (empty($save_issues)) {
                        logResult('Data Saving Test', 'PASS', 
                            'Test record saved and verified correctly', [
                                'quotation_id' => $test_quotation_id,
                                'calculation_id' => $test_calc_id
                            ]);
                    } else {
                        logResult('Data Saving Test', 'FAIL', 
                            'Saved data mismatch: ' . implode(', ', $save_issues), $saved);
                        $test_save_ok = false;
                    }
                } else {
                    logResult('Data Saving Test', 'FAIL', 'Could not retrieve saved calculation');
                    $test_save_ok = false;
                }
                
                // Cleanup
                $conn->query("DELETE FROM window_calculation_details WHERE id = $test_calc_id");
                $conn->query("DELETE FROM quotations WHERE id = $test_quotation_id");
            } else {
                logResult('Data Saving Test', 'FAIL', 'Failed to save calculation: ' . $calc_stmt->error);
                $test_save_ok = false;
            }
        } else {
            logResult('Data Saving Test', 'FAIL', 'Failed to save quotation: ' . $stmt->error);
            $test_save_ok = false;
        }
    } else {
        logResult('Data Saving Test', 'WARNING', 'No company or client available for testing');
    }
    
    if ($test_save_ok) {
        $conn->commit();
    } else {
        $conn->rollback();
    }
} catch (Exception $e) {
    $conn->rollback();
    logResult('Data Saving Test', 'FAIL', 'Exception: ' . $e->getMessage());
}

// 8. Check Indexes
$indexes_to_check = [
    ['table' => 'quotations', 'column' => 'quotation_number'],
    ['table' => 'quotations', 'column' => 'company_id'],
    ['table' => 'quotations', 'column' => 'client_id'],
    ['table' => 'quotation_items', 'column' => 'quotation_id'],
    ['table' => 'window_calculation_details', 'column' => 'quotation_id'],
    ['table' => 'window_calculation_details', 'column' => 'quotation_number']
];

foreach ($indexes_to_check as $idx) {
    if (!in_array($idx['table'], $existing_tables)) {
        continue;
    }
    
    $result = $conn->query("SHOW INDEX FROM `{$idx['table']}` WHERE Column_name = '{$idx['column']}'");
    if ($result && $result->num_rows > 0) {
        logResult("Index: {$idx['table']}.{$idx['column']}", 'PASS', 'Index exists');
    } else {
        logResult("Index: {$idx['table']}.{$idx['column']}", 'WARNING', 'Index does not exist (may affect performance)');
    }
}

// 9. Check Data Types Consistency
$decimal_columns = [
    ['table' => 'window_calculation_details', 'column' => 'height', 'expected' => 'decimal(10,2)'],
    ['table' => 'window_calculation_details', 'column' => 'width', 'expected' => 'decimal(10,2)'],
    ['table' => 'window_calculation_details', 'column' => 'total_area', 'expected' => 'decimal(10,2)'],
    ['table' => 'window_calculation_details', 'column' => 'material_cost', 'expected' => 'decimal(12,2)'],
    ['table' => 'window_calculation_details', 'column' => 'hardware_cost', 'expected' => 'decimal(12,2)'],
    ['table' => 'window_calculation_details', 'column' => 'glass_cost', 'expected' => 'decimal(12,2)'],
    ['table' => 'window_calculation_details', 'column' => 'total_cost', 'expected' => 'decimal(12,2)']
];

foreach ($decimal_columns as $col) {
    if (!in_array($col['table'], $existing_tables)) {
        continue;
    }
    
    $result = $conn->query("SHOW COLUMNS FROM `{$col['table']}` WHERE Field = '{$col['column']}'");
    if ($result && $row = $result->fetch_assoc()) {
        if (strtolower($row['Type']) === strtolower($col['expected'])) {
            logResult("Data Type: {$col['table']}.{$col['column']}", 'PASS', 
                "Type: {$row['Type']} (matches expected)");
        } else {
            logResult("Data Type: {$col['table']}.{$col['column']}", 'WARNING', 
                "Type: {$row['Type']} (expected: {$col['expected']})");
        }
    }
}

// Generate Report
$total_tests = count($test_results);
$passed_tests = count(array_filter($test_results, fn($t) => $t['status'] === 'PASS'));
$failed_tests = count(array_filter($test_results, fn($t) => $t['status'] === 'FAIL'));
$warning_tests = count(array_filter($test_results, fn($t) => $t['status'] === 'WARNING'));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Database Validation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .test-container {
            max-width: 1400px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .summary-card {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-item {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .summary-item.pass {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        .summary-item.fail {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        .summary-item.warning {
            background: #fff3cd;
            color: #856404;
            border: 2px solid #ffeaa7;
        }
        .test-result {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 6px;
            border-left: 4px solid;
        }
        .test-result.pass {
            background: #f0f9ff;
            border-color: #28a745;
        }
        .test-result.fail {
            background: #fff5f5;
            border-color: #dc3545;
        }
        .test-result.warning {
            background: #fffbf0;
            border-color: #ffc107;
        }
        .test-name {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .test-message {
            color: #666;
            font-size: 14px;
        }
        .test-data {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            font-family: monospace;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        .badge.pass {
            background: #28a745;
            color: white;
        }
        .badge.fail {
            background: #dc3545;
            color: white;
        }
        .badge.warning {
            background: #ffc107;
            color: #856404;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
        }
        .filter-buttons {
            margin-bottom: 20px;
        }
        .filter-buttons button {
            margin-right: 10px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1><i class="fas fa-database"></i> Complete Database Validation</h1>
        
        <div class="summary-card">
            <div class="summary-item pass">
                <div style="font-size: 36px; font-weight: bold;"><?= $passed_tests ?></div>
                <div>Passed</div>
            </div>
            <div class="summary-item fail">
                <div style="font-size: 36px; font-weight: bold;"><?= $failed_tests ?></div>
                <div>Failed</div>
            </div>
            <div class="summary-item warning">
                <div style="font-size: 36px; font-weight: bold;"><?= $warning_tests ?></div>
                <div>Warnings</div>
            </div>
            <div class="summary-item" style="background: #e3f2fd; color: #1565c0; border: 2px solid #90caf9;">
                <div style="font-size: 36px; font-weight: bold;"><?= $total_tests ?></div>
                <div>Total Tests</div>
            </div>
        </div>

        <div class="filter-buttons">
            <button class="btn btn-success" onclick="filterTests('all')">All Tests</button>
            <button class="btn btn-success" onclick="filterTests('pass')">Passed</button>
            <button class="btn btn-danger" onclick="filterTests('fail')">Failed</button>
            <button class="btn btn-warning" onclick="filterTests('warning')">Warnings</button>
        </div>

        <div id="testResults">
            <?php foreach ($test_results as $result): ?>
                <div class="test-result <?= strtolower($result['status']) ?>" data-status="<?= strtolower($result['status']) ?>">
                    <div class="test-name">
                        <?= htmlspecialchars($result['test']) ?>
                        <span class="badge <?= strtolower($result['status']) ?>"><?= $result['status'] ?></span>
                    </div>
                    <?php if (!empty($result['message'])): ?>
                        <div class="test-message"><?= htmlspecialchars($result['message']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($result['data'])): ?>
                        <div class="test-data">
                            <pre><?= htmlspecialchars(json_encode($result['data'], JSON_PRETTY_PRINT)) ?></pre>
                        </div>
                    <?php endif; ?>
                    <small style="color: #999;"><?= $result['timestamp'] ?></small>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3>Validation Summary</h3>
            <p><strong>Total Tests:</strong> <?= $total_tests ?></p>
            <p><strong>Passed:</strong> <?= $passed_tests ?> (<?= $total_tests > 0 ? round(($passed_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            <p><strong>Failed:</strong> <?= $failed_tests ?> (<?= $total_tests > 0 ? round(($failed_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            <p><strong>Warnings:</strong> <?= $warning_tests ?> (<?= $total_tests > 0 ? round(($warning_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            
            <h4 style="margin-top: 20px;">What Was Checked:</h4>
            <ul>
                <li>✅ Database connection</li>
                <li>✅ All required tables exist</li>
                <li>✅ Table structures and column types</li>
                <li>✅ Data formats (dates, numbers, strings)</li>
                <li>✅ Data integrity (calculations, relationships)</li>
                <li>✅ Foreign key relationships</li>
                <li>✅ Data saving functionality</li>
                <li>✅ Indexes for performance</li>
                <li>✅ Data type consistency</li>
            </ul>
            
            <?php if ($failed_tests == 0 && $warning_tests == 0): ?>
                <div class="alert alert-success mt-3">
                    <i class="fas fa-check-circle"></i> <strong>Perfect!</strong> All database validations passed. Database structure and data formats are correct.
                </div>
            <?php elseif ($failed_tests == 0): ?>
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Database is functional but has warnings.</strong> Please review the warnings above for optimization opportunities.
                </div>
            <?php else: ?>
                <div class="alert alert-danger mt-3">
                    <i class="fas fa-times-circle"></i> <strong>Database issues found.</strong> Please review the failed tests above and fix the issues immediately.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterTests(status) {
            const results = document.querySelectorAll('.test-result');
            results.forEach(result => {
                if (status === 'all') {
                    result.style.display = 'block';
                } else {
                    result.style.display = result.dataset.status === status ? 'block' : 'none';
                }
            });
        }
    </script>
</body>
</html>
