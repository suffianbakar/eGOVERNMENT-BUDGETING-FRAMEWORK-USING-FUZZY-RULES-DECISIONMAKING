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

ini_set('display_errors', 1); 
error_reporting(E_ALL);

include 'send_email.php';

$import_status = "";

// delete staff logic
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if(mysqli_query($conn, "DELETE FROM staff WHERE staff_ID = $id")) {
        echo "<script>alert('Akaun berjaya dipadam.'); window.location='pengurusan-akaun.php';</script>";
    } else {
        echo "<script>alert('Ralat padam: " . mysqli_error($conn) . "'); window.location='pengurusan-akaun.php';</script>";
    }
    exit;
}

// block / unblock staff logic
if (isset($_GET['action']) && ($_GET['action'] == 'block' || $_GET['action'] == 'unblock') && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = ($_GET['action'] == 'unblock') ? 1 : 0; 
    mysqli_query($conn, "UPDATE staff SET staff_status = $status WHERE staff_ID = $id");
    header("Location: pengurusan-akaun.php");
    exit;
}

// rest and resend email logic
if (isset($_GET['action']) && $_GET['action'] == 'resend_email' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT staff.*, unit.unit_name, agency.agency_name 
            FROM staff 
            LEFT JOIN unit ON staff.unit_ID = unit.unit_ID 
            LEFT JOIN agency ON unit.agency_ID = agency.agency_ID 
            WHERE staff.staff_ID = $id";
        
    $q = mysqli_query($conn, $sql);
    $staf = mysqli_fetch_assoc($q);

    if($staf) {
        $sysID = $staf['staff_IDNum']; 
        $email = $staf['staff_email'];
        $name  = $staf['staff_name'];
        $unit_name = $staf['unit_name'];
        $agency_name = $staf['agency_name']; 
        $position = $unit_name . " - " . $agency_name;
        
        $new_pass_raw = $sysID; 
        
        $stmt = $conn->prepare("UPDATE staff SET staff_password = ? WHERE staff_ID = ?");
        $stmt->bind_param("si", $new_pass_raw, $id);
        
        if($stmt->execute()) {
            if(function_exists('hantarEmailStaf')) {
                $status_email = hantarEmailStaf($email, $name, $position, $sysID, $new_pass_raw);
                if($status_email === "BERJAYA") {
                    echo "<script>alert('BERJAYA: Kata laluan di-reset dan dihantar ke e-mel.'); window.location='pengurusan-akaun.php';</script>";
                } else {
                    echo "<script>alert('RALAT EMAIL: $status_email'); window.location='pengurusan-akaun.php';</script>";
                }
            } else {
                echo "<script>alert('Kata laluan di-reset kepada ID ($new_pass_raw) tetapi fungsi email tiada.'); window.location='pengurusan-akaun.php';</script>";
            }
        }
    }
    exit;
}

// add staff logic
if (isset($_POST['add_staff_submit'])) {
    $name   = mysqli_real_escape_string($conn, $_POST['staff_name']);
    $sysID  = mysqli_real_escape_string($conn, $_POST['staff_sysID']); 
    $icNum  = mysqli_real_escape_string($conn, $_POST['staff_ic']); 
    $email  = mysqli_real_escape_string($conn, $_POST['staff_email']);
    $role   = mysqli_real_escape_string($conn, $_POST['staff_role']); 
    $unit   = intval($_POST['staff_unit']);
    
    $dateAppointed = mysqli_real_escape_string($conn, $_POST['staff_date']);
    
    if(empty($dateAppointed)) {
        $dateAppointed = date('Y-m-d H:i:s'); 
    }

    $pass_raw = $sysID; 
    
    $sql = "INSERT INTO staff (
                staff_name, staff_IDNum, staff_ICNum, unit_ID, staff_email, staff_roles, staff_status,
                staff_phoneNum, staff_password, staff_profilePicture, staff_signature,
                staff_dateAppointed, dateAdded, isLoggedIn, last_login, is_2fa_enabled
            ) VALUES (
                '$name', '$sysID', '$icNum', '$unit', '$email', '$role', 1,
                '-', '$pass_raw', 'default.png', 'default.png',
                '$dateAppointed', NOW(), 0, NOW(), 0
            )";

    if(mysqli_query($conn, $sql)) {
        $sql_info = "SELECT unit.unit_name, agency.agency_name 
                     FROM unit LEFT JOIN agency ON unit.agency_ID = agency.agency_ID 
                     WHERE unit.unit_ID = '$unit'";
        $q_unit = mysqli_query($conn, $sql_info);
        $r_unit = mysqli_fetch_assoc($q_unit);
        $jawatan = ($r_unit) ? $r_unit['unit_name'] . " (" . $r_unit['agency_name'] . ")" : "N/A";

        if(function_exists('hantarEmailStaf')) {
            hantarEmailStaf($email, $name, $jawatan, $sysID, $pass_raw);
        }
        $import_status = "staff_success";
    } else {
        echo "<script>alert('Ralat Database: " . mysqli_error($conn) . "');</script>";
    }
}

