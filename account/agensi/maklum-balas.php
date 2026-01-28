<?php
session_start();
include '../../includes/db_connect.php';

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../auth/log-masuk.php?role=agensi");
    exit();
}

$staff_id = $_SESSION['staff_ID'];
$success_msg = "";
$error_msg = "";

// handle form submission for ticket reply
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_reply'])) {
    $ticket_id = $_POST['ticket_id'];
    $reply_message = $_POST['reply_message'];
    $new_status = isset($_POST['mark_done']) ? 'Selesai' : 'Dibalas';

    $stmt = $conn->prepare("UPDATE ticket SET ticket_reply = ?, ticket_replyDate = NOW(), staff_ID = ?, ticket_status = ? WHERE ticket_ID = ?");
    $stmt->bind_param("ssss", $reply_message, $staff_id, $new_status, $ticket_id);

    if ($stmt->execute()) {
        $success_msg = "Maklum balas telah dihantar dan status tiket dikemaskini.";
    } else {
        $error_msg = "Ralat mengemaskini maklum balas: " . $conn->error;
    }
    $stmt->close();
}

// get statistics
$count_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ticket WHERE sender_type != 'S'"))['count'];
$count_action = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ticket WHERE ticket_status NOT IN ('Selesai', 'Dibalas') AND sender_type != 'S'"))['count'];
$count_done = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ticket WHERE ticket_status = 'Selesai' AND sender_type != 'S'"))['count'];

// prepare filters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$cat_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50; 

// build query to fetch tickets
$sql = "SELECT t.*, a.applicant_name, a.applicant_emailAddress 
        FROM ticket t 
        LEFT JOIN applicant a ON t.applicant_ID = a.applicant_ID 
        WHERE t.sender_type != 'S'";

if (!empty($search)) {
    $sql .= " AND (t.ticket_ID LIKE '%$search%' OR t.ticket_subject LIKE '%$search%' OR a.applicant_name LIKE '%$search%')";
}
if (!empty($cat_filter) && $cat_filter != 'Semua Kategori') {
    $sql .= " AND t.ticket_category = '$cat_filter'";
}
if (!empty($status_filter) && $status_filter != 'Semua Status') {
    $sql .= " AND t.ticket_status = '$status_filter'";
}

$sql .= " ORDER BY t.created_At DESC LIMIT $limit"; 
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Maklum Balas</title>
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
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Maklum Balas & Aduan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="fw-bold">Maklum Balas & Aduan</h2>
            </div>

            <div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.9;">Jumlah Tiket</h6>
                        <h2 class="fw-bold mb-0"><?php echo $count_total; ?></h2>
                    </div>
                    <div class="fs-1 opacity-50">
                        <i class="bi bi-ticket-perforated"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.9;">Perlu Tindakan</h6>
                        <h2 class="fw-bold mb-0"><?php echo $count_action; ?></h2>
                    </div>
                    <div class="fs-1 opacity-50">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-2" style="font-size: 0.8rem; opacity: 0.9;">Tiket Selesai</h6>
                        <h2 class="fw-bold mb-0"><?php echo $count_done; ?></h2>
                    </div>
                    <div class="fs-1 opacity-50">
                        <i class="bi bi-check2-all"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

            <?php if ($success_msg): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form action="" method="GET">
            <div class="row g-2">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Cari ID, Nama atau Subjek..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <select name="limit" class="form-select">
                        <option value="50" <?php echo ($limit == 50) ? 'selected' : ''; ?>>Papar 50 Rekod</option>
                        <option value="100" <?php echo ($limit == 100) ? 'selected' : ''; ?>>Papar 100 Rekod</option>
                        <option value="500" <?php echo ($limit == 500) ? 'selected' : ''; ?>>Papar 500 Rekod</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Tapis</button>
                </div>
            </div>
        </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">ID Tiket</th>
                                    <th>Pengirim</th>
                                    <th>Subjek</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($result)): 
                                        $ticket_status = trim($row['ticket_status']);
                                    ?>
                                        <tr>
                                            <td class="ps-4 fw-bold">#TK-<?php echo $row['ticket_ID']; ?></td>
                                            <td><?php echo htmlspecialchars($row['applicant_name'] ?? 'Unknown'); ?></td>
                                            <td><?php echo htmlspecialchars($row['ticket_subject']); ?></td>
                                            <td><span class="badge <?php echo ($ticket_status == 'Selesai') ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo $ticket_status; ?></span></td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#replyModal"
                                                    data-id="<?php echo $row['ticket_ID']; ?>"
                                                    data-name="<?php echo htmlspecialchars($row['applicant_name'] ?? ''); ?>"
                                                    data-details="<?php echo htmlspecialchars($row['ticket_details'] ?? ''); ?>"
                                                    data-reply="<?php echo htmlspecialchars($row['ticket_reply'] ?? ''); ?>"
                                                    data-attachment="<?php echo htmlspecialchars($row['ticket_attachment'] ?? ''); ?>" 
                                                    data-status="<?php echo $ticket_status; ?>"> 
                                                    <i class="bi bi-reply"></i> Balas
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="replyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalTitle">Balas Tiket</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="ticket_id" id="modalTicketId">
                        <div class="bg-light p-3 rounded mb-3 border">
                            <small class="text-muted fw-bold">Aduan Asal Daripada: <span id="modalSenderName"></span></small>
                            <p class="mt-2 mb-0">"<span id="modalMessage"></span>"</p>
                            <div id="attachmentSection" class="mt-3 pt-2 border-top" style="display:none;">
                                <small class="text-muted d-block mb-1 fw-bold">Lampiran Pemohon:</small>
                                <a id="modalFileLink" href="#" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Lihat Fail Lampiran
                                </a>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Balasan Anda</label>
                            <textarea name="reply_message" id="modalReplyText" class="form-control" rows="5" required></textarea>
                        </div>
                        <div class="form-check" id="markDoneContainer">
                            <input type="checkbox" class="form-check-input" id="markDone" name="mark_done" checked>
                            <label class="form-check-label" for="markDone">Tanda sebagai 'Selesai'</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" name="submit_reply" id="modalSubmitBtn" class="btn btn-primary">Hantar Balasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include "../../includes/admin/footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var replyModal = document.getElementById('replyModal');
            replyModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var name = button.getAttribute('data-name');
                var details = button.getAttribute('data-details');
                var reply = button.getAttribute('data-reply');
                var attachment = button.getAttribute('data-attachment'); 
                var status = button.getAttribute('data-status').trim();

                document.getElementById('modalTitle').textContent = "Tiket #TK-" + id;
                document.getElementById('modalTicketId').value = id;
                document.getElementById('modalSenderName').textContent = name;
                document.getElementById('modalMessage').textContent = details;
                document.getElementById('modalReplyText').value = reply;

                // handle attachment display
                var attachmentSection = document.getElementById('attachmentSection');
                var fileLink = document.getElementById('modalFileLink');
                if (attachment && attachment !== "") {
                    attachmentSection.style.display = 'block';
                    fileLink.href = "../../uploads/tickets/" + attachment; // match your upload path
                } else {
                    attachmentSection.style.display = 'none';
                }

                if (status === 'Selesai') {
                    document.getElementById('modalReplyText').disabled = true;
                    document.getElementById('modalSubmitBtn').style.display = 'none';
                    document.getElementById('markDoneContainer').style.display = 'none';
                } else {
                    document.getElementById('modalReplyText').disabled = false;
                    document.getElementById('modalSubmitBtn').style.display = 'inline-block';
                    document.getElementById('markDoneContainer').style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>