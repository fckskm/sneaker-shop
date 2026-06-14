<?php
require 'db.php';
$page_title = 'Каталог';

$sql = "SELECT p.*, COALESCE(SUM(s.stock), 0) AS total_stock
        FROM products p
        LEFT JOIN product_sizes s ON s.product_id = p.id
        GROUP BY p.id
        ORDER BY p.id DESC";
$rows = $mysqli->query($sql);

include 'header.php';
?>

<section class="hero">
    <div class="drop">DROP 01 // КРОССОВКИ</div>
    <div class="meta">EU 38 — 46</div>
    <div class="stamp">FCKSKM</div>
</section>

<h1>Каталог</h1>

<div class="grid">
<?php
$i = 0;
while ($p = $rows->fetch_assoc()):
    $i++;
?>
    <a class="card" href="/product.php?id=<?= $p['id'] ?>">
        <div class="num"><?= str_pad($i, 2, '0', STR_PAD_LEFT) ?></div>
        <div class="pic">
            <?php if (!empty($p['image'])): ?>
                <img src="/uploads/<?= $p['id'] ?>.png" alt="">
            <?php else: ?>
                <div class="ph">фото · скоро</div>
            <?php endif; ?>
        </div>
        <div class="brand"><?= htmlspecialchars($p['brand']) ?></div>
        <div class="title"><?= htmlspecialchars($p['title']) ?></div>
        <div class="price"><?= number_format($p['price'], 0, '', ' ') ?> ₽</div>
        <?php if ($p['total_stock'] == 0): ?>
            <div class="out">— нет в наличии —</div>
        <?php endif; ?>
    </a>
<?php endwhile; ?>
</div>

<?php include 'footer.php'; ?>
