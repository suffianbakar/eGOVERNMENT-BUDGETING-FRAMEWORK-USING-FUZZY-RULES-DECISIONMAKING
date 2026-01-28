<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ensure user is logged in as admin
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

$current_staff_id = $_SESSION['staff_ID'];

// agency & unit join to get full details
$query = "SELECT s.*, u.unit_name, a.agency_name 
          FROM staff s 
          LEFT JOIN unit u ON s.unit_ID = u.unit_ID 
          LEFT JOIN agency a ON u.agency_ID = a.agency_ID 
          WHERE s.staff_ID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $current_staff_id);
$stmt->execute();
$result = $stmt->get_result();

// if no record found, log out the user
if ($result->num_rows === 0) {
    session_destroy();
    echo "<script>alert('Rekod pengguna tidak ditemui. Sila log masuk semula.'); window.location='../../login.php';</script>";
    exit();
}

$data = $result->fetch_assoc();

// data mapping and handling missing fields
$nama_penuh   = $data['staff_name'] ?? 'Nama Tidak Didapati';
$peranan_db   = $data['staff_roles'] ?? 'Staf';

if (stripos($peranan_db, 'admin') !== false) {
    $displayRole = "Admin";
} else {
    $displayRole = "Pegawai";
}

// staff identifiers
$no_id_staf = $data['staff_IDNum'] ?? $data['staff IDNum'] ?? '-';
$no_ic = $data['staff_ICNum'] ?? $data['staff ICNum'] ?? '-';
$emel_rasmi   = $data['staff_email'] ?? $data['staff email'] ?? '-';
$no_telefon   = $data['staff_phoneNum'] ?? $data['staff phoneNum'] ?? '-';
$tarikh_lantikan   = $data['staff_dateAppointed'] ?? $data['staff dateAppointed'] ?? '-';
$tarikh_masuk = $data['dateAdded'] ?? $data['date_added'] ?? null;
$nama_unit    = $data['unit_name'] ?? '-';
$nama_agensi  = $data['agency_name'] ?? '-';

// profile picture
$gambar_db    = $data['staff_profilePicture'] ?? $data['staff_profile Picture'] ?? '';
$profilePic   = !empty($gambar_db) ? "../../assets/image/users/" . $gambar_db : "../../assets/image/users/default-user.png";

// date formatting function
function formatTarikhMY($datetime) {
    if (!$datetime || $datetime == '0000-00-00 00:00:00') return "-";
    
    $bulanInggeris = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $bulanMelayu = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
    
    $timestamp = strtotime($datetime);
    // Jika format tarikh tak valid, return '-'
    if (!$timestamp) return "-";
    
    $formatted = date('d M Y', $timestamp);
    return str_replace($bulanInggeris, $bulanMelayu, $formatted);
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Profil Admin</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
</head>
<body>
    
    <?php if(file_exists('../../includes/preloader-account.php')) include '../../includes/preloader-account.php'; ?>
    
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content" id="main-content">
        
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Profil</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Profil</h2>
                <a href="tetapan-profil.php" class="btn btn-outline-primary">
                    <i class="bi bi-pencil-square me-2"></i> Kemaskini Profil
                </a>
            </div>

            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center p-5">
                            <div class="position-relative d-inline-block mb-4">
                                <img src="<?php echo htmlspecialchars($profilePic); ?>" 
                                     class="rounded-circle border p-1 shadow-sm" 
                                     style="width: 150px; height: 150px; object-fit: cover;" 
                                     alt="Gambar Profil"
                                     onerror="this.src='../../assets/image/users/default-user.png';">
                                
                                <span class="position-absolute bottom-0 start-100 translate-middle p-2 bg-success border border-light rounded-circle" title="Online">
                                    <span class="visually-hidden">Status Aktif</span>
                                </span>
                            </div>
                            
                            <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($nama_penuh); ?></h3>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($displayRole); ?></p>
                            
                            <div class="d-flex justify-content-center gap-2 mb-4">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><?php echo htmlspecialchars($displayRole); ?></span>
                                <span class="badge bg-dark bg-opacity-10 text-dark border border-dark"><?php echo htmlspecialchars($nama_agensi); ?></span>
                            </div>

                            <hr>

                            <div class="text-start mt-4">
                                <div class="mb-3">
                                    <label class="small text-muted fw-bold text-uppercase">ID Sistem</label>
                                    <div class="font-monospace fs-5">
                                        <?php echo htmlspecialchars($no_id_staf); ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="small text-muted fw-bold text-uppercase">Tarikh Lantikan</label>
                                    <div><?php echo formatTarikhMY($tarikh_lantikan); ?></div>
                                </div>
                                <div>
                                    <label class="small text-muted fw-bold text-uppercase">Status Akaun</label>
                                    <div class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Aktif (Disahkan)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Butiran Perhubungan</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small">Nama Penuh</label>
                                    <p class="fw-bold border-bottom pb-2"><?php echo htmlspecialchars($nama_penuh); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small">No. Kad Pengenalan</label>
                                    <p class="fw-bold border-bottom pb-2">
                                        <?php echo htmlspecialchars($no_ic); ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small">Emel Rasmi</label>
                                    <p class="fw-bold border-bottom pb-2"><?php echo htmlspecialchars($emel_rasmi); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small">No. Telefon Pejabat</label>
                                    <p class="fw-bold border-bottom pb-2">
                                        <?php echo htmlspecialchars($no_telefon); ?>
                                    </p>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted small">Jabatan / Unit</label>
                                    <p class="fw-bold border-bottom pb-2">
                                        <?php echo htmlspecialchars($nama_unit); ?>, 
                                        <?php echo htmlspecialchars($nama_agensi); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-shield-lock-fill me-2"></i>Hak Akses Sistem (Level: <?php echo htmlspecialchars($displayRole); ?>)</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush small">
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Menguruskan Bajet Tahunan</li>
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Menambah/Membuang Pegawai Agensi</li>
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Mengkonfigurasi Fuzzy Logic</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush small">
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Akses Laporan Nasional</li>
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Meluluskan Skim Bantuan Baru</li>
                                        <li class="list-group-item bg-transparent px-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Audit Log Sistem</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning mt-3 mb-0 small d-flex align-items-center">
                                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                                <div>
                                    <strong>Peringatan Keselamatan:</strong> Sebarang perubahan konfigurasi yang anda lakukan akan direkodkan di dalam Audit Log Sistem.
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <?php 
            if(file_exists("../../includes/admin/footer.php")) {
                include "../../includes/admin/footer.php"; 
            }
        ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    
</body>
</html>