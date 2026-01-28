<?php
error_reporting(0);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json');

// check database connection file
$db_path = 'includes/db_connect.php';

if (file_exists($db_path)) {
    include $db_path; 
} else {
    echo json_encode(['status' => 'error', 'message' => 'Ralat Fatal: Database connection file not found.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ic_number'])) {
    
    $ic_input = $_POST['ic_number'];

    if (isset($conn)) {
        $query = "SELECT applicant_name, applicant_age, applicant_gender, applicant_isActive FROM applicant WHERE applicant_ICNum = ? LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $ic_input);
        
        if (!$stmt->execute()) {
             echo json_encode(['status' => 'error', 'message' => 'Database Query Failed during execution.']);
             $stmt->close();
             exit;
        }

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // if IC found, return details
            echo json_encode([
                'status' => 'found', 
                'isActive' => (int)$row['applicant_isActive'], // 1 or 0
                'data' => [
                    'nama' => $row['applicant_name'],
                    'umur' => $row['applicant_age'],
                    'jantina' => $row['applicant_gender'],
                ]
            ]);
        } 
        // Jif not found
        else {
            echo json_encode([
                'status' => 'not_found',
                'message' => 'No MyKad tidak ditemui. Sila hubungi Kementerian Kewangan Malaysia atau LHDN.'
            ]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed ($conn not set).']);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>