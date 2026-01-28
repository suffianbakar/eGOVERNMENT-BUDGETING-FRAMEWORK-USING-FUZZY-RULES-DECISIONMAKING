<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['staff_ID'])) {
        header("Location: ../../account/log-masuk.php?role=admin");
        exit();
    }
    include '../../includes/db_connect.php';

    $settingsFile = 'tetapan-sistem.json'; 

    function getSettings($file) {
        if (!file_exists($file)) {
            return []; 
        }
        $json = file_get_contents($file);
        return json_decode($json, true);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
        $currentSettings = getSettings($settingsFile);
        
        $newSettings = [
            "maintenance_mode" => isset($_POST['maintenance_mode']), 
            "system_name" => $_POST['system_name'],
            "fiscal_year" => $_POST['fiscal_year'],
            "session_timeout" => $_POST['session_timeout'],
            "max_login_attempts" => $_POST['max_login_attempts'],
            "smtp_host" => $_POST['smtp_host'],
            "smtp_port" => $_POST['smtp_port'],
            "smtp_email" => $_POST['smtp_email'],
            
            "smtp_password" => !empty($_POST['smtp_password']) ? $_POST['smtp_password'] : ($currentSettings['smtp_password'] ?? '')
        ];

        file_put_contents($settingsFile, json_encode($newSettings, JSON_PRETTY_PRINT));
        echo "<script>alert('Tetapan berjaya disimpan!'); window.location.href='tetapan-sistem.php';</script>";
    }

    if (isset($_POST['download_backup'])) {
        $tables = [
            'agency', 'applicant', 'application', 'content', 'dependent', 
            'financial_aid', 'fuzzy_config', 'fuzzy_rules', 'heir', 
            'security_question', 'spouse', 'staff', 'supporting_document', 
            'ticket', 'unit'
        ];
        
        
        $content = "-- Backup myBANTUAN SQL Dump\n-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($tables as $table) {
            $content .= "-- Table structure for table `$table`\n";
            $content .= "DROP TABLE IF EXISTS `$table`;\n";
            $content .= "-- (Data dump logic would go here)\n\n";
        }

        $filename = 'backup_mybantuan_' . date('Y-m-d') . '.sql';
        header('Content-Type: application/octet-stream');
        header("Content-Transfer-Encoding: Binary"); 
        header("Content-disposition: attachment; filename=\"".$filename."\""); 
        echo $content; 
        exit;
    }

    $current = getSettings($settingsFile);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Tetapan Sistem</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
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
                    <li class="breadcrumb-item active" aria-current="page">Tetapan</li>
                </ol>
            </nav>
            
            <form method="POST" action=""> 

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Tetapan Sistem</h2>
                    <p class="text-muted">Kawalan teknikal dan keselamatan bagi sistem myBANTUAN.</p>
                </div>
                <button type="submit" name="save_settings" class="btn btn-success">
                    <i class="bi bi-save me-2"></i> Simpan Semua Perubahan
                </button>
            </div>

            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="list-group shadow-sm border-0">
                        <a href="#umum" class="list-group-item list-group-item-action active py-3 fw-bold" data-bs-toggle="list">
                            <i class="bi bi-sliders me-2"></i> Umum & Penyelenggaraan
                        </a>
                        <a href="#keselamatan" class="list-group-item list-group-item-action py-3" data-bs-toggle="list">
                            <i class="bi bi-shield-lock me-2"></i> Polisi Keselamatan
                        </a>
                        <a href="#email" class="list-group-item list-group-item-action py-3" data-bs-toggle="list">
                            <i class="bi bi-envelope-paper me-2"></i> Konfigurasi Emel (SMTP)
                        </a>
                        <a href="#backup" class="list-group-item list-group-item-action py-3 text-danger" data-bs-toggle="list">
                            <i class="bi bi-database-down me-2"></i> Pangkalan Data
                        </a>
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="umum">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3">
                                    <h6 class="mb-0 fw-bold">Status Sistem</h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Mod Penyelenggaraan (Maintenance Mode)</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenanceSwitch"
                                            <?php echo ($current['maintenance_mode'] ?? false) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="maintenanceSwitch">Aktifkan Mod Penyelenggaraan</label>
                                        </div>
                                        <small class="text-muted">Jika diaktifkan, pengguna awam dan agensi tidak boleh log masuk.</small>
                                    </div>
                                    <hr>
                                    <div class="mb-3">
                                        <label class="form-label">Nama Sistem Paparan</label>
                                        <input type="text" class="form-control" name="system_name" value="<?php echo htmlspecialchars($current['system_name'] ?? 'myBANTUAN'); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tahun Kewangan Semasa</label>
                                        <select class="form-select w-25" name="fiscal_year">
                                            <option value="2025" <?php echo ($current['fiscal_year'] == '2025') ? 'selected' : ''; ?>>2025</option>
                                            <option value="2026" <?php echo ($current['fiscal_year'] == '2026') ? 'selected' : ''; ?>>2026</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="keselamatan">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3">
                                    <h6 class="mb-0 fw-bold">Dasar Keselamatan ICT</h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Tamat Tempoh Sesi (Session Timeout)</label>
                                            <select class="form-select" name="session_timeout">
                                                <option value="15" <?php echo ($current['session_timeout'] == '15') ? 'selected' : ''; ?>>15 Minit</option>
                                                <option value="30" <?php echo ($current['session_timeout'] == '30') ? 'selected' : ''; ?>>30 Minit</option>
                                                <option value="60" <?php echo ($current['session_timeout'] == '60') ? 'selected' : ''; ?>>1 Jam</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Percubaan Log Masuk Gagal</label>
                                            <select class="form-select" name="max_login_attempts">
                                                <option value="3" <?php echo ($current['max_login_attempts'] == '3') ? 'selected' : ''; ?>>3 Kali</option>
                                                <option value="5" <?php echo ($current['max_login_attempts'] == '5') ? 'selected' : ''; ?>>5 Kali</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Polisi Kata Laluan</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked disabled>
                                            <label class="form-check-label">Wajib Huruf Besar & Kecil</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" checked disabled>
                                            <label class="form-check-label">Wajib Nombor & Simbol</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="email">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3">
                                    <h6 class="mb-0 fw-bold">Konfigurasi SMTP (Notifikasi Automatik)</h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row mb-3">
                                        <div class="col-md-8">
                                            <label class="form-label">SMTP Host</label>
                                            <input type="text" class="form-control" name="smtp_host" value="<?php echo htmlspecialchars($current['smtp_host'] ?? ''); ?>" placeholder="e.g., smtp.gmail.com">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Port</label>
                                            <input type="text" class="form-control" name="smtp_port" value="<?php echo htmlspecialchars($current['smtp_port'] ?? '587'); ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Emel Penghantar (Sender Email)</label>
                                        <input type="email" class="form-control" name="smtp_email" value="<?php echo htmlspecialchars($current['smtp_email'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Kata Laluan SMTP (App Password)</label>
                                        <input type="password" class="form-control" name="smtp_password" placeholder="Biarkan kosong jika tidak mahu menukar password">
                                        <small class="text-muted">Disimpan secara local JSON. Hanya kemaskini jika perlu.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="backup">
                            <div class="card border-0 shadow-sm border-start border-4 border-danger">
                                <div class="card-body p-5 text-center">
                                    <i class="bi bi-database-check text-danger display-1 mb-3"></i>
                                    <h4>Simpanan & Pemulihan Data</h4>
                                    <p class="text-muted">Muat turun salinan penuh pangkalan data (SQL Dump).</p>
                                    
                                    <button type="submit" name="download_backup" class="btn btn-danger btn-lg">
                                        <i class="bi bi-download me-2"></i> Muat Turun Backup (Manual)
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            
            </form>

        </div>

        <?php include "../../includes/admin/footer.php"; ?>
        
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    
    </body>
</html>