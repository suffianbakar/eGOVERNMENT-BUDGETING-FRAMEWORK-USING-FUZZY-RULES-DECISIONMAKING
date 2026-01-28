<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check login
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

// ensure class file fuzzy-ahp.php is included
if (file_exists('fuzzy-ahp.php')) {
    include_once 'fuzzy-ahp.php';
} elseif (file_exists('../agensi/fuzzy-ahp.php')) {
    include_once '../agensi/fuzzy-ahp.php';
}

// process activate/deactivate action
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action_id = intval($_GET['id']);
    $action_type = $_GET['action'];
    $new_status = ($action_type == 'activate') ? 1 : 0;
    
    // update status in database
    $stmt_update = mysqli_prepare($conn, "UPDATE financial_aid SET financialaid_active = ? WHERE financialaid_ID = ?");
    mysqli_stmt_bind_param($stmt_update, "ii", $new_status, $action_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $msg = ($new_status == 1) ? 'Bantuan berjaya diaktifkan.' : 'Bantuan berjaya dinyahaktifkan.';
        echo "<script>alert('$msg'); window.location='maklumat-pengurusan-bantuan.php?aid_id=$action_id';</script>";
    } else {
        echo "<script>alert('Gagal kemaskini.'); window.location='maklumat-pengurusan-bantuan.php?aid_id=$action_id';</script>";
    }
    exit();
}

// fetch aid ID from URL
if (!isset($_GET['aid_id']) || empty($_GET['aid_id'])) {
    echo "<script>alert('ID Bantuan tidak ditemui.'); window.location='pengurusan-bantuan.php';</script>";
    exit();
}
$aid_id = intval($_GET['aid_id']);

