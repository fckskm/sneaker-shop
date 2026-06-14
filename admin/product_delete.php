<?php
require __DIR__ . '/_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/products.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if (!$id) { header('Location: /admin/products.php'); exit; }

// удаляем размеры и товар. order_items не трогаем — там snapshot.
$mysqli->begin_transaction();
try {
    $d1 = $mysqli->prepare("DELETE FROM product_sizes WHERE product_id = ?");
    $d1->bind_param('i', $id);
    $d1->execute();

    $d2 = $mysqli->prepare("DELETE FROM products WHERE id = ?");
    $d2->bind_param('i', $id);
    $d2->execute();

    $mysqli->commit();
} catch (Exception $e) {
    $mysqli->rollback();
}

header('Location: /admin/products.php');
