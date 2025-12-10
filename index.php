<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (!isset(
  $_SESSION['logged_in']
) || $_SESSION['logged_in'] !== true) {
  if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header('Location: login.php');
    exit();
  }
}

require_once 'db.php';
$page = $_GET['page'] ?? 'welcome';

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Modern Home Decor</title>
  <link rel="icon" type="image/x-icon" href="./logo/mod.jpg">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <?php if (isset($_GET['page']) && $_GET['page'] === 'quotation'): ?>
    <link rel="stylesheet" href="/decor/assets/css/quotation.css">
  <?php endif; ?>
  <style>
    :root {
      --primary: #3498db;
      --secondary: #2980b9;
      --accent: #2c3e50;
      --light: #f8f9fa;
      --dark: #343a40;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f5f8fa;
    }

    .app-header {
      background: white;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      padding: 15px 20px;
      margin-left: 250px;
      transition: margin-left 0.3s ease;
    }

    .app-header.sidebar-collapsed {
      margin-left: 60px;
    }

    .main-content {
      background: #f5f8fa;
      min-height: 100vh;
      margin-left: 250px;
      transition: margin-left 0.3s ease;
    }

    .main-content.sidebar-collapsed {
      margin-left: 60px;
    }
    
    .main-content .dashboard-container {
      margin: 0;
      padding: 30px;
    }

    @media (max-width: 991.98px) {
      .app-header {
        margin-left: 0;
      }

      .app-header.sidebar-collapsed {
        margin-left: 0;
      }

      .main-content {
        margin-left: 0;
      }

      .main-content.sidebar-collapsed {
        margin-left: 0;
      }
    }
  </style>
</head>

