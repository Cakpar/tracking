<?php
session_start();

// =======================
// Proteksi halaman
// =======================
if (!isset($_SESSION['api_token'])) {
    header("Location: index.php");
    exit;
}

// =======================
// Fungsi Call API (GET dengan token)
// =======================


// Fungsi untuk mengambil data dari API
function getSalesTrackingData($token, $page = 1, $perPage = 15, $filters = array()) {
    $url = "http://192.168.10.161:2025/api/sales-tracking?page=$page&per_page=$perPage";
    
    // Tambahkan debug log
    error_log("Filter parameters: " . print_r($filters, true));
    
    if (isset($filters['date']) && !empty($filters['date'])) {
        $url .= "&date=" . urlencode($filters['date']);
    }
    if (isset($filters['sales']) && !empty($filters['sales'])) {
        $url .= "&sales=" . urlencode($filters['sales']);
    }
    if (isset($filters['status']) && !empty($filters['status'])) {
        $url .= "&status=" . urlencode($filters['status']);
    }
    if (isset($filters['school_name']) && !empty($filters['school_name'])) {
        $url .= "&school_name=" . urlencode($filters['school_name']);
    }

    // Tambahkan debug URL
    error_log("API Request URL: " . $url);
    
    $options = array(
        'http' => array(
            'header' => array(
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ),
            'method' => 'GET'
        )
    );

    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === FALSE) {
        error_log("API Request Failed for URL: " . $url);
        return array('success' => false, 'message' => 'Failed to fetch data');
    }

    return json_decode($result, true);
}


// Fungsi untuk mengambil data marketing list
function getMarketingList($token) {
    $url = "http://192.168.10.161:2025/api/sales-tracking/marketing-list";
    
    $options = array(
        'http' => array(
            'header' => array(
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ),
            'method' => 'GET'
        )
    );

    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === FALSE) {
        return array('success' => false, 'message' => 'Gagal mengambil data marketing');
    }

    return json_decode($result, true);
}


// Ambil token dari session
$token = isset($_SESSION['api_token']) ? $_SESSION['api_token'] : '';
if (empty($token)) {
    die("Error: Token tidak tersedia. Silakan login terlebih dahulu.");
}

// Tangkap parameter filter dari request
$currentPage = isset($_GET['page']) ? intval($_GET['page']) : 1;
$filters = array(
    'date' => isset($_GET['date']) ? $_GET['date'] : null,
    'sales' => isset($_GET['sales']) ? $_GET['sales'] : null,
    'status' => isset($_GET['status']) ? $_GET['status'] : null,
    'school_name' => isset($_GET['school_name']) ? $_GET['school_name'] : null
);

// Ambil data dari API
$data = getSalesTrackingData($token, $currentPage, 15, $filters);

// Fungsi untuk membangun URL dengan parameter yang ada
function buildUrl($params = array()) {
    $baseUrl = 'index.php?view=tracking';
    $queryParams = array();
    
    // Pertahankan parameter yang sudah ada
    $existingParams = ['page', 'date', 'sales', 'status', 'school_name'];
    foreach ($existingParams as $param) {
        if (isset($_GET[$param]) && !isset($params[$param])) {
            $queryParams[$param] = $_GET[$param];
        }
    }
    
    // Gabungkan dengan parameter baru
    foreach ($params as $key => $value) {
        $queryParams[$key] = $value;
    }
    
    // Bangun query string
    if (!empty($queryParams)) {
        return $baseUrl . '&' . http_build_query($queryParams);
    }
    
    return $baseUrl;
}

