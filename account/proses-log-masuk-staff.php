<?php
session_start();
include '../includes/db_connect.php'; 

// determine role from GET parameter
$role_short = $_GET['role'] ?? '';
$id_num = $_POST['id_pengguna'] ?? '';
$password_raw = $_POST['kata_laluan'] ?? '';

// mapping role
$db_role_mapping = [
    'admin' => 'AdminKementerian',
    'agensi' => 'PegawaiAgensi'
];

// get name of expected role in DB
$expected_db_role = $db_role_mapping[$role_short] ?? null;

if (empty($id_num) || empty($password_raw) || empty($expected_db_role)) {
    // Jika peranan tidak sah atau input kosong
    $_SESSION['login_error'] = 'Sila masukkan ID Pengguna dan Kata Laluan yang sah.';
    header("Location: log-masuk.php?role=$role_short");
    exit;
}

// get user record from database
$query = "SELECT staff_ID, staff_name, staff_password, staff_roles, isLoggedIn
          FROM staff 
          WHERE staff_IDNum = ? 
          LIMIT 1";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    $_SESSION['login_error'] = 'Ralat sistem database (Query Prep). Sila cuba sebentar lagi.';
    header("Location: log-masuk.php?role=$role_short");
    exit;
}

// bind parameter and execute
mysqli_stmt_bind_param($stmt, "s", $id_num);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    $_SESSION['login_error'] = 'ID Pengguna atau Kata Laluan salah.';
    header("Location: log-masuk.php?role=$role_short");
    exit;
}

$staff = mysqli_fetch_assoc($result);
$db_password = $staff['staff_password']; // take password from DB
// Tutup statement SELECT
mysqli_stmt_close($stmt);


// check if role matches
if ($staff['staff_roles'] !== $expected_db_role) {
    $_SESSION['login_error'] = 'Akses ditolak. Peranan tidak sepadan.';
    header("Location: log-masuk.php?role=$role_short");
    exit;
}

// verify password (plain text comparison)
if ($password_raw === $db_password) {

    $_SESSION['staff_ID'] = $staff['staff_ID'];
    $_SESSION['staff_name'] = $staff['staff_name'];
    $_SESSION['staff_roles'] = $staff['staff_roles']; 
    
    $staff_id_safe = (int)$staff['staff_ID'];
    
    $update_query = "UPDATE staff SET isLoggedIn = 1, last_Login = NOW() WHERE staff_ID = ?";
    $stmt_update = mysqli_prepare($conn, $update_query);
    
    if ($stmt_update) {
        mysqli_stmt_bind_param($stmt_update, "i", $staff_id_safe);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);
    } 
    
    if ($role_short == 'admin') {
        header("Location: ../account/admin/index.php"); 
    } else {
        header("Location: ../account/agensi/index.php"); 
    }
    exit;
} else {
    $_SESSION['login_error'] = 'ID Pengguna atau Kata Laluan salah.';
    header("Location: log-masuk.php?role=$role_short");
    exit;
}
?>