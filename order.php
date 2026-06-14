<?php
require 'db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /orders.php'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order) { header('Location: /orders.php'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$status_labels = [
    'new'       => 'новый',
    'paid'      => 'оплачен',
    'shipped'   => 'отправлен',
    'delivered' => 'доставлен',
    'done'      => 'выдан',
    'cancelled' => 'отменён',
];

$is_new = !empty($_GET['new']);
$page_title = 'Заказ #' . $id;
include 'header.php';
?>

<?php if ($is_new): ?>
    <div class="ok">→ заказ принят. мы свяжемся для подтверждения.</div>
<?php endif; ?>

<div class="mono">FCKSKM // ORDER</div>
<h1>#<?= str_pad($order['id'], 3, '0', STR_PAD_LEFT) ?></h1>

<div class="order-meta">
    <div>
        <div class="lbl">Статус</div>
        <span class="status status-<?= $order['status'] ?>"><?= $status_labels[$order['status']] ?? $order['status'] ?></span>
    </div>
    <div>
        <div class="lbl">Дата</div>
        <?= date('d.m.Y · H:i', strtotime($order['created_at'])) ?>
    </div>
    <div>
        <div class="lbl">Получатель</div>
        <?= htmlspecialchars($order['name']) ?>, <?= htmlspecialchars($order['phone']) ?>
    </div>
    <div>
        <div class="lbl">Способ получения</div>
        <?php if ($order['delivery_method'] === 'pickup'): ?>
            Самовывоз · <?= htmlspecialchars($order['pickup_point_snapshot'] ?? '—') ?>
        <?php else: ?>
            Курьером · <?= htmlspecialchars($order['address']) ?>
        <?php endif; ?>
    </div>
    <?php if (!empty($order['payment_card_mask'])): ?>
    <div>
        <div class="lbl">Оплата</div>
        <?= htmlspecialchars($order['payment_card_mask']) ?>
        <?php if (!empty($order['paid_at'])): ?>
            <span class="mono" style="margin-left: 8px;">· <?= date('d.m.Y H:i', strtotime($order['paid_at'])) ?></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<h2>Состав</h2>
<table class="orders">
    <thead>
        <tr><th>Товар</th><th>Размер</th><th>Цена</th><th>Кол-во</th><th>Сумма</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr>
            <td><?= htmlspecialchars($it['title_snapshot']) ?></td>
            <td>EU <?= htmlspecialchars($it['size']) ?></td>
            <td><?= number_format($it['price_snapshot'], 0, '', ' ') ?> ₽</td>
            <td><?= $it['quantity'] ?></td>
            <td><?= number_format($it['price_snapshot'] * $it['quantity'], 0, '', ' ') ?> ₽</td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="cart-bottom">
    <div class="label-big">→ итого</div>
    <div class="sum-big"><?= number_format($order['total'], 0, '', ' ') ?> ₽</div>
</div>

<p style="margin-top:30px"><a href="/orders.php" class="muted">← ко всем заказам</a></p>

<?php include 'footer.php'; ?>
