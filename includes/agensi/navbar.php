<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!isset($conn)) {
    include_once __DIR__ . '/../../includes/db_connect.php'; 
}

// init variables
$navInitial = "U"; 
$navAvatarColor = '#34495e';
$displayRole = "Pelawat";
$navHasImg = false;
$navImgPath = null;
$userNav = [
    'staff_name' => 'Pengguna',
    'staff_roles' => 'Pelawat'
];

// notification logic
$notifications = [];
$total_notif = 0;
$navbar_notifs = [];

if (isset($conn)) {
    $deleted_notifs = isset($_COOKIE['notif_deleted']) ? json_decode($_COOKIE['notif_deleted'], true) : [];
    $read_notifs    = isset($_COOKIE['notif_read']) ? json_decode($_COOKIE['notif_read'], true) : [];

    if (!function_exists('time_elapsed_string_nav')) {
        function time_elapsed_string_nav($datetime) {
            $now = new DateTime; $ago = new DateTime("@$datetime"); $diff = $now->diff($ago);
            if ($diff->d > 0) return $diff->d . ' hari lepas';
            if ($diff->h > 0) return $diff->h . ' jam lepas';
            if ($diff->i > 0) return $diff->i . ' minit lepas';
            return 'baru sahaja';
        }
    }

    // budget alert
    $sql_budget = "SELECT * FROM financial_aid WHERE financialaid_budget < 50000 AND financialaid_active = 1";
    $res_budget = mysqli_query($conn, $sql_budget);
    if ($res_budget) {
        while ($row = mysqli_fetch_assoc($res_budget)) {
            $id = 'budget_' . $row['financialaid_id'];
            if (in_array($id, $deleted_notifs)) continue;
            $notifications[] = [
                'id' => $id, 'is_read' => in_array($id, $read_notifs), 'type' => 'budget',
                'title' => 'Amaran Bajet', 'desc' => "Bajet {$row['financialaid_name']} kritikal.",
                'time' => time(), 'link' => 'laporan-permohonan.php'
            ];
        }
    }

    // fuzzy alert
    $today = date('Y-m-d');
    $sql_fuzzy = "SELECT COUNT(*) as count FROM application WHERE fuzzy_resultscore >= 0.8 AND DATE(application_date) = '$today'";
    $res_fuzzy = mysqli_query($conn, $sql_fuzzy);
    $row_fuzzy = ($res_fuzzy) ? mysqli_fetch_assoc($res_fuzzy) : null;
    if ($row_fuzzy && $row_fuzzy['count'] > 0) {
        $id = 'fuzzy_' . str_replace('-', '', $today);
        if (!in_array($id, $deleted_notifs)) {
            $notifications[] = [
                'id' => $id, 'is_read' => in_array($id, $read_notifs), 'type' => 'system',
                'title' => 'Saringan Automatik', 'desc' => "{$row_fuzzy['count']} pemohon layak hari ini.",
                'time' => time() - 3600, 'link' => 'senarai-permohonan.php?filter=high'
            ];
        }
    }

    //  ticket alert
    $sql_ticket = "SELECT t.*, a.applicant_name FROM ticket t JOIN applicant a ON t.applicant_ID = a.applicant_ID WHERE t.ticket_status = 'Baru' ORDER BY t.created_At DESC LIMIT 3";
    $res_ticket = mysqli_query($conn, $sql_ticket);
    if ($res_ticket) {
        while ($row = mysqli_fetch_assoc($res_ticket)) {
            $id = 'ticket_' . $row['ticket_ID'];
            if (in_array($id, $deleted_notifs)) continue;
            $notifications[] = [
                'id' => $id, 'is_read' => in_array($id, $read_notifs), 'type' => 'ticket',
                'title' => 'Tiket Baru', 'desc' => substr($row['applicant_name'], 0, 10) . "... menghantar tiket.",
                'time' => strtotime($row['created_At']), 'link' => 'maklum-balas.php'
            ];
        }
    }

    // process count
    foreach ($notifications as $n) { if (!$n['is_read']) $total_notif++; }
    usort($notifications, function($a, $b) { return $b['time'] - $a['time']; });
    $navbar_notifs = array_slice($notifications, 0, 5);
}

