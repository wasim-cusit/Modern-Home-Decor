<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

$action = isset($_POST['action']) ? $_POST['action'] : '';
$response = ['status' => 'error', 'message' => 'Invalid request'];

// Check database connection
if (!$conn) {
    $response = ['status' => 'error', 'message' => 'Database connection failed'];
    echo json_encode($response);
    exit;
}

switch ($action) {
    case 'get_ledger':
        $supplier_id = intval($_POST['supplier_id'] ?? 0);
        if ($supplier_id <= 0) {
            $response = ['status' => 'error', 'message' => 'Invalid supplier.'];
            break;
        }
        $ledger = [];
        // Only show ledger entries that have valid related purchases or are standalone entries
        $result = $conn->query("SELECT sl.date, sl.description, sl.debit, sl.credit, sl.balance, sl.related_purchase_id, sl.created_at 
                               FROM supplier_ledger sl 
                               WHERE sl.supplier_id = $supplier_id 
                               AND (sl.related_purchase_id IS NULL OR sl.related_purchase_id IN (SELECT purchase_id FROM purchases))
                               ORDER BY sl.date ASC, sl.ledger_id ASC");
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Format date for display
                if (!empty($row['date'])) {
                    $dateObj = new DateTime($row['date']);
                    $row['date'] = $dateObj->format('d M Y');
                }
                $ledger[] = $row;
            }
        }
        $response = [
            'status' => 'success',
            'ledger' => $ledger
        ];
        break;
    case 'export_pdf':
        // TODO: Export ledger to PDF
        break;
    case 'export_excel':
        // TODO: Export ledger to Excel
        break;
    default:
        $response['message'] = 'Unknown action';
}
echo json_encode($response); 