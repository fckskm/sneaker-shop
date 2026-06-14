<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $key    = $_POST['key'] ?? '';

    if ($action === 'remove' && isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }
    if ($action === 'update' && isset($_SESSION['cart'][$key])) {
        $qty = (int)($_POST['qty'] ?? 1);
        if ($qty < 1) $qty = 1;

        $row = $_SESSION['cart'][$key];
        $stmt = $mysqli->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
        $stmt->bind_param('is', $row['product_id'], $row['size']);
        $stmt->execute();
        $s = $stmt->get_result()->fetch_assoc();
        if ($s) {
            $cap = $s['stock'];
            if (CART_MAX_PER_ITEM > 0 && CART_MAX_PER_ITEM < $cap) $cap = CART_MAX_PER_ITEM;
            if ($qty > $cap) {
                $qty = $cap;
                $_SESSION['flash'] = 'Больше ' . $cap . ' шт. одного размера в один заказ не положить.';
            }
            $_SESSION['cart'][$key]['qty'] = $qty;
        }
    }
    header('Location: /cart.php');
    exit;
}

$rows = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_unique(array_column($_SESSION['cart'], 'product_id'));
    $in  = implode(',', array_map('intval', $ids));
    $prods = [];
    if ($in) {
        $res = $mysqli->query("SELECT id, title, brand, price, image FROM products WHERE id IN ($in)");
        while ($p = $res->fetch_assoc()) $prods[$p['id']] = $p;
    }

    foreach ($_SESSION['cart'] as $key => $c) {
        if (!isset($prods[$c['product_id']])) continue;
        $p = $prods[$c['product_id']];
        $sum = $p['price'] * $c['qty'];
        $total += $sum;
        $rows[] = [
            'key' => $key, 'pid' => $c['product_id'],
            'title' => $p['title'], 'brand' => $p['brand'],
            'image' => $p['image'], 'size' => $c['size'],
            'price' => $p['price'], 'qty' => $c['qty'], 'sum' => $sum,
        ];
    }
}

$page_title = 'Корзина';
include 'header.php';
?>

<h1>Корзина</h1>
<div class="mono"><?= count($rows) ?> позиций / EU</div>

<?php if (!$rows): ?>
    <p class="muted" style="margin-top:30px">Тут пока пусто. <a href="/">→ в каталог</a></p>
<?php else: ?>

<ul class="cart-list">
    <?php foreach ($rows as $i => $r): ?>
        <li class="cart-row">
            <div class="n"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></div>
            <div class="thumb">
                <?php if (!empty($r['image'])): ?>
                    <img src="/uploads/<?= $r['pid'] ?>.png" alt="">
                <?php endif; ?>
            </div>
            <div>
                <div class="t-title"><?= htmlspecialchars($r['title']) ?></div>
                <div class="t-sub"><?= htmlspecialchars($r['brand']) ?> · EU <?= htmlspecialchars($r['size']) ?></div>
            </div>
            <div class="t-price"><?= number_format($r['price'], 0, '', ' ') ?> ₽</div>
            <form method="post" class="qty-form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="key" value="<?= htmlspecialchars($r['key']) ?>">
                <input type="number" name="qty" value="<?= $r['qty'] ?>" min="1" onchange="this.form.submit()">
            </form>
            <div class="sum"><?= number_format($r['sum'], 0, '', ' ') ?></div>
            <form method="post" onsubmit="return confirm('Удалить?')">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="key" value="<?= htmlspecialchars($r['key']) ?>">
                <button type="submit" class="del">×</button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>

<div class="cart-bottom">
    <div class="label-big">→ итого</div>
    <div class="sum-big"><?= number_format($total, 0, '', ' ') ?> ₽</div>
</div>

<div style="margin-top: 30px; text-align: right;">
    <a href="/checkout.php" class="btn"><span>оформить заказ</span></a>
</div>

<?php endif; ?>

<?php include 'footer.php'; ?>
