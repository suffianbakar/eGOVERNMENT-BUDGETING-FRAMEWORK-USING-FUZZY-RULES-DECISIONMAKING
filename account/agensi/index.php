<?php
session_start();
include '../../includes/db_connect.php';

// check if user is logged in as agensi
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// fetch data
// total application
$sql_new = "SELECT COUNT(*) as count FROM application WHERE DATE(application_date) = CURDATE()";
$res_new = mysqli_query($conn, $sql_new);
$row_new = mysqli_fetch_assoc($res_new);
$new_today = $row_new['count'] ?? 0;

// get eligible applicant
$sql_layak = "SELECT COUNT(*) as count FROM application WHERE fuzzy_result = 'Layak'";
$res_layak = mysqli_query($conn, $sql_layak);
$row_layak = mysqli_fetch_assoc($res_layak);
$total_layak = $row_layak['count'] ?? 0;

// get budget utilization
$sql_budget_used = "SELECT SUM(application_amount) as used FROM application WHERE application_status = 'Approved'";
$res_budget_used = mysqli_query($conn, $sql_budget_used);
$row_budget_used = mysqli_fetch_assoc($res_budget_used);
$amount_used = $row_budget_used['used'] ?? 0;

$sql_budget_total = "SELECT SUM(financialaid_budget) as total FROM financial_aid";
$res_budget_total = mysqli_query($conn, $sql_budget_total);
$row_budget_total = mysqli_fetch_assoc($res_budget_total);
$amount_total = $row_budget_total['total'] ?? 1; // Avoid division by zero

$budget_percentage = round(($amount_used / $amount_total) * 100, 1);

