<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_staff_name = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : 'Pengguna';
?>

<div id="sidebar" class="sidebar bg-white border-end d-flex flex-column">
  
  <div class="flex-grow-1 overflow-auto py-4">
    
    <div class="sidebar-heading">UTAMA</div>
    <a href="index.php" class="sidebar-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
        <div class="icon-wrapper"><i class="bi bi-activity"></i></div>
        Papan Pemuka
    </a>

    <div class="sidebar-heading mt-4">AGENSI</div>
    
    <a href="pengurusan-permohonan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo (basename($_SERVER['PHP_SELF']) == 'pengurusan-permohonan.php') ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-file"></i></div>
            Pengurusan Permohonan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    <a href="rayuan-permohonan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo (basename($_SERVER['PHP_SELF']) == 'rayuan-permohonan.php') ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-pencil"></i></div>
            Rayuan Permohonan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>
    
    <a href="laporan-permohonan.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo (basename($_SERVER['PHP_SELF']) == 'laporan-permohonan.php') ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-envelope"></i></div>
            Laporan Permohonan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

    

    <a href="maklum-balas.php" class="sidebar-link d-flex justify-content-between align-items-center <?php echo (basename($_SERVER['PHP_SELF']) == 'maklum-balas.php') ? 'active' : ''; ?>">
        <div class="d-flex align-items-center">
            <div class="icon-wrapper"><i class="bi bi-chat"></i></div>
            Maklum Balas & Aduan
        </div>
        <i class="bi bi-chevron-right sidebar-arrow"></i>
    </a>

  </div>

  <div class="sidebar-footer bg-light border-top p-3">
    <div class="small text-muted fw-bold">Log masuk sebagai:</div>
    <div class="small fw-bold text-dark text-uppercase">
        <?php echo htmlspecialchars($current_staff_name); ?>
    </div>
  </div>

</div>