// Fungsi helper untuk render status indicator (yang sudah ada, tambahkan parameter $fontSize)
function renderStatusIndicator($title, $icon, $color, $data, $fontSize = '14px') {
    $hasData = $data && !empty($data['timestamp']);
    $timestamp = $hasData ? $data['timestamp'] : null;
    
    ob_start(); ?>
    <div class="status-indicator-container">
        <div class="indicator-circle" style="background-color: <?php echo $hasData ? $color . '20' : '#f5f5f5'; ?>;">
            <i class="bi <?php echo $icon; ?>" style="color: <?php echo $hasData ? $color : '#9e9e9e'; ?>; font-size: <?php echo $fontSize; ?>;"></i>
        </div>
        <h6 class="indicator-title mt-1 mb-0" style="color: <?php echo $hasData ? $color : '#9e9e9e'; ?>;">
            <?php echo $title; ?>
        </h6>
        <div class="indicator-time">
            <?php if ($hasData): ?>
                <div><?php echo formatDate($timestamp); ?></div>
                <div><?php echo formatTime($timestamp); ?></div>
            <?php else: ?>
                -
            <?php endif; ?>
        </div>
    </div>
    <?php return ob_get_clean();
}

// Fungsi helper untuk render duration indicator
function renderDurationIndicator($item, $fontSize = '14px') {
    $durationText = calculateDuration($item);
    $hasDuration = $durationText !== '-';
    
    ob_start(); ?>
    <div class="status-indicator-container">
        <div class="indicator-circle duration-indicator">
            <i class="bi bi-clock" style="color: #9c27b0; font-size: <?php echo $fontSize; ?>;"></i>
        </div>
        <h6 class="indicator-title mt-1 mb-0">Durasi</h6>
        <div class="indicator-time">
            <?php echo $durationText; ?>
        </div>
    </div>
    <?php return ob_get_clean();
}

// Fungsi helper untuk format tanggal
function formatDate($timestamp) {
    if (empty($timestamp)) return '-';
    return date('d/m/Y', strtotime($timestamp));
}

// Fungsi helper untuk format waktu
function formatTime($timestamp) {
    if (empty($timestamp)) return '-';
    return date('H:i', strtotime($timestamp));
}

// Fungsi helper untuk menghitung durasi
function calculateDuration($item) {
    if (!isset($item['check_in']['timestamp']) || empty($item['check_in']['timestamp']) || 
        !isset($item['check_out']['timestamp']) || empty($item['check_out']['timestamp'])) {
        return '-';
    }
    
    try {
        $checkInTime = new DateTime($item['check_in']['timestamp']);
        $checkOutTime = new DateTime($item['check_out']['timestamp']);
        $interval = $checkInTime->diff($checkOutTime);
        
        $hours = $interval->h;
        $minutes = $interval->i;
        
        if ($hours > 0) {
            return $hours . 'j ' . $minutes . 'm';
        } else {
            return $minutes . 'm';
        }
    } catch (Exception $e) {
        return '-';
    }
}



