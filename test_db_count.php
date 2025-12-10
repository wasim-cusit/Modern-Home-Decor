<?php
include 'db.php';

$result = mysqli_query($conn, 'SELECT COUNT(*) as count FROM quotations');
$row = mysqli_fetch_assoc($result);
echo 'Current quotations count: ' . $row['count'] . PHP_EOL;

$result2 = mysqli_query($conn, 'SELECT COUNT(*) as count FROM window_calculation_details');
$row2 = mysqli_fetch_assoc($result2);
echo 'Current window_calculation_details count: ' . $row2['count'] . PHP_EOL;

// Get a sample client and company ID for testing
$client_result = mysqli_query($conn, 'SELECT id FROM clients LIMIT 1');
$client_row = mysqli_fetch_assoc($client_result);
echo 'Sample client ID: ' . ($client_row ? $client_row['id'] : 'No clients found') . PHP_EOL;

$company_result = mysqli_query($conn, 'SELECT id FROM companies LIMIT 1');
$company_row = mysqli_fetch_assoc($company_result);
echo 'Sample company ID: ' . ($company_row ? $company_row['id'] : 'No companies found') . PHP_EOL;
?>
