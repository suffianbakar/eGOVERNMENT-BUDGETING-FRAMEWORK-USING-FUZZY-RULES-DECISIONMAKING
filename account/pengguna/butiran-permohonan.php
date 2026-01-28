<?php
session_start();

// check if user is logged in as pengguna
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

include '../../includes/db_connect.php'; 

// make sure to use the logged in user's ID
$user_id = $_SESSION['user_ID'];

// take application ID from URL parameter
$app_id = $_GET['id'] ?? '';


if(empty($app_id)) {
    $stmt_find = $conn->prepare("SELECT application_ID FROM application WHERE applicant_ID = ? ORDER BY application_date DESC LIMIT 1");
    $stmt_find->bind_param("i", $user_id);
    $stmt_find->execute();
    $res_find = $stmt_find->get_result();
    if($row_find = $res_find->fetch_assoc()){
        $app_id = $row_find['application_ID'];
    } else {
        echo "<script>alert('Tiada permohonan dijumpai.'); window.location.href='index.php';</script>";
        exit;
    }
}

// query main data
$query_main = "SELECT 
                 a.*, 
                 f.financialAid_name, 
                 p.*
               FROM application a
               LEFT JOIN financial_aid f ON a.financialAid_ID = f.financialAid_ID
               LEFT JOIN applicant p ON a.applicant_ID = p.applicant_ID
               WHERE a.application_ID = ? AND a.applicant_ID = ?";

$stmt = $conn->prepare($query_main);
$stmt->bind_param("ii", $app_id, $user_id);
$stmt->execute();
$result_main = $stmt->get_result();
$data = $result_main->fetch_assoc();
$stmt->close();

if (!$data) {
    echo "<script>alert('Rekod tidak dijumpai atau anda tiada akses.'); window.location.href='index.php';</script>";
    exit;
}

// spouse data, dependents, heir, documents
$query_spouse = "SELECT * FROM spouse WHERE applicant_ID = ?";
$stmt_spouse = $conn->prepare($query_spouse);
$stmt_spouse->bind_param("i", $user_id);
$stmt_spouse->execute();
$result_spouse = $stmt_spouse->get_result();
$spouse = $result_spouse->fetch_assoc(); 
$stmt_spouse->close();

$query_dependent = "SELECT * FROM dependent WHERE applicant_ID = ?";
$stmt_dep = $conn->prepare($query_dependent);
$stmt_dep->bind_param("i", $user_id);
$stmt_dep->execute();
$result_dep = $stmt_dep->get_result();

$dependents = [];
while($row = $result_dep->fetch_assoc()) {
    $dependents[] = $row;
}
$stmt_dep->close();

$query_heir = "SELECT * FROM heir WHERE applicant_ID = ?";
$stmt_heir = $conn->prepare($query_heir);
$stmt_heir->bind_param("i", $user_id);
$stmt_heir->execute();
$result_heir = $stmt_heir->get_result();
$heir = $result_heir->fetch_assoc();
$stmt_heir->close();

// documents
$query_doc = "SELECT * FROM supporting_document WHERE application_ID = ? ORDER BY supportingDocument_ID DESC";

$stmt_doc = $conn->prepare($query_doc);
$stmt_doc->bind_param("i", $app_id); 
$stmt_doc->execute();
$result_doc = $stmt_doc->get_result();

$documents = [];
while($row = $result_doc->fetch_assoc()) {
    $documents[] = $row;
}
$stmt_doc->close();


// fuzzy config
$fz_config = [
    'low_max' => 5250,
    'mid_min' => 5250,
    'high_min' => 12000,
    'mid_peak' => (5250 + 12000) / 2,
    'income' => (float)($data['applicant_grossIncome'] ?? 0)
];
$fuzzy_score_raw = (float)($data['fuzzy_resultscore'] ?? 0);
$fuzzy_score_percent = number_format($fuzzy_score_raw,2);
$fuzzy_result = htmlspecialchars($data['fuzzy_result'] ?? 'Tidak Dinilai');

// display status logic
$rawStatus = $data['application_status'];
$displayStatus = "Dalam Proses"; 
$badgeClass = 'bg-warning text-dark';
$isLulus = false;
$showFuzzyResult = false; // do not show fuzzy result by default

if ($rawStatus == 2 || stripos($rawStatus, 'Lulus') !== false) {
    $displayStatus = "Lulus";
    $badgeClass = 'bg-success';
    $isLulus = true;
    $showFuzzyResult = true; // show fuzzy if eligible
} elseif ($rawStatus == 3 || stripos($rawStatus, 'Gagal') !== false || stripos($rawStatus, 'Ditolak') !== false) {
    $displayStatus = "Gagal";
    $badgeClass = 'bg-danger';
    $showFuzzyResult = true; // show fuzzy if not eligible
}

