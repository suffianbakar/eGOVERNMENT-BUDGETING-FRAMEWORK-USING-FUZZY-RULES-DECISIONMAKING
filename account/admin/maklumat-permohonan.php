<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check login status
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

// ensure file 'fuzzy-ahp.php' exists before including
if (file_exists('fuzzy-ahp.php')) {
    include 'fuzzy-ahp.php';
} elseif (file_exists('../agensi/fuzzy-ahp.php')) {
    include '../agensi/fuzzy-ahp.php';
} else {
    die("<div class='alert alert-danger'>Ralat Kritikal: File class 'fuzzy-ahp.php' tidak dijumpai. Sila pastikan file wujud.</div>");
}

// check ID in URL
if (!isset($_GET['app_id']) || empty($_GET['app_id'])) {
    echo "<script>alert('Ralat: Tiada ID Permohonan.'); window.location.href = 'index.php';</script>";
    exit();
}

$app_id = intval($_GET['app_id']);

// helper function to safely get array values
function safe_get($array, $keys, $default = '-') {
    if (!is_array($keys)) $keys = [$keys];
    foreach ($keys as $k) {
        if (isset($array[$k]) && $array[$k] !== null && $array[$k] !== '') {
            return $array[$k];
        }
    }
    return $default;
}

function format_money($m) { 
    return 'RM ' . number_format((float)$m, 2); 
}

// db query to fetch application + applicant + financial aid details
$query = "SELECT 
            app.*, 
            u.*, 
            fa.financialaid_ID, 
            fa.financialaid_name AS nama_bantuan,
            fa.financialaid_code
          FROM application app
          JOIN applicant u ON app.applicant_ID = u.applicant_ID
          JOIN financial_aid fa ON app.financialaid_ID = fa.financialaid_ID
          WHERE app.application_ID = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $app_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    echo "<script>alert('Data permohonan tidak dijumpai dalam sistem.'); window.history.back();</script>";
    exit();
}

// fuzzy calculation process
$fuzzyService = new FuzzyAHP($conn);

$gaji_pemohon = floatval(safe_get($data, 'applicant_grossIncome', 0));

$tanggungan   = intval(safe_get($data, ['applicant_dependents', 'household_dependents', 'total_dependents', 'tanggungan'], 0));
$kerja_pemohon= safe_get($data, 'applicant_job');
$aid_id       = intval($data['financialaid_ID']);

// calculation
$result_calc = $fuzzyService->calculate($aid_id, $gaji_pemohon, $tanggungan, $kerja_pemohon);

// take results
$fuzzy_score = $result_calc['score'];          // e.g: 75.5
$fuzzy_text  = $result_calc['recommendation']; // e.g.: "Layak"
$graph_data  = $result_calc['graph_data'];     // graph data for visualization

// auto-decision if still "Belum Diproses"
if ($fuzzy_text == "Belum Diproses" || empty($fuzzy_text) || $fuzzy_text == false) {
    if ($fuzzy_score >= 50) {
        $fuzzy_text = "Layak";
    } else {
        $fuzzy_text = "Tidak Layak";
    }
}

// aut-save for fuzzy results if changed
$db_current_score = floatval($data['fuzzy_resultscore']);
$db_current_text = $data['fuzzy_result'];


if ($db_current_score == 0 || $db_current_text == "Belum Diproses" || abs($db_current_score - $fuzzy_score) > 0.01) {
    $update_sql = "UPDATE application SET 
                   fuzzy_resultscore = ?, 
                   fuzzy_result = ? 
                   WHERE application_ID = ?";
                   
    $stmt_upd = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt_upd, "dsi", $fuzzy_score, $fuzzy_text, $app_id);
    
    if(mysqli_stmt_execute($stmt_upd)){
        $data['fuzzy_resultscore'] = $fuzzy_score;
        $data['fuzzy_result'] = $fuzzy_text;
        
        $data_updated = true;
    }
}

