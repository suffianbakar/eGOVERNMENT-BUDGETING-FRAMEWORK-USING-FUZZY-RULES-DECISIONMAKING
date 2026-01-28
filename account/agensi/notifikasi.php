<?php
session_start();
include '../../includes/db_connect.php';

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// read cookies for deleted and read notifications
$deleted_notifs = isset($_COOKIE['notif_deleted']) ? json_decode($_COOKIE['notif_deleted'], true) : [];
$read_notifs    = isset($_COOKIE['notif_read']) ? json_decode($_COOKIE['notif_read'], true) : [];

// generate notifications
$notifications = [];
$message = [];
$link_text = [];

// check budget warnings
$sql_budget = "SELECT * FROM financial_aid WHERE financialaid_budget < 50000 AND financialaid_active = 1";
$res_budget = mysqli_query($conn, $sql_budget);
if ($res_budget) {
    while ($row = mysqli_fetch_assoc($res_budget)) {
        $id = 'budget_' . $row['financialaid_id']; 
        if (in_array($id, $deleted_notifs)) continue; 
        
        $notifications[] = [
            'id' => $id,
            'is_read' => in_array($id, $read_notifs),
            'type' => 'budget',
            'title' => 'Amaran Bajet Kritikal',
            'message' => "Baki peruntukan untuk <strong>{$row['financialaid_name']}</strong> kritikal (RM " . number_format($row['financialaid_budget'], 2) . ").",
            'time' => time(),
            'link' => 'laporan-permohonan.php',
            'link_text' => 'Lihat Laporan'
        ];
    }
}

// check fuzzy high score applications
$today = date('Y-m-d');
$sql_fuzzy = "SELECT COUNT(*) as count FROM application WHERE fuzzy_resultscore >= 0.8 AND DATE(application_date) = '$today'";
$res_fuzzy = mysqli_query($conn, $sql_fuzzy);
$row_fuzzy = mysqli_fetch_assoc($res_fuzzy);
if ($row_fuzzy && $row_fuzzy['count'] > 0) {
    $id = 'fuzzy_' . str_replace('-', '', $today);
    if (!in_array($id, $deleted_notifs)) {
        $notifications[] = [
            'id' => $id,
            'is_read' => in_array($id, $read_notifs),
            'type' => 'system',
            'title' => 'Saringan Automatik',
            'message' => "Sistem mengesan <strong>{$row_fuzzy['count']} Pemohon</strong> skor tinggi hari ini.",
            'time' => time() - 3600,
            'link' => 'senarai-permohonan.php?filter=high',
            'link_text' => 'Lihat Senarai'
        ];
    }
}

//  ticket notifications
$sql_ticket = "SELECT t.*, a.applicant_name FROM ticket t JOIN applicant a ON t.applicant_ID = a.applicant_ID WHERE t.ticket_status = 'Baru' ORDER BY t.created_At DESC LIMIT 10";
$res_ticket = mysqli_query($conn, $sql_ticket);
if ($res_ticket) {
    while ($row = mysqli_fetch_assoc($res_ticket)) {
        $id = 'ticket_' . $row['ticket_ID'];
        if (in_array($id, $deleted_notifs)) continue;

        $notifications[] = [
            'id' => $id,
            'is_read' => in_array($id, $read_notifs),
            'type' => 'ticket',
            'title' => 'Tiket Baru: ' . htmlspecialchars($row['applicant_name']),
            'message' => '"' . htmlspecialchars(substr($row['ticket_details'], 0, 60)) . '..."',
            'time' => strtotime($row['created_At']),
            'link' => 'maklum-balas.php', 
            'link_text' => 'Balas Tiket'
        ];
    }
}

