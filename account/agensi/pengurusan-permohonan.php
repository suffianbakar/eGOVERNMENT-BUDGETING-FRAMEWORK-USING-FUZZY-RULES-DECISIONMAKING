<?php
session_start();
include '../../includes/db_connect.php';

if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// get settings from cookies
$limit = isset($_COOKIE['pref_rowLimit']) ? (int)$_COOKIE['pref_rowLimit'] : 25;
if ($limit < 1) $limit = 25; 

// default sort order
$sortOrder = isset($_COOKIE['pref_sortOrder']) ? $_COOKIE['pref_sortOrder'] : 'latest';
$orderSQL = ($sortOrder == 'oldest') ? 'ASC' : 'DESC';

// get filter from GET
$current_filter = isset($_GET['filter_bantuan']) ? $_GET['filter_bantuan'] : 'Semua';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1; 

$offset = ($page - 1) * $limit;

// build query conditions
$whereClause = "WHERE 1=1"; 

if ($current_filter != 'Semua') {
    $bantuanSafe = mysqli_real_escape_string($conn, $current_filter);
    $whereClause .= " AND f.financialaid_name = '$bantuanSafe'";
}

// main query to fetch financial aids with applicant counts
$sql = "SELECT 
            f.financialaid_ID,
            f.financialaid_code,
            f.financialaid_name,
            f.financialAid_startApply,
            f.financialAid_endDate,
            COUNT(a.application_ID) as bilangan_pemohon
        FROM financial_aid f
        LEFT JOIN application a ON f.financialaid_ID = a.financialaid_ID
        $whereClause
        GROUP BY f.financialaid_ID, f.financialaid_code, f.financialaid_name, f.financialAid_startApply, f.financialAid_endDate
        ORDER BY f.financialAid_startApply $orderSQL
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);

// query for pagination count
$sqlCount = "SELECT COUNT(*) as total 
             FROM financial_aid f 
             $whereClause";
$countResult = mysqli_query($conn, $sqlCount);
$countRow = mysqli_fetch_assoc($countResult);
$totalRecords = $countRow['total'];
$totalPages = ceil($totalRecords / $limit);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Senarai Bantuan & Pemohon</title>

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
                    <li class="breadcrumb-item active" aria-current="page">Pengurusan Bantuan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="fw-bold">Pengurusan Bantuan</h2>
            </div>

            <div class="card shadow-sm mb-4 no-print">
                <div class="card-header bg-light">
                    <i class="bi bi-funnel-fill me-2"></i> Tapis Bantuan
                </div>
                <div class="card-body">
                    <form action="" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label for="filter_bantuan" class="form-label">Cari Nama Bantuan</label>
                            <select name="filter_bantuan" id="filter_bantuan" class="form-select">
                                <option value="Semua" <?= $current_filter == 'Semua' ? 'selected' : ''; ?>>Semua Bantuan</option>
                                <?php
                                $sqlAid = "SELECT financialaid_name FROM financial_aid ORDER BY financialaid_name ASC";
                                $resAid = mysqli_query($conn, $sqlAid);
                                if ($resAid) {
                                    while($rowAid = mysqli_fetch_assoc($resAid)){
                                        $selected = ($current_filter == $rowAid['financialaid_name']) ? 'selected' : '';
                                        echo "<option value='".htmlspecialchars($rowAid['financialaid_name'])."' $selected>".htmlspecialchars($rowAid['financialaid_name'])."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">Cari</button>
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
                                    <th>Kod Bantuan</th>
                                    <th>Nama Bantuan</th>
                                    <th>Tarikh Permohonan</th>
                                    <th class="text-center">Jumlah Permohonan</th>
                                    <th class="text-end no-print">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                    <?php 
                                    $count = 1; 
                                    while($row = mysqli_fetch_assoc($result)): 
                                    ?>
                                        <?php
                                            $startDate = date("d M Y", strtotime($row['financialAid_startApply'])); 
                                            $endDate = date("d M Y", strtotime($row['financialAid_endDate']));
                                            $rowNumber = $offset + $count;
                                            
                                            $applicantCount = $row['bilangan_pemohon'];
                                        ?>
                                        <tr>
                                            <td><?= $rowNumber; ?>.</td>
                                            
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?= htmlspecialchars($row['financialaid_code']); ?>
                                                </span>
                                            </td>
                                            
                                            <td class="fw-bold">
                                                <?= htmlspecialchars($row['financialaid_name']); ?>
                                            </td>

                                            <td>
                                                <?= $startDate; ?> hingga <?= $endDate; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                    <?= $applicantCount; ?> 
                                            </td>
                                            
                                            <td class="text-end no-print">
                                                <a href="senarai-permohonan.php?aid_id=<?= $row['financialaid_ID']; ?>" class="btn btn-sm btn-outline-primary" title="Lihat Senarai Pemohon">
                                                    <i class="bi bi-people-fill"></i> Senarai Permohonan
                                                </a>
                                            </td>
                                        </tr>
                                    <?php 
                                    $count++;
                                    endwhile; 
                                    ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="bi bi-clipboard-x fs-1 d-block mb-3"></i>
                                            Tiada rekod bantuan dijumpai.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="card-footer bg-white d-flex justify-content-between align-items-center no-print">
                    <small class="text-muted">
                        Menunjukkan <?= ($result && mysqli_num_rows($result) > 0) ? $offset + 1 : 0; ?> - <?= min($offset + $limit, $totalRecords); ?> daripada <?= $totalRecords; ?> bantuan
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?= $page - 1; ?>&filter_bantuan=<?= urlencode($current_filter); ?>">Previous</a>
                            </li>

                            <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            for($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?= $i; ?>&filter_bantuan=<?= urlencode($current_filter); ?>"><?= $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?= $page + 1; ?>&filter_bantuan=<?= urlencode($current_filter); ?>">Next</a>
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