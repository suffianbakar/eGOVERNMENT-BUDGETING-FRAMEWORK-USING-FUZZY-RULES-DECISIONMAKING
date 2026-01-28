<?php
session_start();
header('Content-Type: application/json');

function generateRandomString($length = 5) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $captcha_code = generateRandomString();
    $_SESSION['captcha'] = $captcha_code; 
    echo json_encode(['status' => 'success', 'code' => $captcha_code]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_input = $_POST['captcha_input'] ?? '';
    if (isset($_SESSION['captcha']) && $user_input === $_SESSION['captcha']) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}
?>