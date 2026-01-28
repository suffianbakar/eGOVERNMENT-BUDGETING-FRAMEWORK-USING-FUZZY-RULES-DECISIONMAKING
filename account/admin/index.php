<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if admin is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

// retrieve data for dashboard

// for statistics and charts
$stats = [
    'proses' => 0,
    'rayuan' => 0,
    'maklumbalas' => 0,
    'pengguna' => 0
];

// count application status 'In Process' or equivalent
$sql_proses = "SELECT COUNT(*) as total FROM application WHERE application_status IN ('In Process', 'Dalam Proses', 'Baru', 'New')";
$res_proses = $conn->query($sql_proses);
if ($res_proses) $stats['proses'] = $res_proses->fetch_assoc()['total'];

// count appeal tickets (subject or category contains 'Rayuan')
$sql_rayuan = "SELECT COUNT(*) as total FROM ticket WHERE ticket_subject LIKE '%Rayuan%' OR ticket_category LIKE '%Rayuan%'";
$res_rayuan = $conn->query($sql_rayuan);
if ($res_rayuan) $stats['rayuan'] = $res_rayuan->fetch_assoc()['total'];

// count active tickets (status not 'Closed')
$sql_ticket = "SELECT COUNT(*) as total FROM ticket WHERE ticket_status != 'Closed'";
$res_ticket = $conn->query($sql_ticket);
if ($res_ticket) $stats['maklumbalas'] = $res_ticket->fetch_assoc()['total'];

// count total users/applicants
$sql_user = "SELECT COUNT(*) as total FROM applicant";
$res_user = $conn->query($sql_user);
if ($res_user) $stats['pengguna'] = $res_user->fetch_assoc()['total'];


// latest applications list
$permohonan_terkini = [];
$sql_list = "SELECT a.application_ID, app.applicant_name, f.financialaid_name, a.application_date, a.application_status 
             FROM application a
             JOIN applicant app ON a.applicant_ID = app.applicant_ID
             LEFT JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
             ORDER BY a.application_date DESC 
             LIMIT 5";

$result_list = $conn->query($sql_list);
if ($result_list) {
    while ($row = $result_list->fetch_assoc()) {
        $permohonan_terkini[] = [
            'db_id' => $row['application_ID'],
            'id' => '#APP-' . str_pad($row['application_ID'], 5, '0', STR_PAD_LEFT), // Format ID
            'nama' => $row['applicant_name'],
            'bantuan' => $row['financialaid_name'] ?? 'Tidak Diketahui',
            'tarikh' => date('d M Y', strtotime($row['application_date'])),
            'status' => $row['application_status']
        ];
    }
}

    // chart data for last 6 months
    $chart_labels = [];
    $chart_lulus = [];
    $chart_ditolak = [];

    // generate labels for last 6 months
    for ($i = 5; $i >= 0; $i--) {
        $chart_labels[] = date('M', strtotime("-$i months")); // Cth: Jun, Jul, Ogo...
        $month_num = date('m', strtotime("-$i months"));
        $year_num = date('Y', strtotime("-$i months"));

    // query counts for each month
    $sql_c1 = "SELECT COUNT(*) as c FROM application 
               WHERE MONTH(application_date) = '$month_num' 
               AND YEAR(application_date) = '$year_num' 
               AND application_status IN ('Approved', 'Lulus')";
    $res_c1 = $conn->query($sql_c1);
    $chart_lulus[] = ($res_c1) ? $res_c1->fetch_assoc()['c'] : 0;

    // status 'Rejected' or equivalent
    $sql_c2 = "SELECT COUNT(*) as c FROM application 
               WHERE MONTH(application_date) = '$month_num' 
               AND YEAR(application_date) = '$year_num' 
               AND application_status IN ('Rejected', 'Gagal', 'Ditolak')";
    $res_c2 = $conn->query($sql_c2);
    $chart_ditolak[] = ($res_c2) ? $res_c2->fetch_assoc()['c'] : 0;
}