// update staff logic
if (isset($_POST['update_staff_submit'])) {
    $id     = intval($_POST['edit_staff_id']);
    $name   = mysqli_real_escape_string($conn, $_POST['edit_staff_name']);
    $sysID  = mysqli_real_escape_string($conn, $_POST['edit_staff_sysID']); 
    $icNum  = mysqli_real_escape_string($conn, $_POST['edit_staff_ic']); 
    $email  = mysqli_real_escape_string($conn, $_POST['edit_staff_email']);
    $unit   = intval($_POST['edit_staff_unit']);
    $role   = mysqli_real_escape_string($conn, $_POST['edit_staff_role']); 
    
    $dateAppointed = mysqli_real_escape_string($conn, $_POST['edit_staff_date']);

    $sql_update = "UPDATE staff SET 
                    staff_name='$name', 
                    staff_IDNum='$sysID',
                    staff_ICNum='$icNum',
                    staff_email='$email', 
                    unit_ID='$unit', 
                    staff_roles='$role',
                    staff_dateAppointed='$dateAppointed' 
                   WHERE staff_ID=$id";
    
    if(mysqli_query($conn, $sql_update)) {
        echo "<script>alert('Data dikemaskini!'); window.location='pengurusan-akaun.php';</script>";
    } else {
        echo "<script>alert('Gagal kemaskini: " . mysqli_error($conn) . "');</script>";
    }
}

// data fetching
$agency_res = mysqli_query($conn, "SELECT * FROM agency ORDER BY agency_name ASC");
$agencies = [];
while($a = mysqli_fetch_assoc($agency_res)) {
    $agencies[] = $a;
}

$unit_res = mysqli_query($conn, "SELECT * FROM unit ORDER BY unit_name ASC");
$units = [];
while($u = mysqli_fetch_assoc($unit_res)) {
    $units[] = $u;
}

