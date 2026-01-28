<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['staff_ID'])) {
        header("Location: ../../account/log-masuk.php?role=admin");
        exit();
    }
    include '../../includes/db_connect.php';

    $current_staff_id = $_SESSION['staff_ID'];

    // query data admin
    $query = "SELECT s.*, u.unit_name, a.agency_name 
            FROM staff s 
            JOIN unit u ON s.unit_ID = u.unit_ID 
            JOIN agency a ON u.agency_ID = a.agency_ID 
            WHERE s.staff_ID = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $adminData = $result->fetch_assoc();
    } else {
        $adminData = [
            'staff_name' => 'Pengguna Tidak Ditemui',
            'staff_roles' => 'Pegawai', 
            'staff_email' => '',
            'staff_IDNum' => '', 
            'staff_phoneNum' => '',
            'unit_name' => '',
            'agency_name' => '',
            'staff_profilePicture' => 'default.png', 
            'staff_signature' => '',
            'is_2fa_enabled' => 0,
            'last_Login' => 'Belum pernah log masuk'
        ];
    }

    // determine display role
    $rawRole = $adminData['staff_roles']; 

    if (stripos($rawRole, 'admin') !== false) {
        $displayRole = "Admin";
    } else {
        $displayRole = "Pegawai";
    }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Tetapan Profil</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
