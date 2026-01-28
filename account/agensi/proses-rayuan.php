<?php
session_start();
include '../../includes/db_connect.php';

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

$rayuan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$staff_id = $_SESSION['staff_ID'];
$error = '';
$success = '';

// get appeal details
if ($rayuan_id > 0) {
    $query = "SELECT 
                ap.applicationAppeal_ID,
                ap.applicationAppeal_date,
                ap.applicationAppeal_status,
                ap.applicationAppeal_reason, 
                ap.applicationAppeal_documentPath,
                ap.applicationAppeal_references,
                a.application_reference,
                a.application_ID,
                a.application_status as original_status,
                p.applicant_name,
                p.applicant_ICNum,
                p.applicant_mobilePhone,
                f.financialaid_name
              FROM application_appeal ap
              JOIN application a ON ap.application_ID = a.application_ID
              LEFT JOIN applicant p ON a.applicant_ID = p.applicant_ID
              JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
              WHERE ap.applicationAppeal_ID = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $rayuan_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $error = "Butiran rayuan tidak ditemui.";
        $rayuan_data = null;
    } else {
        $rayuan_data = $result->fetch_assoc();
        
        // auto-update status from 'Baru' to 'Dalam Proses' if needed
        if ($rayuan_data['applicationAppeal_status'] === 'Baru') {
            $sqlUpdateStatus = "UPDATE application_appeal SET applicationAppeal_status = 'Dalam Proses' WHERE applicationAppeal_ID = ?";
            $stmtUpdate = $conn->prepare($sqlUpdateStatus);
            $stmtUpdate->bind_param("i", $rayuan_id);
            $stmtUpdate->execute();
            $rayuan_data['applicationAppeal_status'] = 'Dalam Proses'; 
            $stmtUpdate->close();
        }
    }
    $stmt->close();
} else {
    $error = "ID Rayuan tidak sah.";
}

// handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!$rayuan_data) {
        $error = "Ralat: Rayuan tidak ditemui.";
    } else {
        $keputusan = $_POST['action']; // 'lulus' or 'tolak'
        $ulasan = trim($_POST['ulasan_agensi'] ?? '');
        $new_appeal_status = ($keputusan === 'lulus') ? 'Lulus' : 'Ditolak';

        // get staff name 
        $staff_name = "Unknown Staff";
        $q_staff = "SELECT staff_name FROM staff WHERE staff_ID = ?";
        $s_staff = $conn->prepare($q_staff);
        $s_staff->bind_param("i", $staff_id);
        $s_staff->execute();
        $res_staff = $s_staff->get_result();
        if($row_staff = $res_staff->fetch_assoc()){
            $staff_name = $row_staff['staff_name'];
        }
        $s_staff->close();

        if ($rayuan_data['applicationAppeal_status'] !== 'Lulus' && $rayuan_data['applicationAppeal_status'] !== 'Ditolak') {
            
            $conn->begin_transaction();
            $all_ok = true;

            try {
                $sql_update_appeal = "UPDATE application_appeal 
                                      SET applicationAppeal_status = ?, 
                                          applicationAppeal_processedBy = ?, 
                                          applicationAppeal_processedAt = NOW(), 
                                          applicationAppeal_remarks = ?
                                      WHERE applicationAppeal_ID = ?";
                
                $stmt_appeal = $conn->prepare($sql_update_appeal);
                // bind: Status(s), StaffName(s), Ulasan(s), ID(i)
                $stmt_appeal->bind_param("sssi", $new_appeal_status, $staff_name, $ulasan, $rayuan_id);
                
                if (!$stmt_appeal->execute()) {
                    $all_ok = false;
                    throw new Exception("Gagal mengemaskini status rayuan: " . $stmt_appeal->error);
                }
                $stmt_appeal->close();

                // update main application status if appeal is approved
                if ($all_ok && $keputusan === 'lulus') {
                    $sql_update_app = "UPDATE application SET application_status = 'Lulus' WHERE application_ID = ?";
                    $stmt_app = $conn->prepare($sql_update_app);
                    $stmt_app->bind_param("i", $rayuan_data['application_ID']);
                    if (!$stmt_app->execute()) {
                        $all_ok = false;
                        throw new Exception("Gagal mengemaskini status permohonan induk.");
                    }
                    $stmt_app->close();
                }

                if ($all_ok) {
                    $conn->commit();
                    $success = "Rayuan Berjaya " . ucfirst($new_appeal_status) . "!";
                    // Reload data
                    header("Location: proses-rayuan.php?id=$rayuan_id&status=success&msg=" . urlencode($success));
                    exit;
                } else {
                    throw new Exception("Transaksi gagal diselesaikan.");
                }

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Ralat Sistem: " . $e->getMessage();
            }
        } else {
            $error = "Rayuan ini telah selesai. Keputusan adalah " . $rayuan_data['applicationAppeal_status'];
        }
    }
}