usort($notifications, function($a, $b) { return $b['time'] - $a['time']; });

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime; $ago = new DateTime("@$datetime"); $diff = $now->diff($ago);
    $weeks = floor($diff->d / 7); $days = $diff->d - ($weeks * 7);
    $string = ['y' => 'thn', 'm' => 'bln', 'w' => 'mgu', 'd' => 'hari', 'h' => 'jam', 'i' => 'min', 's' => 'saat'];
    $vals = ['y' => $diff->y, 'm' => $diff->m, 'w' => $weeks, 'd' => $days, 'h' => $diff->h, 'i' => $diff->i, 's' => $diff->s];
    foreach ($string as $k => &$v) { if ($vals[$k]) $v = $vals[$k] . ' ' . $v; else unset($string[$k]); }
    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' lepas' : 'baru sahaja';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Notifikasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
    <style>
        .notif-item { transition: all 0.3s ease; border-left: 4px solid transparent; }
        .notif-unread { background-color: #f0f8ff; border-left-color: #0d6efd; }
        .notif-read { background-color: #fff; opacity: 0.6; }
        .cursor-pointer { cursor: pointer; }
    </style>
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
                    <li class="breadcrumb-item active">Notifikasi</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Notifikasi</h2>
                    <p class="text-muted">Pusat notifikasi sistem anda.</p>
                </div>
                <div>
                    <button class="btn btn-outline-primary me-2" onclick="bulkAction('read')">
                        <i class="bi bi-check2-all"></i> Tanda Semua Dibaca
                    </button>
                    <button class="btn btn-outline-danger" onclick="bulkAction('delete')">
                        <i class="bi bi-trash"></i> Kosongkan
                    </button>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-12" id="notif-container">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-5" id="empty-state">
                            <i class="bi bi-bell-slash fs-1 text-muted"></i>
                            <p class="mt-3 text-muted">Tiada notifikasi.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): 
                             $bgClass = $notif['is_read'] ? 'notif-read' : 'notif-unread';
                             $icon = 'bi-bell'; $color = 'primary';
                             if ($notif['type'] == 'budget') { $icon = 'bi-graph-down-arrow'; $color = 'danger'; }
                             elseif ($notif['type'] == 'system') { $icon = 'bi-calculator-fill'; $color = 'success'; }
                             elseif ($notif['type'] == 'ticket') { $icon = 'bi-envelope-exclamation-fill'; $color = 'warning'; }
                        ?>
                        <div class="card shadow-sm border-0 mb-2 notif-card" id="card-<?php echo $notif['id']; ?>" data-id="<?php echo $notif['id']; ?>">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item p-3 notif-item <?php echo $bgClass; ?>" id="item-<?php echo $notif['id']; ?>">
                                    <div class="d-flex align-items-start">
                                        <div class="notif-icon bg-<?php echo $color; ?> bg-opacity-10 text-<?php echo $color; ?> me-3 p-2 rounded">
                                            <i class="bi <?php echo $icon; ?> fs-5"></i>
                                        </div>
                                        <div class="flex-grow-1 cursor-pointer" onclick="singleAction('<?php echo $notif['id']; ?>', 'read', '<?php echo $notif['link']; ?>')">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="mb-1 fw-bold"><?php echo $notif['title']; ?></h6>
                                                <small class="text-muted"><?php echo time_elapsed_string($notif['time']); ?></small>
                                            </div>
                                            <p class="mb-1 small text-dark"><?php echo $notif['message']; ?></p>
                                            <?php if(isset($notif['link'])): ?>
                                                <small class="text-primary fw-bold"><?php echo $notif['link_text']; ?> <i class="bi bi-arrow-right"></i></small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown ms-2">
                                            <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item" href="javascript:void(0)" onclick="singleAction('<?php echo $notif['id']; ?>', 'read')">Tanda Dibaca</a></li>
                                                <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="singleAction('<?php echo $notif['id']; ?>', 'delete')">Padam</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>

    <script>
    function singleAction(id, action, link = null) {
        if(event) event.stopPropagation();

        $.ajax({
            url: '../../includes/agensi/ajax_cookie.php',
            type: 'POST',
            data: { ids: id, action: action }, 
            success: function(res) {
                if (action === 'delete') {
                    $('#card-' + id).fadeOut(300, function(){ $(this).remove(); checkEmpty(); });
                    $('#nav-item-' + id).remove();
                    updateNavbarBadge(-1);

                } else if (action === 'read') {
                    $('#item-' + id).removeClass('notif-unread').addClass('notif-read');
                    $('#nav-item-' + id).css('opacity', '0.5');
                    $('#nav-item-' + id + ' a').removeClass('bg-white').addClass('bg-light');
                    updateNavbarBadge(-1);
                }

                if (link) window.location.href = link;
            }
        });
    }

    function bulkAction(action) {
        var allIds = [];
        $('.notif-card').each(function() {
            allIds.push($(this).data('id'));
        });

        if (allIds.length === 0) return; 

        $.ajax({
            url: 'ajax_cookie.php',
            type: 'POST',
            data: { ids: allIds, action: action },
            success: function(res) {
                if (action === 'delete') {
                    $('.notif-card').fadeOut(300, function() { $(this).remove(); });
                    setTimeout(checkEmpty, 350);
                    $('#nav-badge').hide();
                    $('#nav-notif-list').html('<div class="text-center py-4"><i class="bi bi-bell-slash text-muted"></i><p class="small text-muted mb-0 mt-2">Tiada notifikasi.</p></div>');

                } else if (action === 'read') {
                    $('.notif-item').removeClass('notif-unread').addClass('notif-read');
                    $('#nav-badge').hide();
                    $('#nav-notif-list li').css('opacity', '0.5');
                    $('#nav-notif-list a').removeClass('bg-white').addClass('bg-light');
                }
            }
        });
    }

    // helper function to update navbar badge
    function updateNavbarBadge(change) {
        let badge = $('#nav-badge');
        let current = parseInt(badge.text().replace('+', '')) || 0;
        let newCount = current + change;

        if (newCount <= 0) {
            badge.hide();
        } else {
            badge.text(newCount > 9 ? '9+' : newCount);
            badge.show();
        }
    }

    function checkEmpty() {
        if ($('.notif-card').length === 0) {
            $('#notif-container').html(`
                <div class="text-center py-5">
                    <i class="bi bi-bell-slash fs-1 text-muted"></i>
                    <p class="mt-3 text-muted">Tiada notifikasi.</p>
                </div>
            `);
        }
    }
    </script>
</body>
</html>