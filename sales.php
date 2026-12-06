<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$role = $_SESSION['role']; // 'admin' or 'user' (adjust based on your actual role values)
$username = $_SESSION['username']; // For user navbar

// Fetch medicines for the dropdown (Only those in stock)
$meds = mysqli_query($conn, "SELECT * FROM medicines WHERE stock > 0 ORDER BY name ASC");
$med_list = [];
while($row = mysqli_fetch_assoc($meds)) {
    $med_list[] = $row;
}

// Fetch Sales History (Admin sees all, maybe restrict user view if needed)
$history = mysqli_query($conn, "SELECT * FROM sales ORDER BY sale_date DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>POS - Sell Medicines</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add user navbar styles if not already globally linked */
        .navbar-custom { background-color: #2c3e50; }
        .navbar-brand { font-weight: bold; color: white !important; }
        .nav-link { color: #bdc3c7 !important; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: #1abc9c !important; }
        
        .role-badge { font-size: 0.8em; padding: 5px 10px; border-radius: 10px; margin-left: 10px; }
        .badge-doctor { background-color: #198754; }
        .badge-assistant { background-color: #0d6efd; }
    </style>
</head>
<body class="bg-light">

<?php if ($role !== 'admin'): ?>
<nav class="navbar navbar-expand-lg navbar-custom shadow-sm mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="user_dashboard.php">
            <i class="fas fa-clinic-medical me-2"></i> Pharmacy Assistant
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link" href="user_dashboard.php"><i class="fas fa-boxes me-1"></i> Inventory</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="sales.php"><i class="fas fa-cash-register me-1"></i> POS</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="scanner.php"><i class="fas fa-camera me-1"></i> AI Scanner</a>
                </li>
                <li class="nav-item ms-3 border-start ps-3">
                    <span class="text-white small me-2">
                        <?php echo htmlspecialchars($username); ?> 
                        <span class="badge role-badge <?php echo ($role=='Doctor')?'badge-doctor':'badge-assistant'; ?>">
                            <?php echo htmlspecialchars($role); ?>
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
<?php endif; ?>

<div class="container-fluid">
    <div class="row">
        
        <?php if ($role === 'admin'): ?>
            <?php include 'sidebar.php'; ?>
        <?php endif; ?>

        <div class="<?php echo ($role === 'admin') ? 'col-md-6' : 'col-md-8'; ?> p-4">
            <h3 class="mb-3">Select Products</h3>
            
            <input type="text" id="searchMed" class="form-control mb-4 p-3 shadow-sm" placeholder="🔍 Search medicine name..." onkeyup="filterMeds()">

            <div class="row g-3" id="medContainer">
                <?php foreach($med_list as $m): ?>
                <div class="col-md-4 med-item" data-name="<?php echo strtolower($m['name']); ?>">
                    <div class="card product-card shadow-sm h-100" onclick='addToCart(<?php echo json_encode($m); ?>)'>
                        <div class="card-body text-center">
                            <h6 class="fw-bold text-primary"><?php echo $m['name']; ?></h6>
                            <small class="text-muted d-block"><?php echo $m['formula']; ?></small>
                            <div class="mt-2">
                                <span class="badge bg-success"><?php echo $m['price']; ?></span>
                                <span class="badge bg-secondary">Stock: <?php echo $m['stock']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-5">
                <h5>🕒 Recent Sales History</h5>
                <div class="card shadow-sm">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>ID</th><th>Customer</th><th>Total</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php while($h = mysqli_fetch_assoc($history)): ?>
                            <tr>
                                <td>#<?php echo $h['id']; ?></td>
                                <td><?php echo $h['customer_name']; ?></td>
                                <td class="fw-bold text-success"><?php echo number_format($h['total_amount'], 2); ?></td>
                                <td class="small text-muted"><?php echo date('M d, H:i', strtotime($h['sale_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="<?php echo ($role === 'admin') ? 'col-md-4' : 'col-md-4'; ?> bill-section p-4 shadow bg-white" style="height: calc(100vh - <?php echo ($role === 'admin') ? '0px' : '70px'; ?>); position: sticky; top: <?php echo ($role === 'admin') ? '0' : '70px'; ?>; overflow-y: auto;">
            <h3 class="border-bottom pb-2">🛒 Current Bill</h3>
            
            <div class="mb-3">
                <label>Customer Name</label>
                <input type="text" id="customerName" class="form-control" placeholder="Walk-in Customer">
            </div>

            <div class="table-responsive mb-3" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-bordered align-middle">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Item</th>
                            <th width="70">Qty</th>
                            <th>Total</th>
                            <th width="30"></th>
                        </tr>
                    </thead>
                    <tbody id="cartTable">
                        </tbody>
                </table>
            </div>

            <div class="card bg-dark text-white p-3 mb-3">
                <div class="d-flex justify-content-between">
                    <h4>Total:</h4>
                    <h3 class="text-warning"><span id="finalTotal">0.00</span></h3>
                </div>
            </div>

            <button class="btn btn-success w-100 py-3 fw-bold fs-5" onclick="processSale()">
                <i class="fas fa-check-circle me-2"></i> Complete Sale
            </button>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let cart = [];

    // 1. Add Item to Cart
    function addToCart(med) {
        // Check if price is set
        if(parseFloat(med.price) <= 0) {
            alert("Error: Price is 0. Please update price in Inventory first.");
            return;
        }

        // Check if already in cart
        let existing = cart.find(item => item.id === med.id);
        if (existing) {
            if (existing.qty + 1 > med.stock) {
                alert("Not enough stock!");
                return;
            }
            existing.qty++;
        } else {
            cart.push({
                id: med.id,
                name: med.name,
                price: parseFloat(med.price),
                stock: parseInt(med.stock),
                qty: 1
            });
        }
        renderCart();
    }

    // 2. Remove Item
    function removeFromCart(index) {
        cart.splice(index, 1);
        renderCart();
    }

    // 3. Update UI
    function renderCart() {
        const tbody = document.getElementById('cartTable');
        tbody.innerHTML = '';
        let grandTotal = 0;

        cart.forEach((item, index) => {
            let rowTotal = item.price * item.qty;
            grandTotal += rowTotal;

            tbody.innerHTML += `
                <tr>
                    <td>${item.name}<br><small class="text-muted">${item.price}</small></td>
                    <td>
                        <input type="number" min="1" max="${item.stock}" 
                               value="${item.qty}" class="form-control form-control-sm"
                               onchange="updateQty(${index}, this.value)">
                    </td>
                    <td>${rowTotal.toFixed(2)}</td>
                    <td><button class="btn btn-sm btn-danger py-0" onclick="removeFromCart(${index})">&times;</button></td>
                </tr>
            `;
        });

        document.getElementById('finalTotal').innerText = grandTotal.toFixed(2);
    }

    // 4. Change Qty manually
    function updateQty(index, val) {
        let item = cart[index];
        let newQty = parseInt(val);
        if (newQty > item.stock) {
            alert("Max stock available is " + item.stock);
            renderCart(); // Reset UI
        } else if (newQty < 1) {
            removeFromCart(index);
        } else {
            item.qty = newQty;
            renderCart();
        }
    }

    // 5. Filter Product Grid
    function filterMeds() {
        let input = document.getElementById('searchMed').value.toLowerCase();
        let items = document.getElementsByClassName('med-item');
        for (let i = 0; i < items.length; i++) {
            let name = items[i].getAttribute('data-name');
            items[i].style.display = name.includes(input) ? "block" : "none";
        }
    }

    // 6. Send to Backend
    function processSale() {
        if (cart.length === 0) {
            alert("Cart is empty!");
            return;
        }

        if (!confirm("Confirm sale? This will deduct stock.")) return;

        let customer = document.getElementById('customerName').value || 'Walk-in';
        
        let formData = new FormData();
        formData.append('cart', JSON.stringify(cart));
        formData.append('customer', customer);

        fetch('sales_action.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert("Sale Successful! 💰");
                cart = []; // Clear cart
                renderCart();
                location.reload(); // Reload to update stock/history
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(e => alert("System Error: " + e));
    }

    // --- NEW: AUTO-ADD FROM SCANNER ---
    document.addEventListener("DOMContentLoaded", function() {
        // Check URL for ?add_item parameter
        const urlParams = new URLSearchParams(window.location.search);
        const autoAddItem = urlParams.get('add_item');

        if (autoAddItem) {
            // Find the item in our list
            const medItems = document.querySelectorAll('.med-item');
            let found = false;

            medItems.forEach(div => {
                // Check if name matches (case insensitive)
                if (div.getAttribute('data-name') === autoAddItem.toLowerCase()) {
                    // Trigger the click event on the card to add it
                    div.querySelector('.card').click();
                    found = true;
                }
            });

            if (found) {
                // Clean the URL so refreshing doesn't add it again
                window.history.replaceState({}, document.title, "sales.php");
                // Optional: Highlight the item visually
                alert("✅ " + autoAddItem + " added from Scanner!");
            } else {
                alert("⚠️ Item from scanner not found in stock list.");
            }
        }
    });
</script>
</body>
</html>