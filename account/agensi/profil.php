<?php
session_start();
include '../../includes/db_connect.php';

    if (!isset($_SESSION['staff_ID'])) {
        header("Location: ../../account/log-masuk.php?role=agensi");
        exit();
    }

$staff_id = $_SESSION['staff_ID'];
$msg = "";
$msg_type = "";

// form processing (if any)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle form submissions here if needed
}

// get staff data from database
$sql = "SELECT s.*, u.unit_name, a.agency_name 
        FROM staff s
        LEFT JOIN unit u ON s.unit_ID = u.unit_ID 
        LEFT JOIN agency a ON u.agency_ID = a.agency_ID
        WHERE s.staff_ID = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
} else {
    echo "Tiada data ditemui.";
    exit();
}

// mapping data to variables with safety checks
$nama_penuh = htmlspecialchars($data['staff_name'] ?? 'Tiada Nama');
$no_id_staf = htmlspecialchars($data['staff_IDNum'] ?? $data['staff IDNum'] ?? '-');
$no_ic      = htmlspecialchars($data['staff_ICNum'] ?? $data['staff ICNum'] ?? '-'); 
$emel_rasmi = htmlspecialchars($data['staff_email'] ?? '-');
$no_telefon = htmlspecialchars($data['staff_phoneNum'] ?? $data['staff phoneNum'] ?? '-');
$nama_unit   = htmlspecialchars($data['unit_name'] ?? 'Unit Tidak Ditetapkan');
$nama_agensi = htmlspecialchars($data['agency_name'] ?? 'Agensi Tidak Ditetapkan');
$nama_penuh   = $data['staff_name'] ?? 'Nama Tidak Didapati';
$peranan_db   = $data['staff_roles'] ?? 'Staf';

// display role based on database value
if (stripos($peranan_db, 'admin') !== false) {
    $displayRole = "Admin";
} else {
    $displayRole = "Pegawai";
}

// appointment date
$tarikh_raw  = $data['dateAdded'] ?? null;

// profile picture
$gambar_db   = $data['staff_profilePicture'] ?? $data['staff_profile Picture'] ?? '';
$profilePic  = !empty($gambar_db) ? "../../assets/image/users/" . $gambar_db : "../../assets/image/users/default-user.png";

// helper function to format date in Malay
function formatTarikhMY($datetime) {
    if (!$datetime) return "-";
    $timestamp = strtotime($datetime);
    $bulanMelayu = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
    return date('d', $timestamp) . ' ' . $bulanMelayu[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Profil Pegawai</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    
    <?php include "../../includes/agensi/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-4 p-md-5">
            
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
                                <img src="<?php echo $profilePic; ?>" 
                                     class="rounded-circle border p-1 shadow-sm" 
                                     style="width: 150px; height: 150px; object-fit: cover;" 
                                     alt="Gambar Profil"
                                     onerror="this.src='../../assets/image/users/default-user.png';">
                                
                                <span class="position-absolute bottom-0 start-100 translate-middle p-2 bg-success border border-light rounded-circle" title="Aktif">
                                    <span class="visually-hidden">Status</span>
                                </span>
                            </div>
                            
                            <h3 class="fw-bold mb-1"><?php echo $nama_penuh; ?></h3>
                            <p class="text-muted mb-3"><?php echo $displayRole; ?></p>
                            
                            <div class="d-flex justify-content-center gap-2 mb-4">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><?php echo $displayRole; ?></span>
                                <span class="badge bg-dark bg-opacity-10 text-dark border border-dark"><?php echo $nama_agensi; ?></span>
                            </div>

                            <hr>

                            <div class="text-start mt-4">
                                <div class="mb-3">
                                    <label class="small text-muted fw-bold text-uppercase">ID Sistem</label>
                                    <div class="font-monospace text-dark fs-6"><?php echo $no_id_staf; ?></div>
                                </div>
                                <div class="mb-3">
                                    <label class="small text-muted fw-bold text-uppercase">Tarikh Lantikan</label>
                                    <div class="text-dark"><?php echo formatTarikhMY($tarikh_raw); ?></div>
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
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small mb-1">Nama Penuh</label>
                                    <p class="fw-bold border-bottom pb-2 mb-0"><?php echo $nama_penuh; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small mb-1">No. Kad Pengenalan</label>
                                    <p class="fw-bold border-bottom pb-2 mb-0"><?php echo $no_ic; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small mb-1">Emel Rasmi</label>
                                    <p class="fw-bold border-bottom pb-2 mb-0"><?php echo $emel_rasmi; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small mb-1">No. Telefon Pejabat</label>
                                    <p class="fw-bold border-bottom pb-2 mb-0"><?php echo $no_telefon; ?></p>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted small mb-1">Jabatan / Unit</label>
                                    <div class="border-bottom pb-2">
                                        <p class="fw-bold mb-0"><?php echo $nama_unit; ?></p>
                                        <small class="text-muted"><?php echo $nama_agensi; ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-shield-lock-fill me-2"></i>Hak Akses Sistem</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush small">
                                        <li class="list-group-item bg-transparent px-0 py-2 border-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Akses Dashboard Agensi</li>
                                        <li class="list-group-item bg-transparent px-0 py-2 border-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Mengurus Permohonan</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush small">
                                        <li class="list-group-item bg-transparent px-0 py-2 border-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Melihat Laporan</li>
                                        <li class="list-group-item bg-transparent px-0 py-2 border-0"><i class="bi bi-check-circle-fill text-success me-2"></i> Kemaskini Status</li>
                                    </ul>
                                </div>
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
</body>
</html>