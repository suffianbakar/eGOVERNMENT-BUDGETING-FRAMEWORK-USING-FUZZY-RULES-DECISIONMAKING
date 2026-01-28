<?php
session_start();
include '../includes/db_connect.php'; 

// determine role from query parameter
$role = isset($_GET['role']) ? strtolower(htmlspecialchars($_GET['role'])) : 'pengguna';

$page_title = "Log Masuk Pengguna";
$id_label = "No. Kad Pengenalan";
$id_placeholder = "Contoh: 870101010101";

if ($role == 'agensi') {
    $page_title = "Log Masuk Agensi";
    $id_label = "ID Pengguna";
    $id_placeholder = "Masukkan ID Agensi";
} else if ($role == 'admin') {
    $page_title = "Log Masuk Pentadbir";
    $id_label = "ID Pentadbir";
    $id_placeholder = "Masukkan ID Pentadbir";
}

$show_pengguna_form = ($role == 'pengguna');
$admin_agensi_action_url = "proses-log-masuk-staff.php?role=$role"; 

// take ic from session if available (after failed login)
$last_ic = $_SESSION['last_attempt_ic'] ?? '';
unset($_SESSION['last_attempt_ic']); // clear after use
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - <?php echo $page_title; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/authStyle.css"> 

    <style>
        .frasa-box {
            background: #f0f8ff;
            border: 2px dashed #0d6efd;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        .frasa-text {
            display: block;
            font-size: 1.4rem;
            font-weight: bold;
            color: #000;
            font-style: italic;
            margin-top: 10px;
        }
        .form-step { display: none; }
        .form-step.active { display: block; animation: fadeIn 0.5s; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body>

    <a href="../index.php" class="auth-header">
        <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Logo" style="height:40px;">
        <img src="../../assets/image/logo/logo_mybantuan.png" alt="Logo" style="height:20px;">
    </a>

    <div class="auth-container">
        <div class="auth-welcome">
            <h1>Selamat Datang<br>ke myBANTUAN</h1>
            <p>Sila log masuk untuk meneruskan urusan anda.</p>
        </div>

        <div class="auth-form-wrapper">
            <div class="card auth-card">
                
                <?php if (isset($_SESSION['login_error'])): ?>
                    <div class="alert alert-danger text-center" id="php-error-alert">
                        <?php echo htmlspecialchars($_SESSION['login_error']); ?>
                    </div>
                    <?php unset($_SESSION['login_error']); ?>
                <?php endif; ?>

                <?php if ($show_pengguna_form): ?>
                <form id="penggunaLoginForm" action="proses-log-masuk-pengguna.php" method="POST">
                    
                    <div class="form-step active" id="step-1">
                        <h4 class="auth-card-title">Log Masuk Pengguna</h4>
                        
                        <div class="text-center mb-3">
                            <span class="text-muted small">Tiada Akaun?</span> 
                            <a href="pendaftaran.php" class="auth-link small">Daftar Baharu</a>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><?php echo $id_label; ?></label>
                            <input type="text" class="form-control" id="noKadPengenalan" value="<?php echo htmlspecialchars($last_ic); ?>" placeholder="<?php echo $id_placeholder; ?>" maxlength="12" required>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="button" class="btn btn-primary" id="btn-check-ic">Semak</button>
                        </div>
                    </div>
                    
                    <div class="form-step" id="step-2">
                        <h4 class="auth-card-title">Pengesahan Keselamatan</h4>
                        <p class="auth-card-text small text-center">Pastikan frasa ini milik anda.</p>

                        <div class="mb-3">
                            <label class="form-label">No. Kad Pengenalan</label>
                            <input type="text" class="form-control bg-light" id="displayIC" readonly>
                        </div>
                        
                        <div class="frasa-box">
                            <small class="text-muted text-uppercase">Frasa Keselamatan</small>
                            <span class="frasa-text" id="frasaText">Loading...</span>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-2 mt-3">
                            <button type="button" class="btn btn-outline-danger w-50" id="btn-prev-step-2">Bukan</button>
                            <button type="button" class="btn btn-primary w-50" id="btn-next-step-2">Ya, Teruskan</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-3">
                        <h4 class="auth-card-title">Masukkan Kata Laluan</h4>
                        
                        <div class="mb-3">
                            <label class="form-label">No. Kad Pengenalan</label>
                            <input type="text" class="form-control bg-light" name="ic_num" id="displayIC_final" value="<?php echo htmlspecialchars($last_ic); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label">Kata Laluan</label>
                                <a href="terlupa-kata-laluan.php" class="auth-link small">Terlupa Kata Laluan?</a>
                            </div>
                            <input type="password" class="form-control" name="password" id="kata_laluan" required autofocus>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary" id="btn-prev-step-3">Kembali</button>
                            <button type="submit" class="btn btn-primary px-4" id="btn-login-submit">Log Masuk</button> 
                        </div>
                    </div>

                </form>
                <?php endif; ?>

                <?php if (!$show_pengguna_form): ?>
                <form action="<?php echo $admin_agensi_action_url; ?>" method="POST">
                    <h4 class="auth-card-title"><?php echo $page_title; ?></h4>
                    <div class="mb-3">
                        <label class="form-label"><?php echo $id_label; ?></label>
                        <input type="text" class="form-control" name="id_pengguna" placeholder="<?php echo $id_placeholder; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kata Laluan</label>
                        <input type="password" class="form-control" name="kata_laluan" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">Log Masuk</button>
                    </div>
                </form>
                <?php endif; ?>

                <div class="text-center mt-4 pt-3 border-top">
                    <?php if ($role == 'pengguna'): ?>
                        <a href="log-masuk.php?role=agensi" class="auth-link small text-muted">Log Masuk Agensi</a> |
                        <a href="log-masuk.php?role=admin" class="auth-link small text-muted">Log Masuk Admin</a>
                    <?php else: ?>
                        <a href="log-masuk.php" class="auth-link small text-muted">Log Masuk Pengguna</a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        
        function goToStep(step) {
            $('.form-step').removeClass('active');
            $('#step-' + step).addClass('active');
        }

        // check ic and fetch frasa
        $('#btn-check-ic').click(function() {
            var ic = $('#noKadPengenalan').val().trim();
            if(!ic) { alert("Sila masukkan No. Kad Pengenalan."); return; }

            var btn = $(this);
            btn.prop('disabled', true).text('Semak...');

            $.ajax({
                url: 'proses-semak-frasa.php',
                type: 'POST',
                data: { ic_num: ic },
                dataType: 'json',
                success: function(res) {
                    if(res.status === 'success') {
                        $('#displayIC').val(res.ic_display);
                        $('#frasaText').text(res.frasa);
                        $('#displayIC_final').val(res.ic_display); 
                        
                        localStorage.setItem('login_ic', res.ic_display);
                        localStorage.setItem('login_frasa', res.frasa);

                        goToStep(2);
                    } else {
                        alert(res.message);
                    }
                },
                error: function() { alert('Ralat sistem atau sambungan internet.'); },
                complete: function() { btn.prop('disabled', false).text('Semak'); }
            });
        });

        // navigation buttons
        $('#btn-next-step-2').click(function() { goToStep(3); });
        
        $('#btn-prev-step-2').click(function() { 
            localStorage.removeItem('login_ic'); 
            goToStep(1); 
        });

        $('#btn-prev-step-3').click(function() { goToStep(2); });

        // auto recovery from previous error 
        if ($('#php-error-alert').length > 0) {
            var savedIC = localStorage.getItem('login_ic');
            var savedFrasa = localStorage.getItem('login_frasa');
            
            var phpIC = "<?php echo $last_ic; ?>";
            
            if (phpIC) {
                 $('#noKadPengenalan').val(phpIC);
                 $('#displayIC').val(phpIC);
                 $('#displayIC_final').val(phpIC);
                 goToStep(3); 
            }
            else if(savedIC && savedFrasa) {
                $('#noKadPengenalan').val(savedIC);
                $('#displayIC').val(savedIC);
                $('#displayIC_final').val(savedIC);
                $('#frasaText').text(savedFrasa);
                goToStep(3);
            }
        }
    });
    </script>
</body>
</html>