$q_admin = mysqli_query($conn, "SELECT staff.*, unit.unit_name, unit.agency_ID, agency.agency_name 
                                FROM staff 
                                LEFT JOIN unit ON staff.unit_ID = unit.unit_ID 
                                LEFT JOIN agency ON unit.agency_ID = agency.agency_ID
                                WHERE staff.staff_roles = 'AdminKementerian'");

$q_staff = mysqli_query($conn, "SELECT staff.*, unit.unit_name, unit.agency_ID, agency.agency_name 
                                FROM staff 
                                LEFT JOIN unit ON staff.unit_ID = unit.unit_ID 
                                LEFT JOIN agency ON unit.agency_ID = agency.agency_ID
                                WHERE staff.staff_roles = 'PegawaiAgensi'");

$q_public = mysqli_query($conn, "SELECT * FROM applicant ORDER BY applicant_ID DESC LIMIT 50");

$total_admin = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM staff WHERE staff_roles = 'AdminKementerian'"));
$total_staff = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM staff WHERE staff_roles = 'PegawaiAgensi'"));
$total_public = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM applicant"));

// applicant action logic
if (isset($_GET['action']) && ($_GET['action'] == 'block_applicant' || $_GET['action'] == 'unblock_applicant') && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = ($_GET['action'] == 'unblock_applicant') ? 1 : 0;
    mysqli_query($conn, "UPDATE applicant SET applicant_isActive = $status WHERE applicant_ID = $id");
    echo "<script>alert('Status pemohon berjaya dikemaskini.'); window.location='pengurusan-akaun.php';</script>";
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'reset_applicant' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $q_app = mysqli_query($conn, "SELECT applicant_ICNum FROM applicant WHERE applicant_ID = $id");
    if($row_app = mysqli_fetch_assoc($q_app)){
        $ic_num = $row_app['applicant_ICNum'];
        $new_pass = $ic_num; 
        mysqli_query($conn, "UPDATE applicant SET applicant_password = '$new_pass' WHERE applicant_ID = $id");
        echo "<script>alert('Kata laluan pemohon telah di-reset kepada No. MyKad: $ic_num'); window.location='pengurusan-akaun.php';</script>";
    }
    exit;
}

// import logic
if (isset($_POST['import_applicant_submit'])) {
    $filename = $_FILES['csv_file']['tmp_name'];
    if ($_FILES['csv_file']['size'] > 0) {
        $file = fopen($filename, "r");
        fgetcsv($file); 
        $count_success = 0; $count_fail = 0;
        while (($column = fgetcsv($file, 10000, ",")) !== FALSE) {
            $ic = !empty($column[3]) ? mysqli_real_escape_string($conn, $column[3]) : '';
            $name = !empty($column[4]) ? mysqli_real_escape_string($conn, $column[4]) : '';
            if($name == '' || $ic == '') { $count_fail++; continue; }
            $phone = !empty($column[9]) ? "'" . mysqli_real_escape_string($conn, $column[9]) . "'" : "NULL"; 
            $email = !empty($column[10]) ? "'" . mysqli_real_escape_string($conn, $column[10]) . "'" : "NULL";
            $full_addr = mysqli_real_escape_string($conn, trim($column[13] . " " . $column[14]));
            $address = !empty($full_addr) ? "'$full_addr'" : "NULL";
            $postcode = !empty($column[15]) ? "'" . mysqli_real_escape_string($conn, $column[15]) . "'" : "NULL";
            $state = !empty($column[16]) ? "'" . mysqli_real_escape_string($conn, $column[16]) . "'" : "NULL";
            $city = !empty($column[17]) ? "'" . mysqli_real_escape_string($conn, $column[17]) . "'" : "NULL";
            $dob="NULL"; $age="0"; $gender="Lain-lain";
            $clean_ic = str_replace("-", "", $ic);
            if (is_numeric($clean_ic) && strlen($clean_ic) == 12) {
                $y = substr($clean_ic,0,2); $m = substr($clean_ic,2,2); $d = substr($clean_ic,4,2);
                $prefix = ($y > date('y')) ? '19' : '20';
                $dob_raw = $prefix.$y."-".$m."-".$d;
                $dob = "'".$dob_raw."'";
                $age = (new DateTime($dob_raw))->diff(new DateTime('today'))->y;
                $gender = (substr($clean_ic,-1) % 2 != 0) ? 'Lelaki' : 'Perempuan';
            }
            $password = $ic;
            $check = mysqli_query($conn, "SELECT applicant_ID FROM applicant WHERE applicant_ICNum = '$ic'");
            if (mysqli_num_rows($check) == 0) {
                $sql = "INSERT INTO applicant (applicant_ICNum, applicant_name, applicant_emailAddress, `applicant_mobile Phone`, applicant_address1, applicant_city, applicant_postcode, applicant_state, applicant_dob, applicant_age, applicant_gender, applicant_password, applicant_isActive) VALUES ('$ic', '$name', $email, $phone, $address, $city, $postcode, $state, $dob, '$age', '$gender', '$password', 0)";
                
                if (mysqli_query($conn, $sql)) $count_success++; else $count_fail++;
            } else { $count_fail++; }
        }
        fclose($file);
        echo "<script>alert('Import Selesai! Berjaya: $count_success'); window.location='pengurusan-akaun.php';</script>";
    }
}

if (isset($_POST['import_staff_submit'])) {
    $filename = $_FILES['csv_file_staff']['tmp_name'];
    if ($_FILES['csv_file_staff']['size'] > 0) {
        $file = fopen($filename, "r");
        $header = fgetcsv($file);
        $idx_name = -1; $idx_sysID = -1; $idx_email = -1; $idx_unit = -1; $idx_role = -1;
        foreach ($header as $key => $colName) {
            $col = strtolower(trim($colName));
            if (strpos($col, 'name')!==false) $idx_name = $key;
            elseif (strpos($col, 'id')!==false && strpos($col, 'unit')===false) $idx_sysID = $key;
            elseif (strpos($col, 'email')!==false) $idx_email = $key;
            elseif (strpos($col, 'unit')!==false) $idx_unit = $key;
            elseif (strpos($col, 'role')!==false || strpos($col, 'peranan')!==false) $idx_role = $key;
        }
        if ($idx_name == -1 || $idx_sysID == -1) {
            echo "<script>alert('CSV Error: Kolum Nama dan ID Staf wajib ada.'); window.location='pengurusan-akaun.php';</script>";
            exit;
        }
        $q_fallback = mysqli_query($conn, "SELECT unit_ID FROM unit LIMIT 1");
        $row_fallback = mysqli_fetch_assoc($q_fallback);
        $fallback_unit_id = $row_fallback ? $row_fallback['unit_ID'] : 0;
        $valid_units = []; $res_u = mysqli_query($conn, "SELECT unit_ID FROM unit");
        while($r = mysqli_fetch_assoc($res_u)) $valid_units[] = $r['unit_ID'];
        $count_success = 0; $count_fail = 0;
        while (($column = fgetcsv($file, 10000, ",")) !== FALSE) {
            $name = isset($column[$idx_name]) ? mysqli_real_escape_string($conn, $column[$idx_name]) : '';
            $sysID = isset($column[$idx_sysID]) ? mysqli_real_escape_string($conn, $column[$idx_sysID]) : '';
            if($name == '' || $sysID == '') { $count_fail++; continue; }
            $email = ($idx_email > -1 && isset($column[$idx_email])) ? mysqli_real_escape_string($conn, $column[$idx_email]) : 'noemail@system.com';
            $role = 'PegawaiAgensi'; 
            if ($idx_role > -1 && isset($column[$idx_role])) {
                $role_csv = strtolower(trim($column[$idx_role]));
                if (strpos($role_csv, 'admin') !== false) $role = 'AdminKementerian';
            }
            $csv_unit = ($idx_unit > -1 && isset($column[$idx_unit])) ? intval($column[$idx_unit]) : 0;
            $final_unit = ($csv_unit > 0 && in_array($csv_unit, $valid_units)) ? $csv_unit : $fallback_unit_id;
            $check = mysqli_query($conn, "SELECT staff_ID FROM staff WHERE staff_IDNum = '$sysID'");
            if (mysqli_num_rows($check) == 0) {
                $sql = "INSERT INTO staff (
                            staff_name, staff_IDNum, unit_ID, staff_email, staff_roles, staff_status, 
                            staff_ICNum, staff_phoneNum, staff_password, staff_profilePicture, staff_signature, 
                            staff_dateAppointed, dateAdded, isLoggedIn, last_login, is_2fa_enabled
                        ) VALUES (
                            '$name', '$sysID', '$final_unit', '$email', '$role', 1, 
                            '-', '-', '$sysID', 'default.png', 'default.png', 
                            NOW(), NOW(), 0, NOW(), 0
                        )";
                if(mysqli_query($conn, $sql)) $count_success++; else $count_fail++;
            } else { $count_fail++; }
        }
        fclose($file);
        echo "<script>alert('Import Selesai! Berjaya: $count_success.'); window.location='pengurusan-akaun.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pengurusan Akaun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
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
                    <li class="breadcrumb-item active">Pengurusan Akaun</li>
                </ol>
            </nav>
            
            <?php if($import_status == 'staff_success'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i> Staf berjaya didaftarkan!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div><h2 class="fw-bold">Pengurusan Akaun</h2><p class="text-muted">Kawalan akses pengguna sistem.</p></div>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-plus-circle-fill me-2"></i> Daftar Pengguna Baru
                    </button>
                    <ul class="dropdown-menu shadow">
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addStaffModal">Tambah Staf (Manual)</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Import CSV</h6></li>
                        <li><a class="dropdown-item text-primary" href="#" data-bs-toggle="modal" data-bs-target="#importStaffModal">Import Staf</a></li>
                        <li><a class="dropdown-item text-success" href="#" data-bs-toggle="modal" data-bs-target="#importApplicantModal">Import Pemohon</a></li>
                    </ul>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4"><div class="card p-3 shadow-sm border-0" style="border-left:5px solid #6610f2!important"><h4><?php echo $total_admin; ?></h4><small>Admin</small></div></div>
                <div class="col-md-4"><div class="card p-3 shadow-sm border-0" style="border-left:5px solid #0d6efd!important"><h4><?php echo $total_staff; ?></h4><small>Pegawai</small></div></div>
                <div class="col-md-4"><div class="card p-3 shadow-sm border-0" style="border-left:5px solid #198754!important"><h4><?php echo $total_public; ?></h4><small>Pemohon</small></div></div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" id="userTabs" role="tablist">
                        <li class="nav-item"><button class="nav-link active fw-bold text-dark" data-bs-toggle="tab" data-bs-target="#super">Admin Kementerian</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-secondary" data-bs-toggle="tab" data-bs-target="#staff">Pegawai Agensi</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-secondary" data-bs-toggle="tab" data-bs-target="#public">Pemohon Awam</button></li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="super">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light"><tr><th class="ps-4">Nama</th><th>ID</th><th>Unit & Agensi</th><th>Status</th><th class="text-end pe-4">Tindakan</th></tr></thead>
                                    <tbody>
                                        <?php while($row = mysqli_fetch_assoc($q_admin)): ?>
                                        <tr>
                                            <td class="ps-4"><span class="fw-bold d-block"><?php echo $row['staff_name']; ?></span><small class="text-muted"><?php echo $row['staff_email']; ?></small></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo $row['staff_IDNum']; ?></div>
                                                <small class="text-muted">IC: <?php echo $row['staff_ICNum']; ?></small>
                                            </td>
                                            <td>
                                                <span class="fw-bold"><?php echo $row['unit_name']; ?></span>
                                                <div class="small text-muted"><?php echo $row['agency_name']; ?></div>
                                            </td>
                                            <td><?php echo ($row['staff_status']==1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Disekat</span>'; ?></td>
                                            <td class="text-end pe-4">
                                                <div class="btn-group">
                                                    <a href="pengurusan-akaun.php?action=resend_email&id=<?php echo $row['staff_ID']; ?>" class="btn btn-sm btn-outline-info" onclick="return confirm('Reset Pass?')"><i class="bi bi-envelope"></i></a>
                                                    <button class="btn btn-sm btn-outline-primary btn-edit" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editStaffModal" 
                                                            data-id="<?php echo $row['staff_ID']; ?>" 
                                                            data-name="<?php echo $row['staff_name']; ?>" 
                                                            data-sysid="<?php echo $row['staff_IDNum']; ?>"
                                                            data-ic="<?php echo $row['staff_ICNum']; ?>"
                                                            data-email="<?php echo $row['staff_email']; ?>" 
                                                            data-agency="<?php echo $row['agency_ID']; ?>" 
                                                            data-unit="<?php echo $row['unit_ID']; ?>"
                                                            data-role="<?php echo $row['staff_roles']; ?>"
                                                            data-date="<?php echo date('Y-m-d', strtotime($row['staff_dateAppointed'])); ?>"> 
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <a href="pengurusan-akaun.php?action=delete&id=<?php echo $row['staff_ID']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Padam?')"><i class="bi bi-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="tab-pane fade" id="staff">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light"><tr><th class="ps-4">Nama</th><th>ID</th><th>Unit & Agensi</th><th>Status</th><th class="text-end pe-4">Tindakan</th></tr></thead>
                                    <tbody>
                                        <?php while($row = mysqli_fetch_assoc($q_staff)): ?>
                                        <tr>
                                            <td class="ps-4"><span class="fw-bold d-block"><?php echo $row['staff_name']; ?></span><small class="text-muted"><?php echo $row['staff_email']; ?></small></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo $row['staff_IDNum']; ?></div>
                                                <small class="text-muted">IC: <?php echo $row['staff_ICNum']; ?></small>
                                            </td>
                                            <td>
                                                <span class="fw-bold"><?php echo $row['unit_name']; ?></span>
                                                <div class="small text-muted"><?php echo $row['agency_name']; ?></div>
                                            </td>
                                            <td><?php echo ($row['staff_status']==1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Disekat</span>'; ?></td>
                                            <td class="text-end pe-4">
                                                <div class="btn-group">
                                                    <a href="pengurusan-akaun.php?action=resend_email&id=<?php echo $row['staff_ID']; ?>" class="btn btn-sm btn-outline-info" onclick="return confirm('Reset Pass?')"><i class="bi bi-envelope"></i></a>
                                                    <button class="btn btn-sm btn-outline-primary btn-edit" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editStaffModal" 
                                                            data-id="<?php echo $row['staff_ID']; ?>" 
                                                            data-name="<?php echo $row['staff_name']; ?>" 
                                                            data-sysid="<?php echo $row['staff_IDNum']; ?>"
                                                            data-ic="<?php echo $row['staff_ICNum']; ?>"
                                                            data-email="<?php echo $row['staff_email']; ?>" 
                                                            data-agency="<?php echo $row['agency_ID']; ?>" 
                                                            data-unit="<?php echo $row['unit_ID']; ?>"
                                                            data-role="<?php echo $row['staff_roles']; ?>"
                                                            data-date="<?php echo date('Y-m-d', strtotime($row['staff_dateAppointed'])); ?>"> 
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <a href="pengurusan-akaun.php?action=delete&id=<?php echo $row['staff_ID']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Padam?')"><i class="bi bi-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="public">
                             <div class="table-responsive">
                                 <table class="table table-hover align-middle mb-0">
                                     <thead class="table-light"><tr><th class="ps-4">Nama</th><th>No. KP</th><th>Status</th><th class="text-end pe-4">Tindakan</th></tr></thead>
                                     <tbody>
                                         <?php while($row = mysqli_fetch_assoc($q_public)): ?>
                                         <tr>
                                             <td class="ps-4 fw-bold"><?php echo $row['applicant_name']; ?></td>
                                             <td><?php echo $row['applicant_ICNum']; ?></td>
                                             <td><?php echo ($row['applicant_isActive']==1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Tidak Aktif</span>'; ?></td>
                                             <td class="text-end pe-4">
                                                 <button type="button" class="btn btn-sm btn-outline-primary"
                                                     data-bs-toggle="modal"
                                                     data-bs-target="#viewApplicantModal"
                                                     data-id="<?php echo $row['applicant_ID']; ?>"
                                                     data-name="<?php echo $row['applicant_name']; ?>"
                                                     data-ic="<?php echo $row['applicant_ICNum']; ?>"
                                                     data-email="<?php echo $row['applicant_emailAddress'] ?? '-'; ?>"
                                                     data-phone="<?php echo $row['applicant_mobile Phone'] ?? '-'; ?>"
                                                     data-address="<?php echo $row['applicant_address1'] . ', ' . $row['applicant_city'] . ', ' . $row['applicant_state']; ?>"
                                                     data-status="<?php echo $row['applicant_isActive']; ?>">
                                                     <i class="bi bi-eye-fill"></i> Lihat
                                                 </button>
                                             </td>
                                         </tr>
                                         <?php endwhile; ?>
                                     </tbody>
                                 </table>
                             </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include "../../includes/admin/footer.php"; ?>

    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Daftar Pengguna Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_staff_submit" value="1">
                        
                        <div class="mb-3"><label>Nama Penuh</label><input type="text" name="staff_name" class="form-control" required></div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label>ID Staf</label><input type="text" name="staff_sysID" class="form-control" required></div>
                            <div class="col-md-6 mb-3"><label>No. Kad Pengenalan</label><input type="text" name="staff_ic" class="form-control" required></div>
                        </div>
                        <div class="mb-3"><label>Emel</label><input type="email" name="staff_email" class="form-control" required></div>
                        
                        <div class="row">
                             <div class="col-md-6 mb-3">
                                <label>Peranan (Role)</label>
                                <select name="staff_role" class="form-select" required>
                                    <option value="" selected disabled>Pilih Peranan</option>
                                    <option value="PegawaiAgensi">Pegawai Agensi</option>
                                    <option value="AdminKementerian">Admin Kementerian</option>
                                </select>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label>Tarikh Lantikan</label>
                                <input type="date" name="staff_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Agensi / Kementerian</label>
                            <select id="add_agency_select" class="form-select" onchange="filterUnits('add')" required>
                                <option value="" selected disabled>Pilih Agensi</option>
                                <?php foreach($agencies as $a): ?>
                                    <option value="<?php echo $a['agency_ID']; ?>"><?php echo $a['agency_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Unit / Jawatan</label>
                            <select name="staff_unit" id="add_unit_select" class="form-select" required disabled>
                                <option value="" selected disabled>Sila Pilih Agensi Dahulu</option>
                                <?php foreach($units as $u): ?>
                                    <option value="<?php echo $u['unit_ID']; ?>" data-agency="<?php echo $u['agency_ID']; ?>">
                                        <?php echo $u['unit_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Daftar</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Kemaskini</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="edit_staff_id" id="edit_staff_id">
                        <input type="hidden" name="update_staff_submit" value="1">
                        <div class="mb-3"><label>Nama</label><input type="text" name="edit_staff_name" id="edit_staff_name" class="form-control" required></div>
                        
                        <div class="row">
                             <div class="col-md-6 mb-3"><label>ID Staf</label><input type="text" name="edit_staff_sysID" id="edit_staff_sysID" class="form-control" required></div>
                             <div class="col-md-6 mb-3"><label>No. KP</label><input type="text" name="edit_staff_ic" id="edit_staff_ic" class="form-control" required></div>
                        </div>

                        <div class="mb-3"><label>Emel</label><input type="email" name="edit_staff_email" id="edit_staff_email" class="form-control" required></div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Peranan (Role)</label>
                                <select name="edit_staff_role" id="edit_staff_role" class="form-select" required>
                                    <option value="PegawaiAgensi">Pegawai Agensi</option>
                                    <option value="AdminKementerian">Admin Kementerian</option>
                                </select>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label>Tarikh Lantikan</label>
                                <input type="date" name="edit_staff_date" id="edit_staff_date" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Agensi / Kementerian</label>
                            <select id="edit_agency_select" class="form-select" onchange="filterUnits('edit')" required>
                                <option value="" selected disabled>Pilih Agensi</option>
                                <?php foreach($agencies as $a): ?>
                                    <option value="<?php echo $a['agency_ID']; ?>"><?php echo $a['agency_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Unit / Jawatan</label>
                            <select name="edit_staff_unit" id="edit_unit_select" class="form-select" required>
                                <option value="" selected disabled>Sila Pilih Agensi Dahulu</option>
                                <?php foreach($units as $u): ?>
                                    <option value="<?php echo $u['unit_ID']; ?>" data-agency="<?php echo $u['agency_ID']; ?>">
                                        <?php echo $u['unit_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="importStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white"><h5 class="modal-title">Import Data Staf</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-primary small">Column Wajib: <b>Nama, ID, Email</b>.<br>Optional: Unit, Role (Admin/Pegawai).</div>
                        <input type="file" name="csv_file_staff" class="form-control" accept=".csv" required>
                    </div>
                    <div class="modal-footer"><button type="submit" name="import_staff_submit" class="btn btn-primary">Import</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="importApplicantModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white"><h5 class="modal-title">Import Pemohon</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-info small">Format Excel: Nama, IC, Email, dll.</div>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                    </div>
                    <div class="modal-footer"><button type="submit" name="import_applicant_submit" class="btn btn-success">Import</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewApplicantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Maklumat Pemohon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="avatar bg-light rounded-circle mx-auto mb-2" style="width: 60px; height: 60px; line-height: 60px;">
                            <i class="bi bi-person fs-2 text-secondary"></i>
                        </div>
                        <h5 id="view_name" class="fw-bold mb-0">Nama Pemohon</h5>
                        <p id="view_ic" class="text-muted small">NO IC</p>
                    </div>

                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-envelope me-2 text-primary"></i> E-mel</span>
                            <span id="view_email" class="fw-bold text-dark">user@email.com</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-telephone me-2 text-success"></i> No. Telefon</span>
                            <span id="view_phone" class="fw-bold text-dark">012-3456789</span>
                        </li>
                        <li class="list-group-item">
                            <i class="bi bi-geo-alt me-2 text-danger"></i> <strong>Alamat:</strong><br>
                            <span id="view_address" class="d-block mt-1 text-muted">Alamat penuh di sini...</span>
                        </li>
                    </ul>
                    <div class="mt-3 text-center" id="view_status_badge"></div>
                </div>
                <div class="modal-footer justify-content-center">
                    <a href="#" id="btn_reset_applicant" class="btn btn-warning btn-sm" onclick="return confirm('Reset password pemohon ini kepada No. IC?')"><i class="bi bi-key-fill"></i> Reset Password</a>
                    <a href="#" id="btn_block_applicant" class="btn btn-danger btn-sm"><i class="bi bi-shield-lock-fill"></i> Sekat Akaun</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
    
    <script>
        function filterUnits(type) {
            var agencySelectId = type + '_agency_select';
            var unitSelectId = type + '_unit_select';
            
            var selectedAgency = document.getElementById(agencySelectId).value;
            var unitSelect = document.getElementById(unitSelectId);
            var options = unitSelect.querySelectorAll('option');

            unitSelect.disabled = false;
            var firstVisibleIndex = -1;
            
            options.forEach(function(option, index) {
                if (option.value === "") return;
                if (option.getAttribute('data-agency') == selectedAgency) {
                    option.style.display = 'block'; 
                    if(firstVisibleIndex === -1) firstVisibleIndex = index;
                } else {
                    option.style.display = 'none'; 
                }
            });
            unitSelect.value = "";
        }

        $('.btn-edit').click(function() {
            var id = $(this).data('id');
            var name = $(this).data('name');
            var email = $(this).data('email');
            var agency = $(this).data('agency');
            var unit = $(this).data('unit');
            var role = $(this).data('role');
            var sysid = $(this).data('sysid'); 
            var ic = $(this).data('ic'); 
            var date = $(this).data('date'); 

            $('#edit_staff_id').val(id);
            $('#edit_staff_name').val(name);
            $('#edit_staff_email').val(email);
            $('#edit_staff_role').val(role);
            
            $('#edit_staff_sysID').val(sysid); 
            $('#edit_staff_ic').val(ic);
            $('#edit_staff_date').val(date); 
            
            $('#edit_agency_select').val(agency);
            filterUnits('edit');
            setTimeout(function() { $('#edit_unit_select').val(unit); }, 100); 
        });

        var viewModal = document.getElementById('viewApplicantModal');
        viewModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var name = button.getAttribute('data-name');
            var ic = button.getAttribute('data-ic');
            var email = button.getAttribute('data-email');
            var phone = button.getAttribute('data-phone');
            var address = button.getAttribute('data-address');
            var status = button.getAttribute('data-status');

            viewModal.querySelector('#view_name').textContent = name;
            viewModal.querySelector('#view_ic').textContent = ic;
            viewModal.querySelector('#view_email').textContent = (email && email != '-') ? email : "Tiada data";
            viewModal.querySelector('#view_phone').textContent = (phone && phone != '-') ? phone : "Tiada data";
            viewModal.querySelector('#view_address').textContent = (address && address.trim() != '') ? address : "Tiada data";

            document.getElementById('btn_reset_applicant').href = 'pengurusan-akaun.php?action=reset_applicant&id=' + id;
            
            var btnBlock = document.getElementById('btn_block_applicant');
            var badgeContainer = document.getElementById('view_status_badge');

            if(status == 1) {
                btnBlock.href = 'pengurusan-akaun.php?action=block_applicant&id=' + id;
                btnBlock.className = 'btn btn-danger btn-sm';
                btnBlock.innerHTML = '<i class="bi bi-shield-lock-fill"></i> Sekat Akaun';
                badgeContainer.innerHTML = '<span class="badge bg-success">Status Akaun: Aktif</span>';
            } else {
                btnBlock.href = 'pengurusan-akaun.php?action=unblock_applicant&id=' + id;
                btnBlock.className = 'btn btn-success btn-sm';
                btnBlock.innerHTML = '<i class="bi bi-unlock-fill"></i> Buka Sekatan';
                badgeContainer.innerHTML = '<span class="badge bg-danger">Status Akaun: Disekat</span>';
            }
        });
    </script>
</body>
</html>