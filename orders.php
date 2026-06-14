<?php
require 'db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php?back=/orders.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT id, total, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$status_labels = [
    'new'       => 'новый',
    'paid'      => 'оплачен',
    'shipped'   => 'отправлен',
    'delivered' => 'доставлен',
    'done'      => 'выдан',
    'cancelled' => 'отменён',
];

$page_title = 'Мои заказы';
include 'header.php';
?>

<h1>Заказы</h1>
<div class="mono">всего: <?= count($orders) ?></div>

<?php if (!$orders): ?>
    <p class="muted" style="margin-top:30px">Заказов пока нет. <a href="/">→ в каталог</a></p>
<?php else: ?>
    <table class="orders">
        <thead>
            <tr><th>№</th><th>Дата</th><th>Сумма</th><th>Статус</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><span class="num-o">#<?= str_pad($o['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
                <td><?= date('d.m.Y · H:i', strtotime($o['created_at'])) ?></td>
                <td><?= number_format($o['total'], 0, '', ' ') ?> ₽</td>
                <td><span class="status status-<?= $o['status'] ?>"><?= $status_labels[$o['status']] ?? $o['status'] ?></span></td>
                <td><a href="/order.php?id=<?= $o['id'] ?>">смотреть →</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include 'footer.php'; ?>
