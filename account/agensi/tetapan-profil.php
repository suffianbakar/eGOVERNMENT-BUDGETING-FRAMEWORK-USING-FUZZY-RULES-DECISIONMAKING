<?php
session_start();
include '../../includes/db_connect.php';

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

$staff_id = $_SESSION['staff_ID'];
$msg = "";
$msg_type = "";

// get detail staff from database
if (isset($_POST['simpan_info'])) {
    $name  = trim($_POST['staff_name']);
    $email = trim($_POST['staff_email']);
    $phone = trim($_POST['staff_phone']);

    $sql = "UPDATE staff SET staff_name = ?, staff_email = ?, `staff_phoneNum` = ? WHERE staff_ID = ?";
    
    // try fallback for column with space
    try {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $name, $email, $phone, $staff_id);
        if ($stmt->execute()) {
            echo "<script>
                    alert('Maklumat peribadi berjaya dikemaskini.');
                    window.location.href = 'profil.php';
                </script>";
        } else {
            throw new Exception($conn->error);
        }
    } catch (Exception $e) {
        echo "<script>
                    alert('RALAT: " . $conn->error . "');
                    window.history.back(); // Kembali ke belakang
                </script>";
    }
}

// change password
if (isset($_POST['simpan_password'])) {
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $pass_sah  = $_POST['pass_sah'];

    // take password from database
    $q = $conn->query("SELECT staff_password FROM staff WHERE staff_ID = $staff_id");
    $row = $q->fetch_assoc();
    $current_db_pass = $row['staff_password'];

    // check old password
    $is_valid_old = false;
    if (password_verify($pass_lama, $current_db_pass)) {
        $is_valid_old = true;
    } elseif ($pass_lama == $current_db_pass) {
        $is_valid_old = true;
    }

    if ($is_valid_old) {
        if ($pass_baru === $pass_sah) {
            // new hash password
            $new_hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE staff SET staff_password = ? WHERE staff_ID = ?");
            $stmt->bind_param("si", $new_hash, $staff_id);
            
            if ($stmt->execute()) {
                echo "<script>
                    alert('Kata laluan berjaya ditukar. Sila log masuk semula nanti.');
                    window.location.href = 'profil.php';
                </script>";
            } else {
                echo "<script>
                    alert('Gagal menukar kata laluan.');
                    window.history.back(); // Kembali ke belakang
                </script>"; 
            }
        } else {
            echo "<script>
                    alert('Kata laluan baru tidak sepadan dengan pengesahan.');
                    window.history.back(); // Kembali ke belakang
                </script>";
        }
    } else {
        echo "<script>
                    alert('Kata laluan semasa salah.');
                    window.history.back(); // Kembali ke belakang
                </script>";
    }
}

// change profile picture
if (isset($_POST['simpan_gambar'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "../../assets/image/users/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

        $file_ext = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
        $new_filename = "profile_" . $staff_id . "_" . time() . "." . $file_ext;
        $target_file = $target_dir . $new_filename;

        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                
                $sql_pic = "UPDATE staff SET `staff_profilePicture` = ? WHERE staff_ID = ?";

                try {
                    $stmt = $conn->prepare($sql_pic);
                    $stmt->bind_param("si", $new_filename, $staff_id);
                    $stmt->execute();
                    echo "<script>
                                alert('Gambar profil berjaya dikemaskini');
                                window.location.href = 'profil.php';
                            </script>";
                } catch (Exception $e) {
                    $sql_pic_alt = "UPDATE staff SET `staff_profile Picture` = ? WHERE staff_ID = ?";
                    $stmt = $conn->prepare($sql_pic_alt);
                    $stmt->bind_param("si", $new_filename, $staff_id);
                    $stmt->execute();
                    echo "<script>
                                alert('Gambar profil berjaya dikemaskini');
                                window.location.href = 'profil.php';
                            </script>";
                }

            } else {
                echo "<script>
                                alert('Gagal memuat naik fail.');
                                window.history.back();
                            </script>";
            }
        } else {
            echo "<script>
                                alert('Hanya format JPG, PNG & GIF dibenarkan.');
                                window.history.back();
                            </script>";
        }
    }
}

// fetching data staff
$query = "SELECT s.*, u.unit_name, a.agency_name 
          FROM staff s 
          LEFT JOIN unit u ON s.unit_ID = u.unit_ID 
          LEFT JOIN agency a ON u.agency_ID = a.agency_ID 
          WHERE s.staff_ID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();

$result = $stmt->get_result(); 

if ($result->num_rows > 0) {
    $pegawaiData = $result->fetch_assoc();
} else {
    $pegawaiData = [
        'staff_name' => 'Pengguna Tidak Ditemui',
        'staff_roles' => 'Pegawai', 
        'staff_email' => '',
        'staff IDNum' => '',           
        'staff_phoneNum' => '',         
        'unit_name' => 'Tidak Diketahui',
        'agency_name' => 'Tidak Diketahui',
        'staff_profile Picture' => '', 
        'staff_profilePicture' => '', 
        'last_Login' => ''
    ];
}

