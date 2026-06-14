<?php
require __DIR__ . '/config.php';

// подключение к базе
// dev (wsl/linux): пользователь kip с паролем kip
// на openserver сменить на root / пустой пароль
$host = 'localhost';
$user = 'f97761kf_kip_fck';
$pass = 'Kip_fck25';
$db   = 'f97761kf_kip_fck';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    die('База не подключилась: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// dev режим — включается на встроенном сервере (php -S на 8000)
$DEV = isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '8000';

session_start();
