<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../../includes/db_connect.php';

// check login status
if (!isset($_SESSION['is_logged_in']) || !isset($_SESSION['user_ID'])) {
    header("Location: ../../account/log-masuk.php");
    exit();
}

$current_applicant_id = $_SESSION['user_ID'];
$notifications = [];

// helper function to format time elapsed
function time_elapsed_string($datetime, $full = false) {
    if (empty($datetime)) return 'Baru sebentar tadi'; // handle empty datetime
    
    try {
        // set timezone to Malaysia
        date_default_timezone_set('Asia/Kuala_Lumpur');
        $now = new DateTime('now');
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);
    } catch (Exception $e) {
        return 'Baru sebentar tadi';
    }

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'minit',
        's' => 'saat',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v;
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru sebentar tadi';
}

// fetch notifications from database
$sqlApp = "SELECT 
            a.application_ID as ref_id,
            a.application_status as status,
            a.application_date as created_at,
            f.financialaid_name as title_detail
           FROM application a
           JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
           WHERE a.applicant_ID = ?";

$stmtApp = $conn->prepare($sqlApp);
$stmtApp->bind_param("i", $current_applicant_id);
$stmtApp->execute();
$resApp = $stmtApp->get_result();

while ($row = $resApp->fetch_assoc()) {
    $type = 'info';
    $msg  = "Status permohonan anda telah dikemaskini.";
    $status = $row['status'] ?? ''; // default to empty string if not set
    
    if (stripos($status, 'Lulus') !== false) {
        $type = 'success';
        $msg = "Tahniah! Permohonan " . htmlspecialchars($row['title_detail']) . " anda telah LULUS.";
    } elseif (stripos($status, 'Gagal') !== false) {
        $type = 'danger';
        $msg = "Dukacita dimaklumkan, permohonan " . htmlspecialchars($row['title_detail']) . " anda TIDAK BERJAYA.";
    } else {
        $msg = "Permohonan " . htmlspecialchars($row['title_detail']) . " anda sedang diproses (Status: " . htmlspecialchars($status) . ").";
    }

    $notifications[] = [
        'id'      => 'APP-' . ($row['ref_id'] ?? uniqid()), 
        'type'    => $type,
        'title'   => 'Status Permohonan',
        'message' => $msg,
        'time'    => time_elapsed_string($row['created_at'] ?? 'now'),
        'raw_date'=> $row['created_at'] ?? date('Y-m-d H:i:s'), 
        'is_read' => false 
    ];
}

// fetch notifications from tickets
$sqlTicket = "SELECT 
                ticket_ID,
                ticket_reference,
                ticket_subject,
                ticket_status,
                created_At
              FROM ticket
              WHERE applicant_ID = ?";

$stmtTicket = $conn->prepare($sqlTicket);
$stmtTicket->bind_param("i", $current_applicant_id);
$stmtTicket->execute();
$resTicket = $stmtTicket->get_result();

while ($row = $resTicket->fetch_assoc()) {
    // ensure created_At is set
    $createdAt = $row['created_At'] ?? $row['created_at'] ?? date('Y-m-d H:i:s');
    
    $notifications[] = [
        'id'      => 'TKT-' . ($row['ticket_ID'] ?? uniqid()),
        'type'    => 'warning', 
        'title'   => 'Tiket Sokongan #' . htmlspecialchars($row['ticket_reference'] ?? '-'),
        'message' => "Tiket '" . htmlspecialchars($row['ticket_subject'] ?? '-') . "' kini berstatus: " . strtoupper($row['ticket_status'] ?? '-'),
        'time'    => time_elapsed_string($createdAt),
        'raw_date'=> $createdAt,
        'is_read' => false 
    ];
}

