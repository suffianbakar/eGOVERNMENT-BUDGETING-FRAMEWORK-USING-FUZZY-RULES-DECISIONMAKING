<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check admin login
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php'; 

// statistic fuzzy threshold
const FUZZY_THRESHOLD = 0.70; 

function format_rm($amount, $is_short = false) {
    if ($is_short) {
        if ($amount >= 1000000) return 'RM ' . number_format($amount / 1000000, 1) . 'M';
        if ($amount >= 1000) return 'RM ' . number_format($amount / 1000, 0) . 'K';
    }
    return 'RM ' . number_format((float)$amount, 0, '.', ',');
}

// count national statistics
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM application");
$national_total = mysqli_fetch_assoc($res_total)['total'];

$res_approved = mysqli_query($conn, "SELECT COUNT(*) as total FROM application WHERE application_status = 'Lulus' OR application_status = 'Selesai'");
$national_approved = mysqli_fetch_assoc($res_approved)['total'];

$res_fund = mysqli_query($conn, "SELECT SUM(application_amount) as total FROM application WHERE application_status = 'Lulus' OR application_status = 'Selesai'");
$national_disbursed = mysqli_fetch_assoc($res_fund)['total'] ?? 0;

$national_rate = ($national_total > 0) ? round(($national_approved / $national_total) * 100) : 0;

// filter processing
$where_clauses = [];
$aid_filter_clause = ""; // for state distribution graph

// state filter
if (!empty($_GET['filter_state']) && $_GET['filter_state'] != 'Semua') {
    $state = mysqli_real_escape_string($conn, $_GET['filter_state']);
    $where_clauses[] = "app.applicant_state = '$state'";
}

// financial aid filter
if (!empty($_GET['filter_aid']) && $_GET['filter_aid'] != 'Semua') {
    $aid = mysqli_real_escape_string($conn, $_GET['filter_aid']);
    $where_clauses[] = "f.financialaid_name = '$aid'";
    $aid_filter_clause = "WHERE f.financialaid_name = '$aid'"; // for state distribution graph
}

// status filter
if (!empty($_GET['filter_status']) && $_GET['filter_status'] != 'Semua') {
    $status = mysqli_real_escape_string($conn, $_GET['filter_status']);
    $where_clauses[] = "a.application_status = '$status'";
}

// combine all filter clauses
$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// GRAPH DATA PREPARATION
// state distribution data
$state_data = [];
$sql_state = "SELECT app.applicant_state, COUNT(a.application_ID) as total 
              FROM application a 
              JOIN applicant app ON a.applicant_ID = app.applicant_ID 
              JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
              $aid_filter_clause 
              GROUP BY app.applicant_state 
              ORDER BY total DESC";
$res_state = mysqli_query($conn, $sql_state);
$highest_state_name = "Tiada Data";
$highest_state_count = 0;

while($row = mysqli_fetch_assoc($res_state)) {
    $state_data[$row['applicant_state']] = $row['total'];
    if ($row['total'] > $highest_state_count) {
        $highest_state_count = $row['total'];
        $highest_state_name = $row['applicant_state'];
    }
}
$chart_labels = array_keys($state_data);
$chart_data = array_values($state_data);

// average income per state for fuzzy graph
$state_income_data = [];
$sql_avg_income = "SELECT app.applicant_state, AVG(app.applicant_grossIncome) as avg_income
                   FROM application a
                   JOIN applicant app ON a.applicant_ID = app.applicant_ID
                   JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
                   $aid_filter_clause
                   GROUP BY app.applicant_state";
$res_avg = mysqli_query($conn, $sql_avg_income);
while($row = mysqli_fetch_assoc($res_avg)) {
    $state_income_data[] = [
        'x' => floatval($row['avg_income']),
        'y' => 0.5, 
        'state' => $row['applicant_state']
    ];
}
// public fuzzy config sample (for graph boundaries)
$sql_fuzzy_sample = "SELECT income_low_max, income_mid_max, income_high_min FROM fuzzy_config LIMIT 1";
$res_fs = mysqli_query($conn, $sql_fuzzy_sample);
$fz = mysqli_fetch_assoc($res_fs);
// default values if not set
$fz_low_max  = floatval($fz['income_low_max'] ?? 5250);
$fz_mid_max  = floatval($fz['income_mid_max'] ?? 12000);
$fz_high_min = floatval($fz['income_high_min'] ?? 12001);
$fz_mid_min  = $fz_low_max;
$fz_mid_peak = ($fz_low_max + $fz_high_min) / 2;