// user info logic
if (isset($_SESSION['staff_ID']) && isset($conn)) {
    $nav_staff_id = $_SESSION['staff_ID'];
    $stmtNav = $conn->prepare("SELECT staff_name, staff_roles, staff_profilePicture FROM staff WHERE staff_ID = ?");
    
    if ($stmtNav) {
        $stmtNav->bind_param("i", $nav_staff_id);
        $stmtNav->execute();
        $resNav = $stmtNav->get_result();
        
        if ($data = $resNav->fetch_assoc()) {
            $userNav = $data;
            
            // set role display
            if (stripos($userNav['staff_roles'], 'pegawaiAgensi') !== false) {
                $displayRole = "Pegawai";
            } else {
                $displayRole = "Admin";
            }

            // set profile image
            $navHasImg = !empty($userNav['staff_profilePicture']);
            $navImgPath = $navHasImg ? "../../assets/image/users/" . $userNav['staff_profilePicture'] : null;
            
            // set initial
            $navInitial = strtoupper(substr($userNav['staff_name'], 0, 1));
            
            // set avatar color
            $bgColors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#34495e'];
            $navColorIndex = strlen($userNav['staff_name']) % count($bgColors);
            $navAvatarColor = $bgColors[$navColorIndex];
        }
        $stmtNav->close();
    }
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
                    <span id="nav-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white" style="<?php echo ($total_notif > 0) ? '' : 'display:none;'; ?>">
                        <?php echo $total_notif > 9 ? '9+' : $total_notif; ?>
                    </span>
                </a>
                
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 p-0" aria-labelledby="alertsDropdown" style="width: 320px; max-height: 90vh; overflow-y: auto;">
                    <li class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">Pusat Notifikasi</h6>
                    </li>
                    <div style="max-height: 300px; overflow-y: auto;" id="nav-notif-list">
                        <?php if (empty($navbar_notifs)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-bell-slash text-muted"></i>
                                <p class="small text-muted mb-0 mt-2">Tiada notifikasi.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($navbar_notifs as $notif): 
                                $icon = 'bi-bell'; $colorClass = 'text-primary bg-primary';
                                if ($notif['type'] == 'budget') { $icon = 'bi-graph-down-arrow'; $colorClass = 'text-danger bg-danger'; }
                                elseif ($notif['type'] == 'system') { $icon = 'bi-calculator-fill'; $colorClass = 'text-success bg-success'; }
                                elseif ($notif['type'] == 'ticket') { $icon = 'bi-envelope-exclamation-fill'; $colorClass = 'text-warning bg-warning'; }
                                
                                $opacity = $notif['is_read'] ? '0.5' : '1';
                                $bg = $notif['is_read'] ? 'bg-light' : 'bg-white';
                            ?>
                            <li id="nav-item-<?php echo $notif['id']; ?>" style="opacity: <?php echo $opacity; ?>;">
                                <a class="dropdown-item d-flex align-items-start p-3 border-bottom <?php echo $bg; ?>" href="<?php echo $notif['link']; ?>">
                                    <div class="<?php echo $colorClass; ?> bg-opacity-10 rounded-circle p-2 me-3">
                                        <i class="bi <?php echo $icon; ?>"></i>
                                    </div>
                                    <div>
                                        <p class="mb-1 fw-bold small text-dark"><?php echo $notif['title']; ?></p>
                                        <p class="mb-1 small text-muted" style="white-space: normal;"><?php echo $notif['desc']; ?></p>
                                        <small class="text-primary" style="font-size: 10px;"><?php echo time_elapsed_string_nav($notif['time']); ?></small>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <li class="p-2 text-center border-top bg-light rounded-bottom">
                        <a class="dropdown-item small text-primary fw-bold" href="notifikasi.php">Lihat Semua</a>
                    </li>
                </ul>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-link p-0" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?php if ($navHasImg): ?>
                        <img src="<?php echo htmlspecialchars($navImgPath); ?>" 
                             class="rounded-circle border shadow-sm" 
                             style="height:38px; width:38px; object-fit: cover;"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        
                        <div class="rounded-circle shadow-sm align-items-center justify-content-center text-white" 
                             style="height:38px; width:38px; display: none; background-color: <?php echo $navAvatarColor; ?>; font-size: 18px; font-weight: bold;">
                             <?php echo $navInitial ?? 'U'; ?>
                        </div>
                    <?php else: ?>
                        <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white border" 
                             style="height:38px; width:38px; background-color: <?php echo $navAvatarColor; ?>; font-size: 18px; font-weight: bold;">
                            <?php echo $navInitial ?? 'U'; ?>
                        </div>
                    <?php endif; ?>
                </a>

                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 user-dropdown-menu" style="min-width: 200px;">
                    <li class="px-3 py-2">
                        <h6 class="mb-0 fw-bold text-dark text-truncate" style="max-width: 180px;">
                            <?php echo htmlspecialchars($userNav['staff_name']); ?>
                        </h6>
                        <small class="text-muted" style="font-size: 12px;">
                            <?php echo htmlspecialchars($displayRole); ?>
                        </small>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i> Profil Saya</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="#" onclick="confirmLogout()"><i class="bi bi-box-arrow-right me-2"></i> Log Keluar</a></li>
                </ul>
            </li>

        </ul>
    </div>
</nav>