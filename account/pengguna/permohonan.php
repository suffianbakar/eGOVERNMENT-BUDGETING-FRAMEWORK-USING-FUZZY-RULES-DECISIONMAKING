<?php
session_start();

// check login status
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

include '../../includes/db_connect.php'; 

// ensure user ID is set
$user_id = $_SESSION['user_ID'];
$message = ""; // variable for status messages

// appeal process handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hantar_rayuan'])) {
    $app_id = $_POST['app_id'];
    $reason = trim($_POST['rayuan_reason']);
    $status = 'Baru';
    $date   = date("Y-m-d H:i:s");
    
    // 1. Dapatkan financialAid_code DAHULU sebelum insert
    $sqlGetAidCode = "SELECT f.financialaid_code FROM application a 
                      JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID 
                      WHERE a.application_ID = ?";
    $stmtCode = $conn->prepare($sqlGetAidCode);
    $stmtCode->bind_param("i", $app_id);
    $stmtCode->execute();
    $resultCode = $stmtCode->get_result();
    $rowCode = $resultCode->fetch_assoc();
    $financialAidCode = $rowCode['financialaid_code'] ?? 'RAYUAN'; // default value
    $stmtCode->close();
    
    // handling file upload
    $uploadDir = "../../assets/uploads/rayuan/";
    // ensure file exist
    if (!file_exists($uploadDir)) { mkdir($uploadDir, 0777, true); }

    $fileName = basename($_FILES["rayuan_doc"]["name"]);
    $targetFilePath = $uploadDir . time() . "_" . $fileName;
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
    $allowTypes = array('jpg','png','jpeg','pdf','doc','docx');

    // check if appeal are existing already
    $sqlCheckAppeal = "SELECT applicationAppeal_ID FROM application_appeal WHERE application_ID = ?";
    $stmtCheck = $conn->prepare($sqlCheckAppeal);
    $stmtCheck->bind_param("i", $app_id);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();
    
    if ($resultCheck->num_rows > 0) {
        $message = "<div class='alert alert-danger alert-dismissible fade show'>**Gagal:** Rayuan untuk permohonan ini telah pun wujud. Anda tidak boleh menghantar rayuan kedua. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif (!empty($fileName) && in_array($fileType, $allowTypes)) {
        if (move_uploaded_file($_FILES["rayuan_doc"]["tmp_name"], $targetFilePath)) {
            // insert appeal record
            $sqlRayuan = "INSERT INTO application_appeal 
                          (application_ID, applicationAppeal_date, applicationAppeal_reason, applicationAppeal_documentPath, applicationAppeal_status) 
                          VALUES (?, ?, ?, ?, ?)";
            
            $stmtRayuan = $conn->prepare($sqlRayuan);
            $stmtRayuan->bind_param("issss", $app_id, $date, $reason, $targetFilePath, $status);
            
            if ($stmtRayuan->execute()) {
                // get id of newly inserted appeal
                $newAppealId = $conn->insert_id;
                
                // create and update appeal reference
                $appealReference = $financialAidCode . "-" . $newAppealId;
                
                $sqlUpdateRef = "UPDATE application_appeal SET applicationAppeal_references = ? WHERE applicationAppeal_ID = ?";
                $stmtUpdateRef = $conn->prepare($sqlUpdateRef);
                $stmtUpdateRef->bind_param("si", $appealReference, $newAppealId);
                $stmtUpdateRef->execute();
                $stmtUpdateRef->close();

                $message = "<div class='alert alert-success alert-dismissible fade show'>Rayuan **" . htmlspecialchars($appealReference) . "** berjaya dihantar dan akan diproses. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $message = "<div class='alert alert-danger'>Ralat pangkalan data (INSERT): " . $conn->error . "</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Gagal memuat naik fail.</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Sila muat naik fail sokongan (PDF, JPG, PNG, DOC).</div>";
    }
    $stmtCheck->close();
}

// application list fetching
$query = "SELECT 
             a.application_ID, 
             a.application_date, 
             a.application_status, 
             a.application_reference,
             a.application_comment, 
             a.fuzzy_result, 
             f.financialaid_name, 
             p.applicant_name,
             aa.applicationAppeal_ID,
             aa.applicationAppeal_references,
             aa.applicationAppeal_date,
             aa.applicationAppeal_reason,
             aa.applicationAppeal_documentPath,
             aa.applicationAppeal_status
             FROM application a
             LEFT JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
             LEFT JOIN applicant p ON a.applicant_ID = p.applicant_ID
             LEFT JOIN application_appeal aa ON a.application_ID = aa.application_ID
             WHERE a.applicant_ID = ?
             ORDER BY a.application_date DESC"; 

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$senarai_permohonan = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $senarai_permohonan[] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Sejarah Permohonan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/penggunaStyle.css">
    <style>
        .table-bg-white { background-color: white !important; }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/pengguna/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/pengguna/navbar.php"; ?>

        <div class="container-fluid p-5">
            <?php echo $message; ?>

            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Permohonan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Permohonan</h2>
                    <p class="text-muted">Senarai dan status permohonan bantuan terdahulu.</p>
                </div>
                <a href="buat-permohonan.php" class="btn btn-primary shadow-sm">
                    <i class="bi bi-plus-circle me-2"></i> Permohonan Baru
                </a>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 bg-white">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="width: 50px;">No.</th>
                                    <th>ID Permohonan</th>
                                    <th>Jenis Bantuan</th>
                                    <th>Tarikh Mohon</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($senarai_permohonan) > 0): ?>
                                    <?php 
                                    $no = 1; 
                                    foreach($senarai_permohonan as $row): 
                                    ?>
                                        <?php 
                                            $date = !empty($row['application_date']) ? date("d M Y", strtotime($row['application_date'])) : "-";
                                            $displayID = $row['application_reference']; 
                                            $realID = $row['application_ID']; 
                                            
                                            $rawStatus = $row['application_status']; 
                                            $displayStatus = "Dalam Proses"; 
                                            $badgeClass = 'bg-warning text-dark';
                                            $iconClass = 'bi-hourglass-split';
                                            $isGagal = false;
                                            $isLulus = false;

                                            $statusLower = strtolower($rawStatus);
                                            
                                            // status logic
                                            if ($rawStatus == 2 || strpos($statusLower, 'lulus') !== false) {
                                                $displayStatus = "Lulus";
                                                $badgeClass = 'bg-success';
                                                $iconClass = 'bi-check-circle-fill';
                                                $isLulus = true;
                                            } elseif ($rawStatus == 3 || strpos($statusLower, 'gagal') !== false || strpos($statusLower, 'ditolak') !== false) {
                                                $displayStatus = "Gagal";
                                                $badgeClass = 'bg-danger';
                                                $iconClass = 'bi-x-circle-fill';
                                                $isGagal = true;
                                            } 

                                            // check if appeal exists
                                            $hasAppealed = !empty($row['applicationAppeal_ID']);

                                            // appeal data
                                            $appealRef = htmlspecialchars($row['applicationAppeal_references'] ?? 'N/A');
                                            $appealReason = htmlspecialchars($row['applicationAppeal_reason'] ?? 'Tiada');
                                            $appealDate = !empty($row['applicationAppeal_date']) ? date("d M Y h:i A", strtotime($row['applicationAppeal_date'])) : 'N/A';
                                            $appealStatus = htmlspecialchars($row['applicationAppeal_status'] ?? 'Tiada');
                                            $appealDocPath = htmlspecialchars($row['applicationAppeal_documentPath'] ?? '');
                                            $appealID = htmlspecialchars($row['applicationAppeal_ID'] ?? '0');


                                            // application comment/reason
                                            $reason = !empty($row['application_comment']) ? $row['application_comment'] : "Maaf, permohonan anda tidak memenuhi kriteria yang ditetapkan. Sila buat rayuan jika perlu.";
                                            
                                            $aidName = !empty($row['financialaid_name']) ? htmlspecialchars($row['financialaid_name']) : "Tidak dinyatakan";
                                        ?>
                                        <tr>
                                            <td class="ps-4 text-muted"><?php echo $no++; ?>.</td>
                                            <td><span class="fw-bold text-primary">#<?php echo $displayID; ?></span></td>
                                            <td><span class="d-block fw-bold"><?php echo $aidName; ?></span></td>
                                            <td><?php echo $date; ?></td>
                                            <td>
                                                <span class="badge <?php echo $badgeClass; ?> rounded-pill px-3 py-2">
                                                    <i class="bi <?php echo $iconClass; ?> me-1"></i> <?php echo htmlspecialchars($displayStatus); ?>
                                                </span>
                                                <?php if($hasAppealed && $isGagal): ?>
                                                    <div class="mt-1">
                                                        <button type="button" class="badge bg-info text-dark border-0 small py-1 px-2" 
                                                                style="font-size: 0.7rem;"
                                                                onclick="showAppealStatusModal(
                                                                    '<?php echo $appealRef; ?>', 
                                                                    '<?php echo $appealDate; ?>', 
                                                                    '<?php echo $appealStatus; ?>', 
                                                                    '<?php echo addslashes($appealReason); ?>',
                                                                    '<?php echo $appealDocPath; ?>'
                                                                )">
                                                            Rayuan Dihantar <i class="bi bi-box-arrow-up-right"></i>
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <?php if ($isGagal): ?>
                                                    <a href="butiran-permohonan.php?id=<?php echo $realID; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Butiran
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            onclick="showRejectModal('<?php echo $realID; ?>', '<?php echo $displayID; ?>', '<?php echo addslashes($reason); ?>', <?php echo $hasAppealed ? 'true' : 'false'; ?>)">
                                                         <i class="bi bi-info-circle"></i> Semak
                                                    </button>
                                                <?php else: ?>
                                                    <a href="butiran-permohonan.php?id=<?php echo $realID; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Butiran
                                                    </a>
                                                    <?php if ($isLulus): ?>
                                                    <a href="cetak-permohonan.php?id=<?php echo $realID; ?>" class="btn btn-sm btn-success" target="_blank">
                                                        <i class="bi bi-printer"></i> Surat
                                                    </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 bg-white">
                                            <h6 class="fw-bold text-muted">Tiada rekod permohonan.</h6>
                                            <a href="buat-permohonan.php" class="btn btn-primary btn-sm mt-2">Mohon Sekarang</a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php include "../../includes/pengguna/footer.php"; ?>
    </div>

    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Status Permohonan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <div class="mb-3"><i class="bi bi-x-circle text-danger" style="font-size: 4rem;"></i></div>
                    <h5 class="fw-bold mb-1">Permohonan Tidak Berjaya</h5>
                    <p class="text-muted small mb-3">ID: <span id="modalAppRef"></span></p>
                    
                    <div class="card bg-light border-0 text-start">
                        <div class="card-body">
                            <strong class="text-danger d-block mb-1">Sebab Penolakan (Ulasan Pegawai):</strong>
                            <p id="modalReasonText" class="mb-0 text-dark"></p>
                        </div>
                    </div>
                    <p class="mt-3 small text-muted fst-italic">Jika anda merasakan terdapat kesilapan, anda boleh mengemukakan rayuan.</p>
                </div>
                <div class="modal-footer justify-content-center border-0 gap-2">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" id="btnOpenAppeal" class="btn btn-warning fw-bold px-4 text-dark shadow-sm" onclick="handleAppealAction()">
                        <i class="bi bi-pencil-square me-2"></i> Buat Rayuan / Semak Status
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="appealModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2"></i>Borang Rayuan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle me-1"></i> Anda sedang membuat rayuan untuk Permohonan <strong><span id="appealAppRef"></span></strong>.
                        </div>

                        <input type="hidden" name="app_id" id="appealAppId">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Sebab / Alasan Rayuan</label>
                            <textarea name="rayuan_reason" class="form-control" rows="4" placeholder="Nyatakan mengapa permohonan anda perlu dipertimbangkan semula..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Dokumen Sokongan (PDF/Gambar)</label>
                            <input type="file" name="rayuan_doc" class="form-control" required>
                            <div class="form-text">Sila muat naik bukti pendapatan terkini atau dokumen berkaitan.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light text-muted" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="hantar_rayuan" class="btn btn-primary px-4">Hantar Rayuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="appealStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-send-check me-2"></i>Status Rayuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h5 class="fw-bold mb-2" id="statusAppealRef"></h5>
                    <p class="small text-muted mb-3">Tarikh Hantar: <span id="statusAppealDate"></span></p>

                    <div class="mb-3">
                        <strong class="d-block mb-1">Status Semasa:</strong>
                        <span id="statusAppealBadge" class="badge rounded-pill px-3 py-2"></span>
                    </div>

                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body">
                            <strong class="d-block mb-1">Alasan Rayuan Anda:</strong>
                            <p id="statusAppealReason" class="mb-0 text-dark small"></p>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <a id="statusAppealDocLink" href="#" target="_blank" class="btn btn-sm btn-outline-primary mt-2" style="display:none;">
                            <i class="bi bi-file-earmark-arrow-down"></i> Lihat Dokumen Sokongan
                        </a>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>
    
    <script>
        let currentAppId = null;
        let currentAppRef = null;
        let appealExists = false; 

        // open modals and handle actions
        function showRejectModal(rawId, displayRef, reason, hasAppealed) {
            currentAppId = rawId;
            currentAppRef = displayRef;
            appealExists = hasAppealed;

            // update modal content
            document.getElementById('modalAppRef').textContent = displayRef;
            document.getElementById('modalReasonText').textContent = reason;

            // logic button modal
            const btnAppeal = document.getElementById('btnOpenAppeal');
            if (hasAppealed) {
                btnAppeal.innerHTML = "<i class='bi bi-search me-2'></i> Semak Status Rayuan";
                btnAppeal.classList.remove('btn-warning');
                btnAppeal.classList.add('btn-info', 'text-dark');
            } else {
                btnAppeal.innerHTML = "<i class='bi bi-pencil-square me-2'></i> Buat Rayuan";
                btnAppeal.classList.add('btn-warning');
                btnAppeal.classList.remove('btn-info', 'text-dark');
            }

            // open modal reject
            var rejectModal = new bootstrap.Modal(document.getElementById('rejectModal'));
            rejectModal.show();
        }

        // handler for appeal button action 
        function handleAppealAction() {
            // close modal reject first
            var rejectModalEl = document.getElementById('rejectModal');
            var modal1 = bootstrap.Modal.getInstance(rejectModalEl);
            modal1.hide();

            if (appealExists) {
                alert('Sila gunakan butang "Rayuan Dihantar" pada jadual untuk melihat status rayuan anda.');
            } else {
                openNewAppealModal();
            }
        }

        // open new appeal modal
        function openNewAppealModal() {
            // set data in appeal modal
            document.getElementById('appealAppId').value = currentAppId;
            document.getElementById('appealAppRef').textContent = currentAppRef;

            // open modal appeal
            var appealModal = new bootstrap.Modal(document.getElementById('appealModal'));
            appealModal.show();
        }
        
        // open modal to show appeal status details
        function showAppealStatusModal(ref, date, status, reason, docPath) {
            document.getElementById('statusAppealRef').textContent = "Rayuan Rujukan: #" + ref;
            document.getElementById('statusAppealDate').textContent = date;
            document.getElementById('statusAppealReason').textContent = reason;

            const badgeElement = document.getElementById('statusAppealBadge');
            badgeElement.textContent = status;
            badgeElement.className = 'badge rounded-pill px-3 py-2'; 
            
            // set class for badge based on status
            let badgeClass = 'bg-secondary'; // default
            if (status.toLowerCase().includes('lulus')) {
                badgeClass = 'bg-success';
            } else if (status.toLowerCase().includes('gagal') || status.toLowerCase().includes('ditolak')) {
                badgeClass = 'bg-danger';
            } else if (status.toLowerCase().includes('baru') || status.toLowerCase().includes('proses')) {
                badgeClass = 'bg-warning text-dark';
            }
            badgeElement.classList.add(badgeClass);
            
            // link to document
            const docLink = document.getElementById('statusAppealDocLink');
            if (docPath && docPath !== '') {
                 docLink.href = docPath;
                 docLink.style.display = 'inline-block';
            } else {
                 docLink.style.display = 'none';
            }

            // open modal status
            var appealStatusModal = new bootstrap.Modal(document.getElementById('appealStatusModal'));
            appealStatusModal.show();
        }

    </script>
</body>
</html>