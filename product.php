<?php
require 'db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) { header('Location: /'); exit; }

$stmt = $mysqli->prepare("SELECT size, stock FROM product_sizes WHERE product_id = ? ORDER BY size");
$stmt->bind_param('i', $id);
$stmt->execute();
$sizes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total = 0;
foreach ($sizes as $s) $total += $s['stock'];

$page_title = $product['title'];
include 'header.php';
?>

<div class="product">

    <div class="photo">
        <?php if (!empty($product['image'])): ?>
            <img src="/uploads/<?= $product['id'] ?>.png" alt="">
        <?php else: ?>
            <div class="ph">фото · скоро</div>
        <?php endif; ?>
    </div>

    <div class="info">
        <div class="brand"><?= htmlspecialchars($product['brand']) ?></div>
        <h1><?= htmlspecialchars($product['title']) ?></h1>
        <div class="price-big"><?= number_format($product['price'], 0, '', ' ') ?> ₽</div>
        <p class="desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

        <?php if ($total == 0): ?>
            <div class="stock-line">— нет в наличии —</div>
            <button class="btn disabled" disabled><span>нет в наличии</span></button>
        <?php else: ?>
            <?php if (defined('CART_MAX_PER_ITEM') && CART_MAX_PER_ITEM > 0): ?>
                <div class="mono" style="margin-bottom: 14px;">— до <?= CART_MAX_PER_ITEM ?> пар одного размера в один заказ —</div>
            <?php endif; ?>

            <div class="label">размер · EU</div>
            <div class="sizes" id="sizes">
                <?php foreach ($sizes as $s): ?>
                    <button type="button"
                            class="s <?= $s['stock'] == 0 ? 'gone' : '' ?>"
                            data-size="<?= htmlspecialchars($s['size']) ?>"
                            data-stock="<?= $s['stock'] ?>"
                            <?= $s['stock'] == 0 ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($s['size']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="stock-line" id="stockLine">выбери размер</div>

            <form method="post" action="/cart_add.php">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <input type="hidden" name="size" id="sizeInput" value="">
                <input type="hidden" name="qty" value="1">
                <button class="btn" id="addBtn" disabled><span>в корзину</span></button>
            </form>
        <?php endif; ?>
    </div>

</div>

<script>
(function () {
    var box = document.getElementById('sizes');
    if (!box) return;
    var sizeInput = document.getElementById('sizeInput');
    var addBtn = document.getElementById('addBtn');
    var stockLine = document.getElementById('stockLine');

    box.addEventListener('click', function (e) {
        var b = e.target.closest('.s');
        if (!b || b.classList.contains('gone')) return;

        var all = box.querySelectorAll('.s');
        for (var i = 0; i < all.length; i++) all[i].classList.remove('active');
        b.classList.add('active');

        sizeInput.value = b.dataset.size;
        addBtn.disabled = false;
        addBtn.classList.remove('disabled');
        stockLine.textContent = 'в наличии: ' + b.dataset.stock + ' пар';
    });
})();
</script>

<?php include 'footer.php'; ?>
