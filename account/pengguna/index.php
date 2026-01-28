<?php
session_start();

// determine the root path
$root_path = realpath(__DIR__ . '/../../');

if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

// use absolute path for includes
include_once $root_path . '/includes/db_connect.php'; 
$user_id = $_SESSION['user_ID'];

// update last session and set active status
$query_update = "UPDATE applicant 
                 SET applicant_lastSession = NOW(), applicant_isActive = 1 
                 WHERE applicant_ID = '$user_id'";
mysqli_query($conn, $query_update);

// get user data
$query_user = "SELECT * FROM applicant WHERE applicant_ID = '$user_id' LIMIT 1";
$result_user = mysqli_query($conn, $query_user);

$profilePic = null;
$initial = 'P';
$bgColor = '#34495e';
$user_data = [
    'nama' => 'Pengguna', 
    'mykad' => '-', 
    'email' => '-', 
    'telefon' => '-', 
    'status_akaun' => '-', 
    'terakhir_log' => '-'
];

if ($result_user && mysqli_num_rows($result_user) > 0) {
    $row_user = mysqli_fetch_assoc($result_user);

    $rawName = $row_user['applicant_name'];
    $initial = strtoupper(substr($rawName, 0, 1));
    
    $bgColors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#34495e'];
    $colorIndex = strlen($rawName) % count($bgColors);
    $bgColor = $bgColors[$colorIndex];

    $dbPic = $row_user['applicant_profile Picture'] ?? $row_user['applicant_profilePicture'] ?? '';
    
    if (!empty($dbPic)) {
        $profilePic = "../../assets/uploads/profile/" . $dbPic;
    }

    $phone = $row_user['applicant_mobile Phone'] ?? $row_user['applicant_mobilePhone'] ?? $row_user['applicant_phoneNum'] ?? '-';
    
    $raw_last_session = $row_user['applicant_lastSession'];
    $formatted_log = !empty($raw_last_session) ? date("d M Y, h:i A", strtotime($raw_last_session)) : date("d M Y, h:i A");

    $user_data = [
        'nama'          => $rawName,
        'mykad'         => $row_user['applicant_ICNum'],
        'email'         => $row_user['applicant_emailAddress'],
        'telefon'       => $phone,
        'status_akaun'  => ($row_user['applicant_isActive'] == 1) ? 'Aktif' : 'Tidak Aktif',
        'terakhir_log'  => $formatted_log
    ];
}

// statistics
$query_stats = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN application_status = 'Lulus' THEN 1 ELSE 0 END) as lulus,
                    SUM(CASE WHEN application_status LIKE '%Proses%' THEN 1 ELSE 0 END) as proses,
                    SUM(CASE WHEN application_status = 'Ditolak' THEN 1 ELSE 0 END) as ditolak
                FROM application 
                WHERE applicant_ID = '$user_id'";
$result_stats = mysqli_query($conn, $query_stats);
$stats = ($result_stats) ? mysqli_fetch_assoc($result_stats) : ['total'=>0, 'lulus'=>0, 'proses'=>0, 'ditolak'=>0];

// latest applications list
$query_apps = "SELECT a.*, f.financialaid_name, f.`financialaid_code` as kod_bantuan
               FROM application a
               JOIN `financial_aid` f ON a.financialaid_ID = f.financialaid_ID
               WHERE a.applicant_ID = '$user_id'
               ORDER BY a.application_date DESC
               LIMIT 5";
