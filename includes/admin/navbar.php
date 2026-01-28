<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!isset($conn)) {
    include_once __DIR__ . '/../../includes/db_connect.php'; 
}

// helper for time elapsed string (short form for navbar)
if (!function_exists('time_elapsed_string_nav')) {
    function time_elapsed_string_nav($datetime) {
        try {
            $now = new DateTime;
            $ago = new DateTime($datetime);
            $diff = $now->diff($ago);
        } catch (Exception $e) {
            return 'Ralat masa';
        }

        $string = [
            'y' => 'thn', 
            'm' => 'bln', 
            'w' => 'mgg', 
            'd' => 'hr',  
            'h' => 'j',   
            'i' => 'm', 
            's' => 's',
        ];
        
        foreach ($string as $k => $v) {
            if ($k === 'w') {
                $weeks = floor($diff->d / 7);
                if ($weeks) {
                    return $weeks . $v . ' lepas';
                }
                continue; 
            }
            
            if ($diff->$k) {
                if ($k === 'd' && floor($diff->d / 7) > 0) {
                     continue; 
                }

                return $diff->$k . $v . ' lepas';
            }
        }

        return 'baru saja';
    }
}

// user data untuk navbar
$userNav = [
    'staff_name' => 'Pengguna',
    'staff_roles' => 'Pelawat',
    'staff_profilePicture' => null
];
$displayRole = "Pelawat";
$navHasImg = false;
$navImgPath = null;
$navInitial = "U";
$navAvatarColor = '#34495e';

if (isset($_SESSION['staff_ID']) && isset($conn)) {
    $nav_staff_id = $_SESSION['staff_ID'];
    $stmtNav = $conn->prepare("SELECT staff_name, staff_roles, staff_profilePicture FROM staff WHERE staff_ID = ?");
    
    if ($stmtNav) {
        $stmtNav->bind_param("i", $nav_staff_id);
        $stmtNav->execute();
        $resNav = $stmtNav->get_result();
        
        if ($data = $resNav->fetch_assoc()) {
            $userNav = $data;
            // role logic
            $displayRole = (stripos($userNav['staff_roles'], 'admin') !== false) ? "Admin" : "Pegawai";
            // image logic
            $navHasImg = !empty($userNav['staff_profilePicture']);
            $navImgPath = $navHasImg ? "../../assets/image/users/" . $userNav['staff_profilePicture'] : null;
            // avatar logic
            $navInitial = strtoupper(substr($userNav['staff_name'], 0, 1));
            $bgColors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#34495e'];
            $navAvatarColor = $bgColors[strlen($userNav['staff_name']) % count($bgColors)];
        }
        $stmtNav->close();
    }
}

// fetch notifications for navbar
$nav_notifications = [];
$read_list = isset($_SESSION['read_notifications']) ? $_SESSION['read_notifications'] : [];

// ticket, agency, budget notifications
// ticket
$sql_nav_ticket = "SELECT t.ticket_ID, t.ticket_subject, t.created_At FROM ticket t WHERE t.ticket_status != 'Closed' ORDER BY t.created_At DESC LIMIT 3";
$res_nav_ticket = $conn->query($sql_nav_ticket);
if ($res_nav_ticket) {
    while($row = $res_nav_ticket->fetch_assoc()) {
        if (in_array('ticket-' . $row['ticket_ID'], $read_list)) continue;
        $nav_notifications[] = [
            'type' => 'ticket',
            'title' => 'Tiket: ' . substr(htmlspecialchars($row['ticket_subject']), 0, 25) . '...',
            'time' => $row['created_At'],
            'link' => 'sokongan.php?id=' . $row['ticket_ID']
        ];
    }
}
// agency
$sql_nav_agency = "SELECT agency_ID, agency_name FROM agency ORDER BY agency_ID DESC LIMIT 2";
$res_nav_agency = $conn->query($sql_nav_agency);
if ($res_nav_agency) {
    while($row = $res_nav_agency->fetch_assoc()) {
        if (in_array('agency-' . $row['agency_ID'], $read_list)) continue;
        $nav_notifications[] = [
            'type' => 'agency',
            'title' => 'Daftar: ' . substr(htmlspecialchars($row['agency_name']), 0, 25),
            'time' => date('Y-m-d H:i:s'), 
            'link' => 'notifikasi.php' 
        ];
    }
}
// budget
$sql_nav_budget = "SELECT f.financialaid_ID, f.financialaid_name, f.financialaid_budget, COALESCE(SUM(app.application_amount), 0) as total_used
                   FROM financial_aid f
                   LEFT JOIN application app ON f.financialaid_ID = app.financialaid_ID AND (app.application_status = 'Approved' OR app.application_status = 'Lulus') 
                   WHERE f.financialaid_active = 1 GROUP BY f.financialaid_ID
                   HAVING f.financialaid_budget > 0 AND (total_used / f.financialaid_budget) >= 0.75 LIMIT 2";
