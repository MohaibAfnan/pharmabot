<?php
// scan_handler.php
header('Content-Type: application/json');
require_once 'config.php';

// --- CONFIGURATION ---
$apiKey = 'K85007600688957'; // <--- PASTE YOUR API KEY HERE
// ---------------------

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'Upload failed']);
    exit;
}

// 1. Prepare image
$imageData = file_get_contents($_FILES['image']['tmp_name']);
$base64Image = 'data:image/jpeg;base64,' . base64_encode($imageData);

// 2. Send to OCR API (With Overlay Enabled for Font Size)
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.ocr.space/parse/image",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_POSTFIELDS => [
        'apikey' => $apiKey,
        'base64Image' => $base64Image,
        'language' => 'eng',
        'isOverlayRequired' => 'true', // <--- CRITICAL: Get Font Sizes
        'scale' => 'true',
        'OCREngine' => '2'
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    echo json_encode(['status' => 'error', 'message' => 'API Error: ' . $err]);
    exit;
}

// 3. Process Result
$result = json_decode($response, true);

if (isset($result['ParsedResults'][0]['TextOverlay']['Lines'])) {
    $lines = $result['ParsedResults'][0]['TextOverlay']['Lines'];
    $rawText = $result['ParsedResults'][0]['ParsedText'];
    
    // --- 🧠 SIZE-BASED LOGIC START ---
    
    $textData = [];

    // Extract text and its height (font size)
    foreach ($lines as $line) {
        $text = trim($line['LineText']);
        $height = $line['MaxHeight']; // This tells us the font size
        
        // Filter out tiny noise and pure numbers (like "20", "24")
        if (strlen($text) > 2 && !is_numeric($text)) {
            $textData[] = ['text' => $text, 'height' => $height];
        }
    }

    // Sort by Height (Biggest to Smallest)
    usort($textData, function($a, $b) {
        return $b['height'] <=> $a['height']; 
    });

    // Strategy:
    // Biggest = Name
    // Next Biggest (that isn't a generic word) = Formula

    $guessedName = "Unknown";
    $guessedFormula = "Unknown";
    
    // Generic words to ignore if they appear large
    $ignoreList = ['tablets', 'capsules', 'injection', 'syrup', 'suspension', 'contains', 'mg', 'ml'];

    if (count($textData) > 0) {
        // 1. Pick Biggest as Name
        $guessedName = $textData[0]['text'];
        
        // 2. Pick Second Biggest as Formula
        // We iterate starting from index 1 (second item)
        for ($i = 1; $i < count($textData); $i++) {
            $candidate = $textData[$i]['text'];
            $isGeneric = false;
            
            // Check if this "big" word is just "Tablets" or "200mg"
            foreach ($ignoreList as $ignore) {
                if (stripos($candidate, $ignore) !== false) {
                    $isGeneric = true;
                    // If it contains "mg" or "ml", it's likely the dose strength, 
                    // which is often part of the formula line, so we might accept it.
                    if ($ignore == 'mg' || $ignore == 'ml') $isGeneric = false; 
                    break;
                }
            }

            if (!$isGeneric) {
                $guessedFormula = $candidate;
                break; // Found the formula, stop looking
            }
        }
    }
    
    // --- 🧠 SIZE-BASED LOGIC END ---

    // 4. Try Database Match (Same as before)
    $cleanText = preg_replace("/[^a-zA-Z0-9\s]/", "", $rawText);
    $foundMedicine = null;
    $maxConfidence = 0;
    $dbMeds = mysqli_query($conn, "SELECT * FROM medicines");
    
    while ($row = mysqli_fetch_assoc($dbMeds)) {
        $dbName = strtolower($row['name']);
        if (stripos($cleanText, $dbName) !== false) {
            if (strlen($dbName) > $maxConfidence) {
                $foundMedicine = $row;
                $maxConfidence = strlen($dbName);
            }
        }
    }

    if ($foundMedicine) {
        echo json_encode([
            'status' => 'success',
            'medicine' => $foundMedicine['name'],
            'confidence' => '99.00'
        ]);
    } else {
        echo json_encode([
            'status' => 'not_found', 
            'message' => "Medicine not in inventory.",
            'scanned_name' => $guessedName,     // The H1 (Biggest)
            'scanned_formula' => $guessedFormula, // The H2 (Second Biggest)
            'full_text' => $rawText
        ]);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'No text detected.']);
}
?>