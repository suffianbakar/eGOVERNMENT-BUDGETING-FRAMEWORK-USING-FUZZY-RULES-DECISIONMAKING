<?php
session_start();
header('Content-Type: application/json');

include '../includes/db_connect.php'; 

$action = $_POST['action'] ?? '';

try {
    if ($action === 'hantar_otp') {
        $ic_raw = $_POST['ic_num'] ?? '';
        $email  = $_POST['email'] ?? '';

        if (empty($ic_raw) || empty($email)) {
            throw new Exception("Sila masukkan No. Kad Pengenalan dan Emel.");
        }

        // only keep digits from IC number
        $clean_ic = preg_replace('/[^0-9]/', '', $ic_raw);

        if (strlen($clean_ic) < 12) {
            throw new Exception("Format No. Kad Pengenalan tidak sah.");
        }

        // check if applicant exists
        $sql_check = "SELECT applicant_ID, applicant_name, applicant_emailAddress, applicant_isActive 
                      FROM applicant 
                      WHERE REPLACE(REPLACE(applicant_ICNum, '-', ''), ' ', '') = ? 
                      LIMIT 1";

        $stmt = $conn->prepare($sql_check);
        $stmt->bind_param("s", $clean_ic);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            throw new Exception("Rekod tidak dijumpai. Sila pastikan anda telah mengisi Borang Permohonan Bantuan terlebih dahulu.");
        }

        $user = $result->fetch_assoc();

        // check if account is already active
        if ($user['applicant_isActive'] == 1) {
            echo json_encode([
                'status' => 'exists',
                'message' => 'No. IC ini telah didaftarkan dan akaun anda sudah aktif.'
            ]);
            exit;
        }

        $otp = rand(100000, 999999);

        $_SESSION['otp_code'] = $otp;
        $_SESSION['otp_ic'] = $clean_ic;
        $_SESSION['otp_applicant_id'] = $user['applicant_ID'];
        $_SESSION['otp_expiry'] = time() + 300; 

        $subject = "Kod Pengesahan myBANTUAN";
        $message = "Kod OTP anda ialah: " . $otp . "\n\nSila masukkan kod ini untuk meneruskan pendaftaran.";
        $headers = "From: no-reply@mybantuan.gov.my";

        $mailSent = @mail($email, $subject, $message, $headers);

        echo json_encode([
            'status' => 'success',
            'message' => 'Kod OTP telah dihantar ke emel anda.',
            'debug_otp' => $otp, 
            'applicant_name' => $user['applicant_name']
        ]);

    } elseif ($action === 'semak_otp') {
        $user_otp = $_POST['otp_input'] ?? '';

        if (!isset($_SESSION['otp_code'])) {
            throw new Exception("Sesi tamat. Sila minta OTP baharu.");
        }

        if (time() > $_SESSION['otp_expiry']) {
            throw new Exception("Kod OTP telah tamat tempoh.");
        }

        if ($user_otp == $_SESSION['otp_code']) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'Pengesahan berjaya!',
                'applicant_id' => $_SESSION['otp_applicant_id']
            ]);
        } else {
            throw new Exception("Kod OTP salah.");
        }

    } else {
        throw new Exception("Tindakan tidak sah.");
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>