<?php
// api_search.php
require_once 'config.php';
header('Content-Type: application/json');

if (isset($_GET['q'])) {
    $search = mysqli_real_escape_string($conn, $_GET['q']);
    
    // Split search into words to make it smarter (Fuzzy search logic)
    // If OCR reads "Panadol 500mg", we search for "Panadol" OR "500mg"
    $words = explode(" ", $search);
    $conditions = [];
    foreach ($words as $word) {
        if (strlen($word) > 2) { // Ignore small words
            $conditions[] = "name LIKE '%$word%'";
            $conditions[] = "formula LIKE '%$word%'";
        }
    }
    
    $sql_conditions = implode(" OR ", $conditions);
    
    if (empty($sql_conditions)) {
        echo json_encode(['status' => 'error', 'message' => 'Query too short']);
        exit;
    }

    $sql = "SELECT * FROM medicines WHERE $sql_conditions LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo json_encode(['status' => 'success', 'data' => $row]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Not found']);
    }
}
?>