// sort all notifications by raw_date descending
if (!empty($notifications)) {
    usort($notifications, function ($item1, $item2) {
        $t1 = strtotime($item1['raw_date'] ?? 'now');
        $t2 = strtotime($item2['raw_date'] ?? 'now');
        return $t2 <=> $t1;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Notifikasi</title>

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
                    <li class="breadcrumb-item active" aria-current="page">Notifikasi</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Notifikasi</h2>
                <button class="btn btn-outline-primary btn-sm" id="markAllRead">
                    <i class="bi bi-check2-all me-1"></i> Tanda Semua Dibaca
                </button>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="list-group list-group-flush" id="notificationList">
                    
                    <?php if(empty($notifications)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-bell-slash fs-1 mb-3 d-block"></i>
                            Tiada notifikasi baharu.
                        </div>
                    <?php else: ?>
                        
                        <?php foreach($notifications as $notif): ?>
                            <?php 
                                // to avoid undefined index errors
                                $nType    = $notif['type'] ?? 'info';
                                $nIsRead  = $notif['is_read'] ?? false;
                                $nTitle   = $notif['title'] ?? 'Notifikasi';
                                $nTime    = $notif['time'] ?? '';
                                $nMessage = $notif['message'] ?? '';
                                $nId      = $notif['id'] ?? uniqid();

                                $bgClass = '';
                                $iconClass = '';

                                switch($nType) {
                                    case 'success': 
                                        $bgClass = 'bg-success bg-opacity-10 text-success'; 
                                        $iconClass = 'bi-check-circle-fill';
                                        break;
                                    case 'warning': 
                                        $bgClass = 'bg-warning bg-opacity-10 text-warning'; 
                                        $iconClass = 'bi-exclamation-triangle-fill';
                                        break;
                                    case 'danger': 
                                        $bgClass = 'bg-danger bg-opacity-10 text-danger'; 
                                        $iconClass = 'bi-shield-exclamation';
                                        break;
                                    default: 
                                        $bgClass = 'bg-primary bg-opacity-10 text-primary'; 
                                        $iconClass = 'bi-info-circle-fill';
                                }
                                $unreadClass = $nIsRead ? '' : 'unread';
                            ?>

                            <div class="list-group-item p-4 notification-item <?php echo $unreadClass; ?>" id="notif-<?php echo htmlspecialchars($nId); ?>">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="notif-icon-wrapper <?php echo $bgClass; ?>">
                                            <i class="bi <?php echo $iconClass; ?>"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="flex-grow-1 ms-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="mb-0 notif-title"><?php echo htmlspecialchars($nTitle); ?></h6>
                                            <small class="text-muted ms-2" style="font-size: 0.75rem;"><?php echo htmlspecialchars($nTime); ?></small>
                                        </div>
                                        <p class="mb-0 text-secondary small" style="line-height: 1.5;">
                                            <?php echo htmlspecialchars($nMessage); ?>
                                        </p>
                                    </div>

                                    <div class="flex-shrink-0 ms-2">
                                        <div class="dropdown">
                                            <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                                <li><a class="dropdown-item small" href="#" onclick="markAsRead('<?php echo $nId; ?>')"><i class="bi bi-check2 me-2"></i> Tanda Dibaca</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item small text-danger" href="#" onclick="deleteNotif('<?php echo $nId; ?>')"><i class="bi bi-trash me-2"></i> Padam</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
                
                <div class="card-footer bg-white py-3 d-flex justify-content-center">
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled"><a class="page-link" href="#">Sebelum</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">Seterusnya</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>

        <?php include "../../includes/pengguna/footer.php"; ?>
        
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/pengguna/pengguna.js"></script>

    <script>
        function markAsRead(id) {
            const item = document.getElementById('notif-' + id);
            if (item) {
                item.classList.remove('unread');
            }
        }

        function deleteNotif(id) {
            if(confirm('Adakah anda pasti ingin memadam notifikasi ini?')) {
                const item = document.getElementById('notif-' + id);
                if (item) {
                    item.style.transition = 'opacity 0.3s ease';
                    item.style.opacity = '0';
                    setTimeout(() => {
                        item.remove();
                        const list = document.getElementById('notificationList');
                        if (list.children.length === 0) {
                            list.innerHTML = '<div class="text-center py-5 text-muted"><i class="bi bi-bell-slash fs-1 mb-3 d-block"></i>Tiada notifikasi baharu.</div>';
                        }
                    }, 300);
                }
            }
        }

        document.getElementById('markAllRead').addEventListener('click', function() {
            const unreadItems = document.querySelectorAll('.notification-item.unread');
            unreadItems.forEach(item => {
                item.classList.remove('unread');
            });
            alert("Semua notifikasi telah ditanda sebagai dibaca.");
        });
    </script>
</body>
</html>