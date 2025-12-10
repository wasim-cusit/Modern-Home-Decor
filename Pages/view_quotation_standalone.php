<?php
/**
 * Standalone Quotation View Page
 * Displays complete quotation details with all data correctly
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../db.php';

// Get quotation_id from URL
if (!isset($_GET['quotation_id']) || !is_numeric($_GET['quotation_id'])) {
    die("Error: Invalid quotation ID");
}

$quotation_id = (int)$_GET['quotation_id'];

// Fetch quotation with client and company info - ensure proper company_id matching
$stmt = $conn->prepare("SELECT q.*, c.name AS client_name, c.phone AS client_phone, c.address AS client_address, co.name AS company_name, co.description AS company_description FROM quotations q INNER JOIN clients c ON q.client_id = c.id AND q.company_id = c.company_id INNER JOIN companies co ON q.company_id = co.id WHERE q.id = ?");
$stmt->bind_param("i", $quotation_id);
$stmt->execute();
$quotation = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quotation) {
    die("Error: Quotation not found");
}

// Fetch quotation items
$items = [];
$stmt = $conn->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY id");
$stmt->bind_param("i", $quotation_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

// Fetch calculation details for this quotation
$calculations = [];
if (!empty($quotation['quotation_number'])) {
    $stmt = $conn->prepare("SELECT * FROM window_calculation_details WHERE quotation_id = ? OR quotation_number = ? ORDER BY id");
    $stmt->bind_param("is", $quotation_id, $quotation['quotation_number']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $calculations[] = $row;
    }
    $stmt->close();
}

// Calculate totals from quotation items
// Exclude "Quantity of Windows" row from total calculation (same as main quotation page)
$item_total = 0;
foreach ($items as $item) {
    // Exclude "Quantity of Windows" row from total
    if (isset($item['description']) && $item['description'] !== 'Quantity of Windows') {
        $item_total += (float)($item['amount'] ?? 0);
    }
}

// Calculate totals from calculations
$total_material_cost = 0;
$total_hardware_cost = 0;
$total_glass_cost = 0;
$total_calculation_cost = 0;

foreach ($calculations as $calc) {
    $total_material_cost += (float)($calc['material_cost'] ?? 0);
    $total_hardware_cost += (float)($calc['hardware_cost'] ?? 0);
    $total_glass_cost += (float)($calc['glass_cost'] ?? 0);
    $total_calculation_cost += (float)($calc['total_cost'] ?? 0);
}

// Determine the authoritative total amount
// Priority: 1) quotation total_amount, 2) calculation total, 3) items total
$grand_total = (float)($quotation['total_amount'] ?? 0);
if ($grand_total == 0 && $total_calculation_cost > 0) {
    $grand_total = $total_calculation_cost;
} elseif ($grand_total == 0 && $item_total > 0) {
    $grand_total = $item_total;
}

// If no calculations but we have items, use item total for calculation cost
if ($total_calculation_cost == 0 && $item_total > 0) {
    $total_calculation_cost = $item_total;
}

// Function to format window type for display
function formatWindowType($type) {
    if (empty($type)) return '';
    
    $type = trim($type);
    $type = strtolower($type);
    
    // Map common window type abbreviations to formatted names
    $typeMap = [
        '2psl' => '2PSL',
        '3psl' => '3PSL',
        'fix' => 'Fix',
        'fixed' => 'Fix',
        'hungwindow' => 'Hung Window',
        'tophung' => 'Top Hung',
        'halfdoor' => 'Half Door',
        'half_door' => 'Half Door',
        'fulldoor' => 'Full Door',
        'full_door' => 'Full Door',
        'openable' => 'Openable',
        'openable_door' => 'Openable Door',
        'glassdoor' => 'Glass Door',
        'glass_door' => 'Glass Door',
    ];
    
    if (isset($typeMap[$type])) {
        return $typeMap[$type];
    }
    
    // Default: capitalize first letter, uppercase rest if it's an abbreviation
    if (preg_match('/^\d+[a-z]+$/', $type)) {
        // Pattern like "2psl" -> "2PSL"
        return preg_replace_callback('/(\d+)([a-z]+)/', function($matches) {
            return $matches[1] . strtoupper($matches[2]);
        }, $type);
    }
    
    // Otherwise, capitalize first letter
    return ucfirst($type);
}

// Function to format window types string (comma-separated)
function formatWindowTypes($windowTypesString) {
    if (empty($windowTypesString)) return '';
    
    $types = explode(',', $windowTypesString);
    $formatted = array_map('formatWindowType', $types);
    return implode(', ', array_filter($formatted));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation #<?= htmlspecialchars($quotation['quotation_number']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .quotation-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
        }
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e3eaf1;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .company-logo {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            border: 2px solid #e3eaf1;
            object-fit: contain;
        }
        .company-details h2 {
            margin: 0;
            color: #1976d2;
            font-size: 24px;
            font-weight: 700;
        }
        .company-details p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 14px;
        }
        .quotation-info-box {
            text-align: right;
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 8px;
            border: 1px solid #e3eaf1;
        }
        .quotation-info-box .quotation-number {
            font-size: 18px;
            font-weight: 700;
            color: #1976d2;
            margin-bottom: 5px;
        }
        .quotation-info-box .quotation-date {
            font-size: 14px;
            color: #666;
        }
        .info-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #e3eaf1;
        }
        .info-card h5 {
            margin: 0 0 15px 0;
            color: #1976d2;
            font-size: 16px;
            font-weight: 600;
            border-bottom: 2px solid #1976d2;
            padding-bottom: 8px;
        }
        .info-card p {
            margin: 8px 0;
            color: #333;
            font-size: 14px;
        }
        .info-card strong {
            color: #555;
            min-width: 100px;
            display: inline-block;
        }
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1976d2;
            margin: 30px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e3eaf1;
        }
        .table-responsive {
            margin-bottom: 30px;
        }
        .table {
            border-collapse: collapse;
            width: 100%;
            background: #fff;
        }
        .table thead {
            background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
            color: #fff;
        }
        .table thead th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #1565c0;
        }
        .table tbody td {
            padding: 12px;
            border: 1px solid #e3eaf1;
        }
        .table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        .table tbody tr:hover {
            background: #e3f2fd;
        }
        .calculation-details-container {
            margin-bottom: 30px;
        }
        .detailed-calculation-card {
            background: #fff;
            border: 2px solid #1976d2;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(25,118,210,0.1);
            margin-bottom: 20px;
        }
        .calculation-header-collapsible {
            background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
            color: #fff;
            padding: 15px 20px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background 0.3s;
        }
        .calculation-header-collapsible:hover {
            background: linear-gradient(135deg, #1565c0 0%, #0d47a1 100%);
        }
        .calc-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .calc-header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .calc-total-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
        }
        .collapse-icon {
            transition: transform 0.3s;
        }
        .collapse-icon.rotated {
            transform: rotate(180deg);
        }
        .calculation-content-collapsible {
            padding: 20px;
        }
        .calc-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e3eaf1;
        }
        .calc-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .calc-summary-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e3eaf1;
        }
        .calc-section-title {
            color: #1976d2;
            font-weight: 700;
            font-size: 16px;
            margin: 0 0 15px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #1976d2;
        }
        .calc-detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .calc-detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .calc-detail-label {
            font-weight: 500;
            color: #666;
            font-size: 13px;
        }
        .calc-detail-value {
            color: #1976d2;
            font-weight: 600;
            font-size: 15px;
        }
        .calc-materials-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .calc-material-row {
            display: grid;
            grid-template-columns: 2fr 1.5fr 1.5fr;
            gap: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
            align-items: center;
        }
        .material-name {
            font-weight: 500;
            color: #333;
        }
        .material-qty {
            color: #666;
            font-size: 14px;
            text-align: right;
        }
        .material-cost {
            color: #1976d2;
            font-weight: 600;
            text-align: right;
        }
        .calc-summary-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .calc-summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e3eaf1;
        }
        .calc-summary-row:last-child {
            border-bottom: none;
        }
        .calc-grand-total {
            border-top: 2px solid #1976d2;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 18px;
            font-weight: 700;
        }
        .calc-grand-total .summary-label,
        .calc-grand-total .summary-value {
            color: #1976d2;
            font-size: 18px;
        }
        .summary-label {
            font-weight: 500;
            color: #555;
        }
        .summary-value {
            color: #1976d2;
            font-weight: 600;
        }
        .summary-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #fff 100%);
            border: 2px solid #1976d2;
            border-radius: 10px;
            padding: 25px;
            margin: 30px 0;
        }
        .summary-box h4 {
            margin: 0 0 20px 0;
            color: #1976d2;
            font-weight: 700;
            text-align: center;
            font-size: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e3eaf1;
            font-size: 16px;
        }
        .summary-row:last-child {
            border-bottom: none;
            border-top: 2px solid #1976d2;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 20px;
            font-weight: 700;
            color: #1976d2;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e3eaf1;
        }
        .btn-action {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-print {
            background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
            color: #fff;
        }
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(25,118,210,0.3);
            color: #fff;
        }
        .btn-back {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: #fff;
        }
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108,117,125,0.3);
            color: #fff;
        }
        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            body {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                color: #000 !important;
                font-size: 11pt;
            }
            .quotation-wrapper {
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                border: none !important;
                border-radius: 0 !important;
            }
            .action-buttons {
                display: none !important;
            }
            .detailed-calculation-card {
                page-break-inside: avoid;
                margin-bottom: 15px !important;
                border: 1px solid #ddd !important;
            }
            .calculation-content-collapsible {
                display: block !important;
            }
            .calculation-header-collapsible {
                cursor: default !important;
                background: #2c3e50 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .collapse-icon {
                display: none !important;
            }
            .calc-section {
                page-break-inside: avoid;
            }
            .calc-materials-list,
            .calc-summary-list {
                page-break-inside: avoid;
            }
        }
        @media (max-width: 768px) {
            .info-cards {
                grid-template-columns: 1fr;
            }
            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }
            .quotation-info-box {
                width: 100%;
                text-align: left;
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="quotation-wrapper">
        <!-- Header Section -->
        <div class="header-section">
            <div class="company-info">
                <img src="../logo/mod.jpg" alt="Company Logo" class="company-logo" onerror="this.style.display='none'; this.onerror=null;">
                <div class="company-details">
                    <h2><?= htmlspecialchars($quotation['company_name'] ?? 'MODERN WINDOWS & DOORS') ?></h2>
                    <?php if (!empty($quotation['company_description'])): ?>
                        <p><?= htmlspecialchars($quotation['company_description']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="quotation-info-box">
                <div class="quotation-number">#<?= htmlspecialchars($quotation['quotation_number']) ?></div>
                <div class="quotation-date">
                    <i class="fas fa-calendar"></i> Date: <?= date('d M Y', strtotime($quotation['date'])) ?><br>
                    <i class="fas fa-clock"></i> Created: <?= date('d M Y H:i', strtotime($quotation['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- Client & Quotation Info Cards -->
        <div class="info-cards">
            <div class="info-card">
                <h5><i class="fas fa-user"></i> Client Information</h5>
                <p><strong>Name:</strong> <?= htmlspecialchars($quotation['client_name']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($quotation['client_phone'] ?? 'N/A') ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($quotation['client_address'] ?? 'N/A') ?></p>
            </div>
            <div class="info-card">
                <h5><i class="fas fa-file-invoice"></i> Quotation Details</h5>
                <p><strong>Quotation #:</strong> <?= htmlspecialchars($quotation['quotation_number']) ?></p>
                <p><strong>Date:</strong> <?= date('d M Y', strtotime($quotation['date'])) ?></p>
                <p><strong>Status:</strong> <span style="color: #4caf50; font-weight: 600;"><?= htmlspecialchars($quotation['status'] ?? 'Active') ?></span></p>
                <?php 
                // Always get window types from calculations (source of truth)
                $windowTypesFromCalcs = [];
                foreach ($calculations as $calc) {
                    if (!empty($calc['window_type'])) {
                        $windowTypesFromCalcs[] = strtolower(trim($calc['window_type']));
                    }
                }
                // Also check items if no calculations
                if (empty($windowTypesFromCalcs)) {
                    foreach ($items as $item) {
                        if (!empty($item['window_type']) && $item['window_type'] !== 'Quantity of Windows') {
                            $windowTypesFromCalcs[] = strtolower(trim($item['window_type']));
                        }
                    }
                }
                // Fallback to stored window_types if still empty
                if (empty($windowTypesFromCalcs) && !empty($quotation['window_types'])) {
                    $storedTypes = explode(',', $quotation['window_types']);
                    foreach ($storedTypes as $type) {
                        $type = strtolower(trim($type));
                        if (!empty($type)) {
                            $windowTypesFromCalcs[] = $type;
                        }
                    }
                }
                if (!empty($windowTypesFromCalcs)) {
                    $uniqueTypes = array_unique($windowTypesFromCalcs);
                    echo '<p><strong>Window Types:</strong> ' . htmlspecialchars(formatWindowTypes(implode(',', $uniqueTypes))) . '</p>';
                }
                ?>
            </div>
        </div>

        <!-- Quotation Items -->
        <?php if (!empty($items)): ?>
            <h3 class="section-title"><i class="fas fa-list"></i> Quotation Items</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Description</th>
                            <th>Unit</th>
                            <th>Area (Sq.ft)</th>
                            <th>Rate (Rs/Sq.ft)</th>
                            <th>Quantity</th>
                            <th>Amount (Rs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item): 
                            $item_amount = (float)($item['amount'] ?? 0);
                        ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($item['description'] ?? '') ?></td>
                                <td><?= htmlspecialchars($item['unit'] ?? 'Sft') ?></td>
                                <td><?= number_format((float)($item['area'] ?? 0), 2) ?></td>
                                <td><?= number_format((float)($item['rate_per_sft'] ?? 0), 2) ?></td>
                                <td><?= number_format((float)($item['quantity'] ?? 0), 2) ?></td>
                                <td><strong><?= number_format($item_amount, 2) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: #e3f2fd; font-weight: 700;">
                            <td colspan="6" style="text-align: right;">Total Amount:</td>
                            <td style="color: #1976d2; font-size: 18px;">Rs <?= number_format($item_total, 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Calculation Details -->
        <?php if (!empty($calculations)): ?>
            <h3 class="section-title"><i class="fas fa-calculator"></i> Detailed Calculation Breakdown</h3>
            <div class="calculation-details-container">
                <?php foreach ($calculations as $index => $calc): 
                    $calcNum = $index + 1;
                    $windowType = formatWindowType($calc['window_type'] ?? 'Window');
                    $height = (float)($calc['height'] ?? 0);
                    $width = (float)($calc['width'] ?? 0);
                    $quantity = (int)($calc['quantity'] ?? 1);
                    $totalArea = (float)($calc['total_area'] ?? 0);
                ?>
                    <div class="detailed-calculation-card">
                        <div class="calculation-header-collapsible" onclick="toggleCalculation(<?= $calcNum ?>)">
                            <div class="calc-header-left">
                                <i class="fas fa-window-maximize"></i>
                                <strong><?= $windowType ?> #<?= $calcNum ?></strong>
                            </div>
                            <div class="calc-header-right">
                                <span class="calc-total-badge">Rs <?= number_format((float)($calc['total_cost'] ?? 0), 2) ?></span>
                                <i class="fas fa-chevron-down collapse-icon" id="icon-<?= $calcNum ?>"></i>
                            </div>
                        </div>
                        <div class="calculation-content-collapsible" id="calc-<?= $calcNum ?>" style="display: none;">
                            <!-- Window Details -->
                            <div class="calc-section">
                                <h5 class="calc-section-title">Window Details</h5>
                                <div class="calc-detail-grid">
                                    <div class="calc-detail-item">
                                        <span class="calc-detail-label">Quantity</span>
                                        <span class="calc-detail-value"><?= $quantity ?></span>
                                    </div>
                                    <div class="calc-detail-item">
                                        <span class="calc-detail-label">Height</span>
                                        <span class="calc-detail-value"><?= number_format($height, 2) ?> feet (<?= number_format($height, 2) ?> ft)</span>
                                    </div>
                                    <div class="calc-detail-item">
                                        <span class="calc-detail-label">Width</span>
                                        <span class="calc-detail-value"><?= number_format($width, 2) ?> feet (<?= number_format($width, 2) ?> ft)</span>
                                    </div>
                                    <div class="calc-detail-item">
                                        <span class="calc-detail-label">Total Area</span>
                                        <span class="calc-detail-value"><?= number_format($totalArea, 2) ?> sft</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Main Materials -->
                            <div class="calc-section">
                                <h5 class="calc-section-title">Main Materials</h5>
                                <div class="calc-materials-list">
                                    <?php 
                                    $mainMaterials = [
                                        'frame' => ['name' => 'Frame', 'length' => (float)($calc['frame_length'] ?? 0), 'cost' => (float)($calc['frame_cost'] ?? 0)],
                                        'sash' => ['name' => 'Sash', 'length' => (float)($calc['sash_length'] ?? 0), 'cost' => (float)($calc['sash_cost'] ?? 0)],
                                        'net_sash' => ['name' => 'Net Sash', 'length' => (float)($calc['net_sash_length'] ?? 0), 'cost' => (float)($calc['net_sash_cost'] ?? 0)],
                                        'beading' => ['name' => 'Beading', 'length' => (float)($calc['beading_length'] ?? 0), 'cost' => (float)($calc['beading_cost'] ?? 0)],
                                        'interlock' => ['name' => 'Interlock', 'length' => (float)($calc['interlock_length'] ?? 0), 'cost' => (float)($calc['interlock_cost'] ?? 0)],
                                    ];
                                    $hasMainMaterials = false;
                                    foreach ($mainMaterials as $material):
                                        // Show if length > 0 OR cost > 0 (even if one is 0, show if the other exists)
                                        if ($material['length'] > 0 || $material['cost'] > 0):
                                            $hasMainMaterials = true;
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name"><?= $material['name'] ?></span>
                                            <span class="material-qty"><?= $material['length'] > 0 ? number_format($material['length'], 2) . ' lengths' : 'N/A' ?></span>
                                            <span class="material-cost">Rs. <?= $material['cost'] > 0 ? number_format($material['cost'], 2) : '0.00' ?></span>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach;
                                    if (!$hasMainMaterials && (float)($calc['material_cost'] ?? 0) > 0):
                                        // If no individual materials but total material cost exists, show a note
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name" style="font-style: italic; color: #666;">Material details not available</span>
                                            <span class="material-qty"></span>
                                            <span class="material-cost">Total: Rs. <?= number_format((float)($calc['material_cost'] ?? 0), 2) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Material Requirements -->
                            <div class="calc-section">
                                <h5 class="calc-section-title">Material Requirements</h5>
                                <div class="calc-materials-list">
                                    <?php 
                                    $materialRequirements = [
                                        'steel' => ['name' => 'Steel', 'qty' => (float)($calc['steel_quantity'] ?? 0), 'unit' => 'lengths', 'cost' => (float)($calc['steel_cost'] ?? 0)],
                                        'net' => ['name' => 'Net', 'qty' => (float)($calc['net_area'] ?? 0), 'unit' => 'sft', 'cost' => (float)($calc['net_cost'] ?? 0)],
                                        'net_rubber' => ['name' => 'Net Rubber', 'qty' => (float)($calc['net_rubber_quantity'] ?? 0), 'unit' => '', 'cost' => (float)($calc['net_rubber_cost'] ?? 0)],
                                        'burshi' => ['name' => 'Burshi', 'qty' => (float)($calc['burshi_length'] ?? 0), 'unit' => 'ft', 'cost' => (float)($calc['burshi_cost'] ?? 0)],
                                    ];
                                    $hasMaterialReqs = false;
                                    foreach ($materialRequirements as $material):
                                        if ($material['qty'] > 0 || $material['cost'] > 0):
                                            $hasMaterialReqs = true;
                                            $qtyDisplay = $material['qty'] > 0 ? number_format($material['qty'], 2) . ($material['unit'] ? ' ' . $material['unit'] : '') : 'N/A';
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name"><?= $material['name'] ?></span>
                                            <span class="material-qty"><?= $qtyDisplay ?></span>
                                            <span class="material-cost">Rs. <?= $material['cost'] > 0 ? number_format($material['cost'], 2) : '0.00' ?></span>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach;
                                    if (!$hasMaterialReqs && (float)($calc['material_cost'] ?? 0) > 0):
                                        // If no individual materials but total material cost exists, show a note
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name" style="font-style: italic; color: #666;">Material requirement details not available</span>
                                            <span class="material-qty"></span>
                                            <span class="material-cost">Total: Rs. <?= number_format((float)($calc['material_cost'] ?? 0), 2) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Hardware Items -->
                            <div class="calc-section">
                                <h5 class="calc-section-title">Hardware Items</h5>
                                <div class="calc-materials-list">
                                    <?php 
                                    $hardwareItems = [
                                        'locks' => ['name' => 'Locks', 'unit' => 'pcs', 'qty' => (int)($calc['locks'] ?? 0), 'cost' => (float)($calc['locks_cost'] ?? 0)],
                                        'dummy' => ['name' => 'Dummy', 'unit' => 'pcs', 'qty' => (int)($calc['dummy'] ?? 0), 'cost' => (float)($calc['dummy_cost'] ?? 0)],
                                        'boofer' => ['name' => 'Boofer', 'unit' => 'pcs', 'qty' => (int)($calc['boofer'] ?? 0), 'cost' => (float)($calc['boofer_cost'] ?? 0)],
                                        'stopper' => ['name' => 'Stopper', 'unit' => 'pcs', 'qty' => (int)($calc['stopper'] ?? 0), 'cost' => (float)($calc['stopper_cost'] ?? 0)],
                                        'double_wheel' => ['name' => 'Double Wheel', 'unit' => 'pcs', 'qty' => (int)($calc['double_wheel'] ?? 0), 'cost' => (float)($calc['double_wheel_cost'] ?? 0)],
                                        'net_wheel' => ['name' => 'Net Wheel', 'unit' => 'pcs', 'qty' => (int)($calc['net_wheel'] ?? 0), 'cost' => (float)($calc['net_wheel_cost'] ?? 0)],
                                        'sada_screw' => ['name' => 'Sada Screw', 'unit' => 'pcs', 'qty' => (int)($calc['sada_screw'] ?? 0), 'cost' => (float)($calc['sada_screw_cost'] ?? 0)],
                                        'fitting_screw' => ['name' => 'Fitting Screw', 'unit' => 'pcs', 'qty' => (int)($calc['fitting_screw'] ?? 0), 'cost' => (float)($calc['fitting_screw_cost'] ?? 0)],
                                        'self_screw' => ['name' => 'Self Screw', 'unit' => 'kg', 'qty' => (float)($calc['self_screw'] ?? 0), 'cost' => (float)($calc['self_screw_cost'] ?? 0)],
                                        'rawal_plug' => ['name' => 'Rawal Plug', 'unit' => 'pcs', 'qty' => (int)($calc['rawal_plug'] ?? 0), 'cost' => (float)($calc['rawal_plug_cost'] ?? 0)],
                                        'silicon_white' => ['name' => 'Silicon White', 'unit' => 'pcs', 'qty' => (int)($calc['silicon_white'] ?? 0), 'cost' => (float)($calc['silicon_white_cost'] ?? 0)],
                                        'hole_caps' => ['name' => 'Hole Caps', 'unit' => 'pcs', 'qty' => (int)($calc['hole_caps'] ?? 0), 'cost' => (float)($calc['hole_caps_cost'] ?? 0)],
                                        'water_caps' => ['name' => 'Water Caps', 'unit' => 'pcs', 'qty' => (int)($calc['water_caps'] ?? 0), 'cost' => (float)($calc['water_caps_cost'] ?? 0)],
                                    ];
                                    $hasHardware = false;
                                    foreach ($hardwareItems as $item):
                                        // Show item if quantity or cost is greater than 0
                                        if ($item['qty'] > 0 || $item['cost'] > 0):
                                            $hasHardware = true;
                                            $qtyDisplay = $item['qty'] > 0 ? ($item['unit'] === 'kg' ? number_format($item['qty'], 2) : (string)$item['qty']) : 'N/A';
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name"><?= $item['name'] ?></span>
                                            <span class="material-qty"><?= $qtyDisplay ?> <?= $item['unit'] ?></span>
                                            <span class="material-cost">Rs. <?= $item['cost'] > 0 ? number_format($item['cost'], 2) : '0.00' ?></span>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach;
                                    if (!$hasHardware && (float)($calc['hardware_cost'] ?? 0) > 0):
                                        // If no individual hardware but total hardware cost exists, show a note
                                    ?>
                                        <div class="calc-material-row">
                                            <span class="material-name" style="font-style: italic; color: #666;">Hardware details not available</span>
                                            <span class="material-qty"></span>
                                            <span class="material-cost">Total: Rs. <?= number_format((float)($calc['hardware_cost'] ?? 0), 2) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Glass -->
                            <?php if (!empty($calc['glass_cost'])): ?>
                                <div class="calc-section">
                                    <h5 class="calc-section-title">Glass</h5>
                                    <div class="calc-materials-list">
                                        <div class="calc-material-row">
                                            <span class="material-name">6mm Plain Glass</span>
                                            <span class="material-qty"><?= number_format($totalArea, 2) ?> sft</span>
                                            <span class="material-cost">Rs. <?= number_format((float)$calc['glass_cost'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Cost Summary -->
                            <div class="calc-section calc-summary-section">
                                <h5 class="calc-section-title">Cost Summary</h5>
                                <div class="calc-summary-list">
                                    <div class="calc-summary-row">
                                        <span class="summary-label">Total Materials Cost</span>
                                        <span class="summary-value">Rs. <?= number_format((float)($calc['material_cost'] ?? 0), 2) ?></span>
                                    </div>
                                    <div class="calc-summary-row">
                                        <span class="summary-label">Total Hardware Cost</span>
                                        <span class="summary-value">Rs. <?= number_format((float)($calc['hardware_cost'] ?? 0), 2) ?></span>
                                    </div>
                                    <div class="calc-summary-row">
                                        <span class="summary-label">Glass Cost</span>
                                        <span class="summary-value">Rs. <?= number_format((float)($calc['glass_cost'] ?? 0), 2) ?></span>
                                    </div>
                                    <div class="calc-summary-row calc-grand-total">
                                        <span class="summary-label">Grand Total</span>
                                        <span class="summary-value">Rs. <?= number_format((float)($calc['total_cost'] ?? 0), 2) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Summary Box -->
        <div class="summary-box">
            <h4><i class="fas fa-chart-line"></i> Summary</h4>
            <?php if (!empty($calculations)): ?>
                <div class="summary-row">
                    <span>Total Material Cost:</span>
                    <span>Rs <?= number_format($total_material_cost, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Total Hardware Cost:</span>
                    <span>Rs <?= number_format($total_hardware_cost, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Total Glass Cost:</span>
                    <span>Rs <?= number_format($total_glass_cost, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Total Cost (from calculations):</span>
                    <span>Rs <?= number_format($total_calculation_cost, 2) ?></span>
                </div>
            <?php elseif (!empty($items)): ?>
                <div class="summary-row">
                    <span>Total Amount (from items):</span>
                    <span>Rs <?= number_format($item_total, 2) ?></span>
                </div>
            <?php endif; ?>
            <div class="summary-row">
                <span>Grand Total:</span>
                <span>Rs <?= number_format($grand_total, 2) ?></span>
            </div>
        </div>

        <!-- Notes & Terms -->
        <?php if (!empty($quotation['notes']) || !empty($quotation['terms'])): ?>
            <div class="info-cards" style="margin-top: 30px;">
                <?php if (!empty($quotation['notes'])): ?>
                    <div class="info-card">
                        <h5><i class="fas fa-sticky-note"></i> Notes</h5>
                        <div style="white-space: pre-wrap; line-height: 1.8; color: #333;">
                            <?php
                            // Process notes: convert escape sequences to proper formatting
                            $notes = $quotation['notes'];
                            // Remove escaped quotes and backslashes
                            $notes = stripslashes($notes);
                            // Convert literal \r\n to actual newlines
                            $notes = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $notes);
                            // Convert actual newlines to <br> for HTML display
                            $notes = nl2br(htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'));
                            echo $notes;
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($quotation['terms'])): ?>
                    <div class="info-card">
                        <h5><i class="fas fa-file-contract"></i> Terms & Conditions</h5>
                        <div style="white-space: pre-wrap; line-height: 1.8; color: #333;">
                            <?php
                            // Process terms: convert escape sequences to proper formatting
                            $terms = $quotation['terms'];
                            // Remove escaped quotes and backslashes
                            $terms = stripslashes($terms);
                            // Convert literal \r\n to actual newlines
                            $terms = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $terms);
                            // Convert actual newlines to <br> for HTML display
                            $terms = nl2br(htmlspecialchars($terms, ENT_QUOTES, 'UTF-8'));
                            echo $terms;
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button onclick="window.print()" class="btn-action btn-print">
                <i class="fas fa-print"></i> Print Quotation
            </button>
            <a href="../index.php?page=reports_invoices" class="btn-action btn-back">
                <i class="fas fa-arrow-left"></i> Back to Invoices
            </a>
            <a href="../index.php?page=report_quotation&company_id=<?= $quotation['company_id'] ?>" class="btn-action btn-back">
                <i class="fas fa-list"></i> Back to Quotations
            </a>
        </div>
    </div>

    <script>
        // Print functionality
        function printQuotation() {
            window.print();
        }
        
        // Toggle calculation details
        function toggleCalculation(calcNum) {
            const content = document.getElementById('calc-' + calcNum);
            const icon = document.getElementById('icon-' + calcNum);
            
            if (content.style.display === 'none') {
                content.style.display = 'block';
                icon.classList.add('rotated');
            } else {
                content.style.display = 'none';
                icon.classList.remove('rotated');
            }
        }
    </script>
</body>
</html>
