<?php
require 'db.php';
require 'lib.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php?back=/checkout.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    header('Location: /cart.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT name, phone, address FROM users WHERE id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();

$err = '';

// собираем строки корзины
$ids = array_unique(array_column($_SESSION['cart'], 'product_id'));
$in  = implode(',', array_map('intval', $ids));
$prods = [];
if ($in) {
    $res = $mysqli->query("SELECT id, title, price FROM products WHERE id IN ($in)");
    while ($p = $res->fetch_assoc()) $prods[$p['id']] = $p;
}

$lines = [];
$total = 0;
foreach ($_SESSION['cart'] as $c) {
    if (!isset($prods[$c['product_id']])) continue;
    $p = $prods[$c['product_id']];
    $sum = $p['price'] * $c['qty'];
    $total += $sum;
    $lines[] = ['p' => $p, 'c' => $c, 'sum' => $sum];
}

// для перерисовки
$old = [
    'name'    => $_POST['name']    ?? $me['name']    ?? '',
    'phone'   => $_POST['phone']   ?? $me['phone']   ?? '',
    'address' => $_POST['address'] ?? $me['address'] ?? '',
    'delivery_method' => $_POST['delivery_method'] ?? 'courier',
    'pickup_point_id' => (int)($_POST['pickup_point_id'] ?? 0),
];

// ПВЗ
$points = $mysqli->query("SELECT * FROM pickup_points WHERE is_active = 1 ORDER BY title")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone_raw = trim($_POST['phone'] ?? '');
    $method = $_POST['delivery_method'] ?? 'courier';
    $addr = trim($_POST['address'] ?? '');
    $pp_id = (int)($_POST['pickup_point_id'] ?? 0);

    $card_raw = $_POST['card'] ?? '';
    $cvv      = trim($_POST['cvv'] ?? '');
    $expiry   = trim($_POST['expiry'] ?? '');

    $pp_snapshot = null;
    $phone = null;

    if (($r = validate_name($name)) !== true) {
        $err = ucfirst($r) . '.';
    } elseif (!($phone = normalize_phone($phone_raw))) {
        $err = 'Телефон в странном формате. Пример: +7 999 123-45-67.';
    } else {
        if ($method === 'courier') {
            if (($r = validate_address($addr)) !== true) $err = ucfirst($r) . '.';
            $pp_id = null;
        } elseif ($method === 'pickup') {
            $point = null;
            foreach ($points as $p) if ((int)$p['id'] === $pp_id) { $point = $p; break; }
            if (!$point) {
                $err = 'Выбери пункт выдачи.';
            } else {
                $pp_snapshot = $point['title'] . ' · ' . $point['address'];
                $addr = $pp_snapshot;
            }
        } else {
            $err = 'Странный способ доставки.';
        }
    }

    if (!$err) {
        $card = normalize_card($card_raw);
        if (($r = validate_card($card)) !== true)        $err = 'Карта: ' . $r . '.';
        elseif (($r = validate_cvv($cvv)) !== true)      $err = $r . '.';
        elseif (($r = validate_expiry($expiry)) !== true) $err = 'Срок: ' . $r . '.';
    }

    if (!$err) {
        $card_mask = mask_card($card);

        $mysqli->begin_transaction();
        try {
            if (CART_MAX_LINES > 0 && count($lines) > CART_MAX_LINES) {
                throw new Exception('В заказе слишком много позиций (максимум ' . CART_MAX_LINES . ').');
            }

            $real_total = 0;
            $ord_items  = [];

            foreach ($lines as $L) {
                $pid  = $L['c']['product_id'];
                $size = $L['c']['size'];
                $qty  = $L['c']['qty'];

                if (CART_MAX_PER_ITEM > 0 && $qty > CART_MAX_PER_ITEM) {
                    throw new Exception('"' . $L['p']['title'] . '" — больше ' . CART_MAX_PER_ITEM . ' в один заказ нельзя.');
                }

                $q = $mysqli->prepare("SELECT id, stock FROM product_sizes WHERE product_id = ? AND size = ? FOR UPDATE");
                $q->bind_param('is', $pid, $size);
                $q->execute();
                $s = $q->get_result()->fetch_assoc();
                if (!$s || $s['stock'] < $qty) {
                    throw new Exception('Товара "' . $L['p']['title'] . '" размера ' . $size . ' уже не хватает.');
                }
                $real_total += $L['p']['price'] * $qty;
                $ord_items[] = [
                    'pid' => $pid, 'size' => $size, 'qty' => $qty,
                    'title' => $L['p']['title'], 'price' => $L['p']['price'],
                ];
            }

            $uid = $_SESSION['user_id'];
            $ins = $mysqli->prepare("
                INSERT INTO orders
                    (user_id, total, status, payment_card_mask, address,
                     delivery_method, pickup_point_id, pickup_point_snapshot,
                     phone, name, paid_at)
                VALUES (?, ?, 'paid', ?, ?, ?, ?, ?, ?, ?, NOW())");
            // типы: i, i, s, s, s, i, s, s, s = 9 параметров
            $ins->bind_param('iisssisss',
                $uid, $real_total, $card_mask, $addr,
                $method, $pp_id, $pp_snapshot,
                $phone, $name
            );
            $ins->execute();
            $order_id = $ins->insert_id;

            $it = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, size, title_snapshot, price_snapshot, quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $dec = $mysqli->prepare("UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ?");

            foreach ($ord_items as $oi) {
                $it->bind_param('iissii', $order_id, $oi['pid'], $oi['size'], $oi['title'], $oi['price'], $oi['qty']);
                $it->execute();
                $dec->bind_param('iis', $oi['qty'], $oi['pid'], $oi['size']);
                $dec->execute();
            }

            $mysqli->commit();
            $_SESSION['cart'] = [];

            header('Location: /order.php?id=' . $order_id . '&new=1');
            exit;

        } catch (Exception $e) {
            $mysqli->rollback();
            $err = $e->getMessage();
        }
    }
}

