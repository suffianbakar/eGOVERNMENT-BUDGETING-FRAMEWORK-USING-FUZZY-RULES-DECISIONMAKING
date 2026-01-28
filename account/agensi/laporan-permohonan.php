<?php
session_start();
include '../../includes/db_connect.php';

// check if agency staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../auth/log-masuk.php?role=agensi");
    exit();
}

// initialize variables for filters and pagination
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_score = isset($_GET['score_range']) ? $_GET['score_range'] : '';
$filter_type  = isset($_GET['aid_type']) ? $_GET['aid_type'] : '';
$page         = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// set row limit per page
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if (!in_array($limit, [10, 25, 50, 100])) {
    $limit = 10; // Fallback safety
}

$offset = ($page - 1) * $limit;

// statistics variables
// total applications, stats by aid type, latest applications, stats by state
$q_total = "SELECT COUNT(*) as total FROM application";
$res_total = $conn->query($q_total);
$global_total = $res_total->fetch_assoc()['total'];

// statistics application aid type
$stats_aid = [];
$q_aid = "SELECT fa.financialaid_name, fa.financialaid_code, COUNT(a.application_ID) as total 
          FROM application a 
          JOIN financial_aid fa ON a.financialaid_ID = fa.financialaid_ID 
          GROUP BY fa.financialaid_name
          ORDER BY total DESC";
$res_aid = $conn->query($q_aid);
if($res_aid) {
    while($row = $res_aid->fetch_assoc()) {
        $stats_aid[] = $row;
    }
}

// latest applications (2)
$latest_apps = [];
$q_latest = "SELECT a.application_ID, a.application_date, ap.applicant_name, fa.financialaid_code
             FROM application a
             JOIN applicant ap ON a.applicant_ID = ap.applicant_ID
             JOIN financial_aid fa ON a.financialaid_ID = fa.financialaid_ID
             ORDER BY a.application_date DESC
             LIMIT 2";
$res_latest = $conn->query($q_latest);
if($res_latest) {
    while($row = $res_latest->fetch_assoc()) {
        $latest_apps[] = $row;
    }
}

// statistics by state (top 5)
$stats_state = [];
$state_labels = [];
$state_data = [];
$q_state = "SELECT ap.applicant_state, COUNT(a.application_ID) as total 
            FROM application a 
            JOIN applicant ap ON a.applicant_ID = ap.applicant_ID 
            GROUP BY ap.applicant_state 
            ORDER BY total DESC LIMIT 5";
$res_state = $conn->query($q_state);
if($res_state) {
    while($row = $res_state->fetch_assoc()) {
        $state_labels[] = $row['applicant_state'];
        $state_data[] = $row['total'];
    }
}

// main data query with filters
$select_part = "SELECT a.*, 
               ap.applicant_name, ap.applicant_ICNum, ap.applicant_state,
               fa.financialaid_name, fa.financialaid_budget ";

$from_where_part = " FROM application a 
                     JOIN applicant ap ON a.applicant_ID = ap.applicant_ID 
                     JOIN financial_aid fa ON a.financialaid_ID = fa.financialaid_ID 
                     WHERE 1=1 ";

$params = [];
$types = "";

// Ffilter logic
if (!empty($search_query)) {
    $from_where_part .= " AND (ap.applicant_name LIKE ? OR ap.applicant_ICNum LIKE ?)";
    $search_param = "%{$search_query}%";
    $params[] = $search_param; $params[] = $search_param;
    $types .= "ss";
}
if (!empty($filter_score)) {
    if ($filter_score == 'high') $from_where_part .= " AND a.fuzzy_resultscore >= 0.8";
    elseif ($filter_score == 'mid') $from_where_part .= " AND a.fuzzy_resultscore >= 0.5 AND a.fuzzy_resultscore < 0.8";
    elseif ($filter_score == 'low') $from_where_part .= " AND a.fuzzy_resultscore < 0.5";
}
if (!empty($filter_type)) {
    $from_where_part .= " AND fa.financialaid_name = ?";
    $params[] = $filter_type;
    $types .= "s";
}

// count query for pagination
$count_sql = "SELECT COUNT(*) as total " . $from_where_part;
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) $stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$total_result = $stmt_count->get_result();
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// main data query with limit and offset
$sql = $select_part . $from_where_part . " ORDER BY a.application_ID DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// get list of aid types for filter dropdown
$query_jenis_bantuan = "SELECT * FROM `financial_aid` WHERE `financialaid_active` = 1 ORDER BY `financialaid_name` ASC";
$result_jenis = $conn->query($query_jenis_bantuan);

