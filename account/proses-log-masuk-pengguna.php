<?php
session_start();
include '../includes/db_connect.php'; 

// ambil data dari form
$ic_num       = $_POST['ic_num'] ?? $_POST['noKadPengenalan'] ?? $_SESSION['temp_applicant_ic'] ?? '';
$password_raw = $_POST['password'] ?? $_POST['kata_laluan'] ?? '';

// clear temporary session data
unset($_SESSION['temp_applicant_id']);
unset($_SESSION['temp_applicant_ic']);
unset($_SESSION['login_error']); // reset old error messages

// early validation
if (empty($ic_num) || empty($password_raw)) {
    $_SESSION['login_error'] = 'Sila masukkan No. Kad Pengenalan dan Kata Laluan.';
    header("Location: log-masuk.php");
    exit;
}

// data preparation
$clean_ic = preg_replace('/[^0-9]/', '', $ic_num);

if(strlen($clean_ic) == 12) {
    $dashed_ic = substr($clean_ic, 0, 6) . '-' . substr($clean_ic, 6, 2) . '-' . substr($clean_ic, 8);
} else {
    $dashed_ic = $clean_ic; 
}

$ic_clean_safe = mysqli_real_escape_string($conn, $clean_ic);
$ic_dash_safe  = mysqli_real_escape_string($conn, $dashed_ic);

// find user in db
$query = "SELECT * FROM applicant 
          WHERE applicant_ICNum = '$ic_clean_safe' 
          OR applicant_ICNum = '$ic_dash_safe'
          LIMIT 1";

$result = mysqli_query($conn, $query);

// if user not found
if (!$result || mysqli_num_rows($result) === 0) {
    $_SESSION['last_attempt_ic'] = $ic_num; // save for autofill
    $_SESSION['login_error'] = 'Maklumat log masuk tidak sah.';
    header("Location: log-masuk.php");
    exit;
}

$user = mysqli_fetch_assoc($result);

// check if account is active
if ($user['applicant_isActive'] == 0) {
    $_SESSION['login_error'] = 'Akaun anda tidak aktif/disekat. Sila hubungi pentadbir.';
    header("Location: log-masuk.php");
    exit;
}

// check password
$is_hash_match = password_verify($password_raw, $user['applicant_password']);

$is_plain_match = ($password_raw === $user['applicant_password']);

if ($is_hash_match || $is_plain_match) {

    session_regenerate_id(true); 
    
    $_SESSION['user_ID']      = $user['applicant_ID'];
    $_SESSION['user_name']    = $user['applicant_name'];
    $_SESSION['user_ic']      = $user['applicant_ICNum'];
    $_SESSION['user_role']    = 'pengguna';
    $_SESSION['is_logged_in'] = true;

    header("Location: pengguna/index.php"); 
    exit;

} else {
    $_SESSION['last_attempt_ic'] = $ic_num; 
    $_SESSION['login_error'] = 'Kata laluan yang dimasukkan salah.';
    header("Location: log-masuk.php");
    exit;
}
?>