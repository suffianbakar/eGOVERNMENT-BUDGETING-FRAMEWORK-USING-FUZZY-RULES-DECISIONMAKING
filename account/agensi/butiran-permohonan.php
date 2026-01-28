<?php
session_start();
include '../../includes/db_connect.php'; 

// ensure the staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php");
    exit;
}

$success_msg = "";
$error_msg = "";

// get application id from URL
$id_permohonan = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if(empty($id_permohonan)){
    header("Location: senarai-permohonan.php");
    exit;
}

// including fuzzy ahp class
if (file_exists('fuzzy-ahp.php')) {
    require_once 'fuzzy-ahp.php';
} elseif (file_exists('../admin/fuzzy-ahp.php')) {
    require_once '../admin/fuzzy-ahp.php';
} else {
    // fallback dummy class if file not found
    class FuzzyAHP { 
        public function __construct($c){} 
        public function calculate($a,$b,$c,$d){ 
            return ['status'=>'Error','score'=>0,'recommendation'=>'-','fuzzy_score'=>0,'graph_data'=>['low_max'=>0,'mid_min'=>0,'mid_peak'=>0,'mid_max'=>0,'high_min'=>0]]; 
        } 
    }
}

// 2. HANDLE FORM SUBMISSION (Approve/Reject)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $app_id = mysqli_real_escape_string($conn, $_POST['app_id']);
    $action = mysqli_real_escape_string($conn, $_POST['tindakan']); 
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.00;
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    
    if ($action == 'Ditolak') {
        $amount = 0.00;
    }

    $sql_update = "UPDATE application SET 
                   application_status = '$action', 
                   application_amount = '$amount', 
                   application_comment = '$catatan'
                   WHERE application_ID = '$app_id'";

    if (mysqli_query($conn, $sql_update)) {
        $success_msg = "Status permohonan telah dikemaskini kepada: " . $action;
    } else {
        $error_msg = "Ralat mengemaskini status: " . mysqli_error($conn);
    }
}

// fetch applciation data
$sql_details = "SELECT 
                    a.application_ID, a.applicant_ID, a.application_reference, a.application_date, a.application_status, 
                    a.application_amount, a.fuzzy_resultscore, a.fuzzy_result, a.application_comment,
                    a.financialaid_ID,
                    app.applicant_name, app.applicant_ICNum, app.applicant_grossIncome, 
                    app.applicant_mobilePhone, app.applicant_job, app.applicant_maritalStatus,
                    f.financialaid_name
                FROM application a
                JOIN applicant app ON a.applicant_ID = app.applicant_ID
                JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
                WHERE a.application_ID = '$id_permohonan' OR a.application_reference = '$id_permohonan'
                LIMIT 1";

$result_details = mysqli_query($conn, $sql_details);

if (mysqli_num_rows($result_details) > 0) {
    $row = mysqli_fetch_assoc($result_details);

    $real_app_id = $row['application_ID'];
    $applicant_id_fk = $row['applicant_ID'];
    $display_ref = $row['application_reference'];
    $nama_pemohon = $row['applicant_name'];
    $ic_pemohon = $row['applicant_ICNum'];
    $status_semasa = $row['application_status']; 
    $pendapatan = floatval($row['applicant_grossIncome']);
    $pekerjaan = $row['applicant_job']; 
    $status_perkahwinan = isset($row['applicant_maritalStatus']) ? $row['applicant_maritalStatus'] : '-';
    $nama_bantuan = $row['financialaid_name'];
    $aid_id_fk = $row['financialaid_ID']; 
    $tarikh_mohon = date("d M Y", strtotime($row['application_date']));
    $jumlah_lulus = $row['application_amount'];
    $catatan_pegawai = $row['application_comment'];
    
    // fetch dependents and heirs data
    // dependent
    $dependents = [];
    $sql_dep = "SELECT * FROM dependent WHERE applicant_ID = '$applicant_id_fk'";
    if ($res_dep = mysqli_query($conn, $sql_dep)) {
        while ($d = mysqli_fetch_assoc($res_dep)) {
            $dependents[] = $d;
        }
    }
    $tanggungan = count($dependents); 

    // heir
    $heirs = [];
    $sql_heir = "SELECT * FROM heir WHERE applicant_ID = '$applicant_id_fk'";
    if ($res_heir = mysqli_query($conn, $sql_heir)) {
        while ($h = mysqli_fetch_assoc($res_heir)) {
            $heirs[] = $h;
        }
    }

    // fuzzy ahp score
    $fuzzyObj = new FuzzyAHP($conn);
    $calc_result = $fuzzyObj->calculate($aid_id_fk, $pendapatan, $tanggungan, $pekerjaan);

    if ($calc_result['status'] == 'Success') {
        $fuzzy_percent = floatval($calc_result['score']); 
        $fuzzy_score = $fuzzy_percent / 100; 
        $fuzzy_label = $calc_result['recommendation']; 
        $graph_data = $calc_result['graph_data'];      
        
        if (floatval($row['fuzzy_resultscore']) != $fuzzy_percent) {
            $sql_sync = "UPDATE application SET fuzzy_resultscore = '$fuzzy_percent', fuzzy_result = '$fuzzy_label' WHERE application_ID = '$real_app_id'";
            mysqli_query($conn, $sql_sync);
        }
    } else {
        $db_score = floatval($row['fuzzy_resultscore']);
        $fuzzy_percent = $db_score;       
        $fuzzy_score   = $db_score / 100; 
        $fuzzy_label   = $row['fuzzy_result'];
        $graph_data = ['low_max'=>2000, 'mid_min'=>1000, 'mid_peak'=>3000, 'mid_max'=>5000, 'high_min'=>4000];
    }

    // extract graph data
    $fz_inc_low_max  = $graph_data['low_max'];
    $fz_inc_mid_min  = $graph_data['mid_min'];
    $fz_mid_peak     = $graph_data['mid_peak'];
    $fz_inc_mid_max  = $graph_data['mid_max'];
    $fz_inc_high_min = $graph_data['high_min'];
    
    $graph_max_x = max($pendapatan, $fz_inc_high_min) * 1.2;
    if($graph_max_x == 0) $graph_max_x = 5000;

} else {
    echo "Permohonan tidak dijumpai.";
    exit;
}

