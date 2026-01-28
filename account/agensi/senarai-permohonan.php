<?php
session_start();
include '../../includes/db_connect.php';

// check if staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// get financial aid ID dari URL
if (!isset($_GET['aid_id']) || empty($_GET['aid_id'])) {
    // Jika tiada ID, kembali ke halaman senarai bantuan
    header("Location: pengurusan-permohonan.php");
    exit();
}

$aid_id = mysqli_real_escape_string($conn, $_GET['aid_id']);

// get financial aid details
$sqlAid = "SELECT * FROM financial_aid WHERE financialaid_ID = '$aid_id'";
$resAid = mysqli_query($conn, $sqlAid);
$aidData = mysqli_fetch_assoc($resAid);

if (!$aidData) {
    echo "Bantuan tidak dijumpai.";
    exit();
}

// filter dan pagination setup
$limit = isset($_COOKIE['pref_rowLimit']) ? (int)$_COOKIE['pref_rowLimit'] : 25;
if ($limit < 1) $limit = 25;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// filter parameters
$search_query = isset($_GET['q']) ? $_GET['q'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// create query conditions
$whereClause = "WHERE a.financialaid_ID = '$aid_id'";

if (!empty($search_query)) {
    $searchSafe = mysqli_real_escape_string($conn, $search_query);
    $whereClause .= " AND (ap.applicant_name LIKE '%$searchSafe%' OR ap.applicant_ICNum LIKE '%$searchSafe%' OR a.application_reference LIKE '%$searchSafe%')";
}

if (!empty($filter_status)) {
    $statusSafe = mysqli_real_escape_string($conn, $filter_status);
    $whereClause .= " AND a.application_status = '$statusSafe'";
}

// main query for applications
$sqlApp = "SELECT 
            a.application_ID,
            a.application_reference,
            a.application_date,
            a.application_status,
            a.fuzzy_resultscore,
            ap.applicant_name,
            ap.applicant_ICNum,
            ap.applicant_emailAddress
           FROM application a
           JOIN applicant ap ON a.applicant_ID = ap.applicant_ID
           $whereClause
           ORDER BY a.application_date DESC
           LIMIT $offset, $limit";

$resultApp = mysqli_query($conn, $sqlApp);

// query to count total records for pagination
$sqlCount = "SELECT COUNT(*) as total 
             FROM application a 
             JOIN applicant ap ON a.applicant_ID = ap.applicant_ID
             $whereClause";
$resCount = mysqli_query($conn, $sqlCount);
$rowCount = mysqli_fetch_assoc($resCount);
$totalRecords = $rowCount['total'];
$totalPages = ceil($totalRecords / $limit);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Pemohon - <?= htmlspecialchars($aidData['financialaid_name']); ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    
    <div class="no-print">
        <?php include "../../includes/agensi/sidebar.php"; ?>
    </div>

    <div class="content" id="main-content">
        <div class="no-print">
            <?php include "../../includes/agensi/navbar.php"; ?>
        </div>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4 no-print">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="pengurusan-permohonan.php" class="text-decoration-none">Pengurusan Permohonan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Senarai Permohonan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Senarai Permohonan</h2>
            </div>

            <div class="card shadow-sm mb-4 border-primary border-start border-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="fw-bold text-primary mb-1">
                                <?= htmlspecialchars($aidData['financialaid_name']); ?>
                            </h4>
                            <span class="badge bg-dark mb-3"><?= htmlspecialchars($aidData['financialaid_code']); ?></span>
                            
                            <div class="row g-3 mt-1">
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Tempoh Permohonan</small>
                                    <span class="fw-semibold">
                                        <?= date("d M Y", strtotime($aidData['financialAid_startApply'])); ?> - 
                                        <?= date("d M Y", strtotime($aidData['financialAid_endDate'])); ?>
                                    </span>
                                </div>
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Jumlah Bajet</small>
                                    <span class="fw-semibold">RM <?= number_format($aidData['financialaid_budget'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end d-flex flex-column justify-content-center">
                            <div class="p-3 bg-light rounded text-center">
                                <h1 class="fw-bold mb-0 text-primary"><?= $totalRecords; ?></h1>
                                <small class="text-muted">Jumlah Pemohon</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4 no-print">
                <div class="card-body">
                    <form action="" method="GET" class="row g-2">
                        <input type="hidden" name="aid_id" value="<?= $aid_id; ?>">
                        
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control" placeholder="Cari Nama / No. KP / Rujukan..." value="<?= htmlspecialchars($search_query); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="status" class="form-select">
                                <option value="">- Semua Status -</option>
                                <option value="Baru" <?= $filter_status == 'Baru' ? 'selected' : ''; ?>>Baru</option>
                                <option value="Diproses" <?= $filter_status == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                                <option value="Lulus" <?= $filter_status == 'Lulus' ? 'selected' : ''; ?>>Lulus</option>
                                <option value="Ditolak" <?= $filter_status == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Tapis</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No.</th>
                                    <th>Rujukan</th>
                                    <th>Maklumat Pemohon</th>
                                    <th>Tarikh Mohon</th>
                                    <th class="text-center">Skor Fuzzy</th>
                                    <th>Status</th>
                                    <th class="text-end no-print">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resultApp && mysqli_num_rows($resultApp) > 0): ?>
                                    <?php 
                                    $no = $offset + 1;
                                    while($row = mysqli_fetch_assoc($resultApp)): 
                                        $date = date("d/m/Y", strtotime($row['application_date']));
                                        
                                        $statusBadge = 'bg-secondary';
                                        if($row['application_status'] == 'Lulus') $statusBadge = 'bg-success';
                                        elseif($row['application_status'] == 'Ditolak') $statusBadge = 'bg-danger';
                                        elseif($row['application_status'] == 'Diproses') $statusBadge = 'bg-warning text-dark';

                                        $rawScore = floatval($row['fuzzy_resultscore']);
                                        
                                        $decimalScore = $rawScore / 100; 

                                        if ($rawScore >= 80) {
                                            $scoreColor = 'text-success fw-bold';
                                            $scoreLabel = 'Sangat Layak';
                                        } elseif ($rawScore >= 50) {
                                            $scoreColor = 'text-warning fw-bold';
                                            $scoreLabel = 'Layak';
                                        } else {
                                            $scoreColor = 'text-danger fw-bold';
                                            $scoreLabel = 'Kurang Layak';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?= htmlspecialchars($row['application_reference']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="fw-bold"><?= htmlspecialchars($row['applicant_name']); ?></span>
                                                <small class="text-muted"><?= htmlspecialchars($row['applicant_ICNum']); ?></small>
                                            </div>
                                        </td>
                                        <td><?= $date; ?></td>
                                        <td class="text-center">
                                            <div class="d-flex flex-column">
                                                <span class="<?= $scoreColor; ?> fs-5"><?= number_format($rawScore, 2); ?>%</span>
                                                <small class="text-muted" style="font-size: 0.7rem;"><?= $scoreLabel; ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $statusBadge; ?>">
                                                <?= htmlspecialchars($row['application_status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end no-print">
                                            <a href="butiran-permohonan.php?id=<?= $row['application_ID']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i> Lihat
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-people fs-1 d-block mb-3"></i>
                                            Tiada pemohon dijumpai untuk kriteria ini.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white d-flex justify-content-between align-items-center no-print">
                    <small class="text-muted">
                        Rekod <?= ($totalRecords > 0) ? $offset + 1 : 0; ?> - <?= min($offset + $limit, $totalRecords); ?> dari <?= $totalRecords; ?>
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?aid_id=<?= $aid_id; ?>&page=<?= $page - 1; ?>&q=<?= urlencode($search_query); ?>&status=<?= urlencode($filter_status); ?>">Pre</a>
                            </li>
                            <?php for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?aid_id=<?= $aid_id; ?>&page=<?= $i; ?>&q=<?= urlencode($search_query); ?>&status=<?= urlencode($filter_status); ?>"><?= $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?aid_id=<?= $aid_id; ?>&page=<?= $page + 1; ?>&q=<?= urlencode($search_query); ?>&status=<?= urlencode($filter_status); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>

        </div>
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
</body>
</html>