?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
	<meta name="csrf-token" content="<?php echo isset($_SESSION['api_token']) ? $_SESSION['api_token'] : '' ?>">
    <title>Laporan Marketing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #1565c0;
            --secondary-color: #df2e55;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --executive-blue: #2c3e50;
            --executive-gray: #f8f9fa;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        

        
        .app-bar {
            background-color: var(--executive-blue);
            padding: 12px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
     
            top: 100;
        }
        
        .track-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }
        
        .track-table tbody tr {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;

        }
        

        
        .track-table td {
            padding: 12px;
            vertical-align: middle;
            border: none;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .status-default {
            background-color: #e9ecef;
            color: #495057;
        }
        
        .status-checkin {
            background-color: #f73d3d;  
            color: white;
        }
        
        .status-visit {
            background-color: #ffc107;
            color: black;
        }
        
        .status-complete {
            background-color: green;
            color: white;
        }
        
        .indicator-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .duration-indicator {
            background-color: #f3e5f5;
        }
        
        .note-item {
            margin-bottom: 8px;
            padding: 8px;
            background-color: rgba(248, 249, 250, 0.7);
            border-radius: 6px;
        }
        
        .note-icon {
            margin-right: 8px;
            font-size: 16px;
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 16px;
            margin-top: 24px;
        }
        
        .pagination-info {
            font-size: 16px;
            color: #6c757d;
            font-weight: 500;
        }
        
        .customer-name {
            font-weight: 600;
            color: var(--executive-blue);
            font-size: 15px;
        }
        
        .school-name {
            font-weight: 500;
            color: #495057;
            font-size: 16px;
        }
        
        .sales-info {
            font-weight: 600;
            color: #343a40;
        }
        
        .position-info {
            color: #6c757d;
            font-size: 16px;
        }
        
        .time-display {
            font-size: 12px;
            color: #6c757d;
            font-weight: 500;
        }
        
        .filter-btn {
            background-color: white;
            border: none;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .clear-btn {
            background-color: transparent;
            border: 1px solid white;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-header {
            background-color: var(--executive-blue);
            color: white;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .apply-btn {
            background-color: var(--secondary-color);
            border: none;
            font-weight: 500;
        }
        
        .apply-btn:hover {
            background-color: #c82333;
        }
        
        .divider {
            border-top: 1px dashed #dee2e6;
            margin: 8px 0;
        }
        
        .status-indicators {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .status-indicators {
                gap: 8px;
            }
        }
		
		
		.status-indicator-container {
    font-size: 14px; /* Ukuran font yang lebih besar */
}

.indicator-circle {
    width: 45px; /* Sedikit lebih besar */
    height: 45px;
}

.indicator-title {
    font-size: 16px; /* Ukuran font untuk judul */
    font-weight: 600;
}

.indicator-time {
    font-size: 16px; /* Ukuran font untuk waktu */
}


/* Efek hover modern untuk baris tabel */
.clickable-row {
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
}

.clickable-row:hover {
    background-color: #f1f5ff; /* biru lembut */
    box-shadow: inset 0 0 0 9999px rgba(0, 123, 255, 0.05);
}


/* Tambahkan di bagian style */
.download-btn {
    background-color: white;
    border: none;
    border-radius: 50%;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.download-btn i {
    color: var(--danger-color);
}

.btn-danger {
    background-color: var(--danger-color);
    border: none;
}

    </style>
	
	
</head>
<body>


<table class="app-bar" style="width: 100%;">
    <tr>
        <td>
            <table class="container" style="width: 100%;">
                <tr>
                    <td style="vertical-align: middle;">
                        <h1 class="h5 mb-0" style="color: white; font-weight: 600;">
                            <i class="bi bi-geo-alt-fill me-2"></i>Data Aktivitas Marketing
                        </h1>
                    </td>
<td style="text-align: right; vertical-align: middle;">
    <div class="d-flex justify-content-end align-items-center gap-2">
<!-- Tombol Laporan -->
<!-- Tombol Laporan -->
<button class="btn btn-danger btn-sm d-flex align-items-center gap-2 px-3 py-1" data-bs-toggle="modal" data-bs-target="#downloadModal" title="Laporan Marketing">
    <i class="bi bi-file-text fs-5"></i> 
    <span>Laporan</span>
</button>

<!-- Tombol Pencarian -->
<button class="btn btn-primary btn-sm d-flex align-items-center gap-2 px-3 py-1" data-bs-toggle="modal" data-bs-target="#filterModal" title="Filter">
    <i class="bi bi-search fs-5"></i> 
    <span>Pencarian</span>
</button>

        <?php if (!empty(array_filter($filters))): ?>
        <a href="index.php?view=tracking" class="btn btn-sm p-1" title="Hapus filter">
            <i class="bi bi-x-lg text-white fs-4"></i>
        </a>
        <?php endif; ?>
    </div>
</td>


                </tr>
            </table>
        </td>
    </tr>
</table>


    <div class="container py-3">
	
	
<!-- Download Report Modal -->
<div class="modal fade" id="downloadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Filter Laporan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Tambah id="reportForm" -->
            <form method="get" action="tracking_report.php" id="reportForm">
                <input type="hidden" name="view" value="tracking_report">

                <div class="modal-body">
                    <div class="mb-3 row">
                        <label class="col-sm-3 col-form-label fw-medium">Tgl Awal</label>
                        <div class="col-sm-9">
                            <!-- ubah id ke startDate -->
                            <input type="date" class="form-control" id="startDate" name="start_date" required>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-sm-3 col-form-label fw-medium">Tgl Akhir</label>
                        <div class="col-sm-9">
                            <!-- ubah id ke endDate -->
                            <input type="date" class="form-control" id="endDate" name="end_date" required>
                        </div>
                    </div>

                    <!-- Pesan error -->
                    <div id="dateError" class="alert alert-danger d-none">
                        Rentang tanggal maksimal 30 hari!
                    </div>

                    <div class="mb-3 row">
                        <label class="col-sm-3 col-form-label fw-medium">Marketing</label>
                        <div class="col-sm-9">
                            <select class="form-select" name="status_nik">
                                <option value="">-- Pilih Marketing --</option>
                                <?php
                                // Ambil data marketing list
                                $marketingData = getMarketingList($token);
                                
                                if ($marketingData['success'] && !empty($marketingData['data'])) {
                                    foreach ($marketingData['data'] as $marketing) {
                                        echo '<option value="'.htmlspecialchars($marketing['nik']).'">'
                                            .htmlspecialchars($marketing['name']).
                                            '</option>';
                                    }
                                } else {
                                    echo '<option value="" disabled>Gagal memuat data marketing</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-sm-3 col-form-label fw-medium">Sekolah</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="school_name" 
                                   placeholder="Masukkan nama sekolah"
                                   value="<?php echo htmlspecialchars(isset($filters['school_name']) ? $filters['school_name'] : ''); ?>">
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label class="col-sm-3 col-form-label fw-medium">Status</label>
                        <div class="col-sm-9">
                            <select class="form-select" name="status_filter" required>
                                <option value="all">Semua Status</option>
                                <option value="check_in">Check In</option>
                                <option value="visit">Sedang Berkunjung</option>
                                <option value="check_out">Check Out</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
// Ambil tanggal awal & akhir bulan ini
function getCurrentMonthDates() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);

    return {
        firstDay: formatDate(firstDay),
        lastDay: formatDate(lastDay)
    };
}

// Format YYYY-MM-DD
function formatDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// Saat modal dibuka -> isi default tanggal
document.getElementById('downloadModal').addEventListener('show.bs.modal', function() {
    const currentMonth = getCurrentMonthDates();
    const startDateInput = document.getElementById('startDate');
    const endDateInput   = document.getElementById('endDate');

    if (!startDateInput.value) {
        startDateInput.value = currentMonth.firstDay;
    }
    if (!endDateInput.value) {
        endDateInput.value = currentMonth.lastDay;
    }
});

// Validasi sebelum submit
document.getElementById('reportForm').addEventListener('submit', function(e) {
    if (!validateDateRange(true)) {
        e.preventDefault(); // cegah submit
    }
});

// Validasi real-time saat tanggal diubah
document.getElementById('startDate').addEventListener('change', function() {
    validateDateRange(false);
});
document.getElementById('endDate').addEventListener('change', function() {
    validateDateRange(false);
});

// Fungsi validasi rentang tanggal
function validateDateRange(scrollToError) {
    const startDate = document.getElementById('startDate').value;
    const endDate   = document.getElementById('endDate').value;
    const dateError = document.getElementById('dateError');

    if (startDate && endDate) {
        const start = new Date(startDate);
        const end   = new Date(endDate);
        const timeDiff = end.getTime() - start.getTime();
        const dayDiff  = timeDiff / (1000 * 3600 * 24);

        if (end < start) {
            dateError.textContent = "Tanggal akhir tidak boleh lebih kecil dari tanggal awal.";
            dateError.classList.remove('d-none');
            if (scrollToError) dateError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return false;
        }

        if (dayDiff > 30) {
            dateError.textContent = "Rentang tanggal maksimal 30 hari!";
            dateError.classList.remove('d-none');
            if (scrollToError) dateError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return false;
        }
    }

    dateError.classList.add('d-none');
    return true;
}
</script>




			 <?


//$original=htmlspecialchars($data['position']); 
?>
        <!-- Position Info -->
        <?php if (isset($data['position'])): ?>
        <div class="text-center mb-3">
		<small class="text-muted fs-6">Jabatan Anda:</small>
            <h6 class="fw-bold" style="color: var(--executive-blue);">asik</h6>
        </div>
		
        <?php endif; ?>
        
        <!-- Data Container -->
        <?php if (isset($data['data']) && count($data['data']) > 0): ?>
        <table class="track-table">
            <tbody>
                <?php foreach ($data['data'] as $item): 
                    $status = '';
                    $statusClass = '';
                    $statusIcon = '';
                    
                    if (isset($item['check_out']) && $item['check_out']) {
                        $status = 'Check Out';
                        $statusClass = 'status-complete';
                        $statusIcon = 'bi-check-circle-fill';
                    } elseif (isset($item['visit']) && $item['visit']) {
                        $status = 'Sedang Berkunjung';
                        $statusClass = 'status-visit';
                        $statusIcon = 'bi-people-fill';
                    } elseif (isset($item['check_in']) && $item['check_in']) {
                        $status = 'Check In';
                        $statusClass = 'status-checkin';
                        $statusIcon = 'bi-geo-alt-fill';
                    } else {
                        $status = 'Belum Mulai';
                        $statusClass = 'status-default';
                        $statusIcon = 'bi-question-circle-fill';
                    }
                ?>
<tr class="clickable-row" onclick="window.location='index.php?view=tampil&id=<?php echo $item['id']; ?>';">
                    <td>
                        <!-- Baris Pertama: Info Sales dan Status -->
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <i class="bi <?php echo $statusIcon; ?> me-1"></i>
                                    <?php echo $status; ?>
                                </span>
                                <span class="sales-info">
<i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($item['sales_info']['name']); ?>
								      
                                </span>
                                <span class="position-info">
                                    (<?php echo htmlspecialchars($item['sales_info']['position']); ?>)
                                </span>
                            </div>
                            
                            <?php if (isset($item['visit']) && $item['visit'] && !empty($item['visit']['notes'])): ?>
                                <div class="d-flex align-items-center">
<i class="bi bi-sticky me-1" style="color: var(--info-color);"></i><small class="text-muted fs-6"><b>Keperluan : </b><?php echo htmlspecialchars($item['visit']['notes']); ?></small>                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="divider"></div>
                        
                        <!-- Baris Kedua: Info Pelanggan dan Indikator Timeline -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <div class="mb-2">
                                <div class="school-name">
                                    <?php echo htmlspecialchars($item['customer_info']['school_name']); ?>
                                </div>
                                <div class="customer-name">
                                    Pelanggan: <?php echo htmlspecialchars($item['customer_info']['customer_name']); ?>
                                </div>
                                
                                <!-- Catatan (ringkas) -->
                                <div class="mt-2">
                                    <?php if (isset($item['check_in']) && $item['check_in'] && !empty($item['check_in']['notes'])): ?>
                                    <div class="note-item d-flex align-items-center">
                                        <i class="bi bi-box-arrow-in-right note-icon" style="color: var(--danger-color);"></i>
                                        <small><?php echo htmlspecialchars($item['check_in']['notes']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($item['check_out']) && $item['check_out'] && !empty($item['check_out']['notes'])): ?>
                                    <div class="note-item d-flex align-items-center">
                                        <i class="bi bi-box-arrow-right note-icon" style="color: var(--danger-color);"></i>
                                        <small><?php echo htmlspecialchars($item['check_out']['notes']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
<div class="status-indicators">
    <div class="text-center mx-4" >
        <?php echo renderStatusIndicator('Check-In', 'bi-box-arrow-in-right', 'var(--danger-color)', isset($item['check_in']) ? $item['check_in'] : null, '23px'); ?>
    </div>
    <div class="text-center mx-4">
        <?php echo renderStatusIndicator('Kunjungan', 'bi-people-fill', 'var(--warning-color)', isset($item['visit']) ? $item['visit'] : null, '23px'); ?>
    </div>
    <div class="text-center mx-4">
        <?php echo renderStatusIndicator('Check-Out', 'bi-box-arrow-right', 'var(--success-color)', isset($item['check_out']) ? $item['check_out'] : null, '23px'); ?>
    </div>
    <div class="text-center mx-4">
        <?php echo renderDurationIndicator($item, '23px'); ?>
    </div>
</div>

                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Pagination -->
        <div class="pagination-container">
            <?php if ($currentPage > 1): ?>
            <a href="<?php echo buildUrl(array('page' => $currentPage-1)); ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-chevron-left"></i> Sebelumnya
            </a>
            <?php else: ?>
            <button class="btn btn-sm btn-outline-primary" disabled>
                <i class="bi bi-chevron-left"></i> Sebelumnya
            </button>
            <?php endif; ?>
            
            <div class="pagination-info">
                Halaman <?php echo $currentPage; ?> dari <?php echo isset($data['pagination']['last_page']) ? $data['pagination']['last_page'] : 1; ?>
            </div>
            
            <?php if ($currentPage < (isset($data['pagination']['last_page']) ? $data['pagination']['last_page'] : 1)): ?>
            <a href="<?php echo buildUrl(array('page' => $currentPage+1)); ?>" class="btn btn-sm btn-outline-primary">
                Selanjutnya <i class="bi bi-chevron-right"></i>
            </a>
            <?php else: ?>
            <button class="btn btn-sm btn-outline-primary" disabled>
                Selanjutnya <i class="bi bi-chevron-right"></i>
            </button>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-inbox" style="font-size: 48px; color: #adb5bd;"></i>
            <h5 class="mt-3" style="color: #6c757d;">Tidak ada data</h5>
            <?php if (!empty(array_filter($filters))): ?>
            <p class="text-muted">Coba sesuaikan filter Anda</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter Modal -->
    <div class="modal fade" id="filterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
<div class="modal-header bg-primary text-white">
    <h5 class="modal-title">Pencarian Data</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

                <form method="get" action="index.php">
                    <input type="hidden" name="view" value="tracking">
<div class="modal-body">
    <div class="mb-3 row">
        <label class="col-sm-3 col-form-label fw-medium">Tgl Check-in</label>
        <div class="col-sm-9">
            <input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars(isset($filters['date']) ? $filters['date'] : ''); ?>">
        </div>
    </div>
    
<div class="mb-3 row">
    <label class="col-sm-3 col-form-label fw-medium">Marketing</label>
    <div class="col-sm-9">
             <input type="text" class="form-control" name="sales" value="<?php echo htmlspecialchars(isset($filters['sales']) ? $filters['sales'] : ''); ?>" placeholder="Cari nama marketing...">
    </div>
</div>
    
    <div class="mb-3 row">
        <label class="col-sm-3 col-form-label fw-medium">Sekolah</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="school_name" placeholder="Masukkan nama sekolah">
        </div>
    </div>
    
    <div class="mb-3 row">
        <label class="col-sm-3 col-form-label fw-medium">Status</label>
        <div class="col-sm-9">
            <select class="form-select" name="status">
                <option value="">Semua Status</option>
                <option value="1" <?php echo (isset($filters['status']) && $filters['status'] == '1') ? 'selected' : ''; ?>>Check In</option>
                <option value="2" <?php echo (isset($filters['status']) && $filters['status'] == '2') ? 'selected' : ''; ?>>Sedang Berkunjung</option>
                <option value="3" <?php echo (isset($filters['status']) && $filters['status'] == '3') ? 'selected' : ''; ?>>check Out</option>
            </select>
        </div>
    </div>
</div>
                    <div class="modal-footer">
            <button type="submit" class="btn btn-primary">
    Tampilkan
</button>

                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>