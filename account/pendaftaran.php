<?php
session_start();
include '../includes/db_connect.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ic_no'])) {
    $ic_no = preg_replace('/[^0-9]/', '', $_POST['ic_no']);

    if (strlen($ic_no) < 12) {
        echo json_encode(['status' => 'error', 'message' => 'Format IC tidak sah. Sila masukkan 12 digit.']);
        exit;
    }

    $query = "SELECT applicant_ID, applicant_isActive, applicant_name FROM applicant 
              WHERE REPLACE(REPLACE(applicant_ICNum, '-', ''), ' ', '') = ? LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $ic_no);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        if ($row['applicant_isActive'] == 1) {
            echo json_encode([
                'status' => 'exists', 
                'message' => 'Nombor Kad Pengenalan ini telah didaftarkan dan akaun anda aktif.'
            ]);
        } else {
            echo json_encode([
                'status' => 'available', 
                'applicant_name' => $row['applicant_name'],
                'message' => 'Rekod ditemui tetapi belum didaftarkan. Sila teruskan pengesahan pendaftaran.'
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'available', 
            'message' => 'IC sah untuk pendaftaran.'
        ]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

$soalan_list = [
    "Apakah nama haiwan peliharaan pertama anda?",
    "Di manakah anda dilahirkan?",
    "Apakah jenama kereta pertama anda?",
    "Apakah nama sekolah rendah anda?",
    "Siapakah nama hero zaman kanak-kanak anda?",
    "Apakah makanan kegemaran anda?",
    "Di manakah destinasi percutian idaman anda?"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pendaftaran Akaun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/authStyle.css"> 
</head>
<body> 

    <a href="../index.php" class="auth-header">
        <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Logo Persekutuan" style="height:40px;">
        <img src="../../assets/image/logo/logo_mybantuan.png" alt="Logo myBANTUAN" style="height:20px;">
    </a>

    <div class="auth-container">
        <div class="auth-welcome">
            <h1>Cipta Akaun Baharu</h1>
            <p>Sertai myBANTUAN untuk memohon dan menyemak status bantuan anda secara dalam talian.</p>
        </div>

        <div class="auth-form-wrapper auth-form-wrapper-register">
            <div class="card auth-card">
            
                <form id="pendaftaranForm" novalidate>
                    
                    <div class="form-step active" id="step-1">
                        <h3 class="auth-card-title text-start">Daftar Akaun Baharu</h3>
                        <p class="auth-card-text text-start">Sila masukkan maklumat asas untuk pendaftaran.</p>
                        
                        <div class="mb-3">
                            <label for="noKadPengenalan" class="form-label">No. Kad Pengenalan</label>
                            <input type="text" class="form-control" id="noKadPengenalan" placeholder="Contoh: 870101010101" maxlength="12" required>
                        </div>
                        <div class="mb-3">
                            <label for="emel" class="form-label">Alamat E-mel</label>
                            <input type="email" class="form-control" id="emel" placeholder="Contoh: emel@anda.com" required>
                        </div>

                        <div class="mb-3 d-none" id="otp-container">
                            <label for="inputOTP" class="form-label fw-bold text-primary">Masukkan Kod OTP</label>
                            <input type="text" class="form-control text-center letter-spacing-2" id="inputOTP" maxlength="6" placeholder="******">
                            <small class="text-muted">Kod OTP telah dihantar ke e-mel anda. Sila muat semula halaman jika anda tidak menerimanya.</small>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="button" class="btn btn-primary" id="btn-request-otp">Hantar Emel Pengesahan</button>
                            <button type="button" class="btn btn-success d-none" id="btn-verify-otp">Sahkan & Teruskan</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-2">
                        <h3 class="auth-card-title text-start">Frasa Keselamatan</h3>
                        <p class="auth-card-text text-start">Cipta satu frasa keselamatan unik.</p>
                        <div class="mb-3">
                            <label for="frasaKeselamatan" class="form-label">Frasa Keselamatan</label>
                            <input type="text" class="form-control" id="frasaKeselamatan" placeholder="Cth: BungaMatahariBiru" required>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary btn-prev">Kembali</button>
                            <button type="button" class="btn btn-primary btn-next">Teruskan</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-3">
                        <h3 class="auth-card-title text-start">Soalan Keselamatan</h3>
                        <p class="auth-card-text text-start">Sila pilih dan jawab 5 soalan keselamatan.</p>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="row g-3 mb-3 border-bottom pb-3">
                            <div class="col-12">
                                <label class="form-label fw-bold">Soalan <?php echo $i; ?></label>
                                <select class="form-select mb-2" name="soalan[]" required>
                                    <option value="" selected>Sila Pilih Soalan</option>
                                    <?php foreach($soalan_list as $soalan): echo "<option value='".htmlspecialchars($soalan)."'>$soalan</option>"; endforeach; ?>
                                </select>
                                <input type="text" class="form-control" name="jawapan[]" placeholder="Jawapan anda" required>
                            </div>
                        </div>
                        <?php endfor; ?>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary btn-prev">Kembali</button>
                            <button type="button" class="btn btn-primary btn-next">Teruskan</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-4">
                        <h3 class="auth-card-title text-start">Pengesahan Soalan</h3>
                        <ul class="list-group list-group-flush mb-3 text-start">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <li class="list-group-item">
                                <div class="fw-bold text-muted small">Soalan <?php echo $i; ?></div>
                                <div id="confirm-question-<?php echo $i; ?>" class="mb-1">...</div>
                                <div class="fw-bold text-success small">Jawapan: <span id="confirm-answer-<?php echo $i; ?>" class="text-dark fw-normal">...</span></div>
                            </li>
                            <?php endfor; ?>
                        </ul>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary btn-prev">Kembali</button>
                            <button type="button" class="btn btn-primary btn-next">Seterusnya</button>
                        </div>
                    </div>

                    <div class="form-step" id="step-5">
                        <h3 class="auth-card-title text-start">Cipta Kata Laluan</h3>
                        <div class="mb-3">
                            <label class="form-label">Kata Laluan</label>
                            <input type="password" class="form-control" id="kataLaluan" placeholder="Minimum 8 aksara" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pengesahan Kata Laluan</label>
                            <input type="password" class="form-control" id="pengesahanKataLaluan" required>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary btn-prev">Kembali</button>
                            <button type="button" class="btn btn-primary btn-next">Seterusnya</button> 
                        </div>
                    </div>

                    <div class="form-step" id="step-6">
                        <h3 class="auth-card-title text-start">Pengesahan Akhir</h3>
                        <div class="bg-light p-3 rounded mb-3 text-start">
                            <div class="mb-2"><small class="text-muted d-block">No. Kad Pengenalan</small><strong id="final-ic">...</strong></div>
                            <div class="mb-2"><small class="text-muted d-block">Nama Pemohon</small><strong id="final-nama">...</strong></div>
                            <div class="mb-2"><small class="text-muted d-block">Frasa Keselamatan</small><strong id="final-frasa">...</strong></div>
                        </div>
                        <div class="form-check mt-4 text-start">
                          <input class="form-check-input" type="checkbox" id="pengesahanAkhir">
                          <label class="form-check-label" for="pengesahanAkhir">Saya mengesahkan semua maklumat adalah benar.</label>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-outline-secondary btn-prev">Kembali</button>
                            <button type="button" class="btn btn-primary btn-next" id="btn-final-submit">Daftar Akaun</button> 
                        </div>
                    </div>

                    <div class="form-step" id="step-7">
                        <div class="text-center p-4">
                            <div class="success-icon mb-3 text-success" style="font-size: 3rem;"><i class="bi bi-check-circle-fill"></i></div>
                            <h3 class="auth-card-title">Pendaftaran Berjaya!</h3>
                            <div class="d-grid mt-4"><a href="log-masuk.php" class="btn btn-primary">Log Masuk</a></div>
                        </div>
                    </div>
                </form>
                <div class="mt-3 text-center"><a href="log-masuk.php" class="auth-footer-link">Kembali ke Log Masuk</a></div>
            </div> 
        </div> 
    </div> 
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/auth/pendaftaran.js"></script>
</body>
</html>