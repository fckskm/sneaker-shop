<?php
// одноразовый скрипт — открой в браузере один раз, потом удали
require 'db.php';

$email = 'admin@fckskm.local';
$pass  = 'admin123';
$hash  = password_hash($pass, PASSWORD_DEFAULT);

$check = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param('s', $email);
$check->execute();
$res = $check->get_result();
if ($res->fetch_assoc()) {
    echo "Админ уже есть.";
    exit;
}

$stmt = $mysqli->prepare("INSERT INTO users (email, password_hash, name, is_admin) VALUES (?, ?, 'Админ', 1)");
$stmt->bind_param('ss', $email, $hash);
$stmt->execute();

echo "Готово. Логин: $email, пароль: $pass";