// helpers for pagination links
function getPageUrl($page, $search, $score, $type, $limit) {
    return "?page=$page&search=" . urlencode($search) . 
           "&score_range=" . urlencode($score) . 
           "&aid_type=" . urlencode($type) . 
           "&limit=" . $limit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Laporan Permohonan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .card-stat-icon { font-size: 2rem; opacity: 0.3; position: absolute; right: 15px; bottom: 10px; }
        @media print {
            .no-print, .sidebar, .navbar, .btn, form, .pagination { display: none !important; }
            .content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .card { border: none !important; box-shadow: none !important; break-inside: avoid; border: 1px solid #ddd !important; }
            canvas { max-width: 100% !important; max-height: 300px !important; }
            @page { margin: 0.5cm; }
        }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    
    <div class="no-print">
        <?php include "../../includes/agensi/sidebar.php"; ?>
    </div>

    <div class="content" id="main-content">
        <div class="no-print">
            <?php include "../../includes/agensi/navbar.php"; ?>
        </div>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4 no-print">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Laporan Permohonan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Laporan Permohonan</h2>
                </div>
                <div class="no-print">
                    <button class="btn btn-outline-primary me-2" onclick="window.print()"><i class="bi bi-printer"></i> Cetak Laporan</button>
                </div>
            </div>

            <div class="row mb-4">
                
                <div class="col-md-3">
                    <div class="card bg-primary text-white h-100 shadow-sm border-0">
                        <div class="card-body position-relative">
                            <h6 class="text-uppercase small opacity-75">Jumlah Permohonan</h6>
                            <h1 class="fw-bold display-5 mb-0"><?php echo $global_total; ?></h1>
                            <i class="bi bi-folder2-open card-stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-uppercase small text-muted mb-3 fw-bold">Statistik Jenis Bantuan</h6>
                            <div style="max-height: 100px; overflow-y: auto;">
                                <?php if(!empty($stats_aid)): ?>
                                    <ul class="list-unstyled mb-0">
                                    <?php foreach($stats_aid as $stat): ?>
                                        <li class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="small text-truncate" style="max-width: 70%;" title="<?= $stat['financialaid_name']; ?>">
                                                <?= $stat['financialaid_code']; ?>
                                            </span>
                                            <span class="badge bg-light text-dark border"><?= $stat['total']; ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <small class="text-muted">Tiada data.</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php 
                    for($i=0; $i<2; $i++): 
                        $app = isset($latest_apps[$i]) ? $latest_apps[$i] : null;
                ?>
                <div class="col-md-3">
                    <div class="card h-100 shadow-sm border-0 border-start border-4 <?php echo ($i==0) ? 'border-success' : 'border-info'; ?>">
                        <div class="card-body">
                            <h6 class="text-uppercase small text-muted mb-2 fw-bold">
                                <?php echo ($i==0) ? '<i class="bi bi-bell-fill text-danger me-1"></i> Terkini' : 'Terkini #2'; ?>
                            </h6>
                            <?php if($app): 
                                $time = date("d M, H:i", strtotime($app['application_date']));
                            ?>
                                <h5 class="fw-bold text-truncate mb-1"><?= htmlspecialchars($app['applicant_name']); ?></h5>
                                <span class="badge bg-secondary"><?= $app['financialaid_code']; ?></span>
                                <small class="text-muted d-block mt-2"><i class="bi bi-clock"></i> <?= $time; ?></small>
                            <?php else: ?>
                                <div class="text-muted py-3 small fst-italic">Tiada permohonan baru.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endfor; ?>

            </div>

            <div class="row mb-4">
                <div class="col-lg-6 mb-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white fw-bold">
                            <i class="bi bi-graph-up me-2"></i> Definisi Set Kabur (Triangular)
                        </div>
                        <div class="card-body">
                            <canvas id="fuzzyTriChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white fw-bold">
                            <i class="bi bi-map me-2"></i> Analisis Negeri (Top 5)
                        </div>
                        <div class="card-body">
                            <canvas id="stateChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Senarai Terperinci</h5>
                    <span class="badge bg-primary rounded-pill"><?php echo $total_rows; ?> Rekod</span>
                </div>
                
                <div class="card-body border-bottom no-print">
                    <form action="" method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label text-secondary small">Carian</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Nama / IC..." value="<?php echo htmlspecialchars($search_query); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-secondary small">Jenis Bantuan</label>
                            <select name="aid_type" class="form-select">
                                <option value="">Semua Bantuan</option>
                                <?php 
                                if ($result_jenis && $result_jenis->num_rows > 0) {
                                    while($row_j = $result_jenis->fetch_assoc()) {
                                        $namaBantuan = $row_j['financialaid_name'];
                                        $selected = ($filter_type == $namaBantuan) ? 'selected' : '';
                                        echo '<option value="' . htmlspecialchars($namaBantuan) . '" ' . $selected . '>' . htmlspecialchars($namaBantuan) . '</option>';
                                    }
                                }
                                $result_jenis->data_seek(0); 
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-secondary small">Skor Fuzzy</label>
                            <select name="score_range" class="form-select">
                                <option value="">Semua</option>
                                <option value="high" <?php echo ($filter_score == 'high') ? 'selected' : ''; ?>>Tinggi (>0.8)</option>
                                <option value="mid" <?php echo ($filter_score == 'mid') ? 'selected' : ''; ?>>Sederhana</option>
                                <option value="low" <?php echo ($filter_score == 'low') ? 'selected' : ''; ?>>Rendah (<0.5)</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label text-secondary small">Papar Rekod</label>
                            <select name="limit" class="form-select">
                                <option value="10" <?php echo ($limit == 10) ? 'selected' : ''; ?>>10 Baris</option>
                                <option value="25" <?php echo ($limit == 25) ? 'selected' : ''; ?>>25 Baris</option>
                                <option value="50" <?php echo ($limit == 50) ? 'selected' : ''; ?>>50 Baris</option>
                                <option value="100" <?php echo ($limit == 100) ? 'selected' : ''; ?>>100 Baris</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-grid">
                            <label class="form-label text-secondary small">&nbsp;</label>
                            <button type="submit" class="btn btn-primary">Tapis</button>
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>Maklumat Pemohon</th>
                                    <th>Negeri</th>
                                    <th>Jenis Bantuan</th>
                                    <th style="width: 200px;">Skor Fuzzy</th> 
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                        <?php 
                                            $fuzzyScore = isset($row['fuzzy_resultscore']) ? floatval($row['fuzzy_resultscore']) : 0;
                                            $percentage = $fuzzyScore * 100;
                                            
                                            if ($fuzzyScore >= 0.8) { $colorClass = "success"; $textLabel = "High"; } 
                                            elseif ($fuzzyScore >= 0.5) { $colorClass = "warning"; $textLabel = "Med"; } 
                                            else { $colorClass = "danger"; $textLabel = "Low"; }

                                            $status = isset($row['application_status']) ? $row['application_status'] : '-';
                                            $badgeColor = ($status == 'Lulus') ? 'success' : (($status == 'Ditolak') ? 'danger' : 'secondary');
                                        ?>
                                        <tr>
                                            <td class="ps-4">#<?php echo $row['application_ID']; ?></td>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($row['applicant_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['applicant_ICNum']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['applicant_state']); ?></td>
                                            <td><?php echo htmlspecialchars($row['financialaid_name']); ?></td>
                                            <td>
                                                <div class="d-flex justify-content-between">
                                                    <span class="small fw-bold text-<?php echo $colorClass; ?>"><?php echo number_format($fuzzyScore, 2); ?></span>
                                                    <span class="badge bg-<?php echo $colorClass; ?>"><?php echo $textLabel; ?></span>
                                                </div>
                                                <div class="progress" style="height: 5px; margin-top: 5px;">
                                                    <div class="progress-bar bg-<?php echo $colorClass; ?>" role="progressbar" style="width: <?php echo $percentage; ?>%"></div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-<?php echo $badgeColor; ?>"><?php echo $status; ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-muted">Tiada data dijumpai.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-end p-3 border-top no-print">
                        <nav aria-label="Page navigation">
                            <ul class="pagination mb-0">
                                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo getPageUrl($page-1, $search_query, $filter_score, $filter_type, $limit); ?>">Prev</a>
                                </li>
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?php echo getPageUrl($i, $search_query, $filter_score, $filter_type, $limit); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo getPageUrl($page+1, $search_query, $filter_score, $filter_type, $limit); ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
    
    <script>
        const ctxFuzzy = document.getElementById('fuzzyTriChart').getContext('2d');
        new Chart(ctxFuzzy, {
            type: 'line',
            data: {
                labels: [0, 20, 40, 50, 60, 80, 100], 
                datasets: [
                    { label: 'Rendah', data: [1, 0.5, 0, 0, 0, 0, 0], borderColor: 'rgba(220, 53, 69, 1)', backgroundColor: 'rgba(220, 53, 69, 0.1)', fill: true, tension: 0.1 },
                    { label: 'Sederhana', data: [0, 0, 0.8, 1, 0.8, 0, 0], borderColor: 'rgba(255, 193, 7, 1)', backgroundColor: 'rgba(255, 193, 7, 0.1)', fill: true, tension: 0.1 },
                    { label: 'Tinggi', data: [0, 0, 0, 0, 0, 0.5, 1], borderColor: 'rgba(25, 135, 84, 1)', backgroundColor: 'rgba(25, 135, 84, 0.1)', fill: true, tension: 0.1 }
                ]
            },
            options: { responsive: true, interaction: { intersect: false, mode: 'index' }, scales: { y: { beginAtZero: true, max: 1.1 } } }
        });

        const ctxState = document.getElementById('stateChart').getContext('2d');
        new Chart(ctxState, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($state_labels); ?>,
                datasets: [{ label: 'Bilangan Pemohon', data: <?php echo json_encode($state_data); ?>, backgroundColor: 'rgba(54, 162, 235, 0.6)', borderColor: 'rgba(54, 162, 235, 1)', borderWidth: 1 }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, stepSize: 1 } } }
        });
    </script>
</body>
</html>