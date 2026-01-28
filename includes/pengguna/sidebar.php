<?php
//  get current page name
$current_page = basename($_SERVER['PHP_SELF']);

// get user name for sidebar display
$sidebarName = 'Pelawat';

// ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_ID'])) {
    if (isset($conn)) {
        $id = $_SESSION['user_ID'];
        $query = "SELECT applicant_name FROM applicant WHERE applicant_ID = '$id' LIMIT 1";
        $result = mysqli_query($conn, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $sidebarName = $row['applicant_name'];
        } else {
            $sidebarName = "Pengguna (Data Error)";
        }
    } else {
        $sidebarName = $_SESSION['user_name'] ?? "Pengguna"; 
    }
}
?>

<div id="sidebar" class="sidebar bg-white border-end d-flex flex-column">
  
  <div class="flex-grow-1 overflow-auto py-4">
    
    <div class="sidebar-heading">UTAMA</div>
    
    <a href="index.php" class="sidebar-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
        <div class="icon-wrapper"><i class="bi bi-activity"></i></div>
        Papan Pemuka
    </a>

    <div class="sidebar-heading mt-4">PENGGUNA</div>

    <?php 
        $active_permohonan = in_array($current_page, ['permohonan.php', 'buat-permohonan.php', 'butiran-permohonan.php']) ? 'active' : ''; 
    ?>
    <a href="permohonan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo $active_permohonan; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-file-earmark-text"></i></div>
            Permohonan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="maklum-balas.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo ($current_page == 'maklum-balas.php') ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-chat-dots"></i></div>
            Maklum Balas & Aduan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

  </div>

  <div class="sidebar-footer bg-light border-top p-3">
    <div class="small text-muted fw-bold">Log masuk sebagai:</div>
    <div class="small fw-bold text-dark text-truncate" title="<?php echo htmlspecialchars($sidebarName); ?>">
        <?php echo htmlspecialchars($sidebarName); ?>
    </div>
  </div>
</div>