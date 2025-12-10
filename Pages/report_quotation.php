<?php
/**
 * Quotation Report Page
 * Shows list of all quotations for selected company
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../db.php';

// Fetch all companies for dropdown
$companies = [];
$stmt = $conn->prepare("SELECT id, name FROM companies ORDER BY name");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $companies[] = $row;
    }
    $stmt->close();
}

// Get selected company - check GET first (including 0 for "All Companies")
// Only use session if GET parameter is not set at all
if (isset($_GET['company_id'])) {
    $company_filter = (int)$_GET['company_id'];
} elseif (isset($_SESSION['selected_company_id'])) {
    $company_filter = (int)$_SESSION['selected_company_id'];
} elseif (isset($_SESSION['current_company_id'])) {
    $company_filter = (int)$_SESSION['current_company_id'];
} else {
    $company_filter = 0; // Default to 0 (All Companies) if nothing is set
}

// Store in session only if a specific company is selected (not "All Companies")
if ($company_filter > 0) {
    $_SESSION['current_company_id'] = $company_filter;
    $_SESSION['selected_company_id'] = $company_filter;
}

// Pagination variables
$per_page = 10;
$page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = max(0, ($page_num - 1) * $per_page);

// Filter variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$qp_search = isset($_GET['qp_search']) ? trim($_GET['qp_search']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

// Build conditions for WHERE clause
$conditions = [];
$params = [];
$param_types = "";

if ($company_filter > 0) {
    $conditions[] = "q.company_id = ?";
    $params[] = $company_filter;
    $param_types .= "i";
}
if (!empty($search)) {
    $conditions[] = "(c.name LIKE ?)";
    $params[] = "%$search%";
    $param_types .= "s";
}
if (!empty($qp_search)) {
    $conditions[] = "(q.quotation_number LIKE ?)";
    $params[] = "%$qp_search%";
    $param_types .= "s";
}
if (!empty($date_from) && !empty($date_to)) {
    $conditions[] = "q.date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $param_types .= "ss";
} elseif (!empty($date_from)) {
    $conditions[] = "q.date >= ?";
    $params[] = $date_from;
    $param_types .= "s";
} elseif (!empty($date_to)) {
    $conditions[] = "q.date <= ?";
    $params[] = $date_to;
    $param_types .= "s";
}

// Build WHERE clause
$where_clause = "";
if (!empty($conditions)) {
    $where_clause = " WHERE " . implode(' AND ', $conditions);
} else {
    // If no conditions, ensure we still have a valid query
    $where_clause = "";
}

// First, get total count
$count_sql = "
    SELECT COUNT(*) as total_count
    FROM quotations q
    INNER JOIN clients c ON q.client_id = c.id AND q.company_id = c.company_id
    INNER JOIN companies co ON q.company_id = co.id
    $where_clause
";

$total_count = 0;
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_sql);
    if ($count_stmt) {
        $count_stmt->bind_param($param_types, ...$params);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count_row = $count_result->fetch_assoc();
        $total_count = (int)($count_row['total_count'] ?? 0);
        $count_stmt->close();
    }
} else {
    $count_result = $conn->query($count_sql);
    if ($count_result) {
        $count_row = $count_result->fetch_assoc();
        $total_count = (int)($count_row['total_count'] ?? 0);
    }
}

// Now fetch quotations with pagination
$select_sql = "
    SELECT 
        q.*, 
        c.name AS client_name, 
        c.phone AS client_phone,
        c.address AS client_address,
        co.name AS company_name
    FROM quotations q
    INNER JOIN clients c ON q.client_id = c.id AND q.company_id = c.company_id
    INNER JOIN companies co ON q.company_id = co.id
    $where_clause
    ORDER BY q.created_at DESC, q.date DESC
    LIMIT ? OFFSET ?
";

$quotations = [];
if (!empty($params)) {
    // Add pagination params
    $params[] = $per_page;
    $params[] = $offset;
    $param_types .= "ii";
    
    $select_stmt = $conn->prepare($select_sql);
    if ($select_stmt) {
        $select_stmt->bind_param($param_types, ...$params);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $quotations[] = $row;
        }
        $select_stmt->close();
    }
} else {
    // No filters, just pagination
    $select_stmt = $conn->prepare($select_sql);
    if ($select_stmt) {
        $select_stmt->bind_param("ii", $per_page, $offset);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $quotations[] = $row;
        }
        $select_stmt->close();
    }
}

// Calculate total pages
$total_pages = $total_count > 0 ? ceil($total_count / $per_page) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            background-color: #f9f9f9;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h3 {
            color: #444;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-top: 0;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            text-align: left;
            border-bottom: 1px solid #ddd;
            padding: 12px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .actions {
            white-space: nowrap;
        }
        .btn {
            display: inline-block;
            padding: 6px 12px;
            margin: 0 2px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        .search-filter {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-filter input,
        .search-filter select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            min-width: 150px;
        }
        .search-filter button {
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            padding: 8px 15px;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            font-size: 16px;
            margin: 0 2px;
            min-width: 36px;
            display: inline-block;
            text-align: center;
        }
        .pagination a:hover {
            background-color: #f2f2f2;
        }
        .pagination .current {
            background-color: #4caf50;
            color: white;
            border-color: #4caf50;
            font-weight: bold;
        }
        .total-quotations {
            margin-bottom: 15px;
            font-style: italic;
            color: #666;
        }
        .quotations-table {
            border: 1px solid #dee2e6;
            border-radius: 12px;
            overflow: hidden;
            width: 100%;
            background: #fff;
            margin-bottom: 24px;
        }
        .quotations-table th {
            background: linear-gradient(90deg, #e3f2fd 0%, #f8f9fa 100%);
            color: #1976d2;
            font-weight: 700;
            font-size: 1rem;
            text-align: left;
            vertical-align: middle;
            padding: 12px 10px;
            border: 1px solid #dee2e6;
        }
        .quotations-table td {
            font-size: 0.97rem;
            color: #333;
            text-align: left;
            vertical-align: middle;
            padding: 10px 10px;
            border: 1px solid #dee2e6;
            background: #fff;
        }
        .quotations-table tbody tr:hover {
            background: #f1f8ff;
            transition: background 0.2s;
        }
        .quotations-table .actions {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="container" style="background:#fff; border-radius:20px; box-shadow:0 8px 32px rgba(0,0,0,0.08); padding:24px; border:1px solid #e8f4fd; max-width:1200px; margin:30px auto;">
        <div class="d-flex align-items-center bg-light rounded shadow-sm pt-2 pb-3 px-3 mb-4" style="gap: 12px;">
            <span class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 2rem;">
                <i class="fas fa-file-invoice-dollar"></i>
            </span>
            <div>
                <h2 class="mb-0" style="font-weight: 600; letter-spacing: 1px;">Quotation Report</h2>
                <small class="text-muted">Overview of all quotations in the system</small>
            </div>
        </div>
        <h3>Quotation Management (<?= $total_count ?> quotations)</h3>

        <form method="get" action="index.php" id="filterForm">
            <input type="hidden" name="page" value="report_quotation">
            <div class="search-filter">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Client name" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="filter-group">
                    <input type="text" name="qp_search" placeholder="Quotation number" value="<?= htmlspecialchars($qp_search) ?>">
                </div>
                <div class="filter-group">
                    <label>From:</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" onchange="this.form.submit()">
                </div>
                <div class="filter-group">
                    <label>To:</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" onchange="this.form.submit()">
                </div>
                <select name="company_id" id="companySelect" onchange="this.form.submit()">
                    <option value="0" <?= $company_filter == 0 ? 'selected' : '' ?>>All Companies</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?= $company['id'] ?>" <?= $company_filter == $company['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($company['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Search</button>
                <a href="index.php?page=report_quotation&company_id=0" class="btn btn-secondary">Reset</a>
            </div>
        </form>

        <table class="quotations-table">
            <thead>
                <tr>
                    <th>Quotation #</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Company</th>
                    <th>Amount</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($quotations)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No quotations found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($quotations as $quote): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($quote['quotation_number']) ?></strong></td>
                            <td><?= date('d M Y', strtotime($quote['date'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($quote['client_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($quote['client_phone'] ?? '') ?></small>
                            </td>
                            <td><?= htmlspecialchars($quote['company_name']) ?></td>
                            <td><strong>Rs <?= number_format($quote['total_amount'] ?? 0, 2) ?></strong></td>
                            <td><?= date('M d, Y', strtotime($quote['created_at'])) ?></td>
                            <td class="actions">
                                <a href="Pages/view_quotation_standalone.php?quotation_id=<?= $quote['id'] ?>" class="btn btn-info" target="_blank" style="margin-right: 5px;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="Pages/quotations.php?quotation_id=<?= $quote['id'] ?>" class="btn btn-primary" target="_blank" style="margin-right: 5px;">
                                    <i class="fas fa-print"></i> Print
                                </a>
                                <a href="index.php?page=report_quotation&delete=<?= $quote['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this quotation?')">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="pagination pagination-sm justify-content-center mt-3">
                <ul class="pagination pagination-sm justify-content-center">
                    <?php if ($page_num > 1): ?>
                        <li class="page-item"><a class="page-link" href="index.php?page=report_quotation&p=1&search=<?= urlencode($search) ?>&qp_search=<?= urlencode($qp_search) ?>&company_id=<?= $company_filter ?>&date_from=<?= urlencode($date_from) ?>&date_to=<?= urlencode($date_to) ?>">First</a></li>
                        <li class="page-item"><a class="page-link" href="index.php?page=report_quotation&p=<?= $page_num - 1 ?>&search=<?= urlencode($search) ?>&qp_search=<?= urlencode($qp_search) ?>&company_id=<?= $company_filter ?>&date_from=<?= urlencode($date_from) ?>&date_to=<?= urlencode($date_to) ?>">Prev</a></li>
                    <?php endif; ?>

                    <?php
                    // Show page numbers
                    $start = max(1, $page_num - 2);
                    $end = min($total_pages, $page_num + 2);

                    for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i == $page_num): ?>
                            <li class="page-item"><span class="page-link current"><?= $i ?></span></li>
                        <?php else: ?>
                            <li class="page-item"><a class="page-link" href="index.php?page=report_quotation&p=<?= $i ?>&search=<?= urlencode($search) ?>&qp_search=<?= urlencode($qp_search) ?>&company_id=<?= $company_filter ?>&date_from=<?= urlencode($date_from) ?>&date_to=<?= urlencode($date_to) ?>"><?= $i ?></a></li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page_num < $total_pages): ?>
                        <li class="page-item"><a class="page-link" href="index.php?page=report_quotation&p=<?= $page_num + 1 ?>&search=<?= urlencode($search) ?>&qp_search=<?= urlencode($qp_search) ?>&company_id=<?= $company_filter ?>&date_from=<?= urlencode($date_from) ?>&date_to=<?= urlencode($date_to) ?>">Next</a></li>
                        <li class="page-item"><a class="page-link" href="index.php?page=report_quotation&p=<?= $total_pages ?>&search=<?= urlencode($search) ?>&qp_search=<?= urlencode($qp_search) ?>&company_id=<?= $company_filter ?>&date_from=<?= urlencode($date_from) ?>&date_to=<?= urlencode($date_to) ?>">Last</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <?php
    // Handle delete action
    if (isset($_GET['delete'])) {
        $delete_id = (int)$_GET['delete'];
        $delete_sql = "DELETE FROM quotations WHERE id = $delete_id";
        if ($conn->query($delete_sql)) {
            echo "<script>alert('Quotation deleted successfully'); window.location.href='index.php?page=report_quotation';</script>";
        } else {
            echo "<script>alert('Error deleting quotation'); window.location.href='index.php?page=report_quotation';</script>";
        }
    }
    ?>
</body>
</html>
