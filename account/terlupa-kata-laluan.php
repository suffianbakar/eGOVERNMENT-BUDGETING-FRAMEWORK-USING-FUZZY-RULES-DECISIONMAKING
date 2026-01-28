<?php
session_start();
require_once '../includes/db_connect.php'; 

// determine role from GET parameter
$role = isset($_GET['role']) ? strtolower(htmlspecialchars($_GET['role'])) : 'pengguna';
$is_pengguna = ($role == 'pengguna');

// variables to track success or error
$success_reset = false;
$error_message = "";

// logic to handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['kataLaluan'])) {
    
    $submitted_role = $_POST['role'];
    $id_pengguna = $_POST['id_pengguna']; 
    $password_raw = $_POST['kataLaluan'];
    $password_confirm = $_POST['pengesahanKataLaluan'];

    // password validation
    if ($password_raw !== $password_confirm) {
        $error_message = "Kata laluan tidak sepadan.";
    } else {
        $new_password = $password_raw; 

        if ($submitted_role == 'pengguna') {
            $stmt = $conn->prepare("UPDATE applicant SET applicant_password = ? WHERE applicant_ICNum = ?");
            $stmt->bind_param("ss", $new_password, $id_pengguna);
            
        } else {
            $stmt = $conn->prepare("UPDATE staff SET staff_password = ? WHERE `staff IDNum` = ?");
            $stmt->bind_param("ss", $new_password, $id_pengguna);
        }

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0 || $stmt->errno == 0) {
                $success_reset = true;
            } else {
                $error_message = "Ralat: ID Pengguna tidak dijumpai.";
            }
        } else {
            $error_message = "Ralat Pangkalan Data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// setup page titles and labels based on role
if ($role == 'agensi') {
    $page_title = "Tetapan Semula Kata Laluan Agensi";
    $id_label = "ID Kakitangan / Agensi";
    $id_placeholder = "Masukkan ID Agensi anda";
} else if ($role == 'admin') {
    $page_title = "Tetapan Semula Kata Laluan Pentadbir";
    $id_label = "ID Pentadbir";
    $id_placeholder = "Masukkan ID Pentadbir anda";
} else {
    $page_title = "Tetapan Semula Kata Laluan";
    $id_label = "No Kad Pengenalan";
    $id_placeholder = "Contoh: 801010101010";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - <?php echo $page_title; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/authStyle.css"> 
    
    <style>
        .form-step { display: none; }
        .form-step.active { display: block; }
    </style>
</head>
<body>

    <a href="../index.php" class="auth-header">
        <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Logo Persekutuan" style="height:40px;">
        <img src="../../assets/image/logo/logo_mybantuan.png" alt="Logo myBANTUAN" style="height:20px;">
    </a>

    <div class="auth-container">
        <div class="auth-welcome">
            <h1>Terlupa Kata Laluan?</h1>
            <p>Sila ikuti langkah-langkah untuk menetapkan semula kata laluan anda.</p>
        </div>

        <div class="auth-form-wrapper">
            <div class="card auth-card">
                
                <form id="forgotPasswordForm" action="" method="POST">
                    
                    <input type="hidden" name="role" value="<?php echo $role; ?>">
                    <input type="hidden" id="hidden_id_pengguna" name="id_pengguna"> 
                    
                    <div class="form-step active" id="step-1">
                        <h3 class="auth-card-title text-start"><?php echo $page_title; ?></h3>
                        <?php if($error_message): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                        <p class="auth-card-text text-start">Sila masukkan ID anda untuk pengesahan.</p>
                        
                        <div class="mb-3">
                            <label for="id_pengguna" class="form-label"><?php echo $id_label; ?></label>
                            <input type="text" class="form-control" id="id_pengguna_input" placeholder="<?php echo $id_placeholder; ?>" required>
                        </div>
                        
                        <div class="d-grid mt-4">
                            <button type="button" class="btn btn-primary" onclick="goToStep2()">Seterusnya</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-2">
                        <?php if ($is_pengguna): ?>
                            <h3 class="auth-card-title text-start">Soalan Keselamatan</h3>
                            <p class="auth-card-text text-start">Sila jawab soalan berikut untuk mengesahkan identiti anda.</p>
                            
                            <div class="mb-3">
                                <label class="form-label text-muted small">Soalan 1: Apakah nama haiwan peliharaan pertama anda?</label>
                                <input type="text" class="form-control" id="jawapan1" name="jawapan1">
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small">Soalan 2: Di manakah anda dilahirkan?</label>
                                <input type="text" class="form-control" id="jawapan2" name="jawapan2">
                            </div>
                        <?php else: ?>
                            <h3 class="auth-card-title text-start">Pengesahan E-mel</h3>
                            <p class="auth-card-text text-start">Sila sahkan e-mel anda.</p>
                             <div class="alert alert-info">
                                Sistem akan menyemak ID anda di pangkalan data Staff.
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary" onclick="showStep('step-1')"><i class="bi bi-arrow-left"></i> Kembali</button>
                            
                            <?php if ($is_pengguna): ?>
                                <button type="button" class="btn btn-primary" onclick="goToStep3()">Sahkan Jawapan</button>
                            <?php else: ?>
                                <button type="button" class="btn btn-primary" onclick="goToStep3()">Seterusnya</button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-step" id="step-3">
                        <h3 class="auth-card-title text-start">Cipta Kata Laluan Baharu</h3>
                        <p class="auth-card-text text-start">Sila masukkan kata laluan baharu anda.</p>
                        
                        <div class="mb-3">
                            <label for="kataLaluan" class="form-label">Kata Laluan Baharu</label>
                            <input type="password" class="form-control" id="kataLaluan" name="kataLaluan" required>
                        </div>
                        <div class="mb-3">
                            <label for="pengesahanKataLaluan" class="form-label">Sahkan Kata Laluan Baharu</label>
                            <input type="password" class="form-control" id="pengesahanKataLaluan" name="pengesahanKataLaluan" required>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary" onclick="showStep('step-2')"><i class="bi bi-arrow-left"></i> Kembali</button>
                            <button type="submit" class="btn btn-primary">Simpan Kata Laluan</button>
                        </div>
                    </div>
                    
                    <div class="form-step" id="step-4">
                        <div class="text-center p-4">
                            <div class="success-icon mb-3" style="font-size: 3rem; color: green;">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <h3 class="auth-card-title">Berjaya!</h3>
                            <p class="auth-card-text">Kata laluan anda telah berjaya ditukar.</p>
                            <p class="small text-muted">Anda akan dialihkan ke halaman log masuk sebentar lagi...</p>
                            <div class="d-grid mt-4">
                                <a href="log-masuk.php" class="btn btn-primary">Kembali ke Log Masuk</a>
                            </div>
                        </div>
                    </div>
                </form>
                
                <a href="log-masuk.php" class="auth-footer-link">Kembali ke Log Masuk</a>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // function to show specific step
        function showStep(stepId) {
            document.querySelectorAll('.form-step').forEach(el => el.classList.remove('active'));
            document.getElementById(stepId).classList.add('active');
        }

        function goToStep2() {
            var idInput = document.getElementById('id_pengguna_input').value;
            if(idInput.trim() === "") {
                alert("Sila masukkan ID anda.");
                return;
            }
            document.getElementById('hidden_id_pengguna').value = idInput;
            showStep('step-2');
        }

        function goToStep3() {
            showStep('step-3');
        }

        <?php if ($success_reset): ?>
            document.querySelectorAll('.form-step').forEach(el => el.classList.remove('active'));
            document.getElementById('step-4').classList.add('active');
            
            setTimeout(function() {
                window.location.href = "log-masuk.php";
            }, 3000);
        <?php endif; ?>
    </script>

</body>
</html>