</head>
<body>
    <?php if(file_exists('../../includes/preloader-account.php')) include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?> 

    <div class="content" id="main-content">
        
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item" aria-current="page"><a href="profil.php" class="text-decoration-none">Profil</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tetapan Profil</li>
                </ol>
            </nav>

            <form action="kemaskini-profil.php" method="POST" enctype="multipart/form-data">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Tetapan Akaun</h2>
                    
                    <div class="d-flex gap-2"> <a href="profil.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i> Kembali
                        </a>
                        
                        <button type="submit" name="simpan_info" class="btn btn-success">
                            <i class="bi bi-save-fill me-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card border-0 shadow-sm text-center p-4 h-100">
                            <div class="position-relative d-inline-block mx-auto mb-3">
                                <?php 
                                    $picName = isset($adminData['staff_profilePicture']) ? $adminData['staff_profilePicture'] : '';
                                    $profilePic = !empty($picName) ? 
                                    "../../assets/image/users/" . $picName : 
                                    "../../assets/image/users/default-user.png";
                                ?>
                                <img id="profilePreview" src="<?php echo htmlspecialchars($profilePic); ?>" class="rounded-circle border p-1" style="width: 120px; height: 120px; object-fit: cover;">
                                
                                <label for="uploadProfile" class="btn btn-sm btn-dark position-absolute bottom-0 end-0 rounded-circle" title="Tukar Gambar" style="cursor: pointer;">
                                    <i class="bi bi-camera-fill"></i>
                                    <input type="file" id="uploadProfile" name="profile_pic" class="d-none" accept="image/*">
                                </label>
                            </div>
                            
                            <h4 class="fw-bold"><?php echo htmlspecialchars($adminData['staff_name']); ?></h4>
                            
                            <p class="text-muted mb-1"><?php echo htmlspecialchars($displayRole); ?></p>
                            
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1 rounded-pill">
                                <i class="bi bi-shield-fill-check me-1"></i> Akses <?php echo htmlspecialchars($displayRole); ?>
                            </span>

                            <div class="mt-4 text-start">
                                <hr>
                                <p class="small text-muted mb-1">Jabatan</p>
                                <p class="fw-bold">
                                    <?php echo htmlspecialchars($adminData['unit_name']); ?>, 
                                    <?php echo htmlspecialchars($adminData['agency_name']); ?>
                                </p>
                                
                                <p class="small text-muted mb-1">ID Pengguna</p>
                                <p class="fw-bold font-monospace">
                                    <?php echo isset($adminData['staff_IDNum']) ? str_pad($adminData['staff_IDNum'], 4, '0', STR_PAD_LEFT) : '-'; ?>
                                </p>

                                <p class="small text-muted mb-1">Terakhir Log Masuk</p>
                                <p class="fw-bold text-success">
                                    <i class="bi bi-clock-history"></i> 
                                    <?php echo htmlspecialchars($adminData['last_Login']); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom-0">
                                <ul class="nav nav-tabs card-header-tabs" id="profileTabs" role="tablist">
                                    <li class="nav-item">
                                        <button class="nav-link active fw-bold" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">Maklumat Peribadi</button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link fw-bold" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button">Keselamatan</button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link fw-bold" id="signature-tab" data-bs-toggle="tab" data-bs-target="#signature" type="button">Tandatangan Digital</button>
                                    </li>
                                </ul>
                            </div>

                            <div class="card-body p-4">
                                <div class="tab-content" id="profileTabsContent">
                                    
                                    <div class="tab-pane fade show active" id="info" role="tabpanel">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Nama Penuh</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($adminData['staff_name']); ?>" readonly>
                                                <small class="text-muted" style="font-size: 10px;">*Nama tidak boleh diubah (Disegerakkan dengan HRMIS)</small>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">No. ID Kakitangan</label>
                                                <input type="text" class="form-control" value="<?php echo isset($adminData['staff_IDNum']) ? $adminData['staff_IDNum'] : ''; ?>" readonly>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Emel Rasmi</label>
                                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($adminData['staff_email']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">No. Telefon Pejabat</label>
                                                <input type="text" name="phone" class="form-control" value="<?php echo isset($adminData['staff_phoneNum']) ? htmlspecialchars($adminData['staff_phoneNum']) : ''; ?>" placeholder="Contoh: 03-8888 1234">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tab-pane fade" id="security" role="tabpanel">
                                        
                                        <h6 class="fw-bold mb-3">Tukar Kata Laluan</h6>
                                        <div class="mb-4 border-bottom pb-4">
                                            <div class="mb-3">
                                                <label class="form-label">Kata Laluan Semasa</label>
                                                <input type="password" name="current_password" class="form-control">
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="form-label">Kata Laluan Baru</label>
                                                    <input type="password" name="new_password" class="form-control">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Sahkan Kata Laluan</label>
                                                    <input type="password" name="confirm_password" class="form-control">
                                                </div>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold mb-3 text-primary">Pengesahan Dua Faktor (2FA)</h6>
                                        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded border">
                                            <div>
                                                <p class="mb-0 fw-bold">Aktifkan 2FA (Email OTP)</p>
                                                <small class="text-muted">Kod keselamatan akan dihantar ke emel rasmi setiap kali log masuk.</small>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="2fa_status" id="flexSwitchCheckChecked" value="1" 
                                                <?php echo (isset($adminData['is_2fa_enabled']) && $adminData['is_2fa_enabled'] == 1) ? 'checked' : ''; ?>>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tab-pane fade" id="signature" role="tabpanel">
                                        <div class="alert alert-info d-flex align-items-center" role="alert">
                                            <i class="bi bi-info-circle-fill me-3 fs-4"></i>
                                            <div>
                                                Tandatangan ini akan digunakan secara automatik pada <strong>Surat Kelulusan</strong> dan <strong>Laporan Rasmi</strong>.
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Muat Naik Tandatangan (Format .PNG Transparent)</label>
                                            <input type="file" name="signature_file" class="form-control" accept="image/png">
                                        </div>

                                        <div class="p-4 border rounded text-center bg-light">
                                            <p class="text-muted small mb-2">Pratonton Semasa:</p>
                                            
                                            <?php if (!empty($adminData['staff_signature'])): ?>
                                                <img src="../../assets/image/signatures/<?php echo htmlspecialchars($adminData['staff_signature']); ?>" style="height: 60px; opacity: 0.9;">
                                            <?php else: ?>
                                                <p class="text-muted fst-italic">Tiada tandatangan dimuat naik.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm mt-4">
                            <div class="card-header bg-white py-3">
                                <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Log Aktiviti Akaun</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0" style="font-size: 0.9rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">Aktiviti</th>
                                            <th>Tarikh/Masa</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="ps-4">Log Masuk Terkini</td>
                                            <td><?php echo htmlspecialchars($adminData['last_Login']); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="ps-4">Kemas kini Profil</td>
                                            <td>-</td>
                                        </tr>
                                    </tbody>
                                </table>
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
    <script>
        document.getElementById('uploadProfile').addEventListener('change', function(event) {
        const file = event.target.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                document.getElementById('profilePreview').src = e.target.result;
            }
            
            reader.readAsDataURL(file);
        }
    });
    </script>
    
    </body>
</html>