$page_title = 'Оформление заказа';
include 'header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<h1>Оформление</h1>
<div class="mono">шаг финал — получение + оплата</div>

<?php if ($err): ?>
    <div class="err"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="checkout">

    <div class="ck-items">
        <h2>В заказе</h2>
        <table>
            <?php foreach ($lines as $L): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($L['p']['title']) ?>
                        <span class="mono" style="margin-left: 8px;">EU <?= htmlspecialchars($L['c']['size']) ?> · <?= $L['c']['qty'] ?> шт</span>
                    </td>
                    <td><?= number_format($L['sum'], 0, '', ' ') ?> ₽</td>
                </tr>
            <?php endforeach; ?>
        </table>
        <div class="ck-total">
            <div class="mono">→ к оплате</div>
            <b><?= number_format($total, 0, '', ' ') ?> ₽</b>
        </div>
    </div>

    <form method="post" class="form ck-form" autocomplete="off">

        <h2>Контакты</h2>
        <label>Имя
            <input type="text" name="name" value="<?= htmlspecialchars($old['name']) ?>" required>
        </label>
        <label>Телефон
            <input type="tel" name="phone" value="<?= htmlspecialchars($old['phone']) ?>" placeholder="+7 999 123-45-67" required>
        </label>

        <h2 style="margin-top: 14px;">Способ получения</h2>
        <div class="method-switch">
            <label class="method-opt">
                <input type="radio" name="delivery_method" value="courier"
                       <?= $old['delivery_method'] === 'courier' ? 'checked' : '' ?>>
                <div class="method-card">
                    <div class="method-t">Курьером</div>
                    <div class="method-s">на адрес, по Москве</div>
                </div>
            </label>
            <label class="method-opt">
                <input type="radio" name="delivery_method" value="pickup"
                       <?= $old['delivery_method'] === 'pickup' ? 'checked' : '' ?>>
                <div class="method-card">
                    <div class="method-t">Самовывоз</div>
                    <div class="method-s">из ПВЗ, <?= count($points) ?> точек</div>
                </div>
            </label>
        </div>

        <div class="method-section" id="sec-courier" <?= $old['delivery_method'] !== 'courier' ? 'style="display:none;"' : '' ?>>
            <label>Адрес доставки
                <textarea name="address" rows="3" placeholder="Москва, ул. ..."><?= htmlspecialchars($old['address']) ?></textarea>
            </label>
        </div>

        <div class="method-section" id="sec-pickup" <?= $old['delivery_method'] !== 'pickup' ? 'style="display:none;"' : '' ?>>
            <div class="label">карта · перетащи, кликни маркер</div>
            <div id="ppMap"></div>

            <div class="label" style="margin-top: 18px;">или выбери из списка</div>
            <div class="pp-list" id="ppList">
                <?php foreach ($points as $p): ?>
                    <label class="pp-row" data-pp-id="<?= $p['id'] ?>" data-lat="<?= $p['lat'] ?>" data-lng="<?= $p['lng'] ?>">
                        <input type="radio" name="pickup_point_id" value="<?= $p['id'] ?>"
                               <?= $old['pickup_point_id'] === (int)$p['id'] ? 'checked' : '' ?>>
                        <div class="pp-body">
                            <div class="pp-title"><?= htmlspecialchars($p['title']) ?></div>
                            <div class="pp-addr"><?= htmlspecialchars($p['address']) ?></div>
                            <div class="pp-meta">м. <?= htmlspecialchars($p['metro']) ?> · <?= htmlspecialchars($p['working_hours']) ?></div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <h2 style="margin-top: 18px;">Оплата картой</h2>
        <label>Номер карты
            <input type="text" name="card" inputmode="numeric" maxlength="23"
                   value="<?= htmlspecialchars($_POST['card'] ?? '') ?>"
                   placeholder="1234 5678 9012 3456" id="cardInput" required>
        </label>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 22px;">
            <label>Срок · MM/YY
                <input type="text" name="expiry" maxlength="5"
                       value="<?= htmlspecialchars($_POST['expiry'] ?? '') ?>"
                       placeholder="12/29" id="expInput" required>
            </label>
            <label>CVV
                <input type="text" name="cvv" inputmode="numeric" maxlength="4"
                       value="<?= htmlspecialchars($_POST['cvv'] ?? '') ?>"
                       placeholder="123" required>
            </label>
        </div>

        <button class="btn" type="submit"><span>оплатить и подтвердить</span></button>
    </form>

