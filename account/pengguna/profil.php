<?php
session_start();
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}
include '../../includes/db_connect.php'; 
$user_id = $_SESSION['user_ID'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $action = $_POST['action'] ?? '';

    // process of updating profile picture
    if ($action == 'upload_gambar' && isset($_FILES['profile_pic'])) {
        $target_dir = "../../assets/uploads/profile/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

        $file = $_FILES['profile_pic'];
        $fileName = $user_id . "_" . time() . "_" . basename($file["name"]); 
        $target_file = $target_dir . $fileName;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $check = getimagesize($file["tmp_name"]);

        if($check !== false && in_array($imageFileType, ['jpg','jpeg','png'])) {
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $sql = "UPDATE applicant SET applicant_profilePicture = ? WHERE applicant_ID = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $fileName, $user_id);
                if ($stmt->execute()) {
                    echo "<script>alert('Gambar berjaya dikemaskini!'); window.location='profil.php';</script>";
                    exit;
                }
            } else {
                echo "<script>alert('Gagal memuat naik fail.');</script>";
            }
        } else {
            echo "<script>alert('Format fail tidak sah (Hanya JPG/PNG).');</script>";
        }
    }

    // process of updating personal info
    elseif ($action == 'update_info') {
        $telefon = mysqli_real_escape_string($conn, $_POST['telefon']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);

        if (!empty($telefon) && !empty($email)) {
            $sql = "UPDATE applicant SET applicant_mobilePhone = ?, applicant_emailAddress = ? WHERE applicant_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $telefon, $email, $user_id);
            
            if ($stmt->execute()) {
                echo "<script>alert('Maklumat peribadi berjaya dikemaskini.'); window.location='profil.php';</script>";
                exit;
            } else {
                echo "<script>alert('Ralat sistem: " . $stmt->error . "');</script>";
            }
        } else {
            echo "<script>alert('Sila isi semua ruangan wajib.');</script>";
        }
    }

    // process of changing password
    elseif ($action == 'tukar_password') {
        $current_pass = $_POST['current_password'];
        $new_pass     = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        if ($new_pass !== $confirm_pass) {
            echo "<script>alert('Kata laluan baharu tidak sepadan.');</script>";
        } elseif (strlen($new_pass) < 8) {
            echo "<script>alert('Kata laluan mestilah sekurang-kurangnya 8 aksara.');</script>";
        } else {
            $stmt = $conn->prepare("SELECT applicant_password FROM applicant WHERE applicant_ID = ? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();

            if ($row && ($current_pass == $row['applicant_password'] || password_verify($current_pass, $row['applicant_password']))) {
                // if applicant using the same password
                if ($current_pass == $new_pass) {
                    echo "<script>alert('Kata laluan baharu tidak boleh sama dengan kata laluan semasa.'); window.location='profil.php';</script>";
                    exit;
                }
                
                // for update password if applicant using different password as new password
                $new_pass_hash = $new_pass; 

                $upd = $conn->prepare("UPDATE applicant SET applicant_password = ? WHERE applicant_ID = ?");
                $upd->bind_param("si", $new_pass_hash, $user_id);
                
                if ($upd->execute()) {
                    echo "<script>alert('Kata laluan berjaya ditukar!'); window.location='profil.php';</script>";
                    exit;
                }
            } else {
                echo "<script>alert('Kata laluan semasa salah.');</script>";
            }
        }
    }
}

// display user profile information
$query = "SELECT * FROM applicant WHERE applicant_ID = '$user_id' LIMIT 1";
$result = mysqli_query($conn, $query);

