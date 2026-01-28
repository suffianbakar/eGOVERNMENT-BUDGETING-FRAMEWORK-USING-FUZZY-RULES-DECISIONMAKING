<?php
session_start();

$_SESSION = array();

// remove session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// remove all session variables
session_destroy();

header("Location: ../../account/log-masuk.php?status=logout");

exit;
?>