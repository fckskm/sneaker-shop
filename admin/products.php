<?php
require __DIR__ . '/_check.php';

$rows = $mysqli->query("
    SELECT p.*, COALESCE(SUM(s.stock), 0) AS total_stock
    FROM products p
    LEFT JOIN product_sizes s ON s.product_id = p.id
    GROUP BY p.id
    ORDER BY p.id DESC
")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Товары';
include '_header.php';
?>

<h1>Товары</h1>
<div class="sub">всего: <?= count($rows) ?></div>

<div class="tools">
    <a href="/admin/product_edit.php" class="adm-btn">+ добавить товар</a>
</div>

<table class="adm-table">
    <thead>
        <tr><th>#</th><th></th><th>Название</th><th>Бренд</th><th>Категория</th><th>Цена</th><th>Остаток</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $p): ?>
        <tr>
            <td><span class="id">#<?= $p['id'] ?></span></td>
            <td>
                <?php if (!empty($p['image'])): ?>
                    <img src="/uploads/<?= $p['id'] ?>.png" class="thumb-mini" alt="">
                <?php else: ?>
                    <div class="thumb-mini"></div>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($p['title']) ?></td>
            <td><?= htmlspecialchars($p['brand']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><?= number_format($p['price'], 0, '', ' ') ?> ₽</td>
            <td><?= $p['total_stock'] ?></td>
            <td>
                <a href="/admin/product_edit.php?id=<?= $p['id'] ?>">изменить</a>
                <form method="post" action="/admin/product_delete.php" style="display:inline; margin-left: 12px;"
                      onsubmit="return confirm('Удалить «<?= htmlspecialchars($p['title']) ?>»?')">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" style="background:none; border:0; color:#ff8a8a; cursor:pointer; font-family:'Space Mono',monospace; font-size:11px; letter-spacing:1px; text-transform:uppercase;">удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include '_footer.php'; ?>