</div>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="delivery_method"]');
    var secCour = document.getElementById('sec-courier');
    var secPick = document.getElementById('sec-pickup');

    var map = null;
    var markers = {}; // id → marker

    function update() {
        var v = document.querySelector('input[name="delivery_method"]:checked').value;
        secCour.style.display = (v === 'courier') ? '' : 'none';
        secPick.style.display = (v === 'pickup') ? '' : 'none';
        if (v === 'pickup' && !map) initMap();
    }
    for (var i = 0; i < radios.length; i++) radios[i].addEventListener('change', update);

    function initMap() {
        map = L.map('ppMap').setView([55.7558, 37.6173], 11);

        // тёмная плитка CartoDB — нативно под тёмную тему, без ключа
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '© OSM · CARTO',
            subdomains: 'abcd'
        }).addTo(map);

        // тянем точки из API
        fetch('/api/pickup-points.php')
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var bounds = [];

                d.items.forEach(function (p) {
                    var m = L.marker([p.lat, p.lng]).addTo(map);
                    m.bindPopup(
                        '<b>' + p.title + '</b><br>' +
                        p.address + '<br>' +
                        '<small>м. ' + p.metro + ' · ' + p.working_hours + '</small><br>' +
                        '<a href="#" data-pick="' + p.id + '">→ выбрать этот ПВЗ</a>'
                    );
                    markers[p.id] = m;
                    bounds.push([p.lat, p.lng]);
                });

                if (bounds.length) map.fitBounds(bounds, { padding: [40, 40] });

                // делегированный клик по ссылке внутри попапа
                document.addEventListener('click', function (e) {
                    var t = e.target;
                    if (t && t.dataset && t.dataset.pick) {
                        e.preventDefault();
                        selectPP(parseInt(t.dataset.pick, 10), true);
                    }
                });

                // если уже что-то выбрано — открыть попап и центрировать
                var checked = document.querySelector('input[name="pickup_point_id"]:checked');
                if (checked) {
                    var id = parseInt(checked.value, 10);
                    if (markers[id]) {
                        map.setView(markers[id].getLatLng(), 13);
                        markers[id].openPopup();
                    }
                }
            })
            .catch(function () { /* без сети — просто молча, список ПВЗ всё равно работает */ });

        // сразу нужно ресайзнуть карту — она была скрыта при загрузке
        setTimeout(function () { map.invalidateSize(); }, 100);
    }

    function selectPP(id, fromMap) {
        var input = document.querySelector('input[name="pickup_point_id"][value="' + id + '"]');
        if (!input) return;

        input.checked = true;

        // подсветка выбранной карточки в списке
        var rows = document.querySelectorAll('.pp-row');
        var picked = null;
        rows.forEach(function (r) {
            var on = parseInt(r.dataset.ppId, 10) === id;
            r.classList.toggle('selected', on);
            if (on) picked = r;
        });

        if (fromMap && picked) {
            // клик из попапа карты → скроллим к карточке в списке
            picked.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (!fromMap && markers[id]) {
            // клик в списке → центрируем карту
            map.setView(markers[id].getLatLng(), 14);
            markers[id].openPopup();
        }
    }

    // клик по карточке в списке → синхрон с картой
    var list = document.getElementById('ppList');
    if (list) {
        list.addEventListener('change', function (e) {
            if (e.target.name === 'pickup_point_id' && map) {
                selectPP(parseInt(e.target.value, 10), false);
            }
        });
    }

    // если страница загружена с уже выбранным pickup (например POST с ошибкой) — сразу карту
    if (document.querySelector('input[name="delivery_method"]:checked').value === 'pickup') {
        initMap();
    }

    // маски
    var card = document.getElementById('cardInput');
    if (card) {
        card.addEventListener('input', function () {
            var d = card.value.replace(/\D/g, '').slice(0, 19);
            card.value = d.replace(/(.{4})/g, '$1 ').trim();
        });
    }
    var exp = document.getElementById('expInput');
    if (exp) {
        exp.addEventListener('input', function () {
            var d = exp.value.replace(/\D/g, '').slice(0, 4);
            if (d.length >= 3) d = d.slice(0,2) + '/' + d.slice(2);
            exp.value = d;
        });
    }
})();
</script>

<?php include 'footer.php'; ?>