<body>
  <!-- Sidebar -->
  <?php include 'includes/sidebar.php'; ?>

  <!-- Header -->
  <header class="app-header d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
      <div class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
        <i class="fas fa-bars"></i>
      </div>
    </div>
    <div class="flex-grow-1 text-center">
      <span class="fs-4 fw-bold text-accent">Modern Home <span class="text-primary">Decor</span></span>
    </div>
    <div class="dropdown">
      <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fa fa-user-circle fa-2x me-2"></i>
        <span class="d-none d-md-inline"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
      </a>
      <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
        <li><a class="dropdown-item" href="change_password.php"><i class="fa fa-key me-2"></i>Change Password</a></li>
        <li>
          <hr class="dropdown-divider">
        </li>
        <li><a class="dropdown-item" href="logout.php"><i class="fa fa-sign-out-alt me-2"></i>Logout</a></li>
      </ul>
    </div>
  </header>

  <!-- Main Content -->
  <div class="main-content">
    <?php
    // Main page routing logic (unchanged)
    if ($page === 'welcome'): ?>
      <style>
        .dashboard-container {
          background: white;
          min-height: calc(100vh - 80px);
          padding: 30px;
        }
        
        .dashboard-header {
          color: #2c3e50;
          margin-bottom: 30px;
        }
        
        .dashboard-header h2 {
          font-weight: 700;
          margin-bottom: 10px;
        }
        
        .dashboard-header p {
          color: #7f8c8d;
          font-size: 1.1rem;
        }
        
        .stat-card {
          border: none;
          border-radius: 15px;
          box-shadow: 0 10px 30px rgba(0,0,0,0.1);
          transition: all 0.3s ease;
          overflow: hidden;
          position: relative;
          background: white;
          height: 100%;
        }
        
        .stat-card::before {
          content: '';
          position: absolute;
          top: 0;
          left: 0;
          right: 0;
          height: 5px;
          background: linear-gradient(90deg, var(--card-color), var(--card-color-light));
        }
        
        .stat-card:hover {
          transform: translateY(-10px);
          box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .stat-card.primary {
          --card-color: #3498db;
          --card-color-light: #5dade2;
        }
        
        .stat-card.success {
          --card-color: #2ecc71;
          --card-color-light: #58d68d;
        }
        
        .stat-card.danger {
          --card-color: #e74c3c;
          --card-color-light: #ec7063;
        }
        
        .stat-card.warning {
          --card-color: #f39c12;
          --card-color-light: #f7dc6f;
        }
        
        .stat-card .card-body {
          padding: 30px 20px;
          position: relative;
        }
        
        .stat-card .icon-wrapper {
          width: 80px;
          height: 80px;
          border-radius: 50%;
          display: flex;
          align-items: center;
          justify-content: center;
          margin: 0 auto 20px;
          background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
          box-shadow: 0 5px 15px rgba(0,0,0,0.2);
          animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
          0%, 100% {
            transform: scale(1);
          }
          50% {
            transform: scale(1.05);
          }
        }
        
        .stat-card .icon-wrapper i {
          color: white;
          font-size: 2.5rem;
        }
        
        .stat-card h5 {
          color: #555;
          font-weight: 600;
          margin-bottom: 15px;
          font-size: 0.95rem;
          text-transform: uppercase;
          letter-spacing: 1px;
        }
        
        .stat-card h2 {
          color: #2c3e50;
          font-weight: 700;
          font-size: 2.5rem;
          margin-bottom: 10px;
        }
        
        .stat-card small {
          color: #95a5a6;
          font-size: 0.85rem;
        }
        
        .recent-activity {
          background: white;
          border-radius: 15px;
          padding: 25px;
          box-shadow: 0 10px 30px rgba(0,0,0,0.1);
          margin-top: 30px;
        }
        
        .recent-activity h4 {
          color: #2c3e50;
          font-weight: 700;
          margin-bottom: 20px;
          padding-bottom: 15px;
          border-bottom: 2px solid #ecf0f1;
        }
        
        .activity-item {
          padding: 15px;
          border-left: 3px solid #3498db;
          margin-bottom: 15px;
          background: #f8f9fa;
          border-radius: 8px;
          transition: all 0.3s ease;
        }
        
        .activity-item:hover {
          background: #ecf0f1;
          transform: translateX(5px);
          box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .activity-item i {
          color: #3498db;
        }
        
        .activity-item .badge {
          font-size: 0.75rem;
          padding: 4px 8px;
        }
        
        .activity-item strong {
          color: #2c3e50;
          font-size: 1rem;
        }
        
        .activity-item small {
          display: block;
          margin-top: 5px;
        }
        
        @media (max-width: 768px) {
          .dashboard-container {
            padding: 15px;
          }
          
          .stat-card h2 {
            font-size: 2rem;
          }
        }
      </style>
      
      <div class="dashboard-container">
        <div class="dashboard-header">
          <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard Overview</h2>
          <p>Welcome back! Here's what's happening with your business today.</p>
        </div>
        
        <div class="row">
          <!-- Quotations Card -->
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-card primary">
              <div class="card-body text-center">
                <div class="icon-wrapper">
                  <i class="fas fa-file-invoice"></i>
                </div>
                <h5>Total Quotations</h5>
                <h2 class="mb-0" id="quotationCount">
                  <div class="spinner-border text-primary spinner-border-sm" role="status">
                    <span class="visually-hidden">Loading...</span>
                  </div>
                </h2>
                <small class="text-muted">Updated just now</small>
              </div>
            </div>
          </div>
          
          <!-- Companies Card -->
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-card success">
              <div class="card-body text-center">
                <div class="icon-wrapper">
                  <i class="fas fa-building"></i>
                </div>
                <h5>Companies</h5>
                <h2 class="mb-0" id="companyCount">
                  <div class="spinner-border text-success spinner-border-sm" role="status">
                    <span class="visually-hidden">Loading...</span>
                  </div>
                </h2>
                <small class="text-muted">Updated just now</small>
              </div>
            </div>
          </div>
          
          <!-- Expenses Card -->
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-card danger">
              <div class="card-body text-center">
                <div class="icon-wrapper">
                  <i class="fas fa-money-bill-wave"></i>
                </div>
                <h5>Total Expenses</h5>
                <h2 class="mb-0" id="expenseTotal">
                  <div class="spinner-border text-danger spinner-border-sm" role="status">
                    <span class="visually-hidden">Loading...</span>
                  </div>
                </h2>
                <small class="text-muted">Updated just now</small>
              </div>
            </div>
          </div>
          
          <!-- Clients Card -->
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-card warning">
              <div class="card-body text-center">
                <div class="icon-wrapper">
                  <i class="fas fa-users"></i>
                </div>
                <h5>Total Clients</h5>
                <h2 class="mb-0" id="clientCount">
                  <div class="spinner-border text-warning spinner-border-sm" role="status">
                    <span class="visually-hidden">Loading...</span>
                  </div>
                </h2>
                <small class="text-muted">Updated just now</small>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="recent-activity">
          <h4><i class="fas fa-clock me-2"></i>Recent Activity <small class="text-muted">(Last 10 Quotations)</small></h4>
          <div id="recentActivity">
            <div class="activity-item">
              <i class="fas fa-info-circle"></i>
              <strong>Loading recent activity...</strong>
            </div>
          </div>
        </div>
      </div>
    <?php elseif ($page === 'new_calculation'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'new_calculation.php'; ?>
      </div>
    <?php elseif ($page === 'quotation'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/quotations.php'; ?>
      </div>
    <?php elseif ($page === 'report_quotation'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/report_quotation.php'; ?>
      </div>
    <?php elseif ($page === 'reports_invoices'): ?>
      <div class="p-4">
        <!-- <h4><i class="fas fa-file-invoice me-2"></i>Reports</h4> -->
        <?php define('ALLOW_INCLUDE', true);
        include 'report_invoices.php'; ?>
      </div>
    <?php elseif ($page === 'reports_clients'): ?>
      <div class="p-4">
        <!-- <h4><i class="fas fa-file-invoice me-2"></i>Client Reports</h4> -->
        <?php define('ALLOW_INCLUDE', true);
        include 'client_report.php'; ?>
      </div>
    <?php elseif ($page === 'reports_worker'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'worker_report.php'; ?>
      </div>
    <?php elseif ($page === 'reports_views'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'eview.php'; ?>
      </div>
    <?php elseif ($page === 'add_expense'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'add_expense.php'; ?>
      </div>
    <?php elseif ($page === 'reports_expenses'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'reports_expenses.php'; ?>
      </div>
    <?php elseif ($page === 'reports_materials'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'reports_materials.php'; ?>
      </div>
    <?php elseif ($page === 'reports_hardware'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'reports_hardware.php'; ?>
      </div>
    <?php elseif ($page === 'settings_materials'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/settings_materials.php'; ?>
      </div>
    <?php elseif ($page === 'settings_hardware'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/settings_hardware.php'; ?>
      </div>
    <?php elseif ($page === 'settings_companies'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/settings_companies.php'; ?>
      </div>
    <?php elseif ($page === 'settings_add_company'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'Pages/settings_add_company.php'; ?>
      </div>
    <?php elseif ($page === 'clients'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'clients.php'; ?>
      </div>
    <?php elseif ($page === 'add_client'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'add_client.php'; ?>
      </div>
    <?php elseif ($page === 'select_window_type'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'select_window_type.php'; ?>
      </div>
    <?php elseif ($page === '2pslwindow'): ?>
      <div class="p-4">
        <?php
        define('ALLOW_INCLUDE', true);
        // Pass client_id from session if not provided in URL
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/2pslwindow.php';
        ?>
      </div>
    <?php elseif ($page === '3pslwindow'): ?>
      <div class="p-4">
        <?php
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/3pslwindow.php';
        ?>
      </div>
    <?php elseif ($page === 'fixwindow'): ?>
      <div class="p-4">
        <?php
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/fixwindow.php';
        ?>
      </div>
    <?php elseif ($page === 'hungwindow'): ?>
      <div class="p-4">
        <?php
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/hungwindow.php';
        ?>
      </div>
    <?php elseif ($page === 'glass_door'): ?>
      <div class="p-4">
        <?php 
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/glass_door.php'; 
        ?>
      </div>
    <?php elseif ($page === 'half_door'): ?>
      <div class="p-4">
        <?php 
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/half_door.php'; 
        ?>
      </div>
    <?php elseif ($page === 'full_door'): ?>
      <div class="p-4">
        <?php 
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/full_door.php'; 
        ?>
      </div>
    <?php elseif ($page === 'openable_door'): ?>
      <div class="p-4">
        <?php 
        define('ALLOW_INCLUDE', true);
        if (!isset($_GET['client_id']) && isset($_SESSION['selected_client_id'])) {
          $_GET['client_id'] = $_SESSION['selected_client_id'];
        }
        if (!isset($_GET['company_id']) && isset($_SESSION['selected_company_id'])) {
          $_GET['company_id'] = $_SESSION['selected_company_id'];
        }
        include 'Pages/openable_door.php'; 
        ?>
      </div>
    <?php elseif ($page === 'purchase'): ?>
      <div class="p-4">
        <?php define('ALLOW_INCLUDE', true);
        include 'purchase.php'; ?>
      </div>
    <?php elseif ($page === 'logout'): ?>
      <?php session_destroy();
      header("Location: login.php");
      exit(); ?>
    <?php else: ?>
      <div class="p-4">
        <h3>Page Not Found</h3>
        <p>The requested page could not be found.</p>
      </div>
    <?php endif; ?>
  </div>

  <script>
    // Dashboard statistics loading
    $(document).ready(function() {
      if (window.location.search.includes('page=welcome') || (!window.location.search && '<?= $page ?>' === 'welcome')) {
        loadDashboardData();
        // Refresh every 30 seconds
        setInterval(loadDashboardData, 30000);
      }
    });
    
    function loadDashboardData() {
      $.get('ajax_get_summary.php', function(data) {
        if (data.status === 'success') {
          // Animate numbers
          animateValue('quotationCount', 0, data.quotation_count || 0, 1000);
          animateValue('companyCount', 0, data.company_count || 0, 1000);
          animateValue('clientCount', 0, data.client_count || 0, 1000);
          
          // Format and display expense total
          const expenseTotal = parseFloat(data.expense_total || 0);
          $('#expenseTotal').html('Rs ' + expenseTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
          
          // Update timestamp
          const now = new Date();
          $('.stat-card small').text('Updated at ' + now.toLocaleTimeString());
          
          // Load recent activity
          loadRecentActivity();
        }
      }).fail(function() {
        $('#quotationCount').text('0');
        $('#companyCount').text('0');
        $('#expenseTotal').text('Rs 0.00');
        $('#clientCount').text('0');
      });
    }
    
    function animateValue(id, start, end, duration, isCurrency = false) {
      const element = document.getElementById(id);
      if (!element) return;
      
      const range = end - start;
      const increment = end > start ? 1 : -1;
      const stepTime = Math.abs(Math.floor(duration / range));
      let current = start;
      
      const timer = setInterval(function() {
        current += increment;
        if (isCurrency) {
          element.innerHTML = 'Rs ' + current.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        } else {
          element.textContent = current;
        }
        if (current == end) {
          clearInterval(timer);
        }
      }, stepTime);
    }
    
    function loadRecentActivity() {
      // Load recent quotations (showing 10 most recent)
      $.get('ajax_get_summary.php?recent=1&limit=10', function(data) {
        if (data.recent_quotations && data.recent_quotations.length > 0) {
          let html = '';
          data.recent_quotations.forEach(function(item) {
            // Status badge color
            let statusClass = 'secondary';
            let statusText = item.status.charAt(0).toUpperCase() + item.status.slice(1);
            if (item.status === 'sent') statusClass = 'info';
            if (item.status === 'paid') statusClass = 'success';
            
            html += '<div class="activity-item">';
            html += '<div class="d-flex justify-content-between align-items-start">';
            html += '<div class="flex-grow-1">';
            html += '<i class="fas fa-file-invoice text-primary"></i>';
            html += '<strong class="ms-2">' + item.quotation_number + '</strong>';
            // html += '<span class="badge bg-' + statusClass + ' ms-2">' + statusText + '</span>';
            html += '<br>';
            html += '<small class="text-muted ms-4">';
            html += '<i class="fas fa-user me-1"></i>' + item.client_name;
            if (item.client_phone) {
              html += ' <span class="ms-2"><i class="fas fa-phone me-1"></i>' + item.client_phone + '</span>';
            }
            html += '</small><br>';
            html += '<small class="text-muted ms-4">';
            html += '<i class="fas fa-calendar me-1"></i>' + item.date;
            html += ' <span class="ms-3"><i class="fas fa-rupee-sign me-1"></i>Rs ' + item.total_amount_formatted + '</span>';
            html += '</small>';
            html += '</div>';
            html += '<div>';
            html += '<a href="?page=quotation&quotation_id=' + item.id + '" class="btn btn-sm btn-outline-primary" title="View Quotation">';
            html += '<i class="fas fa-eye"></i>';
            html += '</a>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
          });
          $('#recentActivity').html(html);
        } else {
          $('#recentActivity').html('<div class="activity-item"><i class="fas fa-info-circle"></i>No recent quotations found</div>');
        }
      }).fail(function() {
        $('#recentActivity').html('<div class="activity-item"><i class="fas fa-exclamation-triangle text-warning"></i>Unable to load recent activity</div>');
      });
    }
  </script>
  <?php if (isset($_GET['page']) && $_GET['page'] === 'quotation'): ?>
    <script src="/decor/assets/js/quotation.js"></script>
  <?php endif; ?>
</body>

</html>

<?php ob_end_flush(); ?>