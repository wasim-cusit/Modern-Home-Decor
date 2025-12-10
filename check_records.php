<?php
include 'db.php';

$result = mysqli_query($conn, 'SELECT COUNT(*) as count FROM window_calculation_details');
$row = mysqli_fetch_assoc($result);
echo 'Records in table: ' . $row['count'] . PHP_EOL;

// Try a simple insert to see what happens
echo "Trying a simple test insert...\n";
$test_result = mysqli_query($conn, "INSERT INTO window_calculation_details (client_id, company_id, window_type, height, width, quantity, total_area, material_cost, hardware_cost, glass_cost, total_cost) VALUES (31, 1, 'Test', 1.0, 1.0, 1, 1.0, 100.0, 50.0, 200.0, 350.0)");

if ($test_result) {
    echo "Simple insert SUCCESS!\n";
    $insert_id = mysqli_insert_id($conn);
    echo "Insert ID: $insert_id\n";
    
    // Clean up the test record
    mysqli_query($conn, "DELETE FROM window_calculation_details WHERE id = $insert_id");
    echo "Test record cleaned up.\n";
} else {
    echo "Simple insert FAILED: " . mysqli_error($conn) . "\n";
}
?>