// setup display variables
// applicant details
$nama_pemohon = safe_get($data, 'applicant_name');
$ic_pemohon   = safe_get($data, 'applicant_ICNum');
$alamat_penuh = safe_get($data, 'applicant_address1') . ', ' . safe_get($data, 'applicant_city');

// graph data
$low_max  = $graph_data['low_max'];
$mid_min  = $graph_data['mid_min'];
$mid_peak = $graph_data['mid_peak'];
$mid_max  = $graph_data['mid_max'];
$high_min = $graph_data['high_min'];

// reference number and status
$ref_no = safe_get($data, 'application_ID'); // use application_ID as reference number
$status = safe_get($data, 'application_status', 'Baru');
$nama_bantuan = safe_get($data, ['nama_bantuan', 'financialaid_name'], 'Bantuan');
$komen  = safe_get($data, ['application_remark', 'admin_comment', 'remarks'], ''); 

// score display class & recommendation badge
$score_class = ($fuzzy_score >= 80) ? 'score-high' : (($fuzzy_score >= 50) ? 'score-mid' : 'score-low');
$rec_badge   = (stripos($fuzzy_text, 'Layak') !== false) ? 'bg-success' : 'bg-danger';

$chart_max = max($gaji_pemohon, $high_min) * 1.2;
if ($chart_max == 0) $chart_max = 5000;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semakan Permohonan #<?php echo $app_id; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .score-circle {
            width: 130px; height: 130px;
            border-radius: 50%;
            border: 10px solid #f0f0f0;
            display: flex; align-items: center; justify-content: center;
            flex-direction: column;
            margin: 0 auto;
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .score-high { border-color: #198754; color: #198754; } 
        .score-mid  { border-color: #ffc107; color: #ffc107; } 
        .score-low  { border-color: #dc3545; color: #dc3545; } 
        .status-badge { font-size: 1.5rem; font-weight: bold; }
    </style>
</head>
<body>

    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content">
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold m-0">Semakan Permohonan</h3>
                    <p class="text-muted">ID Permohonan: <span class="font-monospace">#<?php echo htmlspecialchars($ref_no); ?></span></p>
                </div>
                <div>
                    <?php if(!empty($aid_id)): ?>
                        <a href="maklumat-pengurusan-bantuan.php?aid_id=<?php echo $aid_id; ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali ke Senarai
                        </a>
                    <?php else: ?>
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-7">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="fw-bold m-0 text-primary"><i class="bi bi-person-lines-fill me-2"></i>Profil Pemohon</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <small class="text-muted">Nama Penuh</small>
                                    <p class="fw-bold fs-5"><?php echo htmlspecialchars($nama_pemohon); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">No. KP</small>
                                    <p class="fw-bold fs-5"><?php echo htmlspecialchars($ic_pemohon); ?></p>
                                </div>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">Alamat</small>
                                <p class="fw-bold"><?php echo htmlspecialchars($alamat_penuh); ?></p>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Pekerjaan</small>
                                    <p class="fw-bold"><?php echo htmlspecialchars($kerja_pemohon); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Pendapatan Isi Rumah</small>
                                    <p class="fw-bold text-success fs-5"><?php echo format_money($gaji_pemohon); ?></p>
                                </div>
                                <div class="col-md-6 mt-3">
                                    <small class="text-muted">Bilangan Tanggungan</small>
                                    <p class="fw-bold"><?php echo $tanggungan; ?> Orang</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm mb-4 border-start border-5 border-primary">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center border-end">
                                    <small class="text-muted">STATUS PERMOHONAN</small>
                                    <div class="status-badge text-primary mt-2">
                                        <?php echo ucfirst(htmlspecialchars($status)); ?>
                                    </div>
                                    <small class="text-muted d-block mt-1"><?php echo htmlspecialchars($nama_bantuan); ?></small>
                                </div>
                                <div class="col-md-8">
                                    <div class="ps-3">
                                        <label class="fw-bold mb-2">Catatan Admin:</label>
                                        <div class="p-3 bg-light rounded">
                                            <?php echo empty($komen) ? '<span class="text-muted fst-italic">Tiada catatan admin.</span>' : nl2br(htmlspecialchars($komen)); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-dark text-white py-3">
                            <h6 class="fw-bold m-0"><i class="bi bi-graph-up me-2"></i>Analisis Kelayakan (Fuzzy)</h6>
                        </div>
                        <div class="card-body text-center bg-light">
                            <div class="score-circle <?php echo $score_class; ?> mb-3">
                                <span class="display-6 fw-bold"><?php echo number_format($fuzzy_score, 1); ?>%</span>
                                <small>SKOR</small>
                            </div>
                            
                            <h5 class="fw-bold">Keputusan Sistem: <span class="badge <?php echo $rec_badge; ?> rounded-pill"><?php echo htmlspecialchars($fuzzy_text); ?></span></h5>
                            
                            <?php if (isset($data_updated)): ?>
                                <div class="alert alert-success small py-1 mt-2 mb-0">
                                    <i class="bi bi-check-circle-fill me-1"></i> Data berjaya diproses secara automatik.
                                </div>
                            <?php endif; ?>

                            <hr>
                            
                            <p class="text-muted small text-start mb-2">Visualisasi Kategori Pendapatan:</p>
                                [Image of triangular fuzzy number graph]
                            <div class="bg-white p-2 border rounded" style="height: 250px;">
                                <canvas id="fuzzyChart"></canvas>
                            </div>
                            <div class="mt-2 text-start">
                                <small class="text-muted fst-italic" style="font-size: 0.75rem;">
                                    *Graf dijana secara automatik menggunakan konfigurasi Fuzzy AHP dari pangkalan data.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('fuzzyChart').getContext('2d');
        
        const income = <?php echo $gaji_pemohon; ?>;
        
        const low_max  = <?php echo $low_max; ?>;
        const mid_min  = <?php echo $mid_min; ?>;
        const mid_peak = <?php echo $mid_peak; ?>;
        const mid_max  = <?php echo $mid_max; ?>;
        const high_min = <?php echo $high_min; ?>;
        const max_val  = <?php echo $chart_max; ?>;

        new Chart(ctx, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Pendapatan Pemohon',
                        data: [{x: income, y: 0}, {x: income, y: 1.1}],
                        borderColor: 'black', borderWidth: 2, borderDash: [5, 5],
                        showLine: true, pointRadius: 0
                    },
                    {
                        label: 'Rendah (Low)',
                        data: [{x: 0, y: 1}, {x: low_max, y: 0}],
                        borderColor: '#198754', backgroundColor: 'rgba(25, 135, 84, 0.2)',
                        showLine: true, fill: true, pointRadius: 0, tension: 0
                    },
                    {
                        label: 'Sederhana (Medium)',
                        data: [{x: mid_min, y: 0}, {x: mid_peak, y: 1}, {x: mid_max, y: 0}],
                        borderColor: '#ffc107', backgroundColor: 'rgba(255, 193, 7, 0.2)',
                        showLine: true, fill: true, pointRadius: 0, tension: 0
                    },
                    {
                        label: 'Tinggi (High)',
                        data: [{x: high_min, y: 0}, {x: max_val, y: 1}],
                        borderColor: '#dc3545', backgroundColor: 'rgba(220, 53, 69, 0.2)',
                        showLine: true, fill: true, pointRadius: 0, tension: 0
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    x: { type: 'linear', min: 0, max: max_val, title: { display: true, text: 'Pendapatan (RM)' } },
                    y: { display: false, min: 0, max: 1.2 }
                },
                plugins: { legend: { display: true }, tooltip: { enabled: false } }
            }
        });
    });
    </script>
</body>
</html>