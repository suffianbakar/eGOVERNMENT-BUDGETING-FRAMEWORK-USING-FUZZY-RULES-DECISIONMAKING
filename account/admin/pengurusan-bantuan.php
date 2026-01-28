<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}
include '../../includes/db_connect.php';

$staff_ID = $_SESSION['staff_ID'] ?? 0;

// data fetch and processing
// list of financial aids
$q_aid = mysqli_query($conn, "SELECT 
    financialaid_ID, financialaid_name, financialaid_code, financialaid_budget, financialaid_category, financialaid_active,
    financialaid_startapply, financialaid_enddate
    FROM financial_aid 
    ORDER BY financialaid_active DESC, financialaid_name ASC");

// count and aggregate data
$total_budget = 0;
$total_used = 0; 
$active_schemes = 0;
$aid_data = []; 

while ($row = mysqli_fetch_assoc($q_aid)) {
    $used_amount_simulated = 0; // Simulated used amount for demonstration
                                // In real application, replace the above line with actual calculation from applications table

    $row['used_amount'] = $used_amount_simulated;
    $row['percentage'] = ($row['financialaid_budget'] > 0) ? round(($used_amount_simulated / $row['financialaid_budget']) * 100) : 0;
    
    $total_budget += $row['financialaid_budget'];
    $total_used += $used_amount_simulated;
    
    if ($row['financialaid_active'] == 1) {
        $active_schemes++;
    }

    $aid_data[] = $row;
}

$reserved_budget = $total_budget - $total_used;

function format_rm($amount) {
    return 'RM ' . number_format($amount, 0, '.', ',');
}

function format_date($timestamp) {
    if (empty($timestamp) || $timestamp === '0000-00-00 00:00:00') return 'N/A';
    return date('d/m/Y', strtotime($timestamp)); 
}

// process action requests
if (isset($_GET['action']) && isset($_GET['id'])) {
    $aid_id = intval($_GET['id']);
    $action = $_GET['action'];
    $new_status = ($action == 'activate') ? 1 : 0;
    
    $q_update = mysqli_prepare($conn, "UPDATE financial_aid SET financialaid_active = ? WHERE financialaid_ID = ?");
    mysqli_stmt_bind_param($q_update, "ii", $new_status, $aid_id);
    
    if (mysqli_stmt_execute($q_update)) {
        $msg = ($new_status == 1) ? 'Bantuan berjaya diaktifkan.' : 'Bantuan berjaya dinyahaktifkan.';
        echo "<script>alert('$msg'); window.location='pengurusan-bantuan.php';</script>";
    } else {
        echo "<script>alert('Gagal kemaskini.'); window.location='pengurusan-bantuan.php';</script>";
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pengurusan Bantuan</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
    <style>
        .progress-bar { transition: width 0.6s ease; }
        .text-truncate-2 {
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
    </style>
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
                    <li class="breadcrumb-item active" aria-current="page">Pengurusan Bantuan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Pengurusan Bantuan</h2>
                    <p class="text-muted">Mengurusakan setiap jenis bantuan yang diwujudkan.</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAidModal">
                    <i class="bi bi-plus-lg me-2"></i> Cipta Bantuan Baru
                </button>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm p-3 h-100 bg-primary text-white">
                        <div class="card-body">
                            <h6 class="text-white-50 text-uppercase small fw-bold">Jumlah Peruntukan Keseluruhan</h6>
                            <h2 class="fw-bold mt-2"><?php echo format_rm($total_budget); ?></h2>
                            <small>Tahun Kewangan Semasa</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small fw-bold">Skim Aktif</h6>
                            <h2 class="fw-bold mt-2 text-dark"><?php echo $active_schemes; ?></h2>
                            <small class="text-success"><i class="bi bi-check-circle-fill"></i> Dibuka untuk permohonan</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small fw-bold">Baki Bajet Belum Digunakan</h6>
                            <h2 class="fw-bold mt-2 text-warning"><?php echo format_rm($reserved_budget); ?></h2>
                            <small class="text-muted">Bajet sedia ada dalam skim aktif</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Senarai Skim Bantuan & Status Bajet</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Nama Skim</th>
                                <th>Kod</th>
                                <th>Kategori</th>
                                <th>Tempoh</th> 
                                <th>Peruntukan (RM)</th>
                                <th>Penggunaan (%)</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($aid_data)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Tiada skim bantuan yang didaftarkan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($aid_data as $aid): ?>
                                    <?php 
                                        $status_class = ($aid['financialaid_active'] == 1) ? 'bg-success' : 'bg-secondary';
                                        $status_text = ($aid['financialaid_active'] == 1) ? 'Aktif' : 'Tutup';
                                        $progress_color = ($aid['percentage'] > 80) ? 'bg-danger' : (($aid['percentage'] > 50) ? 'bg-warning' : 'bg-success');
                                        $start_date = format_date($aid['financialaid_startapply']);
                                        $end_date = format_date($aid['financialaid_enddate']);
                                    ?>
                                    <tr class="<?php echo ($aid['financialaid_active'] == 0) ? 'table-light text-muted' : ''; ?>">
                                        <td class="ps-4">
                                            <div class="fw-bold text-truncate-2"><?php echo htmlspecialchars($aid['financialaid_name']); ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border fw-bold"><?php echo htmlspecialchars($aid['financialaid_code']); ?></span></td>
                                        <td><span class="badge bg-info text-white border"><?php echo htmlspecialchars($aid['financialaid_category']); ?></span></td>
                                        <td>
                                            <span class="small fw-bold text-success"><?php echo $start_date; ?></span><br>
                                            <span class="small text-danger"><?php echo $end_date; ?></span>
                                        </td>
                                        <td class="fw-bold text-primary"><?php echo number_format($aid['financialaid_budget'], 0, '.', ','); ?></td>
                                        <td style="width: 15%;">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span><?php echo format_rm($aid['used_amount']); ?></span>
                                                <span class="fw-bold text-dark"><?php echo $aid['percentage']; ?>%</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar <?php echo $progress_color; ?>" role="progressbar" style="width: <?php echo $aid['percentage']; ?>%"></div>
                                            </div>
                                        </td>
                                        <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group">
                                                <a href="maklumat-pengurusan-bantuan.php?aid_id=<?php echo $aid['financialaid_ID']; ?>" class="btn btn-sm btn-outline-primary" title="Lihat Butiran">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($aid['financialaid_active'] == 1): ?>
                                                    <a href="javascript:void(0);" onclick="confirmAction('deactivate', <?php echo $aid['financialaid_ID']; ?>)" class="btn btn-sm btn-outline-danger" title="Nyahaktifkan">
                                                        <i class="bi bi-lock-fill"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="javascript:void(0);" onclick="confirmAction('activate', <?php echo $aid['financialaid_ID']; ?>)" class="btn btn-sm btn-outline-success" title="Aktifkan">
                                                        <i class="bi bi-unlock-fill"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>

    <div class="modal fade" id="createAidModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Cipta Skim Bantuan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_bantuan.php" method="POST"> 
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label">Nama Skim Bantuan</label>
                                <input type="text" class="form-control" name="aid_name" placeholder="Contoh: Bantuan Awal Persekolahan 2026" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kod Rujukan</label>
                                <input type="text" class="form-control" name="aid_code" placeholder="BAP-26" maxlength="15" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success">Tarikh Mula Permohonan</label>
                                <input type="datetime-local" class="form-control" name="aid_startapply" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-danger">Tarikh Tamat Permohonan</label>
                                <input type="datetime-local" class="form-control" name="aid_enddate" required> 
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-primary">Peruntukan Bajet (RM)</label>
                                <div class="input-group">
                                    <span class="input-group-text">RM</span>
                                    <input type="number" class="form-control fw-bold" name="aid_budget" placeholder="0.00" min="0" step="1000" required>
                                </div>
                                <small class="text-muted">Had siling untuk kelulusan.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="aid_category" required>
                                    <option value="Sara Hidup">Sara Hidup</option>
                                    <option value="Pendidikan">Pendidikan</option>
                                    <option value="Kecemasan / Bencana">Kecemasan / Bencana</option>
                                    <option value="Perniagaan">Perniagaan</option>
                                    <option value="Lain-lain">Lain-lain</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Cipta & Aktifkan</button>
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
                ? "Adakah anda pasti mahu menyahaktifkan skim ini? Permohonan akan ditutup." 
                : "Adakah anda pasti mahu mengaktifkan semula skim ini?";
            
            if (confirm(msg)) {
                window.location.href = '?action=' + action + '&id=' + id;
            }
        }
    </script>
</body>
</html>