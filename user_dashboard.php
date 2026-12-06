<?php
session_start();
require_once 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect Admin to their own dashboard
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}

$username = $_SESSION['username'];
$role = ucfirst($_SESSION['role']);

// --- 2. PREPARE DATA FOR DASHBOARD ---

// A. Stats
$total_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines");
$total_meds = mysqli_fetch_assoc($total_query)['count'];

$expiry_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 MONTH)");
$expiring_soon = mysqli_fetch_assoc($expiry_query)['count'];

$stock_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines WHERE stock < 50");
$low_stock = mysqli_fetch_assoc($stock_query)['count'];

// B. Fetch Medicine Names for "Quick Sell" Search
$all_meds_query = mysqli_query($conn, "SELECT name FROM medicines WHERE stock > 0 ORDER BY name ASC");
$medicine_list = [];
while($row = mysqli_fetch_assoc($all_meds_query)) {
    $medicine_list[] = $row['name'];
}

// --- 3. FILTER LOGIC FOR TABLE ---
$where_clauses = [];
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where_clauses[] = "(name LIKE '%$search%' OR formula LIKE '%$search%')";
}
if (isset($_GET['filter_cat']) && !empty($_GET['filter_cat'])) {
    $cat = mysqli_real_escape_string($conn, $_GET['filter_cat']);
    $where_clauses[] = "category = '$cat'";
}
if (isset($_GET['alert'])) {
    if ($_GET['alert'] == 'low_stock') $where_clauses[] = "stock < 50";
    elseif ($_GET['alert'] == 'expired') $where_clauses[] = "expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 MONTH)";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(' AND ', $where_clauses);
}

