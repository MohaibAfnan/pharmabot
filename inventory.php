<?php
session_start();
require_once 'config.php';

// Only Admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- 1. HANDLE FORM SUBMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    $action = $_POST['action'];

    // CASE A: DELETE
    if ($action == 'delete') {
        $id = (int)$_POST['id'];
        mysqli_query($conn, "DELETE FROM medicines WHERE id=$id");
    } 
    
    // CASE B: ADD or EDIT
    elseif ($action == 'add' || $action == 'edit') {
        
        $name = mysqli_real_escape_string($conn, $_POST['name'] ?? '');
        $formula = mysqli_real_escape_string($conn, $_POST['formula'] ?? '');
        $category = $_POST['category'] ?? 'Other';
        $batch = $_POST['batch_no'] ?? '';
        $expiry = $_POST['expiry_date'] ?? '';
        $stock = (int)($_POST['stock'] ?? 0);
        $price = (float)($_POST['price'] ?? 0.00);
        $shelf = $_POST['shelf_no'] ?? '';
        $dosage = mysqli_real_escape_string($conn, $_POST['dosage'] ?? '');
        $usage = mysqli_real_escape_string($conn, $_POST['usage_info'] ?? '');

        if ($action == 'add') {
            $sql = "INSERT INTO medicines (name, formula, category, batch_no, expiry_date, stock, price, shelf_no, dosage, usage_info) 
                    VALUES ('$name', '$formula', '$category', '$batch', '$expiry', $stock, $price, '$shelf', '$dosage', '$usage')";
            mysqli_query($conn, $sql);
        } elseif ($action == 'edit') {
            $id = (int)$_POST['id'];
            $sql = "UPDATE medicines SET name='$name', formula='$formula', category='$category', batch_no='$batch', 
                    expiry_date='$expiry', stock=$stock, price=$price, shelf_no='$shelf', dosage='$dosage', usage_info='$usage' WHERE id=$id";
            mysqli_query($conn, $sql);
        }
    }

    header("Location: inventory.php");
    exit;
}

// --- 2. SEARCH & FILTER LOGIC ---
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
    if ($_GET['alert'] == 'low_stock') $where_clauses[] = "stock < 10";
    elseif ($_GET['alert'] == 'expired') $where_clauses[] = "expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 MONTH)";
}

$where_sql = "";
if (count($where_clauses) > 0) $where_sql = "WHERE " . implode(' AND ', $where_clauses);

