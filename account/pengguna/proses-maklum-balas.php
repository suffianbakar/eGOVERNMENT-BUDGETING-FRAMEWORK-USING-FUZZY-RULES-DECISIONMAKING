<?php
session_start();
include '../../includes/db_connect.php';

header('Content-Type: application/json');

try {
    // check login status
    if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
        throw new Exception('Sesi tamat. Sila log masuk semula.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Kaedah permintaan tidak sah.');
    }

    $applicant_id = $_SESSION['user_ID'];

    // input sanitization function
    function cleanInput($conn, $data) {
        return mysqli_real_escape_string($conn, trim($data));
    }

    $kategori = cleanInput($conn, $_POST['kategori'] ?? '');
    $subjek   = cleanInput($conn, $_POST['subjek'] ?? '');
    $mesej    = cleanInput($conn, $_POST['mesej'] ?? '');

    if (empty($kategori) || empty($subjek) || empty($mesej)) {
        throw new Exception('Sila isi semua ruangan wajib.');
    }

    // attachment documents handling
    $file_path_db = NULL; 

    if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['lampiran']['tmp_name'];
        $fileName    = $_FILES['lampiran']['name'];
        $fileSize    = $_FILES['lampiran']['size'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedfileExtensions = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx');
        
        if (in_array($fileExtension, $allowedfileExtensions)) {
            if ($fileSize < 2097152) { // maximum file size 2MB
                $uploadFileDir = '../../uploads/tickets/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0777, true);
                }

                $newFileName = 'TKT_' . $applicant_id . '_' . time() . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;

                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    $file_path_db = $newFileName; 
                } else {
                    throw new Exception('Gagal memindahkan fail lampiran.');
                }
            } else {
                throw new Exception('Saiz fail terlalu besar (Maksimum 2MB).');
            }
        } else {
            throw new Exception('Format fail tidak disokong.');
        }
    }

    // generate ticket reference
    $ticket_ref = "TKT-" . date("Y") . "-" . rand(1000, 9999);

    // save to db
    $query = "INSERT INTO ticket (
                applicant_ID, 
                staff_ID,  
                ticket_reference, 
                sender_type, 
                ticket_category, 
                ticket_subject, 
                ticket_details, 
                ticket_attachment, 
                ticket_status, 
                created_At
              ) VALUES (?, 0, ?, 'A', ?, ?, ?, ?, 'Baru', NOW())";

    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Ralat SQL: " . $conn->error);
    }

    // bind parameters and execute
    $stmt->bind_param("isssss", $applicant_id, $ticket_ref, $kategori, $subjek, $mesej, $file_path_db);

    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Maklum balas berjaya dihantar. No Rujukan: ' . $ticket_ref
        ]);
    } else {
        throw new Exception("Gagal menyimpan rekod: " . $stmt->error);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>