// array to variables
$nama      = $pegawaiData['staff_name'];
$email     = $pegawaiData['staff_email'];
$phone     = $pegawaiData['staff_phoneNum'] ?? ''; 
$IC_Num     = $pegawaiData['staff_ICNum'] ?? ''; 
$id_sistem = $pegawaiData['staff_IDNum'] ?? '-';  
$unit      = $pegawaiData['unit_name'];
$agensi    = $pegawaiData['agency_name'];

$rawRole = $pegawaiData['staff_roles']; 

if (stripos($rawRole, 'pegawaiAgensi') !== false) {
    $displayRole = "Pegawai";
} else {
    $displayRole = "Admin";
}
    
// photo logic
$img_db = $pegawaiData['staff_profile Picture'] ?? $pegawaiData['staff_profilePicture'] ?? '';

$pic_path = !empty($img_db) ? "../../assets/image/users/" . $img_db : "../../assets/image/users/default-user.png";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Tetapan Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="profil.php" class="text-decoration-none">Profil Saya</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tetapan Profil</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Tetapan Profil</h2>
                <a href="profil.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i> Kembali
                </a>
            </div>

            <?php if ($msg): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="list-group list-group-flush">
                            <a class="list-group-item list-group-item-action active fw-bold py-3" id="list-info-list" data-bs-toggle="list" href="#list-info" role="tab">
                                <i class="bi bi-person-gear me-2"></i> Maklumat Asas
                            </a>
                            <a class="list-group-item list-group-item-action py-3" id="list-pass-list" data-bs-toggle="list" href="#list-pass" role="tab">
                                <i class="bi bi-key me-2"></i> Kata Laluan
                            </a>
                            <a class="list-group-item list-group-item-action py-3" id="list-pic-list" data-bs-toggle="list" href="#list-pic" role="tab">
                                <i class="bi bi-image me-2"></i> Gambar Profil
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <div class="tab-content" id="nav-tabContent">
                                
                                <div class="tab-pane fade show active" id="list-info" role="tabpanel">
                                    <h5 class="fw-bold mb-4 text-primary">Edit Maklumat Peribadi</h5>
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Penuh</label>
                                            <input type="text" name="staff_name" class="form-control bg-light" value="<?php echo htmlspecialchars($nama); ?>" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Nombor Kad Pengenalan</label>
                                            <input type="text" name="staff_name" class="form-control bg-light" value="<?php echo htmlspecialchars($IC_Num); ?>" readonly>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">ID Sistem</label>
                                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($id_sistem); ?>" readonly>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Peranan</label>
                                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($displayRole); ?>" readonly>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">E-mel Rasmi</label>
                                                <input type="email" name="staff_email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">No. Telefon</label>
                                                <input type="text" name="staff_phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" placeholder="Cth: 012-3456789">
                                            </div>
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label">Unit / Agensi (Readonly)</label>
                                            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($unit . ' - ' . $agensi); ?>" readonly>
                                            <div class="form-text">Sila hubungi Admin Kementerian jika maklumat Unit/Agensi salah.</div>
                                        </div>
                                        <button type="submit" name="simpan_info" class="btn btn-primary"><i class="bi bi-save me-2"></i> Simpan Perubahan</button>
                                    </form>
                                </div>

                                <div class="tab-pane fade" id="list-pass" role="tabpanel">
                                    <h5 class="fw-bold mb-4 text-primary">Tukar Kata Laluan</h5>
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Kata Laluan Semasa</label>
                                            <input type="password" name="pass_lama" class="form-control" required>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Kata Laluan Baru</label>
                                                <input type="password" name="pass_baru" class="form-control" required minlength="6">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Sahkan Kata Laluan Baru</label>
                                                <input type="password" name="pass_sah" class="form-control" required minlength="6">
                                            </div>
                                        </div>
                                        <button type="submit" name="simpan_password" class="btn btn-warning text-dark"><i class="bi bi-shield-lock me-2"></i> Kemaskini Kata Laluan</button>
                                    </form>
                                </div>

                                <div class="tab-pane fade" id="list-pic" role="tabpanel">
                                    <h5 class="fw-bold mb-4 text-primary">Tukar Gambar Profil</h5>
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="text-center mb-4">
                                            <img src="<?php echo $pic_path; ?>" class="rounded-circle border p-1 shadow-sm" style="width: 150px; height: 150px; object-fit: cover;">
                                            <p class="text-muted mt-2 small">Gambar Semasa</p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Muat Naik Gambar Baru</label>
                                            <input type="file" name="profile_pic" class="form-control" accept="image/*" required>
                                            <div class="form-text">Format: JPG, PNG, GIF. Saiz maks: 2MB.</div>
                                        </div>
                                        <button type="submit" name="simpan_gambar" class="btn btn-success"><i class="bi bi-upload me-2"></i> Muat Naik</button>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
</body>
</html>