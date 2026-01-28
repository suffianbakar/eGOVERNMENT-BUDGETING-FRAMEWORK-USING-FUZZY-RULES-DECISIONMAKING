<?php
include '../../includes/db_connect.php'; 

if (session_status() === PHP_SESSION_NONE) {
    // for some setups, session might not be started yet
    // session_start(); 
}

// get user name for sidebar display
if (!isset($sidebar_name)) {
    if (isset($_SESSION['staff_ID'])) {
        $sb_staff_id = $_SESSION['staff_ID'];
        
        $stmtSB = $conn->prepare("SELECT staff_name FROM staff WHERE staff_ID = ?");
        if ($stmtSB) {
            $stmtSB->bind_param("i", $sb_staff_id);
            $stmtSB->execute();
            $resSB = $stmtSB->get_result();
            
            if ($dataSB = $resSB->fetch_assoc()) {
                $sidebar_name = $dataSB['staff_name'];
            } else {
                $sidebar_name = "Pengguna Tidak Dikenali";
            }
            $stmtSB->close();
        } else {
            $sidebar_name = "Ralat DB";
        }
    } else {
        // fallback for non-logged in users
        $sidebar_name = "Pelawat"; 
    }
}
?>

<div id="sidebar" class="sidebar bg-white border-end d-flex flex-column">
  
  <div class="flex-grow-1 overflow-auto py-4">
    
    <div class="sidebar-heading">UTAMA</div>
    <a href="index.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
        <div class="icon-wrapper"><i class="bi bi-activity"></i></div>
        Papan Pemuka
    </a>

    <div class="sidebar-heading mt-4">PENTADBIR</div>
    
    <a href="pengurusan-akaun.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'pengurusan-akaun.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-grid"></i></div>
            Pengurusan Akaun
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="pengurusan-bantuan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'pengurusan-bantuan.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-kanban-fill"></i></div>
            Pengurusan Bantuan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>
    
    <a href="laporan-permohonan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'laporan-permohonan.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-envelope"></i></div>
            Laporan Permohonan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="maklum-balas.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'maklum-balas.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-chat"></i></div>
            Maklum Balas
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="pengurusan-kandungan-portal.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'pengurusan-kandungan-portal.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-newspaper"></i></div>
            Pengurusan Kandungan Portal
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="tetapan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'tetapan.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-gear-fill"></i></div>
            Tetapan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="log-aktiviti.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo basename($_SERVER['PHP_SELF']) == 'log-aktiviti.php' ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-substack"></i></div>
            Log Aktiviti
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

  </div>

  <div class="sidebar-footer bg-light border-top p-3">
    <div class="small text-muted fw-bold">Log masuk sebagai:</div>
    <div class="small fw-bold text-dark text-truncate" title="<?php echo htmlspecialchars($sidebar_name); ?>">
        <?php echo htmlspecialchars($sidebar_name); ?>
    </div>
  </div>

</div>