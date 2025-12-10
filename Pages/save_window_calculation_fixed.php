<?php
// Fixed version of save_window_calculation.php that works with the database schema
ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/log.txt');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

require_once __DIR__ . '/../db.php';

ob_clean();
header('Content-Type: application/json');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

try {
    if (!isset($_POST['action']) || $_POST['action'] !== 'save_calculation') {
        throw new Exception("Invalid request");
    }

    $required = ['client_id', 'company_id', 'window_type', 'height', 'width', 'quantity', 'total_area', 'material_cost', 'hardware_cost', 'glass_cost', 'total_cost'];
    foreach ($required as $field) {
        if (!isset($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    $conn->begin_transaction();

    // Check client & company
    $check = $conn->prepare("SELECT 1 FROM clients WHERE id = ? AND company_id = ?");
    $check->bind_param("ii", $_POST['client_id'], $_POST['company_id']);
    $check->execute();
    $check->store_result();
    if ($check->num_rows === 0) {
        throw new Exception("Client not found or doesn't belong to company");
    }
    $check->close();

    // Generate quotation number
    $quotation_number = 'QP-' . date('YmdHis');
    
    // Create quotation
    // Note: total_amount is decimal, so use 'd' not 's'
    $quotation_stmt = $conn->prepare("INSERT INTO quotations (company_id, client_id, quotation_number, date, total_amount, window_types) VALUES (?, ?, ?, ?, ?, ?)");
    $quotation_company_id = (int)$_POST['company_id'];
    $quotation_client_id = (int)$_POST['client_id'];
    $quotation_date = date('Y-m-d');
    $quotation_total = floatval($_POST['total_cost']);
    $quotation_window_type = $_POST['window_type'];
    
    $quotation_stmt->bind_param("iissds", $quotation_company_id, $quotation_client_id, $quotation_number, $quotation_date, $quotation_total, $quotation_window_type);
    
    if (!$quotation_stmt->execute()) {
        throw new Exception("Failed to create quotation: " . $quotation_stmt->error);
    }
    
    $quotation_id = $conn->insert_id;
    $quotation_stmt->close();
    
    // Insert calculation with essential fields only
    $stmt = $conn->prepare("
        INSERT INTO window_calculation_details (
            client_id, company_id, window_type, quotation_id, quotation_number,
            height, width, quantity, total_area,
            material_cost, hardware_cost, glass_cost, total_cost
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $client_id = (int)$_POST['client_id'];
    $company_id = (int)$_POST['company_id'];
    $window_type = $_POST['window_type'];
    $height = floatval($_POST['height']);
    $width = floatval($_POST['width']);
    $quantity = (int)$_POST['quantity'];
    $total_area = floatval($_POST['total_area']);
    $material_cost = floatval($_POST['material_cost']);
    $hardware_cost = floatval($_POST['hardware_cost']);
    $glass_cost = floatval($_POST['glass_cost']);
    $total_cost = floatval($_POST['total_cost']);
    
    $stmt->bind_param("iisisiddddddd", 
        $client_id, $company_id, $window_type, $quotation_id, $quotation_number, // quotation_number is string 's', not 'i'
        $height, $width, $quantity, $total_area,
        $material_cost, $hardware_cost, $glass_cost, $total_cost
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to save calculation: " . $stmt->error);
    }
    
    $calculation_id = $conn->insert_id;
    $stmt->close();
    
    $conn->commit();
    
    ob_clean();
    echo json_encode([
        'success' => true,
        'id' => $calculation_id,
        'quotation_id' => $quotation_id,
        'quotation_number' => $quotation_number,
        'message' => 'Calculation and quotation saved successfully!'
    ]);

} catch (Exception $e) {
    ob_clean();
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit;
}
?>