// application list with filters
$sql_apps = "SELECT DISTINCT
                a.application_ID, a.application_reference, a.application_status, a.application_amount, 
                a.fuzzy_resultscore, a.fuzzy_result, a.application_date,
                app.applicant_name, app.applicant_state, app.applicant_grossIncome,
                f.financialaid_name,
                fc.income_low_max, fc.income_mid_max, fc.income_high_min
             FROM application a
             JOIN applicant app ON a.applicant_ID = app.applicant_ID
             JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
             LEFT JOIN fuzzy_config fc ON f.financialaid_ID = fc.financialaid_ID
             $where_sql
             ORDER BY a.application_date DESC 
             LIMIT 100"; 

$result_apps = mysqli_query($conn, $sql_apps);

// get list of states and aids for filter dropdowns
$states_list = mysqli_query($conn, "SELECT DISTINCT applicant_state FROM applicant ORDER BY applicant_state ASC");
$aids_list = mysqli_query($conn, "SELECT DISTINCT financialaid_name FROM financial_aid ORDER BY financialaid_name ASC");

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
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Laporan Permohonan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h2 class="fw-bold">Laporan Permohonan</h2>
                    <p class="text-muted">Analisa data permohonan sebenar mengikut bantuan.</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" onclick="generateReport()"><i class="bi bi-printer-fill"></i> Cetak Laporan</button>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 h-100 bg-dark text-white">
                        <div class="card-body">
                            <h6 class="text-white-50 text-uppercase small fw-bold">Total Permohonan</h6>
                            <h2 class="fw-bold mt-2"><?php echo number_format($national_total); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small fw-bold">Jumlah Diluluskan</h6>
                            <h2 class="fw-bold mt-2 text-success"><?php echo number_format($national_approved); ?></h2>
                            <small class="text-success"><?php echo $national_rate; ?>% Kadar Kelulusan</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small fw-bold">Dana Disalurkan</h6>
                            <h2 class="fw-bold mt-2 text-primary"><?php echo format_rm($national_disbursed, true); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small fw-bold">Negeri Tertinggi</h6>
                            <h2 class="fw-bold mt-2 text-info"><?php echo $highest_state_name; ?></h2>
                            <small class="text-muted"><?php echo number_format($highest_state_count); ?> permohonan</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body bg-light rounded">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Negeri</label>
                            <select name="filter_state" class="form-select form-select-sm">
                                <option value="Semua">Semua Negeri</option>
                                <?php mysqli_data_seek($states_list, 0); while($s = mysqli_fetch_assoc($states_list)): ?>
                                    <option value="<?php echo htmlspecialchars($s['applicant_state']); ?>" 
                                        <?php echo (isset($_GET['filter_state']) && $_GET['filter_state'] == $s['applicant_state']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['applicant_state']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Skim Bantuan</label>
                            <select name="filter_aid" class="form-select form-select-sm">
                                <option value="Semua">Semua Bantuan</option>
                                <?php mysqli_data_seek($aids_list, 0); while($a = mysqli_fetch_assoc($aids_list)): ?>
                                    <option value="<?php echo htmlspecialchars($a['financialaid_name']); ?>"
                                        <?php echo (isset($_GET['filter_aid']) && $_GET['filter_aid'] == $a['financialaid_name']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($a['financialaid_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="filter_status" class="form-select form-select-sm">
                                <option value="Semua">Semua Status</option>
                                <option value="Baru" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Baru') ? 'selected' : ''; ?>>Baru</option>
                                <option value="Lulus" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Lulus') ? 'selected' : ''; ?>>Lulus</option>
                                <option value="Ditolak" <?php echo (isset($_GET['filter_status']) && $_GET['filter_status'] == 'Ditolak') ? 'selected' : ''; ?>>Ditolak</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> Tapis</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-bar-chart-fill me-2"></i>Jumlah Permohonan Mengikut Negeri</h6>
                            <p class="small text-muted mb-0">Berdasarkan filter bantuan yang dipilih.</p>
                        </div>
                        <div class="card-body">
                            <?php if(empty($chart_labels)): ?>
                                <p class="text-center text-muted py-5">Tiada data untuk dipaparkan.</p>
                            <?php else: ?>
                                <canvas id="stateDistributionChart" height="200"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-graph-up me-2"></i>Profil Pendapatan Negeri (Fuzzy Logic)</h6>
                            <p class="small text-muted mb-0">Purata pendapatan pemohon dipetakan ke atas set kabur (Low/Mid/High).</p>
                        </div>
                        <div class="card-body">
                            <?php if(empty($state_income_data)): ?>
                                <p class="text-center text-muted py-5">Tiada data pendapatan untuk dipaparkan.</p>
                            <?php else: ?>
                                <canvas id="stateFuzzyChart" height="200"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-database-fill me-2"></i>Rekod Induk Permohonan (Master Data)</h6>
                    <span class="badge bg-light text-dark border">Paparan Terhad: 100 Terkini</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">ID Permohonan</th>
                                    <th>Nama Pemohon</th>
                                    <th>Negeri</th>
                                    <th>Jenis Bantuan</th>
                                    <th>Pendapatan (RM)</th>
                                    <th>Skor Fuzzy (AHP)</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Analisis</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_apps) > 0): ?>
                                    <?php while($app = mysqli_fetch_assoc($result_apps)): ?>
                                        <?php 
                                            // fuzzy score format
                                            $score_raw = floatval($app['fuzzy_resultscore']);
                                            $score_percent = ($score_raw <= 1 && $score_raw > 0) ? $score_raw * 100 : $score_raw; 
                                            
                                            $score_class = ($score_percent >= 70) ? 'text-success fw-bold' : (($score_percent >= 50) ? 'text-warning fw-bold' : 'text-danger fw-bold');
                                            
                                            $st_label = strtolower($app['application_status']);
                                            $status_badge = ($st_label == 'lulus' || $st_label == 'selesai') ? 'bg-success' : (($st_label == 'ditolak' || $st_label == 'gagal') ? 'bg-danger' : 'bg-warning text-dark');

                                            // graph data preparation
                                            $low_max = floatval($app['income_low_max'] ?? 5250);
                                            $mid_max = floatval($app['income_mid_max'] ?? 12000);
                                            $high_min = floatval($app['income_high_min'] ?? 12001);
                                            $mid_min = $low_max;
                                            $mid_peak = ($low_max + $high_min) / 2;

                                            $graphData = json_encode([
                                                'income' => floatval($app['applicant_grossIncome']),
                                                'low_max' => $low_max,
                                                'mid_peak' => $mid_peak,
                                                'mid_max' => $mid_max,
                                                'high_min' => $high_min,
                                                'mid_min' => $mid_min
                                            ]);
                                        ?>
                                        <tr>
                                            <td class="ps-4"><span class="badge bg-light text-dark border">#<?php echo $app['application_ID']; ?></span></td>
                                            <td><?php echo htmlspecialchars($app['applicant_name']); ?></td>
                                            <td><?php echo htmlspecialchars($app['applicant_state']); ?></td>
                                            <td><?php echo htmlspecialchars($app['financialaid_name']); ?></td>
                                            <td><?php echo format_rm($app['applicant_grossIncome']); ?></td>
                                            <td>
                                                <span class="<?php echo $score_class; ?>"><?php echo number_format($score_percent, 1); ?>%</span>
                                            </td>
                                            <td><span class="badge <?php echo $status_badge; ?> rounded-pill"><?php echo ucfirst($app['application_status']); ?></span></td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                    onclick='showFuzzyGraph(<?php echo $graphData; ?>, "<?php echo htmlspecialchars($app['applicant_name'], ENT_QUOTES); ?>")'>
                                                    <i class="bi bi-graph-up"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            Tiada rekod permohonan yang sepadan dengan tapisan.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>

    <div class="modal fade" id="graphModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Analisis Fuzzy: <span id="modalApplicantName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    [Image of Triangular Fuzzy Graph]
                    <div class="card border mb-3">
                        <div class="card-body">
                            <h6 class="fw-bold small text-center mb-3">Graf Keahlian Pendapatan (Income Membership)</h6>
                            <div style="height: 350px;">
                                <canvas id="fuzzyModalChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>

    <script>
    // bar chart for state distribution
    const ctx = document.getElementById('stateDistributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Jumlah Permohonan',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false, 
            scales: { y: { beginAtZero: true } } 
        }
    });

    // chart for state fuzzy income profile
    const ctxStateFuzzy = document.getElementById('stateFuzzyChart').getContext('2d');
    
    // fuzzy boundaries from PHP
    const fz_low_max = <?php echo $fz_low_max; ?>;
    const fz_mid_min = <?php echo $fz_mid_min; ?>;
    const fz_mid_peak = <?php echo $fz_mid_peak; ?>;
    const fz_mid_max = <?php echo $fz_mid_max; ?>;
    const fz_high_min = <?php echo $fz_high_min; ?>;
    const fz_graph_max = Math.max(<?php echo $fz_mid_max; ?>, 15000); // Scale

    // state points preparation
    const statePoints = <?php echo json_encode($state_income_data); ?>.map(item => ({
        x: item.x, 
        y: Math.random() * 0.4 + 0.1, 
        state: item.state
    }));

    new Chart(ctxStateFuzzy, {
        type: 'scatter',
        data: {
            datasets: [
                {
                    label: 'Negeri (Purata Pendapatan)',
                    data: statePoints,
                    backgroundColor: 'black',
                    pointRadius: 6,
                    pointHoverRadius: 8
                },
                // Background Fuzzy Shapes
                {
                    label: 'Low',
                    data: [{x:0, y:1}, {x:fz_low_max, y:0}],
                    borderColor: 'green', backgroundColor: 'rgba(0,255,0,0.1)', showLine: true, fill: true, pointRadius:0
                },
                {
                    label: 'Medium',
                    data: [{x:fz_mid_min, y:0}, {x:fz_mid_peak, y:1}, {x:fz_mid_max, y:0}],
                    borderColor: 'orange', backgroundColor: 'rgba(255,165,0,0.1)', showLine: true, fill: true, pointRadius:0
                },
                {
                    label: 'High',
                    data: [{x:fz_high_min, y:0}, {x:fz_graph_max, y:1}],
                    borderColor: 'red', backgroundColor: 'rgba(255,0,0,0.1)', showLine: true, fill: true, pointRadius:0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { type: 'linear', position: 'bottom', title: {display:true, text:'Purata Pendapatan (RM)'}, min:0 },
                y: { display: false, min:0, max:1.2 }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let point = context.raw;
                            if(point.state) return point.state + ': RM ' + point.x.toLocaleString();
                            return context.dataset.label;
                        }
                    }
                }
            }
        }
    });

    // individual fuzzy graph modal
    let fuzzyChartInstance = null;

    function showFuzzyGraph(data, name) {
        document.getElementById('modalApplicantName').innerText = name;
        var myModal = new bootstrap.Modal(document.getElementById('graphModal'));
        myModal.show();

        const ctx2 = document.getElementById('fuzzyModalChart').getContext('2d');
        if (fuzzyChartInstance) fuzzyChartInstance.destroy();

        const max_val = Math.max(data.income, data.high_min) * 1.2;

        fuzzyChartInstance = new Chart(ctx2, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Pendapatan Pemohon',
                        data: [{x: data.income, y: 0}, {x: data.income, y: 1}],
                        borderColor: 'black', borderWidth: 2, borderDash: [5, 5], showLine: true, pointRadius: 4, pointBackgroundColor: 'black'
                    },
                    {
                        label: 'Low',
                        data: [{x: 0, y: 1}, {x: data.low_max, y: 0}],
                        borderColor: 'green', backgroundColor: 'rgba(0, 255, 0, 0.1)', showLine: true, fill: true, pointRadius: 0
                    },
                    {
                        label: 'Medium',
                        data: [{x: data.mid_min, y: 0}, {x: data.mid_peak, y: 1}, {x: data.mid_max, y: 0}],
                        borderColor: 'orange', backgroundColor: 'rgba(255, 165, 0, 0.1)', showLine: true, fill: true, pointRadius: 0
                    },
                    {
                        label: 'High',
                        data: [{x: data.high_min, y: 0}, {x: max_val, y: 1}],
                        borderColor: 'red', backgroundColor: 'rgba(255, 0, 0, 0.1)', showLine: true, fill: true, pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    x: { type: 'linear', min: 0, max: max_val, title: { display: true, text: 'Pendapatan (RM)' } },
                    y: { display: true, min: 0, max: 1.1 }
                }
            }
        });

        
    }

    function generateReport() {
    // collect statistics data 
    const total = <?php echo $national_total; ?>;
    const approved = <?php echo $national_approved; ?>;
    const disbursed = <?php echo $national_disbursed; ?>;
    const rate = <?php echo $national_rate; ?>;
    const high_state = "<?php echo addslashes($highest_state_name); ?>";
    const high_count = <?php echo $highest_state_count; ?>;
    const year = new Date().getFullYear();

    // format data from URLSearchParams
    const params = new URLSearchParams();
    params.append('total', total);
    params.append('approved', approved);
    params.append('disbursed', disbursed);
    params.append('rate', rate);
    params.append('highest_state', high_state);
    params.append('highest_count', high_count);
    params.append('tahun', year);
    
    // add data for state distribution
    params.append('state_data', JSON.stringify(<?php echo json_encode($state_data); ?>));

    // redirect to print
    window.open('laporan-cetak-keseluruhan.php?' + params.toString(), '_blank');
}
    </script>
</body>
</html>