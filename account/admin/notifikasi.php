<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ajax handler for marking notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['read_notifications'])) {
        $_SESSION['read_notifications'] = [];
    }

    // for read done notifications
    if ($_POST['action'] === 'mark_read' && isset($_POST['id'])) {
        $id = $_POST['id'];
        if (!in_array($id, $_SESSION['read_notifications'])) {
            $_SESSION['read_notifications'][] = $id;
        }
        echo json_encode(['status' => 'success', 'message' => 'Notifikasi ditanda baca.']);
        exit;
    }

    // mark all as read
    if ($_POST['action'] === 'mark_all_read' && isset($_POST['ids'])) {
        $ids = json_decode($_POST['ids'], true);
        if (is_array($ids)) {
            foreach ($ids as $id) {
                if (!in_array($id, $_SESSION['read_notifications'])) {
                    $_SESSION['read_notifications'][] = $id;
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Semua notifikasi ditanda baca.']);
        exit;
    }
}

//ensure admin is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

// function helper to format time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $weeks = floor($diff->d / 7);
    $days = $diff->d - ($weeks * 7);

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'minit',
        's' => 'saat',
    );
    
    foreach ($string as $k => &$v) {
        if ($k === 'w') {
            $value = $weeks;
        } elseif ($k === 'd') {
            $value = $days;
        } else {
            $value = $diff->$k;
        }

        if ($value) {
            $v = $value . ' ' . $v . ($value > 1 ? '' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' lepas' : 'baru saja';
}

// notifikasi array logic
$notifications = [];
$read_list = isset($_SESSION['read_notifications']) ? $_SESSION['read_notifications'] : [];

// notification tickets (support tickets)
$sql_ticket = "SELECT t.ticket_ID, t.ticket_subject, t.ticket_details, t.created_At, t.ticket_status, a.applicant_name 
               FROM ticket t
               JOIN applicant a ON t.applicant_ID = a.applicant_ID
               WHERE t.ticket_status != 'Closed' 
               ORDER BY t.created_At DESC LIMIT 5";

$result_ticket = $conn->query($sql_ticket);

if ($result_ticket && $result_ticket->num_rows > 0) {
    while($row = $result_ticket->fetch_assoc()) {
        $temp_id = 'ticket-' . $row['ticket_ID'];
        
        // skip if this ID is in session 'read_notifications'
        if (in_array($temp_id, $read_list)) continue;

        $notifications[] = [
            'type' => 'ticket',
            'id' => $temp_id,
            'title' => 'Tiket Baru: ' . htmlspecialchars($row['ticket_subject']),
            'time' => $row['created_At'],
            'desc' => "Daripada: " . htmlspecialchars($row['applicant_name']) . " - " . substr(htmlspecialchars($row['ticket_details']), 0, 80) . "...",
            'link' => 'sokongan.php?id=' . $row['ticket_ID'],
            'priority' => 'normal',
            'status' => $row['ticket_status']
        ];
    }
}

// agency notifications (new agency registrations)
$sql_agency = "SELECT agency_ID, agency_name, agency_type FROM agency ORDER BY agency_ID DESC LIMIT 2";
$result_agency = $conn->query($sql_agency);

if ($result_agency && $result_agency->num_rows > 0) {
    while($row = $result_agency->fetch_assoc()) {
        $temp_id = 'agency-' . $row['agency_ID'];
        
        if (in_array($temp_id, $read_list)) continue;

        $notifications[] = [
            'type' => 'agency',
            'id' => $temp_id,
            'title' => 'Pendaftaran Agensi Baru',
            'time' => date('Y-m-d H:i:s'), 
            'desc' => "<strong>" . htmlspecialchars($row['agency_name']) . "</strong> (" . $row['agency_type'] . ") telah didaftarkan ke dalam sistem.",
            'link' => '#', 
            'action_needed' => true,
            'meta' => $row['agency_type'],
            'amount' => 'RM 0.00'
        ];
    }
}

// system notifications (budget usage warnings)
$sql_budget = "SELECT f.financialaid_ID, f.financialaid_name, f.financialaid_budget, 
                      COALESCE(SUM(app.application_amount), 0) as total_used
               FROM financial_aid f
               LEFT JOIN application app ON f.financialaid_ID = app.financialaid_ID 
               AND (app.application_status = 'Approved' OR app.application_status = 'Lulus') 
               WHERE f.financialaid_active = 1
               GROUP BY f.financialaid_ID
               HAVING f.financialaid_budget > 0 AND (total_used / f.financialaid_budget) >= 0.75
               LIMIT 3";

$result_budget = $conn->query($sql_budget);

if ($result_budget && $result_budget->num_rows > 0) {
    while($row = $result_budget->fetch_assoc()) {
        $temp_id = 'budget-' . $row['financialaid_ID'];
        
        if (in_array($temp_id, $read_list)) continue;

        $percent = ($row['total_used'] / $row['financialaid_budget']) * 100;
        $baki = $row['financialaid_budget'] - $row['total_used'];
        
        $notifications[] = [
            'type' => 'budget',
            'id' => $temp_id,
            'title' => 'Amaran: Penggunaan Bajet Kritikal',
            'time' => date('Y-m-d H:i:s'),
            'desc' => "Bajet bagi skim <strong>" . htmlspecialchars($row['financialaid_name']) . "</strong> telah mencapai <strong>" . number_format($percent, 0) . "%</strong> penggunaan (Baki: RM " . number_format($baki, 2) . ").",
            'link' => 'pengurusan-bantuan.php',
            'priority' => 'high'
        ];
    }
}

// arrange notifications by time descending
usort($notifications, function($a, $b) {
    return strtotime($b['time']) - strtotime($a['time']);
});

$total_notif = count($notifications);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pusat Notifikasi Admin</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">

    <style>
        .notif-item {
            transition: all 0.2s ease-in-out;
            border-left: 4px solid transparent;
        }
        .notif-item:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }
        .notif-budget { border-left-color: #dc3545; }
        .notif-agency { border-left-color: #198754; } 
        .notif-ticket { border-left-color: #0d6efd; } 
        .notif-system { border-left-color: #ffc107; } 
        .notif-unread {
            background-color: #eef2ff; 
        }
        .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-bell-shake:hover i {
            animation: bellShake 0.5s cubic-bezier(.36,.07,.19,.97) both;
        }
        @keyframes bellShake {
            0% { transform: rotate(0); }
            15% { transform: rotate(5deg); }
            30% { transform: rotate(-5deg); }
            45% { transform: rotate(4deg); }
            60% { transform: rotate(-4deg); }
            75% { transform: rotate(2deg); }
            85% { transform: rotate(-2deg); }
            100% { transform: rotate(0); }
        }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Notifikasi</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h2 class="fw-bold">Notifikasi</h2>
                </div>
                <div class="btn-group shadow-sm">
                    <button class="btn btn-white border btn-bell-shake" onclick="markAllRead()">
                        <i class="bi bi-check2-all text-primary"></i> <span class="d-none d-md-inline">Tanda Semua Dibaca</span>
                    </button>
                    <button class="btn btn-white border text-danger" onclick="confirmDeleteAll()">
                        <i class="bi bi-trash"></i> <span class="d-none d-md-inline">Padam Semua</span>
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-bell-fill me-2"></i>Senarai Terkini</h6>
                            <span class="badge bg-primary rounded-pill" id="notifCount"><?php echo $total_notif; ?> Baru</span>
                        </div>
                        <div class="list-group list-group-flush" id="notifList">

                            <?php if (empty($notifications)): ?>
                                <div id="emptyState" class="text-center py-5">
                                    <img src="https://cdn-icons-png.flaticon.com/512/4076/4076432.png" alt="Empty" style="width: 80px; opacity: 0.5;" class="mb-3">
                                    <h6 class="text-muted">Tiada notifikasi baru</h6>
                                </div>
                            <?php else: ?>
                                
                                <?php foreach ($notifications as $notif): ?>
                                    <?php
                                        $cssClass = 'notif-system';
                                        $icon = 'bi-bell';
                                        $bgClass = 'bg-primary';
                                        $textClass = 'text-primary';

                                        if ($notif['type'] == 'budget') {
                                            $cssClass = 'notif-budget';
                                            $icon = 'bi-graph-down-arrow';
                                            $bgClass = 'bg-danger';
                                            $textClass = 'text-danger';
                                        } elseif ($notif['type'] == 'agency') {
                                            $cssClass = 'notif-agency';
                                            $icon = 'bi-building-check';
                                            $bgClass = 'bg-success';
                                            $textClass = 'text-success';
                                        } elseif ($notif['type'] == 'ticket') {
                                            $cssClass = 'notif-ticket';
                                            $icon = 'bi-ticket-detailed';
                                            $bgClass = 'bg-primary';
                                            $textClass = 'text-primary';
                                        }
                                    ?>

                                    <div class="list-group-item p-4 notif-item <?php echo $cssClass; ?> notif-unread" id="<?php echo $notif['id']; ?>">
                                        <div class="d-flex align-items-start">
                                            <div class="icon-box <?php echo $bgClass; ?> bg-opacity-10 <?php echo $textClass; ?> me-3 flex-shrink-0">
                                                <i class="bi <?php echo $icon; ?> fs-4"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <h6 class="mb-0 fw-bold <?php echo ($notif['type']=='budget') ? 'text-danger' : 'text-dark'; ?>">
                                                        <?php echo $notif['title']; ?>
                                                    </h6>
                                                    <small class="text-muted"><?php echo time_elapsed_string($notif['time']); ?></small>
                                                </div>
                                                <p class="mb-2 text-secondary small">
                                                    <?php echo $notif['desc']; ?>
                                                </p>
                                                
                                                <div class="mt-2 d-flex gap-2">
                                                    <?php if(isset($notif['action_needed']) && $notif['action_needed']): ?>
                                                        <button class="btn btn-sm btn-success" onclick="viewDetails('<?php echo addslashes($notif['desc']); ?>', '<?php echo $notif['meta']; ?>', '<?php echo $notif['amount']; ?>')">Lihat Butiran</button>
                                                    <?php elseif ($notif['link'] != '#'): ?>
                                                        <a href="<?php echo $notif['link']; ?>" class="btn btn-sm btn-outline-primary px-3">Lihat Pautan</a>
                                                    <?php endif; ?>
                                                    
                                                    <button class="btn btn-sm btn-link text-muted text-decoration-none" onclick="markAsRead('<?php echo $notif['id']; ?>')">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                <?php endforeach; ?>
                            <?php endif; ?>

                            <div id="emptyStateHidden" class="text-center py-5 d-none">
                                <img src="https://cdn-icons-png.flaticon.com/512/4076/4076432.png" alt="Empty" style="width: 80px; opacity: 0.5;" class="mb-3">
                                <h6 class="text-muted">Tiada notifikasi baru</h6>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>

        <?php include "../../includes/admin/footer.php"; ?>
        
    </div>

    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Butiran Notifikasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-light rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-info-circle fs-3 text-secondary"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 fs-5" id="modalTitle">Maklumat Lanjut</h6>
                            <small class="text-muted">ID Rujukan: SYS-NOTIF-AUTO</small>
                        </div>
                    </div>
                    
                    <div class="card bg-light border-0 p-3 mb-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <small class="text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 1px;">Kategori</small>
                                <p class="mb-0 fw-semibold" id="modalMeta">-</p>
                            </div>
                            <div class="col-6">
                                <small class="text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 1px;">Nilai/Status</small>
                                <p class="mb-0 fw-bold text-success" id="modalAmount">-</p>
                            </div>
                        </div>
                    </div>

                    <p class="text-muted small mb-0" id="modalDesc">
                        --
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary px-4">Tanda Selesai</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>

    <script>
        function sendReadStatus(action, data) {
            const formData = new FormData();
            formData.append('action', action);
            
            if (data.id) formData.append('id', data.id);
            if (data.ids) formData.append('ids', JSON.stringify(data.ids));

            fetch('notifikasi.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                console.log('Status updated:', result);
            })
            .catch(error => console.error('Error:', error));
        }

        function markAllRead() {
            var items = document.querySelectorAll('.notif-unread');
            if (items.length === 0) {
                alert("Tiada notifikasi baru untuk ditanda.");
                return;
            }

            var allIds = [];
            items.forEach(function(item) {
                allIds.push(item.id);
                item.classList.remove('notif-unread');
                item.style.opacity = '0.6'; 
            });
            
            sendReadStatus('mark_all_read', { ids: allIds });

            updateCount(0);
            alert('Semua notifikasi telah ditanda sebagai dibaca.');
        }

        function confirmDeleteAll() {
            var items = document.querySelectorAll('.notif-item');
            if (items.length === 0) return;

            if(confirm("Adakah anda pasti mahu memadam semua notifikasi?")) {
                var allIds = [];
                items.forEach(e => allIds.push(e.id));
                sendReadStatus('mark_all_read', { ids: allIds });

                document.querySelectorAll('.notif-item').forEach(e => e.remove());
                document.getElementById('emptyStateHidden').classList.remove('d-none');
                updateCount(0);
            }
        }

        function markAsRead(id) {
            var item = document.getElementById(id);
            if(item) {
                sendReadStatus('mark_read', { id: id });

                item.style.transition = "all 0.3s";
                item.style.transform = "translateX(100%)";
                item.style.opacity = "0";
                setTimeout(() => {
                    item.remove();
                    checkEmpty();
                }, 300);
            }
        }

        var myModal = new bootstrap.Modal(document.getElementById('detailModal'));

        function viewDetails(desc, meta, amount) {
            var tmp = document.createElement("DIV");
            tmp.innerHTML = desc;
            
            document.getElementById('modalDesc').innerHTML = desc;
            document.getElementById('modalMeta').textContent = meta;
            document.getElementById('modalAmount').textContent = amount;
            myModal.show();
        }

        function updateCount(num) {
            var badge = document.getElementById('notifCount');
            if(num > 0) {
                badge.textContent = num + " Baru";
                badge.className = "badge bg-primary rounded-pill";
            } else {
                badge.textContent = "0 Baru";
                badge.className = "badge bg-secondary rounded-pill";
            }
        }

        function checkEmpty() {
            var list = document.querySelectorAll('.notif-item');
            if(list.length === 0) {
                var jsEmpty = document.getElementById('emptyStateHidden');
                if(jsEmpty) jsEmpty.classList.remove('d-none');
                updateCount(0);
            } else {
                var unread = document.querySelectorAll('.notif-unread').length;
                updateCount(unread);
            }
        }
    </script>
</body>
</html>