// fetch documents
$docs = [];
$sql_docs = "SELECT * FROM supporting_document WHERE application_ID = '$real_app_id'";
$res_docs = mysqli_query($conn, $sql_docs);
while ($d = mysqli_fetch_assoc($res_docs)) {
    $docs[] = $d;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Butiran Permohonan</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .detail-label { font-size: 0.85rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; }
        .detail-value { font-weight: 600; color: #212529; font-size: 1rem; }
        .score-box { background: linear-gradient(135deg, #198754 0%, #20c997 100%); color: white; border-radius: 10px; }
        .score-box.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
        .score-box.danger { background: linear-gradient(135deg, #dc3545 0%, #e55353 100%); }
        .score-value { font-size: 2.5rem; font-weight: 700; }
        .doc-thumbnail:hover { opacity: 0.8; border-color: #0d6efd; }
        .audit-label { font-size: 0.8rem; color: #6c757d; }
        .audit-value { font-size: 1rem; font-weight: 600; }
        .group-hover:hover { background-color: #e9ecef !important; cursor: pointer; }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/agensi/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="pengurusan-permohonan.php" class="text-decoration-none">Pengurusan Permohonan</a></li>
                    <li class="breadcrumb-item">
                        <a href="senarai-permohonan.php?aid_id=<?php echo $aid_id_fk; ?>" class="text-decoration-none">
                            Senarai Permohonan
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Butiran <?php echo htmlspecialchars($display_ref); ?></li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2 class="fw-bold mb-0"><?php echo htmlspecialchars($nama_pemohon); ?></h2>
                    <p class="text-muted">No. KP: <?php echo htmlspecialchars($ic_pemohon); ?> <span class="mx-2">|</span> ID: <?php echo htmlspecialchars($display_ref); ?></p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php
                        $badge_class = 'bg-warning text-dark'; 
                        if (strtolower($status_semasa) == 'lulus' || strtolower($status_semasa) == 'selesai') {
                            $badge_class = 'bg-success text-white';
                        } else if (strtolower($status_semasa) == 'ditolak' || strtolower($status_semasa) == 'gagal') {
                            $badge_class = 'bg-danger text-white';
                        }
                    ?>
                    <span class="badge <?php echo $badge_class; ?> fs-6 px-3 py-2 rounded-pill">Status: <?php echo ucfirst($status_semasa); ?></span>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Maklumat Peribadi & Kewangan</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-md-6"><div class="detail-label">Jenis Bantuan</div><div class="detail-value text-primary"><?php echo htmlspecialchars($nama_bantuan); ?></div></div>
                                <div class="col-md-6"><div class="detail-label">Tarikh Permohonan</div><div class="detail-value"><?php echo $tarikh_mohon; ?></div></div>
                                <div class="col-md-6"><div class="detail-label">Pendapatan Isi Rumah</div><div class="detail-value">RM <?php echo number_format($pendapatan, 2); ?></div></div>
                                <div class="col-md-6"><div class="detail-label">Pekerjaan</div><div class="detail-value"><?php echo htmlspecialchars($pekerjaan); ?></div></div>
                                <div class="col-md-6"><div class="detail-label">Jumlah Tanggungan</div><div class="detail-value"><?php echo $tanggungan; ?> Orang</div></div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-people-fill me-2"></i>Maklumat Keluarga & Waris</h6>
                        </div>
                        <div class="card-body p-4">
                            
                            <div class="mb-4">
                                <div class="detail-label">Status Perkahwinan (Maklumat Pasangan)</div>
                                <div class="detail-value"><?php echo htmlspecialchars($status_perkahwinan); ?></div>
                                <small class="text-muted fst-italic">*Maklumat terperinci pasangan dirujuk pada status di atas.</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-bold border-bottom pb-2 mb-3 small text-uppercase">Senarai Tanggungan (<?php echo count($dependents); ?>)</h6>
                                    <?php if (count($dependents) > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered table-hover small mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Nama</th>
                                                        <th>Umur</th>
                                                        <th>Hubungan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($dependents as $d): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($d['dependent_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($d['dependent_age']); ?></td>
                                                        <td><?php echo isset($d['dependent_relationship']) ? htmlspecialchars($d['dependent_relationship']) : 'Tanggungan'; ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-light border small text-muted">Tiada maklumat tanggungan.</div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="fw-bold border-bottom pb-2 mb-3 small text-uppercase">Maklumat Waris</h6>
                                    <?php if (count($heirs) > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered table-hover small mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Nama</th>
                                                        <th>Hubungan</th>
                                                        <th>No. Tel</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($heirs as $h): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($h['heir_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($h['heir_relationship']); ?></td>
                                                        <td><?php echo htmlspecialchars($h['heir_phoneNum']); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-light border small text-muted">Tiada maklumat waris.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-paperclip me-2"></i>Dokumen Sokongan</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <?php if (count($docs) > 0): ?>
                                    <?php foreach ($docs as $doc): ?>
                                        <div class="col-md-3 text-center mb-3">
                                            <?php 
                                                $path = "../../" . $doc['supportingDocument_filePath']; 
                                                $ext = pathinfo($path, PATHINFO_EXTENSION);
                                                $icon = in_array(strtolower($ext), ['pdf']) ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-primary';
                                            ?>
                                            <div class="border rounded p-3 bg-light mb-2 group-hover position-relative">
                                                <a href="<?php echo $path; ?>" target="_blank" class="text-decoration-none stretched-link">
                                                    <i class="bi <?php echo $icon; ?> display-4"></i>
                                                </a>
                                            </div>
                                            <small class="d-block fw-bold text-truncate" title="<?php echo htmlspecialchars($doc['supportingDocument_type']); ?>">
                                                <?php echo htmlspecialchars($doc['supportingDocument_type']); ?>
                                            </small>
                                            <a href="<?php echo $path; ?>" target="_blank" class="btn btn-sm btn-link p-0 text-decoration-none">Lihat Fail</a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12 text-center text-muted py-3">
                                        <i class="bi bi-folder-x display-6 mb-2 d-block"></i>
                                        Tiada dokumen dimuat naik.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 border-bottom-0">
                            <h6 class="mb-0 fw-bold text-success"><i class="bi bi-cpu-fill me-2"></i>Analisis Kelayakan (Fuzzy)</h6>
                        </div>
                        <div class="card-body pt-0">
                            <?php 
                                $score_bg = '';
                                if ($fuzzy_percent >= 80) $score_bg = ''; 
                                elseif ($fuzzy_percent >= 50) $score_bg = 'warning'; 
                                else $score_bg = 'danger'; 
                            ?>
                            <div class="score-box <?php echo $score_bg; ?> p-4 text-center mb-3">
                                <div class="small text-white-50 text-uppercase">Skor Kelayakan</div>
                                <div class="score-value"><?php echo number_format($fuzzy_percent, 1); ?>%</div>
                                <div class="badge bg-white text-dark px-3 rounded-pill"><?php echo htmlspecialchars($fuzzy_label); ?></div>
                            </div>
                            
                            <button type="button" class="btn btn-outline-success w-100 mb-3" data-bs-toggle="modal" data-bs-target="#fuzzyDetailModal">
                                <i class="bi bi-graph-up me-2"></i> Lihat Analisis Terperinci
                            </button>

                            <?php if($fuzzy_percent >= 50): ?>
                                <div class="alert alert-success d-flex align-items-start mb-0 small" role="alert">
                                    <i class="bi bi-check-circle-fill me-2 mt-1"></i>
                                    <div><strong>Cadangan: LAYAK</strong><br>Skor melepasi had minimum.</div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-danger d-flex align-items-start mb-0 small" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                                    <div><strong>Cadangan: TIDAK LAYAK</strong><br>Skor di bawah had kelayakan.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (in_array($status_semasa, ['Baru', 'Sedang Diproses', 'Dalam Proses'])): ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h6 class="mb-0 fw-bold"><i class="bi bi-pen-fill me-2"></i>Tindakan Pegawai</h6>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" action="">
                                    <input type="hidden" name="app_id" value="<?php echo $real_app_id; ?>">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Jumlah Diluluskan (RM)</label>
                                        <div class="input-group">
                                            <span class="input-group-text">RM</span>
                                            <input type="number" name="amount" class="form-control fw-bold" value="<?php echo number_format($jumlah_lulus > 0 ? $jumlah_lulus : 0, 2, '.', ''); ?>" step="0.01">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Catatan</label>
                                        <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Diluluskan..."><?php echo htmlspecialchars($catatan_pegawai); ?></textarea>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="tindakan" value="Lulus" class="btn btn-success fw-bold" onclick="return confirm('Sahkan LULUS?');">
                                            <i class="bi bi-check-circle me-2"></i> Luluskan
                                        </button>
                                        <button type="submit" name="tindakan" value="Ditolak" class="btn btn-outline-danger" onclick="return confirm('Sahkan TOLAK?');">
                                            <i class="bi bi-x-circle me-2"></i> Tolak
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header <?php echo (strtolower($status_semasa) == 'lulus') ? 'bg-success' : 'bg-danger'; ?> text-white py-3">
                                <h6 class="mb-0 fw-bold"><i class="bi bi-patch-check-fill me-2"></i>Maklumat Keputusan</h6>
                            </div>
                            <div class="card-body p-4">
                                <?php if (strtolower($status_semasa) == 'lulus'): ?>
                                    <div class="mb-3">
                                        <div class="audit-label">Jumlah Diluluskan</div>
                                        <div class="audit-value text-success">RM <?php echo number_format($jumlah_lulus, 2); ?></div>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="audit-label">Catatan Pegawai</div>
                                    <div class="audit-value p-3 bg-light rounded border small">
                                        <?php echo !empty($catatan_pegawai) ? htmlspecialchars($catatan_pegawai) : "Tiada catatan."; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>

    <div class="modal fade" id="fuzzyDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Analisis Fuzzy (Triangular Graph)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="card border mb-3">
                        <div class="card-body">
                            <h6 class="fw-bold small text-center mb-3">Graf Keahlian Pendapatan</h6>
                            <div style="height: 300px;">
                                <canvas id="fuzzyChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between"><span>Pendapatan:</span><span class="fw-bold">RM <?php echo number_format($pendapatan, 2); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Tanggungan:</span><span class="fw-bold"><?php echo $tanggungan; ?> Orang</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Pekerjaan:</span><span class="fw-bold"><?php echo htmlspecialchars($pekerjaan); ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    <?php if (!empty($success_msg)) : ?>
        Swal.fire({ title: 'Berjaya!', text: '<?php echo $success_msg; ?>', icon: 'success', confirmButtonColor: '#198754' }).then(() => { window.location.href = 'butiran-permohonan.php?id=<?php echo $id_permohonan; ?>'; });
    <?php endif; ?>
    <?php if (!empty($error_msg)) : ?>
        Swal.fire({ title: 'Ralat!', text: '<?php echo $error_msg; ?>', icon: 'error', confirmButtonColor: '#dc3545' });
    <?php endif; ?>

    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('fuzzyChart').getContext('2d');
        const income = <?php echo $pendapatan; ?>;
        const max_x = <?php echo $graph_max_x; ?>;

        new Chart(ctx, {
            type: 'scatter',
            data: {
                datasets: [
                    { label: 'Rendah', data: [{x:0,y:1},{x:<?php echo $fz_inc_low_max; ?>,y:0}], borderColor: 'green', showLine:true, fill:true, backgroundColor:'rgba(25,135,84,0.1)' },
                    { label: 'Sederhana', data: [{x:<?php echo $fz_inc_mid_min; ?>,y:0},{x:<?php echo $fz_mid_peak; ?>,y:1},{x:<?php echo $fz_inc_mid_max; ?>,y:0}], borderColor: 'orange', showLine:true, fill:true, backgroundColor:'rgba(255,193,7,0.1)' },
                    { label: 'Tinggi', data: [{x:<?php echo $fz_inc_high_min; ?>,y:0},{x:max_x,y:1}], borderColor: 'red', showLine:true, fill:true, backgroundColor:'rgba(220,53,69,0.1)' },
                    { label: 'Pemohon', data: [{x:income,y:0},{x:income,y:1}], borderColor:'black', borderDash:[5,5], showLine:true, pointRadius:4 }
                ]
            },
            options: { scales: { x: { type:'linear', min:0, max:max_x } } }
        });
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
</body>
</html>