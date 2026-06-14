<?php
if (!isset($mysqli)) require __DIR__ . '/db.php';

$user = null;
if (isset($_SESSION['user_id'])) {
    $r = $mysqli->prepare("SELECT id, name, email, is_admin FROM users WHERE id = ?");
    $r->bind_param('i', $_SESSION['user_id']);
    $r->execute();
    $user = $r->get_result()->fetch_assoc();
}

$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $row) $cart_count += $row['qty'];
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — FCKSKM' : 'FCKSKM' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<header class="top">
    <a href="/" class="logo">FCK<b>·</b>SKM</a>
    <div class="season">SS / 26 — DROP 01</div>
    <nav class="nav">
        <a href="/">Каталог</a>
        <a href="/cart.php">Корзина<?php if ($cart_count) echo " · $cart_count"; ?></a>
        <?php if ($user): ?>
            <a href="/orders.php">Заказы</a>
            <?php if ($user['is_admin']): ?><a href="/admin/" class="admin-link">Админ</a><?php endif; ?>
            <a href="/logout.php">Выйти</a>
        <?php else: ?>
            <a href="/login.php">Войти</a>
        <?php endif; ?>
    </nav>
</header>

<main class="wrap">

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="err" style="margin-bottom: 24px;"><?= htmlspecialchars($_SESSION['flash']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