// take data bantuan from database
$stmt = mysqli_prepare($conn, "SELECT * FROM financial_aid WHERE financialaid_ID = ?");
mysqli_stmt_bind_param($stmt, "i", $aid_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$aid = mysqli_fetch_assoc($result);

// auto-deactivate logic based on end date
$current_date = date('Y-m-d H:i:s');

if ($aid['financialaid_active'] == 1) {
    $should_close = false;

    // check date
    if (!empty($aid['financialAid_endDate']) && $current_date > $aid['financialAid_endDate']) {
        $should_close = true;
    }

    if ($should_close) {
        $stmt_auto = mysqli_prepare($conn, "UPDATE financial_aid SET financialaid_active = 0 WHERE financialaid_ID = ?");
        mysqli_stmt_bind_param($stmt_auto, "i", $aid_id);
        mysqli_stmt_execute($stmt_auto);
        
        // refresh data after update
        $aid['financialaid_active'] = 0;
        $status_badge = '<span class="badge bg-secondary"><i class="bi bi-lock me-1"></i> Ditutup (Auto)</span>';
    }
}

if (!$aid) {
    echo "<script>alert('Rekod bantuan tidak dijumpai.'); window.location='pengurusan-bantuan.php';</script>";
    exit();
}

// take fuzzy config from database
$stmt_fuzzy = mysqli_prepare($conn, "SELECT * FROM fuzzy_config WHERE financialaid_ID = ?");
mysqli_stmt_bind_param($stmt_fuzzy, "i", $aid_id);
mysqli_stmt_execute($stmt_fuzzy);
$res_fuzzy = mysqli_stmt_get_result($stmt_fuzzy);
$fuzzy = mysqli_fetch_assoc($res_fuzzy);

// set default fuzzy values if not set
$fz_income_low_max   = $fuzzy['income_low_max'] ?? 5250;
$fz_income_mid_max   = $fuzzy['income_mid_max'] ?? 12000;
$fz_income_low_min   = $fuzzy['income_low_min'] ?? 0;
$fz_income_high_min  = $fuzzy['income_high_min'] ?? 12001;

$fz_dep_low_limit    = $fuzzy['dependent_low_limit'] ?? 2;
$fz_dep_mid_limit    = $fuzzy['dependent_mid_limit'] ?? 5;
$fz_dep_high_limit   = $fuzzy['dependent_high_limit'] ?? 6;

$fz_weight_income    = $fuzzy['weight_income'] ?? 0.5;
$fz_weight_dependent = $fuzzy['weight_dependent'] ?? 0.3;
$fz_weight_employment= $fuzzy['weight_employment'] ?? 0.2;


// budget calculation logic
$query_budget = "SELECT SUM(application_amount) as total_used 
                 FROM application 
                 WHERE financialaid_ID = ? AND (application_status = 'Lulus' OR application_status = 'Selesai')";
                 
$stmt_budget = mysqli_prepare($conn, $query_budget);
mysqli_stmt_bind_param($stmt_budget, "i", $aid_id);
mysqli_stmt_execute($stmt_budget);
$res_budget = mysqli_stmt_get_result($stmt_budget);
$row_budget = mysqli_fetch_assoc($res_budget);

$used_amount = $row_budget['total_used'] ?? 0;
$total_budget = $aid['financialaid_budget'];
$remaining = $total_budget - $used_amount;
$percentage = ($total_budget > 0) ? round(($used_amount / $total_budget) * 100) : 0;

// format functions
function format_rm($amount) {
    return 'RM ' . number_format((float)$amount, 0, '.', ',');
}
function format_date_indo($timestamp) {
    if (empty($timestamp) || $timestamp === '0000-00-00 00:00:00') return 'Tiada Tarikh';
    return date('d/m/Y (h:i A)', strtotime($timestamp));
}

// status badge
$status_badge = ($aid['financialaid_active'] == 1) 
    ? '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Aktif</span>' 
    : '<span class="badge bg-secondary"><i class="bi bi-lock me-1"></i> Ditutup</span>';

$progress_color = ($percentage > 80) ? 'bg-danger' : (($percentage > 50) ? 'bg-warning' : 'bg-success');

// application retrieval
$query_apps = "SELECT 
                app.application_ID,
                app.application_date,
                app.application_status,
                app.fuzzy_resultscore,
                app.fuzzy_result,
                u.applicant_name,
                u.applicant_ICNum
               FROM application app
               JOIN applicant u ON app.applicant_ID = u.applicant_ID
               WHERE app.financialaid_ID = ?
               ORDER BY app.application_date DESC";

$stmt_apps = mysqli_prepare($conn, $query_apps);
mysqli_stmt_bind_param($stmt_apps, "i", $aid_id);
mysqli_stmt_execute($stmt_apps);
$result_apps = mysqli_stmt_get_result($stmt_apps);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Butiran Bantuan - <?php echo htmlspecialchars($aid['financialaid_name']); ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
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
                    <li class="breadcrumb-item"><a href="pengurusan-bantuan.php" class="text-decoration-none">Pengurusan Bantuan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Maklumat Bantuan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                <div>
                    <h2 class="fw-bold mb-3"><?php echo htmlspecialchars($aid['financialaid_name']); ?></h2>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary"><?php echo htmlspecialchars($aid['financialaid_code']); ?></span>
                        <?php echo $status_badge; ?>
                        <span class="text-muted small ms-2"><i class="bi bi-tag"></i> <?php echo htmlspecialchars($aid['financialaid_category']); ?></span>
                    </div>
                </div>
                <a href="pengurusan-bantuan.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Kembali
                </a>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold m-0"><i class="bi bi-pie-chart me-2"></i>Prestasi Kewangan</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center mb-4">
                                <div class="col-md-4 border-end">
                                    <small class="text-muted text-uppercase fw-bold">Peruntukan</small>
                                    <h4 class="text-primary fw-bold mt-1"><?php echo format_rm($total_budget); ?></h4>
                                </div>
                                <div class="col-md-4 border-end">
                                    <small class="text-muted text-uppercase fw-bold">Digunakan</small>
                                    <h4 class="text-dark fw-bold mt-1"><?php echo format_rm($used_amount); ?></h4>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted text-uppercase fw-bold">Baki Semasa</small>
                                    <h4 class="text-success fw-bold mt-1"><?php echo format_rm($remaining); ?></h4>
                                </div>
                            </div>
                            
                            <label class="small fw-bold mb-1">Status Penggunaan Bantuan (<?php echo $percentage; ?>%)</label>
                            <div class="progress" style="height: 15px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated <?php echo $progress_color; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $percentage; ?>%">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold m-0"><i class="bi bi-calendar-event me-2"></i>Tempoh Permohonan</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <div class="p-3 bg-light border rounded h-100 border-start border-5 border-success">
                                        <small class="text-muted fw-bold">Tarikh Mula Buka</small>
                                        <h5 class="fw-bold text-success mt-1 mb-0">
                                            <?php echo format_date_indo($aid['financialAid_startApply']); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light border rounded h-100 border-start border-5 border-danger">
                                        <small class="text-muted fw-bold">Tarikh Tutup</small>
                                        <h5 class="fw-bold text-danger mt-1 mb-0">
                                            <?php echo format_date_indo($aid['financialAid_endDate']); ?>
                                        </h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="col-lg-4">
                    
                    <div class="card shadow-sm border-0 mb-4 bg-primary text-white">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Tindakan Pengurusan</h5>
                            
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-light text-primary fw-bold text-start" data-bs-toggle="modal" data-bs-target="#editAidModal">
                                    <i class="bi bi-pencil-square me-2"></i> Kemaskini Maklumat
                                </button>
                                
                                <button type="button" class="btn btn-outline-light text-start" data-bs-toggle="modal" data-bs-target="#fuzzyConfigModal">
                                    <i class="bi bi-sliders me-2"></i> Konfigurasi Syarat (Fuzzy)
                                </button>

                                <?php if ($aid['financialaid_active'] == 1): ?>
                                    <a href="javascript:void(0);" onclick="confirmAction('deactivate', <?php echo $aid['financialaid_ID']; ?>)" class="btn btn-outline-light text-start text-warning border-warning">
                                        <i class="bi bi-lock-fill me-2"></i> Nyahaktifkan Bantuan
                                    </a>
                                <?php else: ?>
                                    <a href="javascript:void(0);" onclick="confirmAction('activate', <?php echo $aid['financialaid_ID']; ?>)" class="btn btn-outline-light text-start text-success border-success">
                                        <i class="bi bi-unlock-fill me-2"></i> Aktifkan Bantuan
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold m-0">Info Tambahan</h6>
                        </div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-muted">ID Sistem</span>
                                <span class="fw-bold">#<?php echo $aid['financialaid_ID']; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-muted">Kategori</span>
                                <span class="fw-bold"><?php echo htmlspecialchars($aid['financialaid_category']); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-muted">Kod Rujukan</span>
                                <span class="font-monospace"><?php echo htmlspecialchars($aid['financialaid_code']); ?></span>
                            </li>
                        </ul>
                    </div>

                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold m-0"><i class="bi bi-people me-2"></i>Senarai Permohonan Semasa</h6>
                    <span class="badge bg-light text-dark border">
                        Jumlah: <?php echo mysqli_num_rows($result_apps); ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">ID Mohon</th>
                                    <th>Maklumat Pemohon</th>
                                    <th>Tarikh Mohon</th>
                                    <th>Skor Fuzzy (AHP)</th>
                                    <th>Keputusan Sistem</th>
                                    <th>Status Semasa</th>
                                    <th class="text-end pe-4">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_apps) > 0): ?>
                                    <?php while($app = mysqli_fetch_assoc($result_apps)): ?>
                                        <?php 
                                            // badge color based on status
                                            $st = strtolower($app['application_status']);
                                            $badge = 'bg-secondary';
                                            if ($st == 'lulus' || $st == 'selesai') $badge = 'bg-success';
                                            elseif ($st == 'gagal' || $st == 'ditolak') $badge = 'bg-danger';
                                            elseif ($st == 'baru') $badge = 'bg-info text-dark';
                                            elseif ($st == 'dalam proses' || $st == 'sedang diproses') $badge = 'bg-warning text-dark';
                                            
                                            // fuzzy score formatting
                                            $score = floatval($app['fuzzy_resultscore']);
                                            
                                            if ($score <= 1.0 && $score > 0) $score = $score * 100;
            
                                            $score_color = ($score >= 70) ? 'text-success fw-bold' : (($score >= 50) ? 'text-warning fw-bold' : 'text-danger fw-bold');
                                        ?>
                                        <tr>
                                            <td class="ps-4 text-muted fw-bold">#<?php echo $app['application_ID']; ?></td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($app['applicant_name']); ?></span>
                                                    <small class="text-muted"><?php echo htmlspecialchars($app['applicant_ICNum']); ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($app['application_date'])); ?></td>
                                            <td>
                                                <span class="<?php echo $score_color; ?>"><?php echo number_format($score, 1); ?>%</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?php echo htmlspecialchars($app['fuzzy_result']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $badge; ?> rounded-pill">
                                                    <?php echo ucfirst($app['application_status']); ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="maklumat-permohonan.php?app_id=<?php echo $app['application_ID']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye me-1"></i> Semak
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            Tiada permohonan diterima untuk bantuan ini.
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

    <div class="modal fade" id="editAidModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Kemaskini Maklumat Bantuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_bantuan.php" method="POST"> 
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="aid_id" value="<?php echo $aid['financialaid_ID']; ?>">
                        <input type="hidden" name="redirect_to" value="detail"> 
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label">Nama Bantuan</label>
                                <input type="text" class="form-control" name="aid_name" value="<?php echo htmlspecialchars($aid['financialaid_name']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kod Rujukan</label>
                                <input type="text" class="form-control bg-light" name="aid_code" value="<?php echo htmlspecialchars($aid['financialaid_code']); ?>" readonly>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success">Tarikh Mula Permohonan</label>
                                <input type="datetime-local" class="form-control" name="aid_startapply" value="<?php echo date('Y-m-d\TH:i', strtotime($aid['financialAid_startApply'])); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-danger">Tarikh Tamat Permohonan</label>
                                <input type="datetime-local" class="form-control" name="aid_enddate" value="<?php echo ($aid['financialAid_endDate']) ? date('Y-m-d\TH:i', strtotime($aid['financialAid_endDate'])) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-primary">Peruntukan Bantuan (RM)</label>
                                <div class="input-group">
                                    <span class="input-group-text">RM</span>
                                    <input type="number" class="form-control fw-bold" name="aid_budget" value="<?php echo $aid['financialaid_budget']; ?>" min="0" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="aid_category" required>
                                    <option value="Sara Hidup" <?php if($aid['financialaid_category'] == 'Sara Hidup') echo 'selected'; ?>>Sara Hidup</option>
                                    <option value="Pendidikan" <?php if($aid['financialaid_category'] == 'Pendidikan') echo 'selected'; ?>>Pendidikan</option>
                                    <option value="Kecemasan / Bencana" <?php if($aid['financialaid_category'] == 'Kecemasan / Bencana') echo 'selected'; ?>>Kecemasan / Bencana</option>
                                    <option value="Perniagaan" <?php if($aid['financialaid_category'] == 'Perniagaan') echo 'selected'; ?>>Perniagaan</option>
                                    <option value="Lain-lain" <?php if($aid['financialaid_category'] == 'Lain-lain') echo 'selected'; ?>>Lain-lain</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="fuzzyConfigModal" tabindex="-1" aria-hidden="true">
         <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2"></i>Konfigurasi Syarat (Fuzzy Logic)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_bantuan.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="save_fuzzy">
                        <input type="hidden" name="aid_id" value="<?php echo $aid_id; ?>">
                        <input type="hidden" name="redirect_to" value="detail">
                        
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">1. Pemberat Kriteria (AHP Weightage)</h6>
                        <div class="alert alert-info small py-2"><i class="bi bi-info-circle me-1"></i> Jumlah semua pemberat mestilah bersamaan 1.0</div>
                        
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Pemberat Pendapatan</label>
                                <input type="number" step="0.01" min="0" max="1" class="form-control" name="weight_income" value="<?php echo $fz_weight_income; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Pemberat Tanggungan</label>
                                <input type="number" step="0.01" min="0" max="1" class="form-control" name="weight_dependent" value="<?php echo $fz_weight_dependent; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Pemberat Pekerjaan</label>
                                <input type="number" step="0.01" min="0" max="1" class="form-control" name="weight_employment" value="<?php echo $fz_weight_employment; ?>" required>
                            </div>
                        </div>
                        
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-success">2. Parameter Pendapatan (RM)</h6>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Pendapatan Rendah (Max)</label>
                                <input type="number" step="0.01" class="form-control" name="income_low_max" value="<?php echo $fz_income_low_max; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pendapatan Rendah (Min)</label>
                                <input type="number" step="0.01" class="form-control" name="income_low_min" value="<?php echo $fz_income_low_min; ?>" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Pendapatan Sederhana (Max)</label>
                                <input type="number" step="0.01" class="form-control" name="income_mid_max" value="<?php echo $fz_income_mid_max; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pendapatan Tinggi (Min)</label>
                                <input type="number" step="0.01" class="form-control" name="income_high_min" value="<?php echo $fz_income_high_min; ?>" required>
                            </div>
                        </div>

                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-danger">3. Parameter Tanggungan</h6>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Rendah (Had)</label>
                                <input type="number" class="form-control" name="dependent_low_limit" value="<?php echo $fz_dep_low_limit; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Sederhana (Had)</label>
                                <input type="number" class="form-control" name="dependent_mid_limit" value="<?php echo $fz_dep_mid_limit; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tinggi (Had)</label>
                                <input type="number" class="form-control" name="dependent_high_limit" value="<?php echo $fz_dep_high_limit; ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan & Jana Rules</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    <script>
        function confirmAction(action, id) {
            let msg = (action === 'deactivate') 
                ? "Adakah anda pasti mahu menyahaktifkan skim ini? Permohonan akan ditutup serta-merta." 
                : "Adakah anda pasti mahu mengaktifkan semula skim ini?";
            
            if (confirm(msg)) {
                window.location.href = '?action=' + action + '&id=' + id + '&aid_id=' + id;
            }
        }
    </script>
</body>
</html>