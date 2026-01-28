<?php
header('Content-Type: application/json');
session_start();
include '../../includes/db_connect.php'; 

$response = ['status' => 'error', 'message' => 'Ralat tidak diketahui.', 'ref_no' => null];

// check if user is logged in and is 'pengguna'
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    $response['message'] = 'Sesi tamat atau tidak dibenarkan.';
    echo json_encode($response);
    exit;
}

// ensure request method is POST and required fields are present
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['application_id'], $_POST['appeal_reason'])) {
    $response['message'] = 'Permintaan tidak sah.';
    echo json_encode($response);
    exit;
}

$app_id = $_POST['application_id'];
$reason = trim($_POST['appeal_reason']);
$status = 'Baru';
$date   = date("Y-m-d H:i:s");

// get financial aid code for reference number
$sqlGetAidCode = "SELECT f.financialaid_code FROM application a 
                  JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID 
                  WHERE a.application_ID = ?";
$stmtCode = $conn->prepare($sqlGetAidCode);
$stmtCode->bind_param("i", $app_id);
$stmtCode->execute();
$resultCode = $stmtCode->get_result();
$rowCode = $resultCode->fetch_assoc();
$financialAidCode = $rowCode['financialaid_code'] ?? 'RAYUAN'; // default value
$stmtCode->close();


// handle file upload if exists
$targetFilePath = null; // default null
$uploadDir = "../../assets/uploads/rayuan/";

// ensure upload directory exists
if (!file_exists($uploadDir)) { mkdir($uploadDir, 0777, true); }

if (isset($_FILES["appeal_doc"]) && $_FILES["appeal_doc"]["error"] == 0) {
    $fileName = basename($_FILES["appeal_doc"]["name"]);
    $fileSize = $_FILES["appeal_doc"]["size"];
    $targetFilePath_temp = $uploadDir . time() . "_" . $fileName;
    $fileType = pathinfo($targetFilePath_temp, PATHINFO_EXTENSION);
    $allowTypes = array('jpg','png','jpeg','pdf','doc','docx');

    if (in_array(strtolower($fileType), $allowTypes) && $fileSize <= 5242880) { // 5MB limit
        if (move_uploaded_file($_FILES["appeal_doc"]["tmp_name"], $targetFilePath_temp)) {
            $targetFilePath = $targetFilePath_temp;
        } else {
            $response['message'] = 'Gagal memuat naik fail ke server.';
            echo json_encode($response);
            exit;
        }
    } else {
        $response['message'] = 'Sila muat naik fail sokongan yang sah (max 5MB, PDF/Gambar).';
        echo json_encode($response);
        exit;
    }
} else if (isset($_FILES["appeal_doc"]) && $_FILES["appeal_doc"]["error"] != 4) {
    $response['message'] = 'Ralat muat naik fail. Kod ralat: ' . $_FILES["appeal_doc"]["error"];
    echo json_encode($response);
    exit;
}


// insert appeal record
$sqlRayuan = "INSERT INTO application_appeal 
              (application_ID, applicationAppeal_date, applicationAppeal_reason, applicationAppeal_documentPath, applicationAppeal_status) 
              VALUES (?, ?, ?, ?, ?)";

$stmtRayuan = $conn->prepare($sqlRayuan);

$targetFilePath_bind = $targetFilePath ?? ''; 
$stmtRayuan->bind_param("issss", $app_id, $date, $reason, $targetFilePath_bind, $status);

if ($stmtRayuan->execute()) {
    // get new appeal ID
    $newAppealId = $conn->insert_id;
    
    // create and update appeal reference number
    $appealReference = $financialAidCode . "-" . $newAppealId;
    
    $sqlUpdateRef = "UPDATE application_appeal SET applicationAppeal_references = ? WHERE applicationAppeal_ID = ?";
    $stmtUpdateRef = $conn->prepare($sqlUpdateRef);
    $stmtUpdateRef->bind_param("si", $appealReference, $newAppealId);
    $stmtUpdateRef->execute();
    $stmtUpdateRef->close();

    $response['status'] = 'success';
    $response['message'] = 'Rayuan berjaya dihantar.';
    $response['ref_no'] = $appealReference;
    
} else {
    $response['message'] = 'Ralat pangkalan data (INSERT): ' . $stmtRayuan->error;
}

$stmtRayuan->close();
$conn->close();

echo json_encode($response);
?>