// display success message if redirected after processing
if (isset($_GET['status']) && $_GET['status'] == 'success') {
    $success = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Proses Rayuan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/agensi/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item" ><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="rayuan-permohonan.php" class="text-decoration-none">Pengurusan Rayuan</a></li>
                    <li class="breadcrumb-item active">Butiran Rayuan</li>
                </ol>
            </nav>

            <h2 class="fw-bold mb-4">Butiran Rayuan</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger border-0 shadow-sm" role="alert">
                    <i class="bi bi-x-octagon-fill me-2"></i> <?php echo $error; ?>
                </div>
                <a href="rayuan-permohonan.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($rayuan_data): ?>
            
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-primary text-white fw-bold">
                                Butiran Rayuan & Pemohon
                            </div>
                            <div class="card-body">
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-uppercase text-muted">ID Rayuan</label>
                                        <p class="fw-bold text-primary">#<?php echo htmlspecialchars($rayuan_data['applicationAppeal_references']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-uppercase text-muted">Tarikh Rayuan</label>
                                        <p class="fw-bold"><?php echo date("d M Y h:i A", strtotime($rayuan_data['applicationAppeal_date'])); ?></p>
                                    </div>
                                </div>

                                <hr>
                                
                                <h5 class="fw-semibold">Maklumat Pemohon</h5>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label small text-uppercase text-muted">Nama</label>
                                        <p><?php echo htmlspecialchars($rayuan_data['applicant_name']); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-uppercase text-muted">No. IC</label>
                                        <p><?php echo htmlspecialchars($rayuan_data['applicant_ICNum']); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-uppercase text-muted">No. Telefon</label>
                                        <p><?php echo htmlspecialchars($rayuan_data['applicant_mobilePhone']); ?></p>
                                    </div>
                                </div>
                                
                                <h5 class="fw-semibold">Butiran Permohonan Asal</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-uppercase text-muted">ID Permohonan Asal</label>
                                        <p>#<?php echo htmlspecialchars($rayuan_data['application_reference']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-uppercase text-muted">Program Bantuan</label>
                                        <p class="fw-bold"><?php echo htmlspecialchars($rayuan_data['financialaid_name']); ?></p>
                                    </div>
                                </div>

                                <h5 class="fw-semibold mt-4">Justifikasi Rayuan</h5>
                                <div class="p-3 border rounded bg-light mb-3">
                                    <?php echo nl2br(htmlspecialchars($rayuan_data['applicationAppeal_reason'])); ?>
                                </div>

                                <?php if (!empty($rayuan_data['applicationAppeal_documentPath'])): ?>
                                    <div class="mt-4">
                                        <a href="<?php echo htmlspecialchars($rayuan_data['applicationAppeal_documentPath']); ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="bi bi-file-earmark-text me-1"></i> Lihat Dokumen Sokongan
                                        </a>
                                        <span class="text-muted small ms-3">Sila muat turun untuk semakan penuh.</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                            <div class="card-header bg-secondary text-white fw-bold">
                                Keputusan Rayuan
                            </div>
                            <div class="card-body">
                                <?php 
                                    $current_status = $rayuan_data['applicationAppeal_status'];
                                    $badge = "bg-secondary";
                                    if ($current_status == 'Baru') $badge = "bg-primary";
                                    elseif ($current_status == 'Dalam Proses') $badge = "bg-warning text-dark";
                                    elseif ($current_status == 'Lulus') $badge = "bg-success";
                                    elseif ($current_status == 'Ditolak') $badge = "bg-danger";
                                ?>
                                <p class="mb-3">
                                    Status Semasa: 
                                    <span class="badge rounded-pill <?php echo $badge; ?> px-3 py-2"><?php echo htmlspecialchars($current_status); ?></span>
                                </p>
                                
                                <?php if ($current_status == 'Lulus' || $current_status == 'Ditolak'): ?>
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle-fill me-1"></i> Rayuan ini telah diselesaikan.
                                    </div>
                                    <a href="rayuan-permohonan.php" class="btn btn-secondary w-100"><i class="bi bi-arrow-left"></i> Kembali ke Senarai</a>
                                <?php else: ?>
                                    <form method="POST" onsubmit="return confirm('Adakah anda pasti?');">
                                        <div class="mb-3">
                                            <label for="ulasan_agensi" class="form-label fw-bold">Ulasan Agensi (Pilihan)</label>
                                            <textarea class="form-control" name="ulasan_agensi" rows="3" placeholder="Nota untuk rekod dalaman..."></textarea>
                                        </div>
                                        <p class="fw-bold mt-4">Ambil Keputusan:</p>
                                        <button type="submit" name="action" value="lulus" class="btn btn-success w-100 mb-2">
                                            <i class="bi bi-check-circle-fill me-1"></i> Lulus Rayuan
                                        </button>
                                        <button type="submit" name="action" value="tolak" class="btn btn-danger w-100">
                                            <i class="bi bi-x-circle-fill me-1"></i> Tolak Rayuan
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            
            <?php endif; ?>
        </div>
        
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
    </body>
</html>