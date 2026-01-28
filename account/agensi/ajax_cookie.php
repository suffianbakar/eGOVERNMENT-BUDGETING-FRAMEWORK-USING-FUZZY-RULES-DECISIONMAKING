<?php
$action = $_POST['action'] ?? '';
$ids    = $_POST['ids'] ?? []; // array of IDs

if (!$action || empty($ids)) {
    echo json_encode(['status' => 'error', 'message' => 'No IDs provided']);
    exit;
}

if (!is_array($ids)) {
    $ids = [$ids];
}

// determine cookie name based on action
$cookieName = ($action === 'delete') ? 'notif_deleted' : 'notif_read';
$currentData = isset($_COOKIE[$cookieName]) ? json_decode($_COOKIE[$cookieName], true) : [];

// loop all ids and add to cookie data if not already present
foreach ($ids as $id) {
    if (!in_array($id, $currentData)) {
        $currentData[] = $id;
    }
}

// save cookies for 30 days
setcookie($cookieName, json_encode($currentData), time() + (86400 * 30), "/");

echo json_encode(['status' => 'success', 'count' => count($ids)]);
?>