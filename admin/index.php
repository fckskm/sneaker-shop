<?php
require __DIR__ . '/_check.php';

// статистика
$products_count = $mysqli->query("SELECT COUNT(*) c FROM products")->fetch_assoc()['c'];
$orders_count   = $mysqli->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];
$users_count    = $mysqli->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];
$revenue_total  = (int)($mysqli->query("SELECT COALESCE(SUM(total),0) s FROM orders WHERE status != 'cancelled'")->fetch_assoc()['s']);

// разбивка по статусам
$by_status = [];
$rs = $mysqli->query("SELECT status, COUNT(*) c FROM orders GROUP BY status");
while ($r = $rs->fetch_assoc()) $by_status[$r['status']] = $r['c'];

// последние заказы
$last = $mysqli->query("SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Дашборд';
include '_header.php';
?>

<h1>Дашборд</h1>
<div class="sub">общая сводка по магазину</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="lbl">Товаров</div>
        <div class="v"><?= $products_count ?></div>
    </div>
    <div class="stat-card">
        <div class="lbl">Заказов</div>
        <div class="v"><?= $orders_count ?></div>
        <div class="sub">
            new: <?= $by_status['new'] ?? 0 ?> · paid: <?= $by_status['paid'] ?? 0 ?> · shipped: <?= $by_status['shipped'] ?? 0 ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="lbl">Пользователей</div>
        <div class="v"><?= $users_count ?></div>
    </div>
    <div class="stat-card">
        <div class="lbl">Оборот, ₽</div>
        <div class="v"><?= number_format($revenue_total, 0, '', ' ') ?></div>
        <div class="sub">не считая отменённых</div>
    </div>
</div>

<h2>Последние заказы</h2>
<?php if (!$last): ?>
    <p class="muted">Заказов пока нет.</p>
<?php else: ?>
    <table class="adm-table">
        <thead>
            <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Сумма</th><th>Статус</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($last as $o): ?>
            <tr>
                <td><span class="id">#<?= str_pad($o['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
                <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                <td><?= htmlspecialchars($o['email'] ?? '—') ?></td>
                <td><?= number_format($o['total'], 0, '', ' ') ?> ₽</td>
                <td><span class="status status-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
                <td><a href="/admin/order.php?id=<?= $o['id'] ?>">открыть</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include '_footer.php'; ?>
