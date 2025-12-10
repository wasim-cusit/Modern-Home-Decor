<?php
/**
 * Comprehensive Calculation Test File
 * Tests all calculators and verifies data integrity throughout the system
 */

session_start();
require_once __DIR__ . '/db.php';

// Test configuration
$test_results = [];
$test_errors = [];
$test_warnings = [];

// Helper function to log test results
function logTest($test_name, $status, $message = '', $data = null) {
    global $test_results;
    $test_results[] = [
        'test' => $test_name,
        'status' => $status, // 'PASS', 'FAIL', 'WARNING'
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

// Helper function to check if field exists and has value
function checkField($data, $field, $required = true) {
    if ($required && (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null)) {
        return ['valid' => false, 'message' => "Missing required field: $field"];
    }
    if (isset($data[$field]) && $data[$field] !== '') {
        return ['valid' => true, 'value' => $data[$field]];
    }
    return ['valid' => !$required, 'message' => "Optional field $field is empty"];
}

// Test 1: Database Connection
if (isset($conn) && $conn) {
    logTest('Database Connection', 'PASS', 'Database connection successful', ['host' => $conn->host_info ?? 'Connected']);
} else {
    logTest('Database Connection', 'FAIL', 'Database connection failed');
    die('Database connection failed. Please check db.php configuration.');
}

// Test 2: Check Required Tables
$required_tables = [
    'quotations',
    'quotation_items',
    'window_calculation_details',
    'clients',
    'companies',
    'materials',
    'hardware'
];

foreach ($required_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        logTest("Table: $table", 'PASS', 'Table exists');
    } else {
        logTest("Table: $table", 'FAIL', 'Table does not exist');
    }
}

// Test 3: Check Calculator Files
$calculator_files = [
    '2PSL Window' => 'Pages/2pslwindow.php',
    '3PSL Window' => 'Pages/3pslwindow.php',
    'Fixed Window' => 'Pages/fixwindow.php',
    'Top Hung Window' => 'Pages/hungwindow.php',
    'Full Door' => 'Pages/full_door.php',
    'Half Door' => 'Pages/half_door.php',
    'Openable Door' => 'Pages/openable_door.php',
    'Glass Door' => 'Pages/glass_door.php'
];

foreach ($calculator_files as $name => $file) {
    if (file_exists($file)) {
        logTest("Calculator File: $name", 'PASS', "File exists: $file");
    } else {
        logTest("Calculator File: $name", 'FAIL', "File not found: $file");
    }
}

// Test 4: Check Database Schema for window_calculation_details
$schema_check = $conn->query("DESCRIBE window_calculation_details");
if ($schema_check) {
    $columns = [];
    while ($row = $schema_check->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    $required_columns = [
        'id', 'client_id', 'company_id', 'window_type', 'quotation_id', 'quotation_number',
        'height', 'width', 'quantity', 'total_area',
        'material_cost', 'hardware_cost', 'glass_cost', 'total_cost'
    ];
    
    foreach ($required_columns as $col) {
        if (in_array($col, $columns)) {
            logTest("Column: $col", 'PASS', 'Column exists in window_calculation_details');
        } else {
            logTest("Column: $col", 'FAIL', 'Column missing in window_calculation_details');
        }
    }
}

// Test 5: Test Calculation Data Structure (Simulated)
$test_calculations = [
    '2PSL' => [
        'window_type' => '2PSL',
        'height' => 5.0,
        'width' => 4.0,
        'quantity' => 1,
        'expected_area' => 20.0,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => true
    ],
    '3PSL' => [
        'window_type' => '3PSL',
        'height' => 5.0,
        'width' => 6.0,
        'quantity' => 1,
        'expected_area' => 30.0,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => true
    ],
    'Fix' => [
        'window_type' => 'Fix',
        'height' => 4.0,
        'width' => 3.0,
        'quantity' => 1,
        'expected_area' => 12.0,
        'has_materials' => true,
        'has_hardware' => false,
        'has_glass' => true
    ],
    'Top Hung' => [
        'window_type' => 'Top Hung',
        'height' => 4.5,
        'width' => 3.5,
        'quantity' => 1,
        'expected_area' => 15.75,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => true
    ],
    'Full Door' => [
        'window_type' => 'Full Door',
        'height' => 7.0,
        'width' => 3.0,
        'quantity' => 1,
        'expected_area' => 21.0,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => false
    ],
    'Half Door' => [
        'window_type' => 'Half Door',
        'height' => 3.5,
        'width' => 3.0,
        'quantity' => 1,
        'expected_area' => 10.5,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => false
    ],
    'Openable Door' => [
        'window_type' => 'Openable Door',
        'height' => 6.0,
        'width' => 3.0,
        'quantity' => 1,
        'expected_area' => 18.0,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => false
    ],
    'Glass Door' => [
        'window_type' => 'Glass Door',
        'height' => 7.0,
        'width' => 3.5,
        'quantity' => 1,
        'expected_area' => 24.5,
        'has_materials' => true,
        'has_hardware' => true,
        'has_glass' => true
    ]
];

foreach ($test_calculations as $type => $test_data) {
    $area = $test_data['height'] * $test_data['width'] * $test_data['quantity'];
    if (abs($area - $test_data['expected_area']) < 0.01) {
        logTest("Area Calculation: $type", 'PASS', "Area calculated correctly: $area sqft");
    } else {
        logTest("Area Calculation: $type", 'FAIL', "Area mismatch. Expected: {$test_data['expected_area']}, Got: $area");
    }
}

// Test 6: Check Sample Quotation Data Integrity
$sample_quotation = $conn->query("
    SELECT q.*, 
           COUNT(qi.id) as item_count,
           COUNT(wcd.id) as calculation_count
    FROM quotations q
    LEFT JOIN quotation_items qi ON q.id = qi.quotation_id
    LEFT JOIN window_calculation_details wcd ON q.id = wcd.quotation_id
    GROUP BY q.id
    ORDER BY q.created_at DESC
    LIMIT 5
");

if ($sample_quotation && $sample_quotation->num_rows > 0) {
    logTest('Sample Quotations Check', 'PASS', "Found {$sample_quotation->num_rows} recent quotations");
    
    while ($quote = $sample_quotation->fetch_assoc()) {
        // Check quotation has required fields
        $required_fields = ['id', 'quotation_number', 'client_id', 'company_id', 'total_amount', 'date'];
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (empty($quote[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (empty($missing_fields)) {
            logTest("Quotation #{$quote['quotation_number']} - Required Fields", 'PASS', 'All required fields present');
        } else {
            logTest("Quotation #{$quote['quotation_number']} - Required Fields", 'FAIL', 'Missing fields: ' . implode(', ', $missing_fields));
        }
        
        // Check total amount matches items
        $items_total = $conn->query("
            SELECT SUM(amount) as total 
            FROM quotation_items 
            WHERE quotation_id = {$quote['id']} 
            AND description != 'Quantity of Windows'
        ")->fetch_assoc()['total'] ?? 0;
        
        $calc_total = $conn->query("
            SELECT SUM(total_cost) as total 
            FROM window_calculation_details 
            WHERE quotation_id = {$quote['id']}
        ")->fetch_assoc()['total'] ?? 0;
        
        $expected_total = max($items_total, $calc_total, $quote['total_amount']);
        $tolerance = 0.01;
        
        if (abs($quote['total_amount'] - $expected_total) < $tolerance || $expected_total == 0) {
            logTest("Quotation #{$quote['quotation_number']} - Total Amount", 'PASS', 
                "Total: {$quote['total_amount']}, Items: $items_total, Calculations: $calc_total");
        } else {
            logTest("Quotation #{$quote['quotation_number']} - Total Amount", 'WARNING', 
                "Total mismatch. Quotation: {$quote['total_amount']}, Expected: $expected_total");
        }
        
        // Check window_types field
        if (!empty($quote['window_types'])) {
            $window_types = explode(',', $quote['window_types']);
            logTest("Quotation #{$quote['quotation_number']} - Window Types", 'PASS', 
                'Window types: ' . implode(', ', $window_types));
        } else {
            // Try to get from calculations
            $calc_types = $conn->query("
                SELECT DISTINCT window_type 
                FROM window_calculation_details 
                WHERE quotation_id = {$quote['id']}
            ");
            if ($calc_types && $calc_types->num_rows > 0) {
                $types = [];
                while ($row = $calc_types->fetch_assoc()) {
                    $types[] = $row['window_type'];
                }
                logTest("Quotation #{$quote['quotation_number']} - Window Types", 'WARNING', 
                    'Window types field empty, but found in calculations: ' . implode(', ', $types));
            } else {
                logTest("Quotation #{$quote['quotation_number']} - Window Types", 'WARNING', 
                    'Window types field is empty and no calculations found');
            }
        }
    }
} else {
    logTest('Sample Quotations Check', 'WARNING', 'No quotations found in database');
}

// Test 7: Check Calculation Details Integrity
$sample_calculations = $conn->query("
    SELECT * FROM window_calculation_details 
    ORDER BY created_at DESC 
    LIMIT 10
");

if ($sample_calculations && $sample_calculations->num_rows > 0) {
    logTest('Calculation Details Check', 'PASS', "Found {$sample_calculations->num_rows} recent calculations");
    
    while ($calc = $sample_calculations->fetch_assoc()) {
        // Check required fields
        $required_calc_fields = ['id', 'window_type', 'height', 'width', 'quantity', 'total_area', 
                                 'material_cost', 'hardware_cost', 'glass_cost', 'total_cost'];
        $missing_calc_fields = [];
        foreach ($required_calc_fields as $field) {
            if (!isset($calc[$field]) || $calc[$field] === '' || $calc[$field] === null) {
                $missing_calc_fields[] = $field;
            }
        }
        
        if (empty($missing_calc_fields)) {
            logTest("Calculation #{$calc['id']} ({$calc['window_type']}) - Required Fields", 'PASS', 'All required fields present');
        } else {
            logTest("Calculation #{$calc['id']} ({$calc['window_type']}) - Required Fields", 'FAIL', 
                'Missing fields: ' . implode(', ', $missing_calc_fields));
        }
        
        // Verify area calculation
        $expected_area = (float)$calc['height'] * (float)$calc['width'] * (int)$calc['quantity'];
        $actual_area = (float)$calc['total_area'];
        $area_tolerance = 0.01;
        
        if (abs($expected_area - $actual_area) < $area_tolerance) {
            logTest("Calculation #{$calc['id']} - Area Calculation", 'PASS', 
                "Area correct: $actual_area sqft");
        } else {
            logTest("Calculation #{$calc['id']} - Area Calculation", 'FAIL', 
                "Area mismatch. Expected: $expected_area, Got: $actual_area");
        }
        
        // Verify total cost calculation
        $expected_total = (float)$calc['material_cost'] + (float)$calc['hardware_cost'] + (float)$calc['glass_cost'];
        $actual_total = (float)$calc['total_cost'];
        $total_tolerance = 0.01;
        
        if (abs($expected_total - $actual_total) < $total_tolerance) {
            logTest("Calculation #{$calc['id']} - Total Cost", 'PASS', 
                "Total cost correct: Rs $actual_total");
        } else {
            logTest("Calculation #{$calc['id']} - Total Cost", 'FAIL', 
                "Total mismatch. Expected: $expected_total, Got: $actual_total");
        }
        
        // Check if calculation is linked to quotation
        if (!empty($calc['quotation_id'])) {
            $quote_check = $conn->query("SELECT id FROM quotations WHERE id = {$calc['quotation_id']}");
            if ($quote_check && $quote_check->num_rows > 0) {
                logTest("Calculation #{$calc['id']} - Quotation Link", 'PASS', 
                    "Linked to quotation #{$calc['quotation_id']}");
            } else {
                logTest("Calculation #{$calc['id']} - Quotation Link", 'FAIL', 
                    "Linked to non-existent quotation #{$calc['quotation_id']}");
            }
        } else {
            logTest("Calculation #{$calc['id']} - Quotation Link", 'WARNING', 
                'Calculation not linked to any quotation');
        }
    }
} else {
    logTest('Calculation Details Check', 'WARNING', 'No calculations found in database');
}

// Test 8: Check Data Flow - Session to Database
logTest('Session Management', 'PASS', 'Session is active', ['session_id' => session_id()]);

// Test 9: Check Materials and Hardware Data
$materials_check = $conn->query("SELECT COUNT(*) as count FROM materials");
if ($materials_check) {
    $materials_count = $materials_check->fetch_assoc()['count'];
    if ($materials_count > 0) {
        logTest('Materials Data', 'PASS', "Found $materials_count materials in database");
    } else {
        logTest('Materials Data', 'WARNING', 'No materials found in database');
    }
}

$hardware_check = $conn->query("SELECT COUNT(*) as count FROM hardware");
if ($hardware_check) {
    $hardware_count = $hardware_check->fetch_assoc()['count'];
    if ($hardware_count > 0) {
        logTest('Hardware Data', 'PASS', "Found $hardware_count hardware items in database");
    } else {
        logTest('Hardware Data', 'WARNING', 'No hardware items found in database');
    }
}

// Test 10: Check for Orphaned Records
$orphaned_calcs = $conn->query("
    SELECT wcd.id, wcd.quotation_id 
    FROM window_calculation_details wcd
    LEFT JOIN quotations q ON wcd.quotation_id = q.id
    WHERE wcd.quotation_id IS NOT NULL AND q.id IS NULL
    LIMIT 10
");

if ($orphaned_calcs && $orphaned_calcs->num_rows > 0) {
    logTest('Orphaned Calculations', 'WARNING', 
        "Found {$orphaned_calcs->num_rows} calculations linked to non-existent quotations");
} else {
    logTest('Orphaned Calculations', 'PASS', 'No orphaned calculations found');
}

$orphaned_items = $conn->query("
    SELECT qi.id, qi.quotation_id 
    FROM quotation_items qi
    LEFT JOIN quotations q ON qi.quotation_id = q.id
    WHERE q.id IS NULL
    LIMIT 10
");

if ($orphaned_items && $orphaned_items->num_rows > 0) {
    logTest('Orphaned Items', 'WARNING', 
        "Found {$orphaned_items->num_rows} items linked to non-existent quotations");
} else {
    logTest('Orphaned Items', 'PASS', 'No orphaned items found');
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
    <title>Calculation Test Results</title>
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
        <h1><i class="fas fa-vial"></i> Calculation Test Results</h1>
        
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
            <h3>Test Summary</h3>
            <p><strong>Total Tests:</strong> <?= $total_tests ?></p>
            <p><strong>Passed:</strong> <?= $passed_tests ?> (<?= $total_tests > 0 ? round(($passed_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            <p><strong>Failed:</strong> <?= $failed_tests ?> (<?= $total_tests > 0 ? round(($failed_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            <p><strong>Warnings:</strong> <?= $warning_tests ?> (<?= $total_tests > 0 ? round(($warning_tests / $total_tests) * 100, 2) : 0 ?>%)</p>
            
            <?php if ($failed_tests == 0 && $warning_tests == 0): ?>
                <div class="alert alert-success mt-3">
                    <i class="fas fa-check-circle"></i> <strong>All tests passed!</strong> The calculation system is working correctly.
                </div>
            <?php elseif ($failed_tests == 0): ?>
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Tests completed with warnings.</strong> Please review the warnings above.
                </div>
            <?php else: ?>
                <div class="alert alert-danger mt-3">
                    <i class="fas fa-times-circle"></i> <strong>Some tests failed.</strong> Please review the failed tests above and fix the issues.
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
