<?php
session_start();
include '../../includes/db_connect.php'; 

// check login status
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

$user_id = $_SESSION['user_ID']; 

// get applicant name
$stmt_profile = $conn->prepare("SELECT applicant_name FROM applicant WHERE applicant_ID = ?");
$stmt_profile->bind_param("i", $user_id);
$stmt_profile->execute();
$res_profile = $stmt_profile->get_result();
$row_profile = $res_profile->fetch_assoc();
$user_data['nama'] = $row_profile['applicant_name'] ?? 'Pengguna'; 

// fetch ticket for applicant
$query_ticket = "SELECT * FROM ticket WHERE applicant_ID = '$user_id' ORDER BY created_At DESC";
$result_ticket = mysqli_query($conn, $query_ticket);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Maklum Balas & Aduan</title>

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
                    <li class="breadcrumb-item active" aria-current="page">Maklum Balas & Aduan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Maklum Balas & Aduan</h2>
                    <p class="text-muted">Saluran rasmi untuk pertanyaan, aduan teknikal, atau cadangan penambahbaikan.</p>
                </div>
            </div>

            <div class="row g-4">
                
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-primary text-white py-3">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square me-2"></i> Hantar Maklum Balas</h5>
                        </div>
                        <div class="card-body p-4">
                            <form id="feedbackForm" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="kategori" class="form-label fw-bold">Kategori</label>
                                    <select class="form-select" id="kategori" name="kategori" required>
                                        <option value="" selected disabled>Sila Pilih</option>
                                        <option value="Aduan Teknikal">Aduan Teknikal (Sistem)</option>
                                        <option value="Pertanyaan Am">Pertanyaan Am</option>
                                        <option value="Cadangan">Cadangan Penambahbaikan</option>
                                        <option value="Lain-lain">Lain-lain</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="subjek" class="form-label fw-bold">Tajuk / Perkara</label>
                                    <input type="text" class="form-control" id="subjek" name="subjek" placeholder="Cth: Masalah muat naik dokumen" required>
                                </div>

                                <div class="mb-3">
                                    <label for="mesej" class="form-label fw-bold">Butiran</label>
                                    <textarea class="form-control" id="mesej" name="mesej" rows="5" placeholder="Sila jelaskan perkara anda dengan terperinci..." required></textarea>
                                </div>

                                <div class="mb-4">
                                    <label for="lampiran" class="form-label fw-bold">Lampiran (Jika ada)</label>
                                    <input class="form-control" type="file" id="lampiran" name="lampiran">
                                    <div class="form-text small">Format: JPG, PNG, PDF (Maks: 2MB).</div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send-fill me-2"></i> Hantar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h5 class="mb-0 fw-bold text-secondary"><i class="bi bi-clock-history me-2"></i> Sejarah Maklum Balas</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">ID Tiket</th>
                                            <th>Perkara</th>
                                            <th>Tarikh</th>
                                            <th>Status</th>
                                            <th class="text-end pe-4">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (mysqli_num_rows($result_ticket) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($result_ticket)): 
                                                // badge status
                                                $status = $row['ticket_status'];
                                                $badgeClass = 'bg-secondary';
                                                $icon = 'bi-question-circle';
                                                
                                                if ($status == 'Baru') { $badgeClass = 'bg-info text-dark'; $icon = 'bi-stars'; }
                                                elseif ($status == 'Dalam Tindakan') { $badgeClass = 'bg-warning text-dark'; $icon = 'bi-hourglass-split'; }
                                                elseif ($status == 'Selesai') { $badgeClass = 'bg-success'; $icon = 'bi-check-circle-fill'; }
                                                
                                                $tkh = date('d M Y', strtotime($row['created_At']));
                                                $reply = ""; 
                                            ?>
                                            <tr>
                                                <td class="ps-4"><span class="fw-bold text-primary">#<?php echo htmlspecialchars($row['ticket_reference']); ?></span></td>
                                                <td>
                                                    <span class="d-block fw-bold"><?php echo htmlspecialchars($row['ticket_subject']); ?></span>
                                                    <small class="text-muted"><?php echo htmlspecialchars($row['ticket_category']); ?></small>
                                                </td>
                                                <td><?php echo $tkh; ?></td>
                                                <td>
                                                    <span class="badge <?php echo $badgeClass; ?>">
                                                        <i class="bi <?php echo $icon; ?> me-1"></i> <?php echo htmlspecialchars($status); ?>
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button class="btn btn-sm btn-outline-secondary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#viewTicketModal"
                                                            data-id="#<?php echo htmlspecialchars($row['ticket_reference']); ?>"
                                                            data-kategori="<?php echo htmlspecialchars($row['ticket_category']); ?>"
                                                            data-subjek="<?php echo htmlspecialchars($row['ticket_subject']); ?>"
                                                            data-tarikh="<?php echo $tkh; ?>"
                                                            data-status="<?php echo htmlspecialchars($status); ?>"
                                                            data-mesej="<?php echo htmlspecialchars($row['ticket_details']); ?>"
                                                            data-balasan="<?php echo htmlspecialchars($reply); ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">Tiada rekod maklum balas.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-white text-center py-3">
                            <small class="text-muted">Kami akan membalas maklum balas anda dalam tempoh 3 hari bekerja.</small>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <?php include "../../includes/pengguna/footer.php"; ?>
        
    </div>

    <div class="modal fade" id="viewTicketModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="modalTitle">
                        <i class="bi bi-ticket-detailed me-2"></i> Butiran Tiket: <span id="viewId" class="text-primary"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <small class="text-muted text-uppercase fw-bold">Status</small><br>
                            <span id="viewStatusBadge" class="badge bg-secondary mt-1">Loading...</span>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <small class="text-muted text-uppercase fw-bold">Tarikh</small><br>
                            <span id="viewDate" class="fw-bold text-dark"></span>
                        </div>
                    </div>

                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-person-circle me-2"></i> Aduan / Pertanyaan Anda</h6>
                            <div class="mb-2">
                                <strong>Perkara:</strong> <span id="viewSubject"></span><br>
                                <strong>Kategori:</strong> <span id="viewCategory"></span>
                            </div>
                            <hr>
                            <p class="mb-0" id="viewMessage" style="white-space: pre-line;"></p>
                        </div>
                    </div>

                    <div class="card border-success mb-0 d-none" id="adminReplyCard">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="bi bi-headset me-2"></i> Maklum Balas Admin</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0" id="viewReply" style="white-space: pre-line;"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>

    <script>
        // handle form submission
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const btn = form.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Menghantar...';

            // ensure this file is proses-maklum-balas.php exists and handles the POST request
            fetch('proses-maklum-balas.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    form.reset();
                    location.reload(); // reload page to show new ticket    
                } else {
                    alert("Ralat: " + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("Terdapat ralat sistem. Sila cuba lagi.");
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        });

        // script for modal view ticket details
        document.addEventListener('DOMContentLoaded', function() {
            const viewTicketModal = document.getElementById('viewTicketModal');
            if (viewTicketModal) {
                viewTicketModal.addEventListener('show.bs.modal', event => {
                    const button = event.relatedTarget;

                    const id = button.getAttribute('data-id');
                    const status = button.getAttribute('data-status');
                    const date = button.getAttribute('data-tarikh');
                    const category = button.getAttribute('data-kategori');
                    const subject = button.getAttribute('data-subjek');
                    const message = button.getAttribute('data-mesej');
                    const reply = button.getAttribute('data-balasan');

                    viewTicketModal.querySelector('#viewId').textContent = id;
                    viewTicketModal.querySelector('#viewDate').textContent = date;
                    viewTicketModal.querySelector('#viewSubject').textContent = subject;
                    viewTicketModal.querySelector('#viewCategory').textContent = category;
                    viewTicketModal.querySelector('#viewMessage').textContent = message;
                    
                    const replyCard = viewTicketModal.querySelector('#adminReplyCard');
                    const replyEl = viewTicketModal.querySelector('#viewReply');

                    if (reply && reply !== "") {
                        replyEl.textContent = reply;
                        replyCard.classList.remove('d-none');
                    } else {
                        replyCard.classList.add('d-none');
                    }

                    const badge = viewTicketModal.querySelector('#viewStatusBadge');
                    badge.textContent = status;
                    badge.className = 'badge mt-1 fs-6 ';
                    
                    if (status === 'Selesai') {
                        badge.classList.add('bg-success');
                        badge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Selesai';
                    } else if (status === 'Dalam Tindakan') {
                        badge.classList.add('bg-warning', 'text-dark');
                        badge.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Dalam Tindakan';
                    } else {
                        badge.classList.add('bg-info', 'text-dark');
                        badge.innerHTML = '<i class="bi bi-stars me-1"></i> Baru';
                    }
                });
            }
        });
    </script>
    
</body>
</html>