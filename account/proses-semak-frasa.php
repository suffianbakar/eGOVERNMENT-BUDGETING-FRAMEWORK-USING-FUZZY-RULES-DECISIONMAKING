<?php
session_start();
header('Content-Type: application/json');
include '../includes/db_connect.php';

$ic_raw = $_POST['ic_num'] ?? '';

// sanitize IC
$clean_ic = preg_replace('/[^0-9]/', '', $ic_raw);

// format ic with dashes if needed
$formatted_ic = $clean_ic;
if(strlen($clean_ic) == 12) {
    $formatted_ic = substr($clean_ic, 0, 6) . '-' . substr($clean_ic, 6, 2) . '-' . substr($clean_ic, 8, 4);
}

// find user by IC
$sql = "SELECT applicant_ID, applicant_ICNum, applicant_securityPhrase as frasa, applicant_isActive 
        FROM applicant 
        WHERE applicant_ICNum = '$clean_ic' OR applicant_ICNum = '$formatted_ic' LIMIT 1";

$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);

    // check if account is active
    if($user['applicant_isActive'] != 1) {
        echo json_encode(['status' => 'error', 'message' => 'Akaun anda tidak aktif. Sila hubungi pentadbir.']);
        exit;
    }

    // check if phrase is default
    if(empty($user['frasa']) || $user['frasa'] == 'default_phrase') {
        echo json_encode(['status' => 'error', 'message' => 'Akaun ini belum didaftarkan. Sila klik "Daftar Baharu".']);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'ic_display' => $user['applicant_ICNum'],
        'frasa' => $user['frasa']
    ]);

} else {
    echo json_encode(['status' => 'error', 'message' => 'No. Kad Pengenalan tidak ditemui.']);
}
?>