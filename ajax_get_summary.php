<?php
require_once 'db.php';
header('Content-Type: application/json');

// Initialize response array
$response = [
    'status' => 'success',
    'quotation_count' => 0,
    'company_count' => 0,
    'expense_total' => 0,
    'client_count' => 0,
    'timestamp' => date('Y-m-d H:i:s')
];

try {
    // Get quotations count
    $result = $conn->query("SELECT COUNT(*) AS total FROM quotations");
    if ($result) {
        $response['quotation_count'] = (int)$result->fetch_assoc()['total'];
    } else {
        throw new Exception("Failed to get quotations count: " . $conn->error);
    }

    // Get companies count
    $result = $conn->query("SELECT COUNT(*) AS total FROM companies");
    if ($result) {
        $response['company_count'] = (int)$result->fetch_assoc()['total'];
    } else {
        throw new Exception("Failed to get companies count: " . $conn->error);
    }

    // Get expenses total amount in PKR
    $result = $conn->query("SELECT SUM(total_amount) AS total FROM expenses");
    if ($result) {
        $row = $result->fetch_assoc();
        $response['expense_total'] = $row['total'] ? (float)$row['total'] : 0.00;
    } else {
        throw new Exception("Failed to get expenses total: " . $conn->error);
    }

    // Get clients count
    $result = $conn->query("SELECT COUNT(*) AS total FROM clients");
    if ($result) {
        $response['client_count'] = (int)$result->fetch_assoc()['total'];
    } else {
        throw new Exception("Failed to get clients count: " . $conn->error);
    }

    // Get recent quotations if requested
    if (isset($_GET['recent']) && $_GET['recent'] == '1') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; // Default 10, configurable
        $limit = max(1, min($limit, 50)); // Between 1 and 50
        
        $recent_query = "SELECT 
                            q.id,
                            q.quotation_number, 
                            q.date, 
                            q.total_amount,
                            q.status,
                            c.name as client_name,
                            c.phone as client_phone
                        FROM quotations q
                        LEFT JOIN clients c ON q.client_id = c.id
                        ORDER BY q.date DESC, q.created_at DESC 
                        LIMIT $limit";
        $result = $conn->query($recent_query);
        $response['recent_quotations'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $response['recent_quotations'][] = [
                    'id' => (int)$row['id'],
                    'quotation_number' => $row['quotation_number'],
                    'date' => date('d M Y', strtotime($row['date'])),
                    'total_amount' => (float)$row['total_amount'],
                    'total_amount_formatted' => number_format($row['total_amount'], 2),
                    'client_name' => $row['client_name'] ?? 'Unknown Client',
                    'client_phone' => $row['client_phone'] ?? '',
                    'status' => $row['status'] ?? 'draft'
                ];
            }
        }
    }

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
} finally {
    $conn->close();
}

echo json_encode($response);