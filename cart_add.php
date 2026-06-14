<?php
require 'db.php';

$pid  = (int)($_POST['product_id'] ?? 0);
$size = trim($_POST['size'] ?? '');
$qty  = (int)($_POST['qty'] ?? 1);
if ($qty < 1) $qty = 1;

if (!$pid || $size === '') {
    header('Location: /');
    exit;
}

// проверим размер и остаток
$stmt = $mysqli->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
$stmt->bind_param('is', $pid, $size);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    header('Location: /product.php?id=' . $pid);
    exit;
}

if (empty($_SESSION['cart'])) $_SESSION['cart'] = [];

$key = $pid . '_' . $size;
$already_in_line = $_SESSION['cart'][$key]['qty'] ?? 0;

// лимит на разные позиции в корзине
if (CART_MAX_LINES > 0 && !isset($_SESSION['cart'][$key]) && count($_SESSION['cart']) >= CART_MAX_LINES) {
    $_SESSION['flash'] = 'В корзину помещается ' . CART_MAX_LINES . ' позиций. Сначала оформи или удали текущую.';
    header('Location: /product.php?id=' . $pid);
    exit;
}

$new_qty = $already_in_line + $qty;

// верхняя планка по строке: min(stock, CART_MAX_PER_ITEM)
$cap = $row['stock'];
if (CART_MAX_PER_ITEM > 0 && CART_MAX_PER_ITEM < $cap) $cap = CART_MAX_PER_ITEM;

if ($new_qty > $cap) {
    $new_qty = $cap;
    $_SESSION['flash'] = 'Больше ' . $cap . ' шт. одного размера в один заказ не положить.';
}

$_SESSION['cart'][$key] = [
    'product_id' => $pid,
    'size'       => $size,
    'qty'        => $new_qty,
];

header('Location: /product.php?id=' . $pid);
