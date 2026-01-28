<?php
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

include '../includes/db_connect.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid Request');
    
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_registration') {
        $applicant_ID = $_POST['applicant_id'] ?? '';
        $password     = $_POST['password'] ?? '';
        $phrase       = $_POST['security_phrase'] ?? ''; 
        
        // decode JSON for security questions
        $questions = json_decode($_POST['security_questions'], true);

        // check required fields
        if (empty($applicant_ID) || empty($password)) {
            throw new Exception('Data tidak lengkap (ID atau Password hilang).');
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // update applicant 
        $sql = "UPDATE applicant SET 
                `applicant_password` = '$hashed_password', 
                `applicant_securityPhrase` = '$phrase', 
                `applicant_isActive` = 1 
                WHERE `applicant_ID` = '$applicant_ID'";
        
        if (!mysqli_query($conn, $sql)) {
            throw new Exception('Error SQL: ' . mysqli_error($conn));
        }

        // check if any row was updated
        if (mysqli_affected_rows($conn) == 0) {
            $check_id = mysqli_query($conn, "SELECT applicant_ID FROM applicant WHERE applicant_ID = '$applicant_ID'");
            if (mysqli_num_rows($check_id) == 0) {
                throw new Exception("Ralat: Applicant ID '$applicant_ID' tidak dijumpai dalam database.");
            }
        }

        // update security questions
        mysqli_query($conn, "DELETE FROM security_question WHERE applicant_ID = '$applicant_ID'");
        
        if (is_array($questions)) {
            foreach ($questions as $q) {
                $q_text = mysqli_real_escape_string($conn, $q['question']);
                $q_ans  = mysqli_real_escape_string($conn, $q['answer']);
                
                $sql_sq = "INSERT INTO security_question (
                                applicant_ID, security_questionText, security_answer
                           ) VALUES (
                                '$applicant_ID', '$q_text', '$q_ans'
                           )";
                mysqli_query($conn, $sql_sq);
            }
        }

        echo json_encode(['status' => 'success', 'message' => 'Pendaftaran berjaya dikemaskini.']);
    } 
    else {
        throw new Exception('Action tidak sah');
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>