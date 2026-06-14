<?php
// гард для всех админских страниц
require __DIR__ . '/../db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php?back=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$me = $mysqli->query("SELECT * FROM users WHERE id = " . (int)$_SESSION['user_id'])->fetch_assoc();
if (!$me || !$me['is_admin']) {
    http_response_code(403);
    echo 'Доступ только для админов.';
    exit;
}
