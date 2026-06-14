<?php
require __DIR__ . '/_check.php';

$users = $mysqli->query("
    SELECT u.*, COUNT(o.id) AS orders_n, COALESCE(SUM(o.total), 0) AS spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id AND o.status != 'cancelled'
    GROUP BY u.id
    ORDER BY u.id DESC
")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Пользователи';
include '_header.php';
?>

<h1>Пользователи</h1>
<div class="sub">всего: <?= count($users) ?></div>

<table class="adm-table">
    <thead>
        <tr><th>#</th><th>Email</th><th>Имя</th><th>Телефон</th><th>Адрес</th><th>Заказов</th><th>Потратил</th><th>Дата</th><th>Роль</th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><span class="id">#<?= $u['id'] ?></span></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
            <td style="max-width: 240px; font-size: 12px;"><?= htmlspecialchars($u['address'] ?? '—') ?></td>
            <td><?= $u['orders_n'] ?></td>
            <td><?= number_format($u['spent'], 0, '', ' ') ?> ₽</td>
            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            <td>
                <?php if ($u['is_admin']): ?>
                    <span class="status" style="color:#e7ff2a; border-color:#e7ff2a;">admin</span>
                <?php else: ?>
                    <span class="muted">user</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include '_footer.php'; ?>
