<?php
session_start();
require_once 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- 1. GET DASHBOARD STATS ---

// A. Inventory Counts
$total_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines");
$total_meds = mysqli_fetch_assoc($total_query)['count'];

$expiry_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 MONTH)");
$expiring_soon = mysqli_fetch_assoc($expiry_query)['count'];

$stock_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines WHERE stock < 50");
$low_stock = mysqli_fetch_assoc($stock_query)['count'];

// B. Financials (Today's Revenue)
$money_query = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = CURDATE()");
$today_revenue = mysqli_fetch_assoc($money_query)['total'] ?? 0;

// C. Recent History (Last 5 Sales)
$history_query = mysqli_query($conn, "SELECT * FROM sales ORDER BY sale_date DESC LIMIT 5");

// D. Fetch All Medicines for Search List (Hidden Data)
$all_meds_query = mysqli_query($conn, "SELECT name FROM medicines ORDER BY name ASC");
$medicine_list = [];
while($row = mysqli_fetch_assoc($all_meds_query)) {
    $medicine_list[] = $row['name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Shared Styles */
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #1abc9c; color: white; }
        
        /* Dashboard Specific */
        .card-stat { border: none; border-radius: 15px; color: white; transition: transform 0.2s; position: relative; overflow: hidden; }
        .card-stat:hover { transform: translateY(-5px); }
        .stat-icon { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); font-size: 3rem; opacity: 0.2; }
        
        .bg-gradient-primary { background: linear-gradient(45deg, #4e73df, #224abe); }
        .bg-gradient-success { background: linear-gradient(45deg, #1cc88a, #13855c); }
        .bg-gradient-danger { background: linear-gradient(45deg, #e74a3b, #be2617); }
        .bg-gradient-warning { background: linear-gradient(45deg, #f6c23e, #dda20a); }
        
        .floating-sell-btn {
            position: fixed; bottom: 30px; right: 30px;
            width: 60px; height: 60px; border-radius: 50%;
            background: #198754; color: white;
            box-shadow: 0 4px 15px rgba(25, 135, 84, 0.4);
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; cursor: pointer; z-index: 1000;
            transition: transform 0.2s;
        }
        .floating-sell-btn:hover { transform: scale(1.1); background: #157347; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>👋 Welcome, Admin</h2>
                    <p class="text-muted mb-0">Here is what's happening in your pharmacy today.</p>
                </div>
                <button class="btn btn-success btn-lg shadow-sm" data-bs-toggle="modal" data-bs-target="#quickSellModal">
                    <i class="fas fa-bolt me-2"></i> Quick Sell
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card card-stat bg-gradient-success p-3">
                        <div class="stat-content">
                            <h6 class="text-uppercase mb-1">Today's Revenue</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($today_revenue, 2); ?></h2>
                        </div>
                        <i class="fas fa-dollar-sign stat-icon"></i>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-stat bg-gradient-primary p-3">
                        <div class="stat-content">
                            <h6 class="text-uppercase mb-1">Total Medicines</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($total_meds); ?></h2>
                        </div>
                        <i class="fas fa-pills stat-icon"></i>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-stat bg-gradient-warning p-3 text-dark">
                        <div class="stat-content">
                            <h6 class="text-uppercase mb-1">Low Stock</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($low_stock); ?></h2>
                        </div>
                        <i class="fas fa-exclamation-triangle stat-icon text-dark"></i>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-stat bg-gradient-danger p-3">
                        <div class="stat-content">
                            <h6 class="text-uppercase mb-1">Expiring Soon</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($expiring_soon); ?></h2>
                        </div>
                        <i class="fas fa-calendar-times stat-icon"></i>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-primary fw-bold"><i class="fas fa-clock me-2"></i> Recent Transactions</h5>
                    <a href="transactions.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($history_query) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($history_query)): 
                                    // Parse items to count them
                                    $items = json_decode($row['items_json'], true);
                                    $itemCount = is_array($items) ? count($items) : 0;
                                ?>
                                <tr>
                                    <td><span class="badge bg-secondary">#<?php echo $row['id']; ?></span></td>
                                    <td class="fw-bold text-dark"><?php echo $row['customer_name']; ?></td>
                                    <td><?php echo $itemCount; ?> Items</td>
                                    <td class="text-success fw-bold">$<?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td class="text-muted small"><?php echo date('h:i A', strtotime($row['sale_date'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No sales today yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="quickSellModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-cash-register me-2"></i> Quick Sell</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body position-relative">
                <p class="text-muted mb-2">Search inventory to sell instantly:</p>
                
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="quickSellInput" class="form-control" placeholder="Type medicine name..." autocomplete="off">
                </div>

                <ul class="list-group position-absolute w-100 shadow mt-1" id="suggestionList" style="z-index: 1000; max-height: 200px; overflow-y: auto; display: none; left: 0; padding: 0 1rem;">
                    </ul>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<div class="floating-sell-btn shadow" data-bs-toggle="modal" data-bs-target="#quickSellModal" title="Quick Sell">
    <i class="fas fa-plus"></i>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // 1. Load Medicine List from PHP
    const allMedicines = <?php echo json_encode($medicine_list); ?>;
    
    const myModal = document.getElementById('quickSellModal');
    const myInput = document.getElementById('quickSellInput');
    const suggestionList = document.getElementById('suggestionList');

    // 2. Focus Input on Open
    myModal.addEventListener('shown.bs.modal', () => {
        myInput.value = '';
        suggestionList.style.display = 'none';
        myInput.focus();
    });

    // 3. Live Search Logic
    myInput.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        suggestionList.innerHTML = '';
        
        if (query.length < 1) {
            suggestionList.style.display = 'none';
            return;
        }

        const matches = allMedicines.filter(med => med.toLowerCase().includes(query));
        
        if (matches.length > 0) {
            suggestionList.style.display = 'block';
            matches.forEach(match => {
                const li = document.createElement('li');
                li.className = 'list-group-item list-group-item-action cursor-pointer';
                li.innerHTML = match; // Display Name
                li.onclick = () => selectMedicine(match);
                suggestionList.appendChild(li);
            });
        } else {
            suggestionList.style.display = 'none';
        }
    });

    // 4. Handle Selection
    function selectMedicine(name) {
        window.location.href = `sales.php?add_item=${encodeURIComponent(name)}`;
    }

    // 5. Handle "Enter" Key
    myInput.addEventListener("keypress", function(event) {
        if (event.key === "Enter") {
            // Pick the first visible suggestion OR just use text
            if(suggestionList.children.length > 0) {
                suggestionList.children[0].click();
            } else {
                selectMedicine(myInput.value);
            }
        }
    });
</script>

</body>
</html>