$profil = [
    'nama' => 'Pengguna', 'mykad' => '-', 'email' => '-', 'telefon' => '-',
    'status' => 'Tidak Aktif', 'tarikh_daftar' => '-', 'gambar' => null,
    'initial' => 'P', 'color' => '#34495e'
];

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $profil['nama']  = $row['applicant_name'];
    $profil['mykad'] = $row['applicant_ICNum'];
    $profil['email'] = $row['applicant_emailAddress'];
    $profil['telefon'] = $row['applicant_mobilePhone'] ?? $row['applicant_mobile Phone'] ?? '-';
    $profil['status'] = ($row['applicant_isActive'] == 1) ? 'Aktif' : 'Tidak Aktif';
    if (!empty($row['applicant_registeredDate'])) {
        $profil['tarikh_daftar'] = date("d M Y", strtotime($row['applicant_registeredDate']));
    }
    $profil['initial'] = strtoupper(substr($profil['nama'], 0, 1));
    $bgColors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#34495e'];
    $profil['color'] = $bgColors[strlen($profil['nama']) % count($bgColors)];
    
    $dbPic = $row['applicant_profilePicture'] ?? $row['applicant_profile Picture'] ?? '';
    if (!empty($dbPic)) $profil['gambar'] = "../../assets/uploads/profile/" . $dbPic;
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/penggunaStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/pengguna/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/pengguna/navbar.php"; ?>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Profil</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Profil</h2>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center p-5">
                            <div class="mb-4 position-relative d-inline-block">
                                <?php if ($profil['gambar']): ?>
                                    <img src="<?php echo htmlspecialchars($profil['gambar']); ?>" id="profileImagePreview" class="rounded-circle shadow-sm" style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #f8f9fa;" onerror="this.style.display='none'; document.getElementById('fbInitial').classList.remove('d-none'); document.getElementById('fbInitial').classList.add('d-flex');">
                                    <div id="fbInitial" class="rounded-circle shadow-sm d-none align-items-center justify-content-center text-white mx-auto" style="width: 150px; height: 150px; background-color: <?php echo $profil['color']; ?>; font-size: 60px; font-weight: bold; border: 4px solid #f8f9fa;">
                                        <?php echo $profil['initial']; ?>
                                    </div>
                                <?php else: ?>
                                    <img src="" id="profileImagePreview" class="rounded-circle shadow-sm d-none" style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #f8f9fa;">
                                    <div id="fbInitial" class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white mx-auto" style="width: 150px; height: 150px; background-color: <?php echo $profil['color']; ?>; font-size: 60px; font-weight: bold; border: 4px solid #f8f9fa;">
                                        <?php echo $profil['initial']; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form id="formUploadGambar" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="upload_gambar">
                                    <label for="uploadProfilePic" class="position-absolute bottom-0 end-0 bg-white text-primary border border-2 border-light shadow-sm btn btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; cursor: pointer;">
                                        <i class="bi bi-camera-fill"></i>
                                    </label>
                                    <input type="file" name="profile_pic" id="uploadProfilePic" class="d-none" accept="image/*" onchange="previewImage(this); document.getElementById('formUploadGambar').submit();">
                                </form>
                            </div>
                            
                            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($profil['nama']); ?></h4>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($profil['email']); ?></p>
                            <span class="badge <?php echo ($profil['status'] == 'Aktif') ? 'bg-success text-success' : 'bg-danger text-danger'; ?> bg-opacity-10 px-3 py-2 rounded-pill">
                                <i class="bi bi-shield-check me-1"></i> <?php echo $profil['status']; ?>
                            </span>
                            <hr>
                            <div class="row text-start mt-4">
                                <div class="col-12 mb-3">
                                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">No. MyKad</small>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($profil['mykad']); ?></div>
                                </div>
                                <div class="col-12 mb-3">
                                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Tarikh Daftar</small>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($profil['tarikh_daftar']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
                            <ul class="nav nav-tabs card-header-tabs" id="myTab" role="tablist">
                                <li class="nav-item"><button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#home-tab-pane"><i class="bi bi-person me-2"></i> Maklumat Peribadi</button></li>
                                <li class="nav-item"><button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password-tab-pane"><i class="bi bi-key me-2"></i> Tukar Kata Laluan</button></li>
                            </ul>
                        </div>
                        <div class="card-body p-4">
                            <div class="tab-content" id="myTabContent">
                                
                                <div class="tab-pane fade show active" id="home-tab-pane" tabindex="0">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_info">
                                        
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <div class="alert alert-primary d-flex align-items-center"><i class="bi bi-info-circle-fill me-2"></i><div class="small">Nama & MyKad hanya boleh ditukar oleh pentadbir.</div></div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label text-muted small">Nama Penuh</label>
                                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($profil['nama']); ?>" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label text-muted small">No. Telefon</label>
                                                <input type="text" name="telefon" class="form-control" value="<?php echo htmlspecialchars($profil['telefon']); ?>">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label text-muted small">Alamat E-mel</label>
                                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($profil['email']); ?>">
                                            </div>
                                            <div class="col-12 mt-4 text-end">
                                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i> Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                <div class="tab-pane fade" id="password-tab-pane" tabindex="0">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="tukar_password">

                                        <div class="row g-3">
                                            <div class="col-12 mt-3 mb-2"><p class="text-muted small">Kata laluan mestilah sekurang-kurangnya 8 aksara.</p></div>
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Kata Laluan Semasa</label>
                                                <input type="password" name="current_password" class="form-control" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Kata Laluan Baharu</label>
                                                <input type="password" name="new_password" class="form-control" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Sahkan Kata Laluan</label>
                                                <input type="password" name="confirm_password" class="form-control" required>
                                            </div>
                                            <div class="col-12 mt-4 text-end">
                                                <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-2"></i> Kemaskini Kata Laluan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div> 
        </div>
        <?php include "../../includes/pengguna/footer.php"; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var img = document.getElementById('profileImagePreview');
                    var initial = document.getElementById('fbInitial');
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                    img.style.display = 'block';
                    if (initial) { initial.classList.add('d-none'); initial.classList.remove('d-flex'); }
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>