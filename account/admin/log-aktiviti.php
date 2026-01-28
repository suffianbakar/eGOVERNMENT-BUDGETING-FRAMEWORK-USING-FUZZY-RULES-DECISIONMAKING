<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php'; 

// filter variables
$whereClause = "WHERE 1=1"; // default clause to simplify appending conditions

// date filter
if (isset($_GET['start_date']) && !empty($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $start = mysqli_real_escape_string($conn, $_GET['start_date']);
    $end = mysqli_real_escape_string($conn, $_GET['end_date']);
    // Tambah masa 23:59:59 pada end date supaya cover satu hari penuh
    $whereClause .= " AND (tarikh BETWEEN '$start 00:00:00' AND '$end 23:59:59')";
}

// role filter
if (isset($_GET['role']) && $_GET['role'] != 'Semua' && !empty($_GET['role'])) {
    $filterRole = mysqli_real_escape_string($conn, $_GET['role']);
    // Kita filter berdasarkan 'raw_role' yang kita set dalam SQL bawah
    $whereClause .= " AND raw_role = '$filterRole'";
}

// get list of distinct staff roles for filter dropdown
$roleQuery = "SELECT DISTINCT staff_roles FROM staff ORDER BY staff_roles ASC";
$roleResult = mysqli_query($conn, $roleQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Log Aktiviti</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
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
                    <li class="breadcrumb-item active" aria-current="page">Log Aktiviti</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Log Aktiviti</h2>
                <a href="log-aktiviti.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Tapis
                </a>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form class="row g-3" method="GET" action="">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tarikh Mula</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo isset($_GET['start_date']) ? $_GET['start_date'] : ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tarikh Tamat</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo isset($_GET['end_date']) ? $_GET['end_date'] : ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Peranan</label>
                            <select name="role" class="form-select">
                                <option value="Semua">Semua</option>
                                
                                <?php
                                if ($roleResult && mysqli_num_rows($roleResult) > 0) {
                                    while ($r = mysqli_fetch_assoc($roleResult)) {
                                        $dbRoleValue = $r['staff_roles'];
                                        
                                        $displayName = $dbRoleValue;
                                        if($dbRoleValue == '1') $displayName = "Admin Kementerian";
                                        if($dbRoleValue == '2') $displayName = "Pegawai Agensi";
                                        
                                        // check if this role is selected
                                        $selected = (isset($_GET['role']) && $_GET['role'] == $dbRoleValue) ? 'selected' : '';
                                        
                                        echo "<option value='$dbRoleValue' $selected>$displayName</option>";
                                    }
                                }
                                ?>
                                <option value="applicant" <?php if(isset($_GET['role']) && $_GET['role'] == 'applicant') echo 'selected'; ?>>Pemohon Awam</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Tapis Log</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Masa / Tarikh</th>
                                    <th>Pengguna</th>
                                    <th>Peranan (Display)</th>
                                    <th>Aktiviti</th>
                                    <th class="text-end pe-4">Kategori</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // union query to combine logs from staff logins, ticket creations, and application submissions
                                $unionQuery = "
                                SELECT * FROM (
                                    (SELECT 
                                        last_Login as tarikh,
                                        staff_name as nama_pengguna,
                                        staff_roles as raw_role, 
                                        'Log Masuk Terakhir' as aktiviti,
                                        'LOGIN' as kategori
                                    FROM staff 
                                    WHERE last_Login IS NOT NULL)

                                    UNION ALL

                                    (SELECT 
                                        created_At as tarikh,
                                        CONCAT('Tiket ID: ', ticket_reference) as nama_pengguna,
                                        'applicant' as raw_role,
                                        CONCAT('Mencipta tiket: ', ticket_subject) as aktiviti,
                                        'TICKET' as kategori
                                    FROM ticket)

                                    UNION ALL

                                    (SELECT 
                                        application_date as tarikh,
                                        CONCAT('App ID: ', application_ID) as nama_pengguna,
                                        'applicant' as raw_role,
                                        'Menghantar permohonan baru' as aktiviti,
                                        'APPLICATION' as kategori
                                    FROM application)
                                ) AS log_maya 
                                $whereClause 
                                ORDER BY tarikh DESC 
                                LIMIT 100";

                                $result = mysqli_query($conn, $unionQuery);

                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        
                                        // date formatting
                                        $dateObj = new DateTime($row['tarikh']);
                                        $formattedDate = $dateObj->format('d M Y');
                                        $formattedTime = $dateObj->format('h:i A');

                                        // change name and badge color based on role
                                        $rawRole = $row['raw_role'];
                                        $displayRole = "";
                                        $badgeColor = "bg-secondary"; // default color

                                        if ($rawRole == 'AdminKementerian' || $rawRole == '1') {
                                            $displayRole = "Admin Kementerian";
                                            $badgeColor = "bg-dark text-white";
                                        } 
                                        elseif ($rawRole == 'PegawaiAgensi' || $rawRole == '2') {
                                            $displayRole = "Pegawai Kementerian / Pegawai Agensi";
                                            $badgeColor = "bg-primary bg-opacity-10 text-primary";
                                        } 
                                        elseif ($rawRole == 'applicant') {
                                            $displayRole = "Pemohon Awam";
                                            $badgeColor = "bg-success bg-opacity-10 text-success";
                                        } 
                                        else {
                                            $displayRole = "Lain-lain (" . $rawRole . ")";
                                        }
                                        ?>
                                        
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold"><?php echo $formattedDate; ?></div>
                                                <small class="text-muted"><?php echo $formattedTime; ?></small>
                                            </td>
                                            <td class="fw-bold">
                                                <?php echo htmlspecialchars($row['nama_pengguna']); ?>
                                            </td>
                                            <td>
                                                <span class="badge border <?php echo $badgeColor; ?>">
                                                    <?php echo $displayRole; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $row['aktiviti']; ?></td>
                                            <td class="text-end pe-4">
                                                <span class="badge bg-light text-dark border"><?php echo $row['kategori']; ?></span>
                                            </td>
                                        </tr>

                                        <?php
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center py-5 text-muted'>Tiada rekod ditemui untuk tapisan ini.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3">
                    <small class="text-muted">Nota: Rekod dipaparkan adalah gabungan aktiviti Login, Tiket, dan Permohonan.</small>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
</body>
</html>