$result_apps = mysqli_query($conn, $query_apps);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Papan Pemuka</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/penggunaStyle.css">
    <style>
        .dashboard-icon-card { font-size: 2.5rem; opacity: 0.2; position: absolute; right: 15px; bottom: 10px; }
        .profile-card-img { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 3px solid #f0f2f5; }
    </style>
</head>
<body>
    
    <?php include '../../includes/preloader-account.php'; ?>
    
    <?php include  "../../includes/pengguna/sidebar.php"; ?>

    <div class="content" id="main-content">
        
        <?php include $root_path . "/includes/pengguna/navbar.php"; ?>

        <div class="container-fluid p-4 p-md-5">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-dark">Papan Pemuka</h2>
                    <p class="text-muted">Selamat kembali, <strong><?php echo htmlspecialchars($user_data['nama']); ?></strong>!</p>
                </div>
                <div class="text-end d-none d-md-block">
                    <small class="text-muted">Log Masuk Terakhir:</small><br>
                    <span class="fw-bold text-primary"><i class="bi bi-calendar-event me-1"></i> <?php echo $user_data['terakhir_log']; ?></span>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm bg-primary text-white h-100 position-relative overflow-hidden">
                        <div class="card-body">
                            <h5 class="card-title fw-normal">Jumlah Permohonan</h5>
                            <h2 class="fw-bold mb-0"><?php echo $stats['total']; ?></h2>
                            <i class="bi bi-file-earmark-text dashboard-icon-card"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm bg-warning text-dark h-100 position-relative overflow-hidden">
                        <div class="card-body">
                            <h5 class="card-title fw-normal">Dalam Proses</h5>
                            <h2 class="fw-bold mb-0"><?php echo $stats['proses']; ?></h2>
                            <i class="bi bi-hourglass-split dashboard-icon-card"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm bg-success text-white h-100 position-relative overflow-hidden">
                        <div class="card-body">
                            <h5 class="card-title fw-normal">Lulus</h5>
                            <h2 class="fw-bold mb-0"><?php echo $stats['lulus']; ?></h2>
                            <i class="bi bi-check-circle dashboard-icon-card"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                
                <div class="col-lg-4 order-lg-2">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold py-3 border-bottom">
                            <i class="bi bi-person-lines-fill me-2 text-primary"></i> Profil Saya
                        </div>
                        <div class="card-body text-center pt-4">
                            
                            <div class="mb-3 d-flex justify-content-center">
                                <?php if ($profilePic): ?>
                                    <img src="<?php echo htmlspecialchars($profilePic); ?>" 
                                         class="profile-card-img shadow-sm" 
                                         alt="Profile"
                                         onerror="this.style.display='none'; document.getElementById('dashProfileInitial').classList.remove('d-none');">
                                    
                                    <div id="dashProfileInitial" 
                                         class="rounded-circle shadow-sm d-none align-items-center justify-content-center text-white border" 
                                         style="width: 80px; height: 80px; background-color: <?php echo $bgColor; ?>; font-size: 28px; font-weight: bold; border: 3px solid #f0f2f5;">
                                        <?php echo $initial; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white border" 
                                         style="width: 80px; height: 80px; background-color: <?php echo $bgColor; ?>; font-size: 28px; font-weight: bold; border: 3px solid #f0f2f5;">
                                        <?php echo $initial; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="fw-bold text-uppercase fs-6"><?php echo htmlspecialchars($user_data['nama']); ?></h5>
                            <span class="badge bg-success bg-opacity-10 text-success mb-3"><?php echo $user_data['status_akaun']; ?></span>
                            
                            <div class="text-start mt-3 px-2 bg-light rounded p-3">
                                <div class="mb-2">
                                    <small class="text-muted d-block" style="font-size:0.8rem">No. MyKad</small>
                                    <strong class="text-dark"><?php echo htmlspecialchars($user_data['mykad']); ?></strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted d-block" style="font-size:0.8rem">E-mel</small>
                                    <strong class="text-dark text-break"><?php echo htmlspecialchars($user_data['email']); ?></strong>
                                </div>
                                <div>
                                    <small class="text-muted d-block" style="font-size:0.8rem">No. Telefon</small>
                                    <strong class="text-dark"><?php echo htmlspecialchars($user_data['telefon']); ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white p-3">
                            <a href="profil.php" class="btn btn-outline-primary w-100 btn-sm">
                                <i class="bi bi-pencil-square me-1"></i> Kemaskini Profil
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 order-lg-1">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold py-3 border-bottom d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-list-task me-2 text-primary"></i> Status Permohonan Terkini</span>
                            <a href="permohonan.php" class="text-decoration-none small">Lihat Semua</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">Program</th>
                                            <th>Tarikh</th>
                                            <th>Status</th>
                                            <th class="text-end pe-4">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result_apps && mysqli_num_rows($result_apps) > 0) {
                                            while($row = mysqli_fetch_assoc($result_apps)) {
                                                $date = date("d M Y", strtotime($row['application_date']));
                                                $status = $row['application_status'];
                                                $badge_color = 'bg-secondary';
                                                if ($status == 'Lulus') $badge_color = 'bg-success';
                                                elseif ($status == 'Ditolak') $badge_color = 'bg-danger';
                                                elseif (strpos($status, 'Proses') !== false) $badge_color = 'bg-warning text-dark';
                                        ?>
                                        <tr>
                                            <td class="ps-4">
                                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($row['financialaid_name']); ?></span><br>
                                                <small class="text-muted">#<?php echo htmlspecialchars($row['kod_bantuan'] ?? 'APP'); ?></small>
                                            </td>
                                            <td><?php echo $date; ?></td>
                                            <td><span class="badge <?php echo $badge_color; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                            <td class="text-end pe-4">
                                                <a href="butiran-permohonan.php?id=<?php echo $row['application_ID']; ?>" class="btn btn-sm btn-light border" title="Lihat"><i class="bi bi-eye"></i></a>
                                            </td>
                                        </tr>
                                        <?php } } else { ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                                                Tiada permohonan dijumpai.
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light p-3">
                            <div class="d-flex align-items-center">
                                <small class="fw-bold me-3 text-muted">Tindakan Pantas:</small>
                                <a href="buat-permohonan.php" class="btn btn-sm btn-primary me-2"><i class="bi bi-plus-lg"></i> Mohon Baru</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div> 
        </div>

        <?php include $root_path . "/includes/pengguna/footer.php"; ?>
        
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>
</body>
</html>