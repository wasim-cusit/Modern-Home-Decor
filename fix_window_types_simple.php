<?php
/**
 * Fix Window Types in Quotations - Simple Version
 * Updates quotations table with window types from window_calculation_details
 * Can be run directly without login for maintenance
 */

require_once __DIR__ . '/db.php';

$results = [];
$errors = [];

// Get all quotations with empty or null window_types
$quotations_query = $conn->query("
    SELECT id, quotation_number, window_types 
    FROM quotations 
    WHERE window_types IS NULL OR window_types = '' OR window_types = '0'
    ORDER BY created_at DESC
");

if (!$quotations_query) {
    die("Error: " . $conn->error);
}

$updated_count = 0;
$skipped_count = 0;

$conn->begin_transaction();

try {
    while ($quotation = $quotations_query->fetch_assoc()) {
        $quotation_id = $quotation['id'];
        $quotation_number = $quotation['quotation_number'];
        
        // Get unique window types from calculations for this quotation
        $calc_query = $conn->prepare("
            SELECT DISTINCT window_type 
            FROM window_calculation_details 
            WHERE (quotation_id = ? OR quotation_number = ?)
            AND window_type IS NOT NULL AND window_type != ''
        ");
        $calc_query->bind_param("is", $quotation_id, $quotation_number);
        $calc_query->execute();
        $calc_result = $calc_query->get_result();
        
        $window_types = [];
        while ($row = $calc_result->fetch_assoc()) {
            if (!empty($row['window_type'])) {
                $window_types[] = strtolower(trim($row['window_type']));
            }
        }
        $calc_query->close();
        
        // If no calculations, try to get from quotation_items
        if (empty($window_types)) {
            $items_query = $conn->prepare("
                SELECT DISTINCT window_type 
                FROM quotation_items 
                WHERE quotation_id = ?
                AND window_type IS NOT NULL 
                AND window_type != '' 
                AND window_type != 'Quantity of Windows'
            ");
            $items_query->bind_param("i", $quotation_id);
            $items_query->execute();
            $items_result = $items_query->get_result();
            
            while ($row = $items_result->fetch_assoc()) {
                if (!empty($row['window_type'])) {
                    $window_types[] = strtolower(trim($row['window_type']));
                }
            }
            $items_query->close();
        }
        
        if (!empty($window_types)) {
            // Get unique window types and join them
            $unique_types = array_unique($window_types);
            $window_types_string = implode(',', $unique_types);
            
            // Update the quotation
            $update_query = $conn->prepare("
                UPDATE quotations 
                SET window_types = ? 
                WHERE id = ?
            ");
            $update_query->bind_param("si", $window_types_string, $quotation_id);
            
            if ($update_query->execute()) {
                $results[] = [
                    'quotation_number' => $quotation_number,
                    'quotation_id' => $quotation_id,
                    'window_types' => $window_types_string,
                    'status' => 'UPDATED'
                ];
                $updated_count++;
            } else {
                $errors[] = [
                    'quotation_number' => $quotation_number,
                    'quotation_id' => $quotation_id,
                    'error' => $update_query->error
                ];
            }
            $update_query->close();
        } else {
            $results[] = [
                'quotation_number' => $quotation_number,
                'quotation_id' => $quotation_id,
                'window_types' => 'N/A',
                'status' => 'SKIPPED - No window types found'
            ];
            $skipped_count++;
        }
    }
    
    $conn->commit();
    
} catch (Exception $e) {
    $conn->rollback();
    die("Error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Window Types - Results</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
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
            color: white;
        }
        .summary-item.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .summary-item.warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }
        .summary-item.danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        .result-item {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 6px;
            border-left: 4px solid;
        }
        .result-item.updated {
            background: #d4edda;
            border-color: #28a745;
        }
        .result-item.skipped {
            background: #fff3cd;
            border-color: #ffc107;
        }
        .result-item.error {
            background: #f8d7da;
            border-color: #dc3545;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-tools"></i> Fix Window Types - Results</h1>
        
        <div class="summary-card">
            <div class="summary-item success">
                <div style="font-size: 36px; font-weight: bold;"><?= $updated_count ?></div>
                <div>Updated</div>
            </div>
            <div class="summary-item warning">
                <div style="font-size: 36px; font-weight: bold;"><?= $skipped_count ?></div>
                <div>Skipped</div>
            </div>
            <div class="summary-item danger">
                <div style="font-size: 36px; font-weight: bold;"><?= count($errors) ?></div>
                <div>Errors</div>
            </div>
        </div>

        <?php if (!empty($results)): ?>
            <h3>Update Results</h3>
            <?php foreach ($results as $result): ?>
                <div class="result-item <?= strtolower($result['status']) === 'updated' ? 'updated' : 'skipped' ?>">
                    <strong>Quotation #<?= htmlspecialchars($result['quotation_number']) ?></strong>
                    <br>
                    <small>ID: <?= $result['quotation_id'] ?></small>
                    <br>
                    <strong>Window Types:</strong> <?= htmlspecialchars($result['window_types']) ?>
                    <br>
                    <span class="badge bg-<?= strtolower($result['status']) === 'updated' ? 'success' : 'warning' ?>">
                        <?= $result['status'] ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <h3 class="mt-4">Errors</h3>
            <?php foreach ($errors as $error): ?>
                <div class="result-item error">
                    <strong>Quotation #<?= htmlspecialchars($error['quotation_number']) ?></strong>
                    <br>
                    <small>ID: <?= $error['quotation_id'] ?></small>
                    <br>
                    <strong>Error:</strong> <?= htmlspecialchars($error['error']) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (empty($results) && empty($errors)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No quotations found with empty window_types field.
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="test_all_calculations.php" class="btn btn-primary">
                <i class="fas fa-vial"></i> Run Tests Again
            </a>
            <a href="index.php?page=report_quotation" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Quotations
            </a>
        </div>
    </div>
</body>
</html>
