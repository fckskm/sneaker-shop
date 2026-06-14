<?php
require __DIR__ . '/_check.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /admin/orders.php'); exit; }

$msg = '';
$err = '';

// смена статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    $new_status = $_POST['new_status'];
    $allowed = ['new','paid','shipped','delivered','done','cancelled'];
    if (in_array($new_status, $allowed, true)) {
        $stmt = $mysqli->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $new_status, $id);
        $stmt->execute();
        $msg = 'Статус обновлён.';
    } else {
        $err = 'Неизвестный статус.';
    }
}

$stmt = $mysqli->prepare("SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order) { header('Location: /admin/orders.php'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Заказ #' . $id;
include '_header.php';
?>

<h1>Заказ #<?= str_pad($order['id'], 3, '0', STR_PAD_LEFT) ?></h1>
<div class="sub"><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?> · <a href="/admin/orders.php" style="color:#e7ff2a;">← ко всем</a></div>

<?php if ($msg): ?><div class="ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 24px 0;">

    <div>
        <h2>Клиент</h2>
        <table class="adm-table">
            <tr><th>Email</th><td><?= htmlspecialchars($order['email'] ?? '—') ?></td></tr>
            <tr><th>Имя</th><td><?= htmlspecialchars($order['name']) ?></td></tr>
            <tr><th>Телефон</th><td><?= htmlspecialchars($order['phone']) ?></td></tr>
            <tr>
                <th>Получение</th>
                <td>
                    <?php if ($order['delivery_method'] === 'pickup'): ?>
                        <b>Самовывоз</b><br>
                        <?= htmlspecialchars($order['pickup_point_snapshot'] ?? '—') ?>
                    <?php else: ?>
                        <b>Курьер</b><br>
                        <?= htmlspecialchars($order['address']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <div>
        <h2>Оплата и статус</h2>
        <table class="adm-table">
            <tr><th>Карта</th><td><?= $order['payment_card_mask'] ? htmlspecialchars($order['payment_card_mask']) : '—' ?></td></tr>
            <tr><th>Оплачено</th><td><?= $order['paid_at'] ? date('d.m.Y H:i', strtotime($order['paid_at'])) : '—' ?></td></tr>
            <tr><th>Сумма</th><td><?= number_format($order['total'], 0, '', ' ') ?> ₽</td></tr>
            <tr>
                <th>Статус</th>
                <td>
                    <form method="post" style="display:flex; gap:10px; align-items:center;">
                        <select name="new_status">
                            <?php foreach (['new','paid','shipped','delivered','done','cancelled'] as $st): ?>
                                <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="adm-btn">сменить</button>
                    </form>
                </td>
            </tr>
        </table>
    </div>

</div>

<h2>Состав</h2>
<table class="adm-table">
    <thead>
        <tr><th>Товар</th><th>Размер</th><th>Цена</th><th>Кол-во</th><th>Сумма</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr>
            <td><?= htmlspecialchars($it['title_snapshot']) ?></td>
            <td><?= htmlspecialchars($it['size']) ?></td>
            <td><?= number_format($it['price_snapshot'], 0, '', ' ') ?> ₽</td>
            <td><?= $it['quantity'] ?></td>
            <td><?= number_format($it['price_snapshot'] * $it['quantity'], 0, '', ' ') ?> ₽</td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include '_footer.php'; ?>
