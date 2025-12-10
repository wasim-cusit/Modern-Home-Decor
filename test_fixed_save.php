<?php
// Test the fixed save_window_calculation.php endpoint
$testData = [
    'action' => 'save_calculation',
    'client_id' => 31,
    'company_id' => 1,
    'window_type' => '2PSL Window',
    'height' => 6.0,
    'width' => 4.0,
    'quantity' => 2,
    'total_area' => 48.0,
    'material_cost' => 1200.0,
    'hardware_cost' => 300.0,
    'glass_cost' => 9600.0,
    'total_cost' => 11100.0
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/_invoice/Pages/save_window_calculation_fixed.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($testData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";

$result = json_decode($response, true);
if ($result && $result['success']) {
    echo "✅ Fixed 2PSL Window Calculator test PASSED!\n";
    echo "Quotation ID: " . $result['quotation_id'] . "\n";
    echo "Quotation Number: " . $result['quotation_number'] . "\n";
} else {
    echo "❌ Fixed 2PSL Window Calculator test FAILED!\n";
    if ($result) {
        echo "Error: " . $result['error'] . "\n";
    }
}
?>