$res_nav_budget = $conn->query($sql_nav_budget);
if ($res_nav_budget) {
    while($row = $res_nav_budget->fetch_assoc()) {
        if (in_array('budget-' . $row['financialaid_ID'], $read_list)) continue;
        $nav_notifications[] = [
            'type' => 'budget',
            'title' => 'Amaran Bajet: ' . substr(htmlspecialchars($row['financialaid_name']), 0, 20),
            'time' => date('Y-m-d H:i:s'),
            'link' => 'pengurusan-bantuan.php'
        ];
    }
}

// sort and limit
usort($nav_notifications, function($a, $b) {
    return strtotime($b['time']) - strtotime($a['time']);
});
$nav_total_unread = count($nav_notifications);
$nav_display_list = array_slice($nav_notifications, 0, 5);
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
            <!-- alert dropdown -->
            <li class="nav-item dropdown">
                <a class="nav-link position-relative p-2" href="#" id="alertsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell fs-5 text-secondary"></i>
                    
                    <?php if ($nav_total_unread > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white">
                            <?php echo $nav_total_unread > 9 ? '9+' : $nav_total_unread; ?>
                            <span class="visually-hidden">unread messages</span>
                        </span>
                    <?php endif; ?>
                </a>
                
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 p-0" aria-labelledby="alertsDropdown" style="width: 320px; max-height: 90vh; overflow-y: auto;">
                    <li class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">Notifikasi</h6>
                        <small class="text-muted cursor-pointer" onclick="markAllReadNav()">Tanda baca</small>
                    </li>

                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($nav_display_list)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-bell-slash text-muted fs-4"></i>
                                <p class="text-muted small mt-2 mb-0">Tiada notifikasi baru</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($nav_display_list as $navNotif): ?>
                                <?php 
                                    $navIcon = 'bi-bell'; $navColor = 'text-primary'; $navBg = 'bg-primary';
                                    if ($navNotif['type'] == 'budget') { $navIcon = 'bi-graph-down-arrow'; $navColor = 'text-danger'; $navBg = 'bg-danger'; }
                                    elseif ($navNotif['type'] == 'agency') { $navIcon = 'bi-building'; $navColor = 'text-success'; $navBg = 'bg-success'; }
                                    elseif ($navNotif['type'] == 'ticket') { $navIcon = 'bi-ticket-detailed'; $navColor = 'text-primary'; $navBg = 'bg-primary'; }
                                ?>
                                <li>
                                    <a class="dropdown-item d-flex align-items-start p-3 border-bottom" href="<?php echo $navNotif['link']; ?>">
                                        <div class="<?php echo $navBg; ?> bg-opacity-10 <?php echo $navColor; ?> rounded-circle p-2 me-3" style="width: 35px; height: 35px; display:flex; align-items:center; justify-content:center;">
                                            <i class="bi <?php echo $navIcon; ?>"></i>
                                        </div>
                                        <div class="w-100">
                                            <div class="d-flex justify-content-between">
                                                <p class="mb-1 fw-bold small text-dark"><?php echo $navNotif['title']; ?></p>
                                            </div>
                                            <small class="text-muted d-block" style="font-size: 11px;">
                                                <?php echo time_elapsed_string_nav($navNotif['time']); ?>
                                            </small>
                                        </div>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <li class="p-2 text-center border-top bg-light rounded-bottom">
                        <a class="dropdown-item small text-primary fw-bold" href="notifikasi.php">Lihat Semua Notifikasi</a>
                    </li>
                </ul>
            </li>

            <!-- user profile dropdown -->
            <li class="nav-item dropdown">
                <a class="nav-link p-0" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?php if ($navHasImg): ?>
                        <img src="<?php echo htmlspecialchars($navImgPath); ?>" 
                             class="rounded-circle border shadow-sm" 
                             style="height:38px; width:38px; object-fit: cover;"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        
                        <div class="rounded-circle shadow-sm align-items-center justify-content-center text-white" 
                             style="height:38px; width:38px; display: none; background-color: <?php echo $navAvatarColor; ?>; font-size: 18px; font-weight: bold;">
                             <?php echo $navInitial; ?>
                        </div>
                    <?php else: ?>
                        <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white border" 
                             style="height:38px; width:38px; background-color: <?php echo $navAvatarColor; ?>; font-size: 18px; font-weight: bold;">
                            <?php echo $navInitial; ?>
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
                    <li><a class="dropdown-item text-danger" href="" onclick="confirmLogout()"><i class="bi bi-box-arrow-right me-2"></i> Log Keluar</a></li>
                </ul>
            </li>

        </ul>
    </div>
</nav>

<script>
        function markAllReadNav() {
            if(confirm('Tanda semua sebagai dibaca?')) {
                const formData = new FormData();
                formData.append('action', 'mark_all_read');
                let path = 'notifikasi.php'; 
                window.location.href = 'notifikasi.php?mark_all=true'; 
            }
        }
</script>