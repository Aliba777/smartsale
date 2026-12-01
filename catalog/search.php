<?php
// Поиск — просто редирект на каталог с параметром q
require_once __DIR__ . '/../config/app.php';
$q = trim($_GET['q'] ?? '');
header('Location: ' . APP_URL . '/catalog/index.php?q=' . urlencode($q));
exit;