$displayID = $data['application_reference'];
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Butiran Permohonan</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/penggunaStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/pengguna/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/pengguna/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="permohonan.php" class="text-decoration-none">Permohonan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Butiran Permohonan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Butiran Permohonan</h2>
                    <p class="text-muted">ID Permohonan: <span class="fw-bold text-primary">#<?php echo $displayID; ?></span></p>
                </div>

                <div class="d-flex gap-2">
                    <a href="permohonan.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i> Kembali
                    </a>
                    
                    <?php if ($displayStatus == 'Dalam Proses' || $rawStatus == 1): ?>
                    <a href="kemaskini-borang-permohonan.php?id=<?php echo $app_id; ?>" class="btn btn-primary">
                        <i class="bi bi-pencil-square me-2"></i> Kemaskini
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">

                <div class="col-lg-8">

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-primary bg-opacity-75 text-white">
                            <h5 class="mb-0"><i class="bi bi-person-fill me-2"></i> 1. Maklumat Pemohon</h5>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Nama Penuh</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_name']); ?></dd>
                                
                                <dt class="col-sm-4">No. MyKad</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_ICNum']); ?></dd>

                                <dt class="col-sm-4">Status Perkahwinan</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_maritalStatus'] ?? '-'); ?></dd>
                                
                                <dt class="col-sm-4">Pekerjaan</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_job'] ?? '-'); ?></dd>
                                
                                <dt class="col-sm-4">Pendapatan Kasar</dt>
                                <dd class="col-sm-8">RM <?php echo number_format($data['applicant_grossIncome'] ?? 0, 2); ?></dd>

                                <dt class="col-sm-4">Bank</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_bankName'] ?? '-'); ?></dd>

                                <dt class="col-sm-4">No. Akaun</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($data['applicant_bankAccNum'] ?? '-'); ?></dd>

                                <dt class="col-sm-4">Alamat</dt>
                                <dd class="col-sm-8">
                                    <?php 
                                        echo htmlspecialchars($data['applicant_address1']) . '<br>';
                                        if(!empty($data['applicant_address2'])) echo htmlspecialchars($data['applicant_address2']) . '<br>';
                                        if(!empty($data['applicant_address3'])) echo htmlspecialchars($data['applicant_address3']) . '<br>';
                                        echo htmlspecialchars($data['applicant_postcode']) . ' ' . htmlspecialchars($data['applicant_city']) . ', ' . htmlspecialchars($data['applicant_state']);
                                    ?>
                                </dd>
                            </dl>
                        </div>
                    </div>
                    
                    <?php if ($spouse): ?>
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-light border-bottom">
                            <h5 class="mb-0"><i class="bi bi-heart-fill me-2 text-danger"></i> 2. Maklumat Pasangan</h5>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Nama Penuh</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($spouse['spouse_name']); ?></dd>
                                <dt class="col-sm-4">No. Pengenalan</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($spouse['spouse_ICNum']); ?> (<?php echo htmlspecialchars($spouse['spouse_ICType']); ?>)</dd>
                                <dt class="col-sm-4">Pekerjaan</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($spouse['spouse_job'] ?? '-'); ?></dd>
                                <dt class="col-sm-4">No. Telefon</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($spouse['spouse_mobilePhone'] ?? '-'); ?></dd>
                             </dl>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-light border-bottom">
                            <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i> 3. Maklumat Tanggungan</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (count($dependents) > 0): ?>
                            <table class="table table-striped-columns table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Nama</th>
                                        <th>No. Pengenalan</th>
                                        <th>Umur</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($dependents as $dep): ?>
                                    <tr>
                                        <td class="ps-3"><?php echo htmlspecialchars($dep['dependent_name']); ?></td>
                                        <td><?php echo htmlspecialchars($dep['dependent_ICNum']); ?></td>
                                        <td><?php echo htmlspecialchars($dep['dependent_age'] ?? '-'); ?> Tahun</td>
                                        <td><?php echo htmlspecialchars($dep['dependent_status'] ?? '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                                <div class="p-3 text-muted text-center">Tiada tanggungan direkodkan.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($heir): ?>
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-light border-bottom">
                            <h5 class="mb-0"><i class="bi bi-shield-fill me-2 text-primary"></i> 4. Maklumat Waris</h5>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Nama Waris</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($heir['heir_name']); ?></dd>
                                <dt class="col-sm-4">Hubungan</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($heir['heir_relationship']); ?></dd>
                                <dt class="col-sm-4">No. Telefon</dt>
                                <dd class="col-sm-8"><?php echo htmlspecialchars($heir['heir_phoneNum'] ?? '-'); ?></dd>
                             </dl>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

                <div class="col-lg-4">
                    
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header <?php echo $badgeClass; ?> text-white">
                             <h5 class="mb-0"><i class="bi bi-info-circle-fill me-2"></i> Status Permohonan</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Status</span>
                                <span class="badge bg-white text-dark border fs-6"><?php echo $displayStatus; ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Jenis Bantuan</span>
                                <span class="fw-bold text-end"><?php echo htmlspecialchars($data['financialAid_name']); ?></span>
                            </div>
                            
                            <?php if($isLulus && !empty($data['application_amount']) && $data['application_amount'] > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Amaun Diluluskan</span>
                                <span class="fw-bold fs-5 text-success">RM <?php echo number_format($data['application_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>

                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Tarikh Kemaskini</span>
                                <span class="fw-bold"><?php echo date("d M Y", strtotime($data['application_date'])); ?></span>
                            </div>

                            <?php if ($isLulus): ?>
                            <div class="d-grid mt-4">
                                <a href="cetak-permohonan.php?id=<?php echo $app_id; ?>" target="_blank" class="btn btn-success">
                                    <i class="bi bi-printer me-2"></i> Cetak Surat Lulus
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($displayStatus == 'Gagal'): ?>
                            <div class="alert alert-danger mt-3 mb-0">
                                <strong>Sebab Penolakan:</strong><br>
                                <?php echo !empty($data['application_comment']) ? htmlspecialchars($data['application_comment']) : 'Tidak memenuhi kriteria kelayakan.'; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($showFuzzyResult): ?>
                    <div class="card shadow-sm border-0 mb-4">
                         <div class="card-header bg-info bg-opacity-75 text-white">
                             <h5 class="mb-0"><i class="bi bi-speedometer me-2"></i> Analisis Kelayakan Fuzzy</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Skor Kelayakan</span>
                                <span class="fw-bold fs-5 <?php echo ($fuzzy_score_raw >= 0.70) ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $fuzzy_score_percent; ?>%
                                </span>
                            </div>
                             <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Hasil Fuzzy</span>
                                <span class="fw-bold text-end"><?php echo $fuzzy_result; ?></span>
                            </div>
                            
                            <div class="d-grid mt-3">
                                <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#fuzzyGraphModal">
                                    <i class="bi bi-graph-up me-2"></i> Lihat Graf Keahlian Pendapatan
                                </button>
                            </div>
                            <p class="small text-muted mt-2 mb-0 text-center">Penilaian oleh Sistem Inferens Fuzzy (FIS).</p>
                        </div>
                    </div>
                    <?php endif; ?>


                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-light border-bottom">
                            <h5 class="mb-0 mt-0"><i class="bi bi-file-earmark-zip me-2"></i>Dokumen Berkaitan</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (count($documents) > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach($documents as $doc): ?>
                                        
                                        <?php 
                                            // 1. SETUP DATA 
                                            $f_name = $doc['supportingDocument_fileName'] ?? 'Nama Fail Tidak Dijumpai';
                                            $f_type = $doc['supportingDocument_type'] ?? 'Dokumen';
                                            $f_path = $doc['supportingDocument_filePath'] ?? '#';

                                            // 2. LOGIK PATH 
                                            $f_path_safe = '#';
                                            if ($f_path !== '#') {
                                                // Jika path bermula dengan 'http' atau '/', guna terus. Jika tidak, tambah '../../' (dari folder permohonan ke root)
                                                $path_check = (substr($f_path, 0, 1) === '/' || str_starts_with($f_path, 'http')) ? '' : '../../'; 
                                                $f_path_safe = $path_check . ltrim($f_path, './');
                                            }
                                        ?>

                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            
                                            <div class="d-flex flex-column text-truncate me-3">
                                                <strong class="text-dark small"><?php echo htmlspecialchars($f_type); ?></strong>
                                                <small class="text-muted text-truncate" title="<?php echo htmlspecialchars($f_name); ?>">
                                                    <i class="bi bi-paperclip me-1"></i><?php echo htmlspecialchars($f_name); ?>
                                                </small>
                                            </div>
                                            <a href="<?php echo htmlspecialchars($f_path_safe); ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                                <i class="bi bi-download"></i> Muat Turun
                                            </a>
                                        </li>

                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted">
                                    <i class="bi bi-folder-x display-6 mb-3 d-block opacity-50"></i>
                                    <span>Tiada dokumen dijumpai untuk permohonan ini.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>


                </div>
            </div>
        </div>
        
    </div>
    
    <?php if ($showFuzzyResult): ?>
    <div class="modal fade" id="fuzzyGraphModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Graf Keahlian Pendapatan (Fuzzy)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Graf ini menunjukkan di mana kedudukan **Pendapatan Kasar (RM <?php echo number_format($fz_config['income'], 2); ?>)** anda berada di dalam set kabur (Low, Medium, High).</p>
                    
                    <div class="card border mb-3">
                        <div class="card-body">
                            <div style="height: 350px;">
                                <canvas id="fuzzyModalChart"></canvas>
                            </div>
                            <p class="small text-center mt-3 mb-0">Darjah Keahlian (Y-Axis) vs. Pendapatan (X-Axis)</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>

    <?php if ($showFuzzyResult): ?>
    <script>
    // fuzzy graph logic
    let fuzzyChartInstance = null;
    const incomeData = {
        income: <?php echo $fz_config['income']; ?>,
        low_max: <?php echo $fz_config['low_max']; ?>,
        mid_min: <?php echo $fz_config['mid_min']; ?>,
        mid_peak: <?php echo $fz_config['mid_peak']; ?>,
        high_min: <?php echo $fz_config['high_min']; ?>
    };

    // function in showing fuzzy modal
    const fuzzyModal = document.getElementById('fuzzyGraphModal');
    if (fuzzyModal) {
        fuzzyModal.addEventListener('shown.bs.modal', function () {
            const ctx2 = document.getElementById('fuzzyModalChart').getContext('2d');
            if (fuzzyChartInstance) fuzzyChartInstance.destroy();

            const max_val = Math.max(incomeData.income, incomeData.high_min) * 1.2;

            fuzzyChartInstance = new Chart(ctx2, {
                type: 'scatter',
                data: {
                    datasets: [
                        // low income set
                        {
                            label: 'Low Income (Rendah)',
                            data: [{x: 0, y: 1}, {x: incomeData.low_max, y: 0}],
                            borderColor: 'rgba(46, 204, 113, 1)', // green
                            backgroundColor: 'rgba(46, 204, 113, 0.1)', 
                            showLine: true, fill: 'start', pointRadius: 0
                        },
                        // medium income set
                        {
                            label: 'Medium Income (Sederhana)',
                            data: [{x: incomeData.mid_min, y: 0}, {x: incomeData.mid_peak, y: 1}, {x: incomeData.high_min, y: 0}],
                            borderColor: 'rgba(255, 165, 0, 1)', // orange
                            backgroundColor: 'rgba(255, 165, 0, 0.1)', 
                            showLine: true, fill: true, pointRadius: 0
                        },
                        // high income set
                        {
                            label: 'High Income (Tinggi)',
                            data: [{x: incomeData.high_min, y: 0}, {x: max_val, y: 1}],
                            borderColor: 'rgba(231, 76, 60, 1)', // red
                            backgroundColor: 'rgba(231, 76, 60, 0.1)', 
                            showLine: true, fill: 'start', pointRadius: 0
                        },
                        // marker for applicant income
                        {
                            label: 'Pendapatan Anda',
                            data: [{x: incomeData.income, y: 0}, {x: incomeData.income, y: 1}],
                            borderColor: 'blue', 
                            borderWidth: 3, 
                            borderDash: [5, 5], 
                            showLine: true, 
                            pointRadius: 5, 
                            pointBackgroundColor: 'blue',
                            type: 'line', 
                            pointStyle: 'crossRot',
                        }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        x: { 
                            type: 'linear', 
                            min: 0, 
                            max: max_val, 
                            title: { display: true, text: 'Pendapatan (RM)', font: { size: 14 } } 
                        },
                        y: { 
                            display: true, 
                            min: 0, 
                            max: 1.1, 
                            title: { display: true, text: 'Darjah Keahlian (µ)', font: { size: 14 } }
                        }
                    },
                    plugins: {
                        tooltip: {
                             callbacks: {
                                label: function(context) {
                                    if (context.datasetIndex < 3) return context.dataset.label;
                                    // show income level for applicant marker
                                    return `Pendapatan: RM ${context.parsed.x.toLocaleString()}`;
                                }
                            }
                        }
                    }
                }
            });
        });
    }
    </script>
    <?php endif; ?>
</body>
<?php include "../../includes/pengguna/footer.php"; ?>
</html>