// UTILITY FUNCTIONS
function get_status_badge($status) {
    // map various status to badges
    $s = strtolower($status);
    if (in_array($s, ['menunggu', 'pending', 'new', 'baru'])) {
        return '<span class="badge bg-secondary bg-opacity-10 text-secondary fw-normal">Menunggu</span>';
    } elseif (in_array($s, ['dalam proses', 'in process', 'processing'])) {
        return '<span class="badge bg-primary bg-opacity-10 text-primary fw-normal">Dalam Proses</span>';
    } elseif (in_array($s, ['lulus', 'approved', 'success'])) {
        return '<span class="badge bg-success bg-opacity-10 text-success fw-normal">Lulus</span>';
    } elseif (in_array($s, ['gagal', 'ditolak', 'rejected'])) {
        return '<span class="badge bg-danger bg-opacity-10 text-danger fw-normal">Ditolak</span>';
    } else {
        return '<span class="badge bg-light text-dark border fw-normal">'.htmlspecialchars($status).'</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Papan Pemuka</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css"> 
    <style>
        .stat-card-icon {
            font-size: 3.5rem;
            opacity: 0.15;
            position: absolute;
            right: 20px;
            bottom: 10px;
            transform: translateY(10px);
        }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?>

    <div class="content" id="main-content">
        
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Papan Pemuka</h2>
            </div>

            <!-- statistik card -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-primary text-white border-0 shadow-sm position-relative overflow-hidden">
                        <div class="card-body">
                            <h6 class="card-title text-uppercase small">Permohonan (Dalam Proses)</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($stats['proses']); ?></h2>
                            <i class="bi bi-hourglass-split stat-card-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-warning text-dark border-0 shadow-sm position-relative overflow-hidden">
                        <div class="card-body">
                            <h6 class="card-title text-uppercase small">Rayuan / Tiket Rayuan</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($stats['rayuan']); ?></h2>
                            <i class="bi bi-exclamation-circle-fill stat-card-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-danger text-white border-0 shadow-sm position-relative overflow-hidden">
                        <div class="card-body">
                            <h6 class="card-title text-uppercase small">Tiket Aktif</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($stats['maklumbalas']); ?></h2>
                            <i class="bi bi-chat-left-dots-fill stat-card-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-success text-white border-0 shadow-sm position-relative overflow-hidden">
                        <div class="card-body">
                            <h6 class="card-title text-uppercase small">Jumlah Pengguna</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format($stats['pengguna']); ?></h2>
                            <i class="bi bi-people-fill stat-card-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-12">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white border-bottom-0 py-3">
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-lightning-fill text-warning me-2"></i> Tindakan Pantas
                            </h5>
                        </div>
                        <div class="list-group list-group-flush p-3">
                            <a href="pengurusan-bantuan.php" class="list-group-item list-group-item-action border-0 mb-2 rounded shadow-sm">
                                <i class="bi bi-folder-check me-2"></i> Pengurusan Bantuan
                            </a>
                            <a href="maklum-balas.php" class="list-group-item list-group-item-action border-0 mb-2 rounded shadow-sm">
                                <i class="bi bi-chat-dots me-2"></i> Pengurusan Maklum Balas
                            </a>
                            <a href="pengurusan-kandungan-portal.php" class="list-group-item list-group-item-action border-0 mb-2 rounded shadow-sm">
                                <i class="bi bi-pencil-square me-2"></i> Urus Kandungan Portal
                            </a>
                            <a href="pengurusan-akaun.php" class="list-group-item list-group-item-action border-0 rounded shadow-sm">
                                <i class="bi bi-people me-2"></i> Urus Pengguna & Agensi
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- chart permohonan -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom-0 py-3">
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-bar-chart-line-fill text-success me-2"></i> Statistik Permohonan (6 Bulan Terkini)
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div style="height: 400px;"> 
                                <canvas id="permohonanChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <?php include "../../includes/admin/footer.php"; ?>
        
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    
    <script>
    // PHP to JavaScript data transfer
    const chartLabels = <?php echo json_encode($chart_labels); ?>;
    const dataLulus = <?php echo json_encode($chart_lulus); ?>;
    const dataDitolak = <?php echo json_encode($chart_ditolak); ?>;

    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('permohonanChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartLabels,
                    datasets: [
                        {
                            label: 'Lulus',
                            data: dataLulus,
                            backgroundColor: 'rgba(25, 135, 84, 0.7)', // success
                            borderColor: 'rgba(25, 135, 84, 1)',
                            borderWidth: 1
                        },
                        {
                            label: 'Ditolak',
                            data: dataDitolak,
                            backgroundColor: 'rgba(220, 53, 69, 0.7)', // danger
                            borderColor: 'rgba(220, 53, 69, 1)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, 
                    scales: {
                        y: {
                            beginAtZero: true,
                            grace: '5%',
                            ticks: { precision: 0 } 
                        }
                    },
                    plugins: {
                        legend: { display: true }
                    }
                }
            });
        }
    });
    </script>
</body>
</html>