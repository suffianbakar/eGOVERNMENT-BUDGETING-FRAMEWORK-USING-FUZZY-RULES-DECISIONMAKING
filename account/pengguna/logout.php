<?php
session_start();

// empty all data session in array 
$_SESSION = array();

// remove cookies for the session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// destroy the session
session_destroy();

// redirect to login page
header("Location: ../../account/log-masuk.php?status=logout");
exit;
?>