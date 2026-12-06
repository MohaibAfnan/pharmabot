<?php
session_start();
require_once 'config.php';

// Only Admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- 1. HANDLE DATE FILTERS ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_sql = "";

if ($filter == 'today') {
    $date_sql = "WHERE DATE(sale_date) = CURDATE()";
} elseif ($filter == 'week') {
    $date_sql = "WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
} elseif ($filter == 'month') {
    $date_sql = "WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
}

// --- 2. CALCULATE KPI STATS ---

// A. Total Revenue (Earnings from Sales)
$rev_query = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM sales $date_sql");
$total_revenue = mysqli_fetch_assoc($rev_query)['total'] ?? 0;

// B. Total Transactions (Count of Sales)
$trans_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM sales $date_sql");
$total_sales_count = mysqli_fetch_assoc($trans_query)['count'];

// C. Current Inventory Status (Not affected by date filter usually)
$stock_query = mysqli_query($conn, "SELECT SUM(stock) as total_items, SUM(stock * price) as total_value FROM medicines");
$stock_data = mysqli_fetch_assoc($stock_query);
$total_items_in_stock = $stock_data['total_items'] ?? 0;
$total_inventory_value = $stock_data['total_value'] ?? 0;

// --- 3. FETCH TRANSACTIONS LIST ---
$sales_query = "SELECT * FROM sales $date_sql ORDER BY sale_date DESC";
$sales_result = mysqli_query($conn, $sales_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions & Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #1abc9c; color: white; }
        
        .stat-card { border: none; border-radius: 15px; transition: transform 0.2s; color: white; overflow: hidden; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 2.5rem; opacity: 0.3; position: absolute; right: 20px; top: 20px; }
        
        .bg-purple { background: linear-gradient(45deg, #6f42c1, #8e44ad); }
        .bg-orange { background: linear-gradient(45deg, #fd7e14, #f39c12); }
        .bg-green { background: linear-gradient(45deg, #198754, #2ecc71); }
        .bg-blue { background: linear-gradient(45deg, #0d6efd, #3498db); }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>📊 Transactions & Reports</h2>
                
                <div class="btn-group">
                    <a href="?filter=today" class="btn btn-outline-dark <?php if($filter=='today') echo 'active'; ?>">Today</a>
                    <a href="?filter=week" class="btn btn-outline-dark <?php if($filter=='week') echo 'active'; ?>">This Week</a>
                    <a href="?filter=all" class="btn btn-outline-dark <?php if($filter=='all') echo 'active'; ?>">All Time</a>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card stat-card bg-green p-3 h-100">
                        <div class="position-relative">
                            <h6 class="text-uppercase mb-1">Total Earnings</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($total_revenue, 2); ?></h2>
                            <small><?php echo ucfirst($filter); ?> Revenue</small>
                            <i class="fas fa-wallet stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card bg-blue p-3 h-100">
                        <div class="position-relative">
                            <h6 class="text-uppercase mb-1">Total Sales</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($total_sales_count); ?></h2>
                            <small>Transactions Completed</small>
                            <i class="fas fa-receipt stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card bg-purple p-3 h-100">
                        <div class="position-relative">
                            <h6 class="text-uppercase mb-1">Stock Value</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($total_inventory_value, 2); ?></h2>
                            <small>Assets on shelves</small>
                            <i class="fas fa-cubes stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card bg-orange p-3 h-100">
                        <div class="position-relative">
                            <h6 class="text-uppercase mb-1">Total Stock</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($total_items_in_stock); ?></h2>
                            <small>Medicine Units</small>
                            <i class="fas fa-pills stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i> Sales History</h5>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#ID</th>
                                <th>Date & Time</th>
                                <th>Customer</th>
                                <th>Total Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($sales_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($sales_result)): ?>
                                <tr>
                                    <td><span class="badge bg-secondary">#<?php echo $row['id']; ?></span></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($row['sale_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                    <td class="text-success fw-bold"><?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick='viewReceipt(<?php echo json_encode($row); ?>)'>
                                            <i class="fas fa-eye"></i> Details
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-5 text-muted">No transactions found for this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-receipt me-2"></i> Sale Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between mb-3">
                    <span class="fw-bold">Customer:</span>
                    <span id="modalCustomer">...</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="fw-bold">Date:</span>
                    <span id="modalDate">...</span>
                </div>
                <hr>
                <h6>Items Purchased:</h6>
                <ul class="list-group mb-3" id="modalItems">
                    </ul>
                <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded">
                    <h5 class="mb-0">Total Paid:</h5>
                    <h4 class="mb-0 text-success fw-bold" id="modalTotal">...</h4>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function viewReceipt(data) {
        // Fill Basic Info
        document.getElementById('modalCustomer').innerText = data.customer_name;
        document.getElementById('modalDate').innerText = data.sale_date;
        document.getElementById('modalTotal').innerText = "" + parseFloat(data.total_amount).toFixed(2);

        // Parse Items JSON
        const itemsList = document.getElementById('modalItems');
        itemsList.innerHTML = ''; // Clear old items
        
        try {
            const items = JSON.parse(data.items_json);
            
            items.forEach(item => {
                const li = document.createElement('li');
                li.className = 'list-group-item d-flex justify-content-between align-items-center';
                li.innerHTML = `
                    <div>
                        <strong>${item.name}</strong>
                        <div class="small text-muted">${item.price} x ${item.qty}</div>
                    </div>
                    <span class="fw-bold">${(item.price * item.qty).toFixed(2)}</span>
                `;
                itemsList.appendChild(li);
            });
        } catch(e) {
            itemsList.innerHTML = '<li class="list-group-item text-danger">Error loading items data.</li>';
        }

        // Show Modal
        const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
        modal.show();
    }
</script>

</body>
</html>