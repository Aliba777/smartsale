<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$pid  = (int)($body['product_id'] ?? 0);
$csrf = $body['csrf_token'] ?? '';

if ($csrf !== ($_SESSION['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'CSRF']);
    exit;
}
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'redirect' => APP_URL . '/auth/login.php']);
    exit;
}
if ($pid <= 0) {
    echo json_encode(['success' => false]);
    exit;
}

$db  = getDB();
$uid = (int)$_SESSION['user']['id'];

$stCheck = $db->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ?');
$stCheck->execute([$uid, $pid]);
$exists = $stCheck->fetchColumn();

if ($exists) {
    $db->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?')->execute([$uid, $pid]);
    $isFav = false;
} else {
    $db->prepare('INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?,?)')->execute([$uid, $pid]);
    logInteraction($pid, 'add_to_favorites');
    $isFav = true;
}

echo json_encode(['success' => true, 'is_favorite' => $isFav]);
