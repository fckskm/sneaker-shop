<?php
require __DIR__ . '/_check.php';

$filter = $_GET['status'] ?? '';
$where  = '';
$params = [];

$allowed = ['new','paid','shipped','delivered','done','cancelled'];
if (in_array($filter, $allowed, true)) {
    $where = "WHERE o.status = ?";
    $params[] = $filter;
}

$sql = "SELECT o.*, u.email FROM orders o
        LEFT JOIN users u ON u.id = o.user_id
        $where
        ORDER BY o.id DESC";

if ($params) {
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $orders = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);
}

$page_title = 'Заказы';
include '_header.php';
?>

<h1>Заказы</h1>
<div class="sub">всего: <?= count($orders) ?><?= $filter ? ' · фильтр: ' . htmlspecialchars($filter) : '' ?></div>

<div class="tools">
    <div class="filter">
        <label>статус</label>
        <form method="get" style="margin:0;">
            <select name="status" onchange="this.form.submit()">
                <option value="">все</option>
                <?php foreach ($allowed as $st): ?>
                    <option value="<?= $st ?>" <?= $filter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<table class="adm-table">
    <thead>
        <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Получатель</th><th>Способ</th><th>Сумма</th><th>Оплата</th><th>Статус</th><th></th></tr>
    </thead>
    <tbody>
    <?php if (!$orders): ?>
        <tr><td colspan="8" class="muted" style="padding:30px; text-align:center;">Заказов нет.</td></tr>
    <?php endif; ?>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><span class="id">#<?= str_pad($o['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
            <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
            <td><?= htmlspecialchars($o['email'] ?? '—') ?></td>
            <td><?= htmlspecialchars($o['name']) ?>, <?= htmlspecialchars($o['phone']) ?></td>
            <td>
                <?php if ($o['delivery_method'] === 'pickup'): ?>
                    <span style="color:#e7ff2a;">ПВЗ</span>
                <?php else: ?>
                    <span style="color:#aaa;">курьер</span>
                <?php endif; ?>
            </td>
            <td><?= number_format($o['total'], 0, '', ' ') ?> ₽</td>
            <td>
                <?php if ($o['payment_card_mask']): ?>
                    <span style="font-family:'Space Mono',monospace; font-size:11px; color:#aaa;"><?= htmlspecialchars($o['payment_card_mask']) ?></span>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
            <td><span class="status status-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
            <td><a href="/admin/order.php?id=<?= $o['id'] ?>">открыть</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include '_footer.php'; ?>
