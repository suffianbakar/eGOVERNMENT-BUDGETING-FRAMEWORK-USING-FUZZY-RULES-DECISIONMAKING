<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: maklum-balas.php");
    exit();
}

$ticket_ID = mysqli_real_escape_string($conn, $_GET['id']);

// sql query to fetch ticket details along with applicant and staff info
$sqlTicketDetail = "SELECT 
                        t.*, 
                        a.applicant_name, 
                        a.applicant_emailAddress, 
                        s.staff_name, 
                        s.staff_IDNum
                    FROM ticket t
                    LEFT JOIN applicant a ON t.applicant_ID = a.applicant_ID
                    LEFT JOIN staff s ON t.staff_ID = s.staff_ID
                    WHERE t.ticket_ID = '$ticket_ID'";

$resultTicket = mysqli_query($conn, $sqlTicketDetail);
$ticket = mysqli_fetch_assoc($resultTicket);

if (!$ticket) {
    header("Location: maklum-balas.php?error=notfound");
    exit();
}

// additional logic to determine if the ticket is locked
$currentStatus = trim($ticket['ticket_status']);

$isLocked = (!empty($ticket['ticket_reply']) || 
             $currentStatus === 'Selesai' || 
             $currentStatus === 'Dibalas' || 
             $currentStatus === 'Tolak');
             
$statusText = $ticket['ticket_status'];
$statusClass = 'bg-secondary';

if ($statusText === 'Baru') $statusClass = 'bg-primary';
elseif ($statusText === 'Proses' || $statusText === 'Dibalas') $statusClass = 'bg-warning text-dark';
elseif ($statusText === 'Selesai') $statusClass = 'bg-success';
elseif ($statusText === 'Tolak') $statusClass = 'bg-danger';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Lihat Tiket #<?php echo $ticket['ticket_reference']; ?></title>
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Tiket #<?php echo $ticket['ticket_reference']; ?></h2>
                    <p class="text-muted mb-0">Paparan butiran aduan dan status maklum balas.</p>
                </div>
                <a href="maklum-balas.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Kembali</a>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                            <span><?php echo htmlspecialchars($ticket['ticket_subject']); ?></span>
                            <small class="text-muted fw-normal"><?php echo date("d M Y", strtotime($ticket['created_At'])); ?></small>
                        </div>
                        <div class="card-body">
                            <h6 class="fw-bold mb-3"><?php echo htmlspecialchars($ticket['applicant_name'] ?? 'Tiada Nama'); ?></h6>
                            <div class="p-3 border rounded bg-light mb-3"><?php echo nl2br(htmlspecialchars($ticket['ticket_details'])); ?></div>
                            
                            <?php if (!empty($ticket['ticket_attachment'])): ?>
                            <div class="p-3 border rounded bg-white shadow-sm">
                                <h6 class="fw-bold small text-muted mb-2"><i class="bi bi-paperclip me-1"></i>Lampiran Pemohon:</h6>
                                <a href="../../uploads/tickets/<?php echo $ticket['ticket_attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Lihat / Muat Turun Fail
                                </a>
                                <small class="d-block text-muted mt-1" style="font-size: 0.75rem;">Nama fail: <?php echo htmlspecialchars($ticket['ticket_attachment']); ?></small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isLocked): ?>
                        <div class="card shadow-sm border-success mb-4 shadow">
                            <div class="card-header bg-success text-white fw-bold d-flex justify-content-between">
                                <span><i class="bi bi-lock-fill me-2"></i> Tiket Dikunci</span>
                                <span class="badge bg-white text-success"><?php echo $statusText; ?></span>
                            </div>
                            <div class="card-body bg-success bg-opacity-10">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Dibalas oleh:</small>
                                    <h6 class="fw-bold mb-0">
                                        <?php echo htmlspecialchars($ticket['staff_name'] ?? 'Tiada Maklumat Staf'); ?> 
                                        (<?php echo htmlspecialchars($ticket['staff_IDNum'] ?? 'N/A'); ?>)
                                    </h6>
                                    <small class="text-muted">
                                        Tarikh: <?php echo date("d M Y, h:i A", strtotime($ticket['ticket_replyDate'])); ?>
                                    </small>
                                </div>
                                <div class="p-3 bg-white rounded border border-success mb-3 shadow-sm">
                                    <strong class="text-success d-block mb-1">Mesej Maklum Balas:</strong>
                                    <?php echo nl2br(htmlspecialchars($ticket['ticket_reply'])); ?>
                                </div>
                                <div class="alert alert-warning border-0 small mb-0">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                    Agensi/Admin telah menjawab tiket ini. Borang tindak balas ditutup untuk mengelakkan pertindihan maklumat.
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card shadow-sm border-primary">
                            <div class="card-header bg-primary text-white fw-bold">
                                <i class="bi bi-pencil-square me-2"></i> Hantar Tindak Balas
                            </div>
                            <div class="card-body">
                                <form action="proses-maklum-balas.php" method="POST">
                                    <input type="hidden" name="ticket_ID" value="<?php echo $ticket['ticket_ID']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Mesej Maklum Balas:</label>
                                        <textarea class="form-control" name="reply_message" rows="5" placeholder="Masukkan jawapan penyelesaian..." required></textarea>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="new_status" value="Selesai" id="markComplete" checked>
                                            <label class="form-check-label text-success fw-bold" for="markComplete">Tandakan Tiket sebagai 'Selesai'</label>
                                        </div>
                                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send-fill me-2"></i>Hantar Jawapan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white fw-bold">Profil Pengirim</div>
                        <div class="card-body small">
                            <p class="mb-1 text-muted">Nama:</p>
                            <h6 class="fw-bold"><?php echo htmlspecialchars($ticket['applicant_name'] ?? '-'); ?></h6>
                            <p class="mb-1 text-muted">Email:</p>
                            <h6 class="fw-bold"><?php echo htmlspecialchars($ticket['applicant_emailAddress'] ?? '-'); ?></h6>
                            <hr>
                            <p class="mb-1 text-muted">Status Semasa:</p>
                            <span class="badge <?php echo $statusClass; ?> d-block py-2"><?php echo $statusText; ?></span>
                        </div>
                    </div>

                    <?php if (!$isLocked): ?>
                    <div class="card shadow-sm">
                        <div class="card-header bg-white fw-bold">Tindakan Pantas</div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="proses-maklum-balas.php?id=<?php echo $ticket['ticket_ID']; ?>&status=Proses" class="btn btn-sm btn-outline-warning text-dark">Set: Dalam Proses</a>
                                <a href="proses-maklum-balas.php?id=<?php echo $ticket['ticket_ID']; ?>&status=Tolak" class="btn btn-sm btn-outline-danger">Set: Tolak / Tutup</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
</body>
</html>