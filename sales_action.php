<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get Data
    $cart = json_decode($_POST['cart'], true);
    $customer = mysqli_real_escape_string($conn, $_POST['customer']);
    
    if (empty($cart)) {
        echo json_encode(['status' => 'error', 'message' => 'Empty cart']);
        exit;
    }

    // Start Transaction (Ensures data safety)
    mysqli_begin_transaction($conn);

    try {
        $total_amount = 0;
        
        // 1. Loop through cart to deduct stock
        foreach ($cart as $item) {
            $id = (int)$item['id'];
            $qty = (int)$item['qty'];
            $price = (float)$item['price'];
            $subtotal = $price * $qty;
            $total_amount += $subtotal;

            // Check current stock first
            $check = mysqli_query($conn, "SELECT stock FROM medicines WHERE id = $id FOR UPDATE");
            $current = mysqli_fetch_assoc($check);

            if ($current['stock'] < $qty) {
                throw new Exception("Stock mismatch for " . $item['name']);
            }

            // Deduct Stock
            $update = "UPDATE medicines SET stock = stock - $qty WHERE id = $id";
            if (!mysqli_query($conn, $update)) {
                throw new Exception("Failed to update stock");
            }
        }

        // 2. Save Sale Record
        $items_json = mysqli_real_escape_string($conn, json_encode($cart));
        $insert_sale = "INSERT INTO sales (customer_name, total_amount, items_json) 
                        VALUES ('$customer', $total_amount, '$items_json')";
        
        if (!mysqli_query($conn, $insert_sale)) {
            throw new Exception("Failed to record sale");
        }

        // Commit all changes
        mysqli_commit($conn);
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        // If error, undo everything
        mysqli_rollback($conn);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>