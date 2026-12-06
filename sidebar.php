<?php
// Get the current page name (e.g., "inventory.php")
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="col-md-2 sidebar p-0">
    <h4 class="text-center py-3 border-bottom">💊 Admin Panel</h4>
    
    <a href="admin_dashboard.php" class="<?php echo ($current_page == 'admin_dashboard.php') ? 'active' : ''; ?>">
        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
    </a>
    
    <a href="scanner.php" class="<?php echo ($current_page == 'scanner.php') ? 'active' : ''; ?>">
        <i class="fas fa-camera me-2"></i> AI OCR Scanner
    </a>
    
    <a href="inventory.php" class="<?php echo ($current_page == 'inventory.php') ? 'active' : ''; ?>">
        <i class="fas fa-boxes me-2"></i> Inventory
    </a>

    <a href="sales.php" class="<?php echo ($current_page == 'sales.php') ? 'active' : ''; ?>">
        <i class="fas fa-cash-register me-2"></i> POS / Sell
    </a>
    
    <a href="finance.php" class="<?php echo ($current_page == 'transaction.php') ? 'active' : ''; ?>">
        <i class="fas fa-dollar-sign me-2"></i> Finance
    </a>
    
    <a href="users.php" class="<?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
        <i class="fas fa-users-cog me-2"></i> User Mgmt
    </a>
    
    <a href="logout.php" class="text-danger mt-5">
        <i class="fas fa-sign-out-alt me-2"></i> Logout
    </a>
</div>

 <style>
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #1abc9c; color: white; }
        .card-stat { border: none; border-radius: 10px; color: white; }
    </style>