$result = mysqli_query($conn, "SELECT * FROM medicines $where_sql ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Top Navbar Styling */
        .navbar-custom { background-color: #2c3e50; }
        .navbar-brand { font-weight: bold; color: white !important; }
        .nav-link { color: #bdc3c7 !important; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: #1abc9c !important; }
        
        /* Stats Cards */
        .card-stat { border: none; border-radius: 10px; color: white; transition: transform 0.2s; }
        .card-stat:hover { transform: translateY(-5px); }
        .bg-gradient-primary { background: linear-gradient(45deg, #4e73df, #224abe); }
        .bg-gradient-warning { background: linear-gradient(45deg, #f6c23e, #dda20a); }
        .bg-gradient-danger { background: linear-gradient(45deg, #e74a3b, #be2617); }

        /* Role Badge */
        .role-badge { font-size: 0.8em; padding: 5px 10px; border-radius: 10px; margin-left: 10px; }
        .badge-doctor { background-color: #198754; }
        .badge-assistant { background-color: #0d6efd; }
        
        .row-low-stock { background-color: #fff3cd !important; }
        .row-expired { background-color: #f8d7da !important; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-custom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand" href="user_dashboard.php">
            <i class="fas fa-clinic-medical me-2"></i> Pharmacy Assistant
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link active" href="user_dashboard.php"><i class="fas fa-boxes me-1"></i> Inventory</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="sales.php"><i class="fas fa-cash-register me-1"></i> POS / Sell</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="scanner.php"><i class="fas fa-camera me-1"></i> Scanner</a>
                </li>
                <li class="nav-item ms-3 border-start ps-3">
                    <span class="text-white small me-2">
                        <?php echo $username; ?> 
                        <span class="badge role-badge <?php echo ($role=='Doctor')?'badge-doctor':'badge-assistant'; ?>">
                            <?php echo $role; ?>
                        </span>
                    </span>
                </li>
                <li class="nav-item ms-2">
                    <a class="btn btn-outline-danger btn-sm" href="logout.php"><i class="fas fa-sign-out-alt"></i></a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>📦 Inventory & Sales</h2>
            <p class="text-muted mb-0">Check stock or start a sale instantly.</p>
        </div>
        
        <div class="d-flex gap-2">
            <button class="btn btn-success btn-lg shadow-sm" data-bs-toggle="modal" data-bs-target="#quickSellModal">
                <i class="fas fa-cart-plus me-2"></i> Quick Sell
            </button>
            
            <a href="scanner.php" class="btn btn-dark btn-lg shadow-sm">
                <i class="fas fa-camera me-2"></i> Scanner
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-stat bg-gradient-primary p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1" style="opacity: 0.8">Total Medicines</h6>
                        <h2 class="mb-0 fw-bold"><?php echo number_format($total_meds); ?></h2>
                    </div>
                    <i class="fas fa-pills fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stat bg-gradient-danger p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1" style="opacity: 0.8">Expiry Soon</h6>
                        <h2 class="mb-0 fw-bold"><?php echo number_format($expiring_soon); ?></h2>
                    </div>
                    <i class="fas fa-calendar-times fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stat bg-gradient-warning p-3 text-dark">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1" style="opacity: 0.8">Low Stock</h6>
                        <h2 class="mb-0 fw-bold"><?php echo number_format($low_stock); ?></h2>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4 p-3 border-0">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search medicine name..." value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="filter_cat" class="form-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="Tablet" <?php if(isset($_GET['filter_cat']) && $_GET['filter_cat']=='Tablet') echo 'selected'; ?>>Tablet</option>
                    <option value="Syrup" <?php if(isset($_GET['filter_cat']) && $_GET['filter_cat']=='Syrup') echo 'selected'; ?>>Syrup</option>
                    <option value="Injection" <?php if(isset($_GET['filter_cat']) && $_GET['filter_cat']=='Injection') echo 'selected'; ?>>Injection</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="alert" class="form-select" onchange="this.form.submit()">
                    <option value="">Show All</option>
                    <option value="low_stock" class="text-warning" <?php if(isset($_GET['alert']) && $_GET['alert']=='low_stock') echo 'selected'; ?>>⚠️ Low Stock</option>
                    <option value="expired" class="text-danger" <?php if(isset($_GET['alert']) && $_GET['alert']=='expired') echo 'selected'; ?>>🔴 Expiring</option>
                </select>
            </div>
            <div class="col-md-1">
                <a href="user_dashboard.php" class="btn btn-outline-secondary w-100"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name / Formula</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Price</th>
                        <th>Shelf</th>
                        <th>Expiry</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): while ($row = mysqli_fetch_assoc($result)): 
                        $rowClass = ($row['stock'] < 50) ? 'row-low-stock' : '';
                        $expiryDate = new DateTime($row['expiry_date']);
                        $today = new DateTime();
                        if ($today->diff($expiryDate)->invert == 1 || $today->diff($expiryDate)->days < 90) { $rowClass = 'row-expired'; }
                    ?>
                    <tr class="<?php echo $rowClass; ?>">
                        <td>
                            <strong class="text-primary"><?php echo $row['name']; ?></strong><br>
                            <small class="text-muted"><?php echo $row['formula']; ?></small>
                        </td>
                        <td><span class="badge bg-secondary"><?php echo $row['category']; ?></span></td>
                        <td><span class="fw-bold"><?php echo $row['stock']; ?></span></td>
                        <td class="text-success fw-bold">$<?php echo number_format($row['price'], 2); ?></td>
                        <td><span class="badge bg-light text-dark border"><?php echo $row['shelf_no']; ?></span></td>
                        <td><?php echo $row['expiry_date']; ?></td>
                        <td>
                            <small class="text-muted">
                                Dose: <?php echo $row['dosage']; ?><br>Use: <?php echo $row['usage_info']; ?>
                            </small>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted">No medicines found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
                <p class="text-muted mb-2">Search to sell instantly:</p>
                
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
                li.innerHTML = match;
                li.onclick = () => selectMedicine(match);
                suggestionList.appendChild(li);
            });
        } else {
            suggestionList.style.display = 'none';
        }
    });

    // 4. Handle Selection (Redirect to POS)
    function selectMedicine(name) {
        // We redirect to sales.php. Even if it has an admin sidebar, it works for sales.
        window.location.href = `sales.php?add_item=${encodeURIComponent(name)}`;
    }

    // 5. Handle "Enter" Key
    myInput.addEventListener("keypress", function(event) {
        if (event.key === "Enter") {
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