<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$role = $_SESSION['role'];
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Medicine Scanner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        
        /* Navbar & Sidebar Styles */
        .navbar-custom { background: #1e293b; padding: 15px 0; }
        .navbar-brand { font-weight: 700; color: white !important; }
        .nav-link { color: #94a3b8 !important; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: #38bdf8 !important; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #1abc9c; color: white; }

        /* --- SCANNER UI --- */
        .scanner-card { 
            background: white; border-radius: 20px; border: none; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; position: relative; 
            min-height: 400px; display: flex; flex-direction: column;
        }
        
        /* Default State (Upload) */
        .upload-zone {
            flex-grow: 1; display: flex; flex-direction: column; 
            justify-content: center; align-items: center;
            border: 2px dashed #cbd5e1; border-radius: 15px; margin: 20px;
            background: #f8fafc; transition: all 0.3s; cursor: pointer;
        }
        .upload-zone:hover { background: #f1f5f9; border-color: #38bdf8; }

        /* Live Camera View (Hidden by default) */
        .camera-container { 
            position: relative; width: 100%; background: #000; 
            border-radius: 15px; overflow: hidden; height: 400px;
            display: none; /* OFF BY DEFAULT */
        }
        #camera-stream, #preview-image { width: 100%; height: 100%; object-fit: cover; }
        
        /* Focus Box */
        .viewfinder {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 80%; height: 50%;
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-radius: 12px;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.6); 
            pointer-events: none;
            transition: border-color 0.3s;
        }
        .viewfinder.active { border-color: #00ff88; box-shadow: 0 0 20px #00ff88, 0 0 0 9999px rgba(0, 0, 0, 0.6); }

        /* Scanning Animation */
        .scan-line {
            width: 100%; height: 3px; background: #38bdf8;
            position: absolute; top: 0; 
            animation: scanMove 2s infinite ease-in-out;
            box-shadow: 0 0 15px #38bdf8;
            display: none; 
        }
        @keyframes scanMove { 0% {top: 0%} 50% {top: 100%} 100% {top: 0%} }

        /* Status Pills */
        .status-pill {
            position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
            background: rgba(0,0,0,0.7); color: white;
            padding: 8px 16px; border-radius: 30px; font-size: 0.85rem;
            display: flex; align-items: center; gap: 8px;
            backdrop-filter: blur(4px);
        }
        .dot { width: 8px; height: 8px; background: #ff4444; border-radius: 50%; }
        .dot.ready { background: #00ff88; box-shadow: 0 0 8px #00ff88; }

        .btn-modern { border-radius: 10px; padding: 12px 20px; font-weight: 600; }
    </style>
</head>
<body>

<?php if ($role === 'admin'): ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-0">
            <h4 class="text-center py-3 border-bottom">💊 Admin Panel</h4>
            <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a href="scanner.php" class="active"><i class="fas fa-camera me-2"></i> AI OCR Scanner</a>
            <a href="inventory.php"><i class="fas fa-boxes me-2"></i> Inventory</a>
            <a href="sales.php"><i class="fas fa-cash-register me-2"></i> POS</a>
            <a href="finance.php"><i class="fas fa-dollar-sign me-2"></i> Finance</a>
            <a href="users.php"><i class="fas fa-users-cog me-2"></i> User Mgmt</a>
            <a href="logout.php" class="text-danger mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </div>
        <div class="col-md-10 p-4">
<?php else: ?>
    <nav class="navbar navbar-expand-lg navbar-custom shadow-sm mb-5">
        <div class="container">
            <a class="navbar-brand" href="user_dashboard.php"><i class="fas fa-clinic-medical me-2"></i> Pharmacy Assistant</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="user_dashboard.php">Inventory</a></li>
                    <li class="nav-item"><a class="nav-link active" href="scanner.php">Scanner</a></li>
                    <li class="nav-item ms-3"><span class="text-white small"><?php echo $username; ?></span></li>
                    <li class="nav-item ms-2"><a class="btn btn-sm btn-outline-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container">
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">👁️ Smart Scanner</h3>
        <p class="text-muted small">Upload an image or use live camera.</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card scanner-card shadow">
            
            <div id="upload-section" class="h-100 d-flex flex-column p-4">
                <div class="upload-zone" onclick="document.getElementById('file-input').click()">
                    <i class="fas fa-cloud-upload-alt fa-3x text-secondary mb-3"></i>
                    <h5 class="text-dark fw-bold">Click to Upload Image</h5>
                    <p class="text-muted small">Supported: JPG, PNG</p>
                </div>
                <input type="file" id="file-input" class="d-none" accept="image/*" onchange="handleFile(this)">
                
                <div class="text-center my-2 text-muted small">- OR -</div>

                <button class="btn btn-dark btn-modern w-100 py-3" onclick="startCamera()">
                    <i class="fas fa-camera me-2"></i> Start Live Camera
                </button>
            </div>

            <div id="camera-section" class="camera-container">
                <video id="camera-stream" autoplay playsinline muted></video>
                
                <div class="viewfinder" id="viewfinder"></div>
                <div id="scan-animation" class="scan-line"></div>
                
                <div class="status-pill" id="status-pill">
                    <div class="dot" id="status-dot"></div>
                    <span id="status-text">Starting...</span>
                </div>

                <button class="btn btn-sm btn-danger position-absolute top-0 end-0 m-3" style="z-index: 5;" onclick="stopCamera()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>

            <div id="loading-overlay" class="position-absolute top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center bg-dark bg-opacity-90" style="z-index: 20;">
                <div class="text-center text-white">
                    <div class="spinner-border text-info mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                    <h5 class="fw-bold">Analyzing...</h5>
                    <p class="small text-white-50">Reading text from medicine box</p>
                </div>
            </div>

        </div>

        <canvas id="motion-canvas" style="display:none;"></canvas>

        <div id="result-area" class="card border-0 shadow-sm mt-3 p-4" style="display: none;">
            <div class="d-flex justify-content-between">
                <div>
                    <small class="text-muted text-uppercase fw-bold">Detected Medicine</small>
                    <h2 id="med-name" class="text-primary fw-bold mb-0">...</h2>
                </div>
                <span class="badge bg-light text-primary border align-self-start p-2 rounded-pill">
                    <span id="med-conf">0</span>% Conf
                </span>
            </div>
            <hr>
            <div id="db-details">
                </div>
            <button class="btn btn-outline-secondary w-100 mt-3" onclick="resetScanner()">Scan Another</button>
        </div>

    </div>
</div>

<?php if ($role === 'admin'): ?>
    </div></div></div>
<?php else: ?>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Elements
    const uploadSection = document.getElementById('upload-section');
    const cameraSection = document.getElementById('camera-section');
    const video = document.getElementById('camera-stream');
    const viewfinder = document.getElementById('viewfinder');
    const statusText = document.getElementById('status-text');
    const statusDot = document.getElementById('status-dot');
    const motionCanvas = document.getElementById('motion-canvas');
    const loadingOverlay = document.getElementById('loading-overlay');
    const resultArea = document.getElementById('result-area');
    
    let stream = null;
    let isScanning = false;
    let motionInterval = null;
    let steadyCount = 0;
    let lastImageData = null;

    // --- 1. MODE SWITCHING ---
    
    async function startCamera() {
        // UI Switch
        uploadSection.style.display = 'none';
        cameraSection.style.display = 'block';
        resultArea.style.display = 'none';
        
        try {
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } } 
            });
            video.srcObject = stream;
            video.play();
            
            setStatus("Align box in frame...", false);
            isScanning = false;

            // Start Motion Detection
            if (motionInterval) clearInterval(motionInterval);
            motionInterval = setInterval(checkMotion, 100); 

        } catch(e) { 
            alert("Camera Error: " + e); 
            stopCamera();
        }
    }

    function stopCamera() {
        if (stream) stream.getTracks().forEach(t => t.stop());
        if (motionInterval) clearInterval(motionInterval);
        
        // UI Switch Back
        cameraSection.style.display = 'none';
        uploadSection.style.display = 'flex';
    }

    function resetScanner() {
        resultArea.style.display = 'none';
        uploadSection.style.display = 'flex';
        cameraSection.style.display = 'none';
        document.getElementById('file-input').value = '';
    }

    // --- 2. UPLOAD LOGIC ---

    function handleFile(input) {
        if (input.files[0]) {
            uploadAndPredict(input.files[0]);
        }
    }

    // --- 3. LIVE AUTO-CAPTURE LOGIC ---

    function checkMotion() {
        if (isScanning || video.paused || video.ended) return;

        const ctx = motionCanvas.getContext('2d');
        motionCanvas.width = 64; motionCanvas.height = 48; // Low res for speed
        ctx.drawImage(video, 0, 0, 64, 48);
        const currentImageData = ctx.getImageData(0, 0, 64, 48).data;

        if (lastImageData) {
            let diff = 0;
            for (let i = 0; i < currentImageData.length; i += 4) {
                diff += Math.abs(currentImageData[i] - lastImageData[i]);
            }
            const avgDiff = diff / (64 * 48);

            if (avgDiff < 5) { // Steady
                steadyCount++;
                if (steadyCount > 12) { // ~1.2 seconds steady
                    triggerAutoSnap();
                } else {
                    setStatus(`Hold Steady...`, true);
                    viewfinder.classList.add('active');
                }
            } else { // Moving
                steadyCount = 0;
                setStatus("Align box...", false);
                viewfinder.classList.remove('active');
            }
        }
        lastImageData = currentImageData;
    }

    function triggerAutoSnap() {
        isScanning = true;
        setStatus("Capturing...", true);
        
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        
        canvas.toBlob(blob => {
            stopCamera(); // Stop live stream immediately
            uploadAndPredict(blob);
        }, 'image/jpeg', 0.9);
    }

    function setStatus(text, isReady) {
        statusText.innerText = text;
        statusDot.className = isReady ? 'dot ready' : 'dot';
    }

    // --- 4. BACKEND COMMUNICATION ---
function uploadAndPredict(blob) {
        // Show Loading
        loadingOverlay.classList.remove('d-none');
        loadingOverlay.classList.add('d-flex');
        
        const formData = new FormData();
        formData.append('image', blob);

        fetch('scan_handler.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            // Hide Loading
            loadingOverlay.classList.add('d-none');
            loadingOverlay.classList.remove('d-flex');
            
            resultArea.style.display = 'block';
            resultArea.scrollIntoView({ behavior: 'smooth' });

            if(data.status === 'success') {
                // Medicine Found
                document.getElementById('med-name').innerText = data.medicine;
                document.getElementById('med-conf').innerText = "99";
                fetchDBDetails(data.medicine);
            
            } else if (data.status === 'not_found') {
                // Medicine Not Found (NEW LOGIC)
                document.getElementById('med-name').innerText = "Not in Inventory";
                document.getElementById('med-conf').innerText = "0";
                
                // Create a smart link with Name and Formula parameters
                const addLink = `inventory.php?action=auto_add&name=${encodeURIComponent(data.scanned_name)}&formula=${encodeURIComponent(data.scanned_formula)}`;

                document.getElementById('db-details').innerHTML = `
                    <div class="alert alert-warning">
                        <strong>Scanned:</strong> ${data.scanned_name}<br>
                        <small class="text-muted">Formula: ${data.scanned_formula}</small>
                        <hr>
                        <a href="${addLink}" class="btn btn-sm btn-dark w-100">
                            <i class="fas fa-plus-circle me-1"></i> Add to Inventory
                        </a>
                    </div>`;
            
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(e => {
            loadingOverlay.classList.add('d-none');
            alert("Network Error");
        });
    }


function fetchDBDetails(name) {
        fetch('api_search.php?q=' + encodeURIComponent(name))
        .then(res => res.json())
        .then(data => {
            const dbDiv = document.getElementById('db-details');
            if(data.status === 'success') {
                const med = data.data;
                
                // Logic to check if expired
                const expiryDate = new Date(med.expiry_date);
                const today = new Date();
                const isExpired = expiryDate < today;
                const expiryClass = isExpired ? "text-danger fw-bold" : "text-dark";
                const expiryIcon = isExpired ? '<i class="fas fa-exclamation-triangle text-danger"></i> ' : '';

                dbDiv.innerHTML = `
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="p-2 bg-light rounded text-center border h-100">
                                <small class="text-muted text-uppercase" style="font-size:0.75rem;">Stock Available</small><br>
                                <span class="fs-4 fw-bold text-dark">${med.stock}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 bg-light rounded text-center border h-100">
                                <small class="text-muted text-uppercase" style="font-size:0.75rem;">Price</small><br>
                                <span class="fs-4 fw-bold text-success">${med.price}</span>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="p-2 border rounded h-100">
                                <small class="text-muted d-block" style="font-size:0.75rem;">
                                    <i class="fas fa-layer-group me-1"></i> Shelf No
                                </small>
                                <span class="fw-bold">${med.shelf_no}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded h-100">
                                <small class="text-muted d-block" style="font-size:0.75rem;">
                                    <i class="fas fa-calendar-alt me-1"></i> Expiry
                                </small>
                                <span class="${expiryClass}">${expiryIcon}${med.expiry_date}</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-2 border rounded bg-white">
                                <small class="text-muted d-block" style="font-size:0.75rem;">Dosage</small>
                                <span class="fw-bold text-dark">${med.dosage}</span>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="p-2 border rounded bg-info bg-opacity-10 border-info text-dark">
                                <small class="text-primary d-block fw-bold" style="font-size:0.75rem;">
                                    <i class="fas fa-info-circle me-1"></i> Usage Info
                                </small>
                                <span>${med.usage_info}</span>
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            <a href="sales.php?add_item=${encodeURIComponent(med.name)}" class="btn btn-success w-100 py-2 shadow-sm fw-bold">
                                <i class="fas fa-cash-register me-2"></i> Sell Now
                            </a>
                        </div>
                    </div>`;
            } else {
                // If api_search.php returns 'error' even though scan_handler found it (rare sync issue)
                dbDiv.innerHTML = `<div class="alert alert-danger">Error retrieving details.</div>`;
            }
        })
        .catch(err => console.error(err));
    }</script>
</body>
</html>