<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if database connection $conn exists, if not include the connection file
if (!isset($conn)) {
    $dbPath = __DIR__ . '/../../includes/db_connect.php'; 
    if (file_exists($dbPath)) {
        // Assume db_connect.php establishes $conn and handles errors
        include_once $dbPath;
    }
}

// set default user navigation values
$userNav = [
    'name' => 'Pelawat',
    'ic'   => '-',
    'img'  => null,
    'initial' => 'P',
    'color' => '#34495e'
];
$bgColors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#34495e'];

$notifications = []; // array to hold notifications
$notifCount = 0; 

// fetch current user ID from session
$current_id = $_SESSION['user_ID'] ?? $_SESSION['applicant_ID'] ?? null;

if ($current_id && isset($conn)) {
    
    // fetch user details
    $query = "SELECT * FROM applicant WHERE applicant_ID = '$current_id' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        // mapping user details
        $userNav['name'] = $row['applicant_name'];
        $userNav['ic']   = $row['applicant_ICNum'];

        // profile picture logic
        $dbPic = $row['applicant_profile Picture'] ?? $row['applicant_profilePicture'] ?? '';

        if (!empty($dbPic)) {
            $userNav['img'] = "../../assets/uploads/profile/" . $dbPic;
        }

        $userNav['initial'] = strtoupper(substr($userNav['name'], 0, 1));
        $navColorIndex = strlen($userNav['name']) % count($bgColors);
        $userNav['color'] = $bgColors[$navColorIndex];
    }

    // fetch notification (Simulating 'All Read' by ensuring no new notifications are fetched)
    /* 
    $notifQuery = "SELECT application_reference, application_status, application_date 
                    FROM application 
                    WHERE applicant_ID = '$current_id' 
                    ORDER BY application_date DESC LIMIT 5";
    
    $notifResult = mysqli_query($conn, $notifQuery);
    
    if ($notifResult && mysqli_num_rows($notifResult) > 0) {
        while ($notifRow = mysqli_fetch_assoc($notifResult)) {
            $notifications[] = [
                'title' => 'Status Permohonan',
                'text'  => "Permohonan #{$notifRow['application_reference']} berstatus " . $notifRow['application_status'],
                'date'  => date('d M Y', strtotime($notifRow['application_date']))
            ];
        }
    }
    */
    
    $notifCount = count($notifications);
}
?>

<nav class="navbar navbar-expand navbar-light bg-white shadow-sm sticky-top" style="z-index: 1001;">
    <div class="container-fluid px-2 px-lg-3">

        <div class="d-flex align-items-center">
            <button class="btn btn-primary me-2 me-lg-3 d-flex align-items-center justify-content-center shadow-sm" id="sidebarToggle" style="width: 40px; height: 40px; border-radius: 8px;">
                <i class="bi bi-list fs-5"></i>
            </button>

            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Logo" class="me-2 logo-main">
                <img src="../../assets/image/logo/logo_mybantuan.png" alt="Logo" class="logo-sub">
            </a>
            
        </div>

        <ul class="navbar-nav ms-auto d-flex align-items-center flex-row gap-2 gap-lg-3">
            <li class="nav-item dropdown">
                <a class="nav-link position-relative p-2" href="#" id="alertsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    <?php if ($notifCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white">
                            <?php echo $notifCount; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 p-0" aria-labelledby="alertsDropdown" style="width: 320px;">
                    <li class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">Notifikasi</h6>
                        <?php if ($notifCount > 0): ?>
                            <span class="badge bg-primary rounded-pill"><?php echo $notifCount; ?> Baru</span>
                        <?php endif; ?>
                    </li>
                    
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php if ($notifCount > 0):  ?>
                            <?php foreach ($notifications as $notif): ?>
                                <li>
                                    <a class="dropdown-item p-3 border-bottom" href="permohonan.php">
                                        <div class="d-flex align-items-start">
                                            <div class="me-3">
                                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="bi bi-info-circle"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <p class="mb-1 small fw-bold text-dark"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                <p class="mb-1 small text-secondary text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($notif['text']); ?></p>
                                                <small class="text-muted" style="font-size: 10px;"><?php echo htmlspecialchars($notif['date']); ?></small>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="p-4 text-center text-muted">
                                <i class="bi bi-bell-slash fs-4 d-block mb-2"></i>
                                <small>Tiada notifikasi baru</small>
                            </li>
                        <?php endif; ?>
                    </div>

                    <li><a class="dropdown-item small text-primary fw-bold text-center py-2 bg-light rounded-bottom" href="notifikasi.php">Lihat Semua</a></li>
                </ul>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link p-0" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?php if (!empty($userNav['img'])): ?>
                        <img src="<?php echo htmlspecialchars($userNav['img']); ?>" 
                            class="rounded-circle border shadow-sm" 
                            style="height:38px; width:38px; object-fit: cover;"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            
                        <div class="rounded-circle shadow-sm align-items-center justify-content-center text-white border" 
                            style="height:38px; width:38px; background-color: <?php echo $userNav['color']; ?>; font-size: 18px; font-weight: bold; display: none;">
                            <?php echo $userNav['initial']; ?>
                        </div>

                    <?php else: ?>
                        <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white border" 
                            style="height:38px; width:38px; background-color: <?php echo $userNav['color']; ?>; font-size: 18px; font-weight: bold;">
                            <?php echo $userNav['initial']; ?>
                        </div>
                    <?php endif; ?>
                </a>

                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 user-dropdown-menu" style="min-width: 200px;">
                    <li class="px-3 py-2">
                        <h6 class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($userNav['name']); ?></h6>
                        <small class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($userNav['ic']); ?></small>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i> Profil </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="#" onclick="confirmLogout()"><i class="bi bi-box-arrow-right me-2"></i> Log Keluar</a></li>
                </ul>
            </li>

        </ul>
    </div>
</nav>