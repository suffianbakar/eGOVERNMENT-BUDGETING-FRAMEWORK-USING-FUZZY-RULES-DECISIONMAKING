<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if admin is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

// connect to database
include '../../includes/db_connect.php';

// filter ID dari URL jika ada
$filterID = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : null;

// statistics queries
$sqlBug = "SELECT COUNT(*) as total FROM ticket WHERE ticket_category LIKE '%Aduan Teknikal%'";
$resBug = mysqli_query($conn, $sqlBug);
$countBug = mysqli_fetch_assoc($resBug)['total'] ?? 0;

$sqlPolicy = "SELECT COUNT(*) as total FROM ticket WHERE ticket_category LIKE '%Pertanyaan Am%'";
$resPolicy = mysqli_query($conn, $sqlPolicy);
$countPolicy = mysqli_fetch_assoc($resPolicy)['total'] ?? 0;

$currentMonth = date('m');
$currentYear = date('Y');
$sqlSelesai = "SELECT COUNT(*) as total FROM ticket 
               WHERE ticket_status = 'Selesai' 
               AND MONTH(created_At) = '$currentMonth' 
               AND YEAR(created_At) = '$currentYear'";
$resSelesai = mysqli_query($conn, $sqlSelesai);
$countSelesai = mysqli_fetch_assoc($resSelesai)['total'] ?? 0;

// ticket retrieval query
$whereClause = "";
if ($filterID) {
    $whereClause = " WHERE t.ticket_ID = '$filterID' OR t.ticket_reference = '$filterID' ";
}

$sqlTickets = "SELECT 
                  t.ticket_ID, t.ticket_reference, t.ticket_subject, t.ticket_category, 
                  t.ticket_status, t.created_At, t.applicant_ID, t.staff_ID,
                  a.applicant_name, 
                  s.staff_name 
                FROM ticket t
                LEFT JOIN applicant a ON t.applicant_ID = a.applicant_ID
                LEFT JOIN staff s ON t.staff_ID = s.staff_ID
                $whereClause
                GROUP BY t.ticket_reference 
                ORDER BY t.created_At DESC";

$resultTickets = mysqli_query($conn, $sqlTickets);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pusat Maklum Balas</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
    <style>
        .table-responsive { min-height: 400px; }
        .text-truncate-custom { max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: inline-block; }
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
                    <li class="breadcrumb-item active">Maklum Balas <?php echo $filterID ? "(Carian: #$filterID)" : ""; ?></li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Maklum Balas</h2>
                    <?php if ($filterID): ?>
                        <a href="maklum-balas.php" class="btn btn-sm btn-outline-secondary mt-2">
                            <i class="bi bi-arrow-left"></i> Papar Semua
                        </a>
                    <?php endif; ?>
                </div>
                <div class="btn-group">
                    <button class="btn btn-outline-secondary">Arkib</button>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-3 border-start border-4 border-danger">
                        <h6 class="text-muted small mb-1">Aduan Teknikal (Sistem)</h6>
                        <h3 class="fw-bold mb-0"><?php echo $countBug; ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-3 border-start border-4 border-primary">
                        <h6 class="text-muted small mb-1">Pertanyaan Am (Bantuan)</h6>
                        <h3 class="fw-bold mb-0"><?php echo $countPolicy; ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-3 border-start border-4 border-success">
                        <h6 class="text-muted small mb-1">Tiket Selesai (Bulan Ini)</h6>
                        <h3 class="fw-bold mb-0"><?php echo $countSelesai; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">No. Rujukan</th>
                                    <th>Pengirim</th>
                                    <th>Perkara</th>
                                    <th>Kategori</th>
                                    <th>Tarikh</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (mysqli_num_rows($resultTickets) > 0) {
                                    while($row = mysqli_fetch_assoc($resultTickets)) {
                                        // determine sender type
                                        if (!empty($row['applicant_ID'])) {
                                            $namaPengirim = $row['applicant_name'];
                                            $labelPengirim = '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary" style="font-size:10px;">Awam</span>';
                                        } else {
                                            $namaPengirim = $row['staff_name'] ?? 'Sistem / Tidak Diketahui';
                                            $labelPengirim = '<span class="badge bg-info bg-opacity-10 text-info border border-info" style="font-size:10px;">Pegawai</span>';
                                        }

                                        // status badge class
                                        $statusClass = 'bg-secondary';
                                        $statusText = $row['ticket_status'];
                                        
                                        if (stripos($statusText, 'Baru') !== false) $statusClass = 'bg-primary';
                                        elseif (stripos($statusText, 'Proses') !== false || stripos($statusText, 'Dibalas') !== false) $statusClass = 'bg-warning text-dark';
                                        elseif (stripos($statusText, 'Selesai') !== false) $statusClass = 'bg-success';
                                        elseif (stripos($statusText, 'Tolak') !== false) $statusClass = 'bg-danger';

                                        $date = date("d M Y", strtotime($row['created_At']));
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="text-dark fw-bold">#<?php echo htmlspecialchars($row['ticket_reference']); ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold text-truncate-custom">
                                                <?php echo htmlspecialchars($namaPengirim); ?>
                                            </span>
                                            <div class="mt-1">
                                                <?php echo $labelPengirim; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['ticket_subject']); ?>">
                                            <?php echo htmlspecialchars($row['ticket_subject']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($row['ticket_category']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo $date; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $statusClass; ?> rounded-pill">
                                            <?php echo htmlspecialchars($statusText); ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="tiket-maklum-balas.php?id=<?php echo $row['ticket_ID']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    } 
                                } else { 
                                ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            Tiada maklum balas ditemui.
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
</body>
</html>