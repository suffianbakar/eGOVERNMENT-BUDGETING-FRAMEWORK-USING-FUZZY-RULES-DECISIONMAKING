<?php
// get token from URL
$token = isset($_GET['token']) ? htmlspecialchars($_GET['token']) : '';
$is_token_valid = false;

// token validation logic (example: check against database or predefined value)
// for demonstration, we assume a simple check
if ($token === '12345ABCDE') {
    $is_token_valid = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Cipta Kata Laluan Baharu</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="../../assets/css/authStyle.css"> 
</head>
<body>

    <div class="auth-header">
        <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Logo Persekutuan" style="height:40px;">
        <img src="../../assets/image/logo/logo_mybantuan.png" alt="Logo myBANTUAN" style="height:20px;">
    </div>

    <div class="auth-container">
        
        <div class="auth-welcome">
            <h1>Tetapan Semula Kata Laluan</h1>
            <p>Sila cipta kata laluan baharu yang selamat untuk akaun anda.</p>
        </div>

        <div class="auth-form-wrapper">
            <div class="card auth-card">
                
                <?php if ($is_token_valid): ?>
                    <form id="resetForm" action="proses-simpan-katalaluan.php" method="POST">
                        <h3 class="auth-card-title text-start">Cipta Kata Laluan Baharu</h3>
                        <p class="auth-card-text text-start">Sila masukkan kata laluan baharu anda.</p>
                        
                        <input type="hidden" name="token" value="<?php echo $token; ?>">
                        
                        <div class="mb-3">
                            <label for="kataLaluan" class="form-label">Kata Laluan Baharu</label>
                            <input type="password" class="form-control" id="kataLaluan" name="kataLaluan" required>
                        </div>
                        <div class="mb-3">
                            <label for="pengesahanKataLaluan" class="form-label">Sahkan Kata Laluan Baharu</label>
                            <input type="password" class="form-control" id="pengesahanKataLaluan" name="pengesahanKataLaluan" required>
                        </div>
                        
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary">Simpan Kata Laluan</button>
                        </div>
                    </form>
                
                <?php else: ?>
                    <div class="text-center">
                        <h3 class="auth-card-title text-danger">Pautan Tidak Sah</h3>
                        <p class="auth-card-text">Pautan tetapan semula kata laluan ini mungkin telah luput, tidak sah, atau telah digunakan.</p>
                        <i class="bi bi-x-circle-fill text-danger" style="font-size: 4rem;"></i>
                        <div class="d-grid mt-4">
                            <a href="lupa-katalaluan.php" class="btn btn-outline-primary">Minta Pautan Baharu</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <a href="log-masuk.php" class="auth-footer-link">Kembali ke Log Masuk</a>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>