// get pending appeals
$sql_appeal = "SELECT COUNT(*) as count FROM application_appeal WHERE applicationAppeal_status = 'Pending'";
$res_appeal = mysqli_query($conn, $sql_appeal);
$row_appeal = mysqli_fetch_assoc($res_appeal);
$total_appeal = $row_appeal['count'] ?? 0;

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
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/agensi/sidebar.php"; ?>

    <div class="content" id="main-content">
        
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-4 p-md-5">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Selamat Kembali</h2>
                    <p class="text-muted">Ringkasan prestasi permohonan semasa untuk myBANTUAN.</p>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge bg-light text-dark border px-3 py-2 d-flex align-items-center">
                        <i class="bi bi-calendar-event me-2"></i> <?php echo date("d M Y"); ?>
                    </span>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted small text-uppercase fw-bold">Permohonan Baru (Hari Ini)</h6>
                                    <h2 class="fw-bold text-dark mt-2"><?php echo $new_today; ?></h2>
                                    <small class="text-success"><i class="bi bi-arrow-up"></i> Data Hari Ini</small>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                                    <i class="bi bi-file-earmark-person-fill fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted small text-uppercase fw-bold">Layak (Skor Tinggi)</h6>
                                    <h2 class="fw-bold text-success mt-2"><?php echo $total_layak; ?></h2>
                                    <small class="text-muted">Fuzzy Score > 0.8</small>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success">
                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted small text-uppercase fw-bold">Bajet Digunakan</h6>
                                    <h2 class="fw-bold text-warning mt-2"><?php echo $budget_percentage; ?>%</h2>
                                    <small class="text-muted">RM <?php echo number_format($amount_used/1000, 1); ?>k / <?php echo number_format($amount_total/1000, 1); ?>k</small>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded-circle text-warning">
                                    <i class="bi bi-pie-chart-fill fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="text-muted small text-uppercase fw-bold">Rayuan Menunggu</h6>
                                    <h2 class="fw-bold text-danger mt-2"><?php echo $total_appeal; ?></h2>
                                    <small class="<?php echo ($total_appeal > 0) ? 'text-danger' : 'text-muted'; ?>">
                                        <?php echo ($total_appeal > 0) ? 'Perlu tindakan segera' : 'Tiada rayuan baru'; ?>
                                    </small>
                                </div>
                                <div class="bg-danger bg-opacity-10 p-3 rounded-circle text-danger">
                                    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold"><i class="bi bi-graph-up-arrow me-2"></i>Trend Kelulusan (Terkini)</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="dashboardBudgetChart" height="100"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="m-0 fw-bold"><i class="bi bi-layers-half me-2"></i>Kategori Kelayakan Berdasarkan Skor Kelayakan Fuzzy</h6>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-center">
                            <canvas id="dashboardFuzzyPie" height="200"></canvas>
                            <div class="mt-3 text-center small text-muted">
                                *Data berdasarkan pengiraan automatik sistem
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="m-0 fw-bold">Permohonan Terkini (5 Terawal)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Pemohon</th>
                                <th>Jenis Bantuan</th>
                                <th>Tarikh</th>
                                <th>Skor Fuzzy (Prioriti)</th>
                                <th class="text-end pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_recent = "SELECT 
                                            app.application_ID,
                                            app.application_reference,
                                            a.applicant_name,
                                            f.financialaid_name,
                                            app.application_date,
                                            app.fuzzy_resultscore,
                                            app.application_status
                                           FROM application app
                                           JOIN applicant a ON app.applicant_ID = a.applicant_ID
                                           JOIN financial_aid f ON app.financialaid_ID = f.financialaid_ID
                                           ORDER BY app.application_date DESC 
                                           LIMIT 5";
                            
                            $res_recent = mysqli_query($conn, $sql_recent);

                            if (mysqli_num_rows($res_recent) > 0) {
                                while ($row = mysqli_fetch_assoc($res_recent)) {
                                    $score = $row['fuzzy_resultscore'];
                                    // determine score by using badge
                                    if ($score >= 0.8) {
                                        $badge_class = "bg-success text-success border-success";
                                        $score_text = "Sangat Layak";
                                    } elseif ($score >= 0.5) {
                                        $badge_class = "bg-warning text-warning border-warning";
                                        $score_text = "Sederhana";
                                    } else {
                                        $badge_class = "bg-danger text-danger border-danger";
                                        $score_text = "Kurang Layak";
                                    }
                                    // determine status badge
                                    $status = $row['application_status'];
                                    $status_badge = match($status) {
                                        'Approved', 'Lulus' => 'bg-success',
                                        'Rejected', 'Gagal' => 'bg-danger',
                                        default => 'bg-warning text-dark'
                                    };

                                    // format date
                                    $date = date("d M Y", strtotime($row['application_date']));

                                    echo "
                                    <tr>
                                        <td class='ps-4'>
                                            <div class='d-flex align-items-center'>
                                                <div class='avatar-sm bg-secondary text-white rounded-circle me-2 d-flex align-items-center justify-content-center' style='width:35px; height:35px;'>" . substr($row['applicant_name'], 0, 1) . "</div>
                                                <div>
                                                    <span class='fw-bold d-block'>". htmlspecialchars($row['applicant_name']) ."</span>
                                                    <small class='text-muted'>ID: ". htmlspecialchars($row['application_reference']) ."</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>". htmlspecialchars($row['financialaid_name']) ."</td>
                                        <td>". $date ."</td>
                                        <td>
                                            <span class='badge {$badge_class} bg-opacity-10 border'>
                                                {$score} ({$score_text})
                                            </span>
                                        </td>
                                        <td class='text-end pe-4'><span class='badge {$status_badge}'>". htmlspecialchars($status) ."</span></td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center py-4'>Tiada permohonan terkini.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-center py-2">
                    <a href="senarai-permohonan.php" class="text-decoration-none fw-bold small">Lihat Semua Permohonan</a>
                </div>
            </div>

        </div>
        
        <?php include "../../includes/agensi/footer.php"; ?>
        
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
    
    <script>
        <?php 
            // count all totals for pie chart
            $sql_pie = "SELECT 
                SUM(CASE WHEN fuzzy_result = 'Layak' THEN 1 ELSE 0 END) as total_layak,
                SUM(CASE WHEN fuzzy_result = 'Tidak Layak' THEN 1 ELSE 0 END) as total_tidak_layak
            FROM application";
            $res_pie = mysqli_query($conn, $sql_pie);
            $data_pie = mysqli_fetch_assoc($res_pie);

            $layak = $data_pie['total_layak'] ?? 0;
            $tidak_layak = $data_pie['total_tidak_layak'] ?? 0;
            ?>
                    
    const ctxPie = document.getElementById('dashboardFuzzyPie').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: ['Layak', 'Tidak Layak'],
            datasets: [{
                data: [<?= $layak ?>, <?= $tidak_layak ?>],
                backgroundColor: ['#198754', '#dc3545'], // green = eligible, red = not eligible
                borderWidth: 0
            }]
        },
        options: { 
            responsive: true, 
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    </script>

</body>
</html>