$result = mysqli_query($conn, "SELECT * FROM medicines $where_sql ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #1abc9c; color: white; }
        
        /* Alert Row Styles */
        .row-low-stock { background-color: #fff3cd !important; } /* Light Yellow */
        .row-expired { background-color: #f8d7da !important; }   /* Light Red */
        
        /* Alert Badges */
        .badge-low-stock { background-color: #ffc107; color: #000; font-size: 0.75rem; margin-left: 5px; }
        .badge-expired { background-color: #dc3545; color: #fff; font-size: 0.75rem; margin-left: 5px; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>📦 Inventory Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#medModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add New Medicine
                </button>
            </div>

            <div class="card shadow-sm mb-4 p-3">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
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
                            <option value="">No Alerts</option>
                            <option value="low_stock" <?php if(isset($_GET['alert']) && $_GET['alert']=='low_stock') echo 'selected'; ?>>⚠️ Low Stock</option>
                            <option value="expired" <?php if(isset($_GET['alert']) && $_GET['alert']=='expired') echo 'selected'; ?>>🔴 Expiring</option>
                        </select>
                    </div>
                    <div class="col-md-2"><a href="inventory.php" class="btn btn-outline-secondary w-100">Reset</a></div>
                </form>
            </div>

            <div class="card shadow-sm">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Name / Formula</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Price</th>
                                <th>Shelf</th>
                                <th>Expiry</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): while ($row = mysqli_fetch_assoc($result)): 
                                $rowClass = '';
                                $stockBadge = '';
                                $expiryBadge = '';

                                // 1. Low Stock Logic
                                if ($row['stock'] < 10) {
                                    $rowClass = 'row-low-stock';
                                    $stockBadge = '<span class="badge badge-low-stock">Low</span>';
                                }
                                
                                // 2. Expiry Logic
                                $expiryDate = new DateTime($row['expiry_date']);
                                $today = new DateTime();
                                $diff = $today->diff($expiryDate);
                                if ($diff->invert == 1 || $diff->days < 90) { 
                                    $rowClass = 'row-expired'; 
                                    $expiryBadge = '<span class="badge badge-expired">Expiring</span>';
                                }
                            ?>
                            <tr class="<?php echo $rowClass; ?>">
                                <td><strong><?php echo $row['name']; ?></strong><br><small class="text-muted"><?php echo $row['formula']; ?></small></td>
                                <td><span class="badge bg-secondary"><?php echo $row['category']; ?></span></td>
                                <td>
                                    <?php echo $row['stock']; ?>
                                    <?php echo $stockBadge; ?> </td>
                                <td class="text-success fw-bold"><?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo $row['shelf_no']; ?></td>
                                <td>
                                    <?php echo $row['expiry_date']; ?>
                                    <?php echo $expiryBadge; ?> </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick='editMed(<?php echo json_encode($row); ?>)'><i class="fas fa-edit"></i></button>
                                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Delete?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="7" class="text-center py-4">No medicines found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="medModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add Medicine</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="medId">
                <div class="row g-3">
                    <div class="col-md-6"><label>Name</label><input type="text" name="name" id="name" class="form-control" required></div>
                    <div class="col-md-6"><label>Formula</label><input type="text" name="formula" id="formula" class="form-control" required></div>
                    <div class="col-md-4"><label>Category</label>
                        <select name="category" id="category" class="form-select">
                            <option>Tablet</option><option>Syrup</option><option>Injection</option><option>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label>Stock</label><input type="number" name="stock" id="stock" class="form-control" required></div>
                    <div class="col-md-4"><label>Price</label><input type="number" step="0.01" name="price" id="price" class="form-control" required></div>
                    <div class="col-md-4"><label>Shelf</label><input type="text" name="shelf_no" id="shelf" class="form-control"></div>
                    <div class="col-md-4"><label>Batch</label><input type="text" name="batch_no" id="batch" class="form-control"></div>
                    <div class="col-md-4"><label>Expiry</label><input type="date" name="expiry_date" id="expiry" class="form-control" required></div>
                    <div class="col-12"><label>Dosage</label><input type="text" name="dosage" id="dosage" class="form-control"></div>
                    <div class="col-12"><label>Usage</label><textarea name="usage_info" id="usage" class="form-control"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success">Save</button></div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function resetForm() {
        document.getElementById('formAction').value = 'add';
        document.getElementById('modalTitle').innerText = 'Add Medicine';
        document.querySelector('form').reset();
    }

    function editMed(data) {
        const modal = new bootstrap.Modal(document.getElementById('medModal'));
        document.getElementById('formAction').value = 'edit';
        document.getElementById('medId').value = data.id;
        document.getElementById('modalTitle').innerText = 'Edit Medicine';
        
        document.getElementById('name').value = data.name;
        document.getElementById('formula').value = data.formula;
        document.getElementById('category').value = data.category;
        document.getElementById('stock').value = data.stock;
        document.getElementById('price').value = data.price;
        document.getElementById('shelf').value = data.shelf_no;
        document.getElementById('batch').value = data.batch_no;
        document.getElementById('expiry').value = data.expiry_date;
        document.getElementById('dosage').value = data.dosage;
        document.getElementById('usage').value = data.usage_info;
        
        modal.show();
    }

    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'auto_add') {
            resetForm();
            const scannedName = urlParams.get('name');
            const scannedFormula = urlParams.get('formula');
            
            if(scannedName) document.getElementById('name').value = scannedName;
            if(scannedFormula) document.getElementById('formula').value = scannedFormula;
            
            const modal = new bootstrap.Modal(document.getElementById('medModal'));
            modal.show();
            window.history.replaceState({}, document.title, "inventory.php");
        }
    });
</script>
</body>
</html>