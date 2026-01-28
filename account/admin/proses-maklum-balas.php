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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    $ticket_ID = mysqli_real_escape_string($conn, $_POST['ticket_ID']);
    $reply_message = mysqli_real_escape_string($conn, $_POST['reply_message']);
    
    $current_staff_ID = $_SESSION['staff_ID']; 
    
    $new_status = (isset($_POST['new_status']) && $_POST['new_status'] === 'Selesai') ? 'Selesai' : 'Dibalas';

    // update ticket with reply
    $sql_update = "UPDATE ticket SET 
                    ticket_reply = '$reply_message', 
                    ticket_replyDate = NOW(), 
                    staff_ID = '$current_staff_ID', 
                    ticket_status = '$new_status' 
                  WHERE ticket_ID = '$ticket_ID'";

    if (mysqli_query($conn, $sql_update)) {
        header("Location: tiket-maklum-balas.php?id=$ticket_ID&success=Maklum balas telah dihantar.");
        exit();
    } else {
        $error = mysqli_error($conn);
        header("Location: tiket-maklum-balas.php?id=$ticket_ID&error=Gagal mengemaskini: $error");
        exit();
    }
}
?>