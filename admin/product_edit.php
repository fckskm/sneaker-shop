<?php
require __DIR__ . '/_check.php';

$id = (int)($_GET['id'] ?? 0);
$is_new = ($id === 0);
$err = '';
$msg = '';

// дефолтные значения
$product = ['title' => '', 'description' => '', 'price' => 0, 'category' => '', 'brand' => '', 'image' => ''];
$sizes = [];

if (!$is_new) {
    $stmt = $mysqli->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) { header('Location: /admin/products.php'); exit; }

    $stmt = $mysqli->prepare("SELECT * FROM product_sizes WHERE product_id = ? ORDER BY id");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $sizes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $cat   = trim($_POST['category'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $image = trim($_POST['image'] ?? $product['image']); // если поле скрыто — берём из ранее сохранённого

    if ($title === '') $err = 'Название обязательно.';
    elseif ($price <= 0) $err = 'Цена должна быть больше нуля.';

    // только проверим что файл нормальный — сам move сделаем после INSERT,
    // когда у нас уже есть id (имя файла = <id>.png)
    $tmp_file = null;
    if (!$err && !empty($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $f = $_FILES['image_file'];
        if ($f['size'] > UPLOAD_MAX_BYTES) {
            $err = 'Файл больше ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' МБ.';
        } else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, UPLOAD_ALLOWED, true)) {
                $err = 'Разрешены только: ' . implode(', ', UPLOAD_ALLOWED) . '.';
            } else {
                $tmp_file = $f['tmp_name'];
            }
        }
    } elseif (!empty($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $err = 'Ошибка загрузки файла (код ' . $_FILES['image_file']['error'] . ').';
    }

    if (!$err) {
        if ($is_new) {
            $stmt = $mysqli->prepare("INSERT INTO products (title, description, price, category, brand, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssisss', $title, $desc, $price, $cat, $brand, $image);
            $stmt->execute();
            $id = $stmt->insert_id;
        } else {
            $stmt = $mysqli->prepare("UPDATE products SET title=?, description=?, price=?, category=?, brand=?, image=? WHERE id=?");
            $stmt->bind_param('ssisssi', $title, $desc, $price, $cat, $brand, $image, $id);
            $stmt->execute();
        }

        // теперь у нас есть $id — сохраняем картинку как uploads/<id>.png
        if ($tmp_file) {
            $up_dir = __DIR__ . '/../uploads';
            if (!is_dir($up_dir)) mkdir($up_dir, 0775, true);
            $fname = $id . '.png';
            if (move_uploaded_file($tmp_file, $up_dir . '/' . $fname)) {
                $image = 'uploads/' . $fname;
                $u = $mysqli->prepare("UPDATE products SET image = ? WHERE id = ?");
                $u->bind_param('si', $image, $id);
                $u->execute();
            }
        }

        // размеры — приходят как массив POST['sizes'][i] = ['size'=>..., 'stock'=>..., 'id'=>...]
        // плюс одно поле new_size / new_stock для добавления
        $posted = $_POST['sizes'] ?? [];
        foreach ($posted as $s) {
            $sid   = (int)($s['id'] ?? 0);
            $sz    = trim($s['size'] ?? '');
            $stock = max(0, (int)($s['stock'] ?? 0));
            $delete = !empty($s['delete']);

            if ($sid && $delete) {
                $d = $mysqli->prepare("DELETE FROM product_sizes WHERE id = ? AND product_id = ?");
                $d->bind_param('ii', $sid, $id);
                $d->execute();
                continue;
            }
            if ($sid && $sz !== '') {
                $u = $mysqli->prepare("UPDATE product_sizes SET size = ?, stock = ? WHERE id = ? AND product_id = ?");
                $u->bind_param('siii', $sz, $stock, $sid, $id);
                $u->execute();
            }
        }

        $new_size = trim($_POST['new_size'] ?? '');
        $new_stock = (int)($_POST['new_stock'] ?? 0);
        if ($new_size !== '') {
            $ins = $mysqli->prepare("INSERT INTO product_sizes (product_id, size, stock) VALUES (?, ?, ?)");
            $ins->bind_param('isi', $id, $new_size, $new_stock);
            $ins->execute();
        }

        header('Location: /admin/product_edit.php?id=' . $id . '&saved=1');
        exit;
    }

    // если ошибка — показываем введённое
    $product = compact('title') + ['description' => $desc, 'price' => $price, 'category' => $cat, 'brand' => $brand, 'image' => $image];
}

if (!empty($_GET['saved'])) $msg = 'Сохранено.';

$page_title = $is_new ? 'Новый товар' : 'Редактирование';
include '_header.php';
?>

<h1><?= $is_new ? 'Новый товар' : 'Редактирование товара' ?></h1>
<div class="sub">
    <?php if (!$is_new): ?>id <?= $id ?><?php endif; ?>
    · <a href="/admin/products.php" style="color:#e7ff2a;">← ко всем</a>
</div>

<?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<?php if ($msg): ?><div class="ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="adm-form">
    <label class="wide">Название
        <input type="text" name="title" value="<?= htmlspecialchars($product['title']) ?>" required>
    </label>

    <label>Цена, ₽
        <input type="number" name="price" value="<?= (int)$product['price'] ?>" min="1" required>
    </label>
    <label>Бренд
        <input type="text" name="brand" value="<?= htmlspecialchars($product['brand']) ?>">
    </label>

    <label>Категория
        <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>">
    </label>
    <label>Картинка
        <?php if (!empty($product['image'])): ?>
            <div style="margin: 4px 0 8px;">
                <img src="/uploads/<?= $id ?>.png" alt=""
                     style="width: 80px; height: 80px; object-fit: cover; border: 1px solid #2a2a2a; vertical-align: middle;">
                <span style="margin-left: 10px; font-family: 'Space Mono', monospace; font-size: 11px; color: #888;">
                    uploads/<?= $id ?>.png
                </span>
            </div>
        <?php endif; ?>
        <input type="file" name="image_file" accept="image/*">
        <input type="hidden" name="image" value="<?= htmlspecialchars($product['image']) ?>">
        <span style="font-family: 'Space Mono', monospace; font-size: 10px; letter-spacing: 1px; color: #777; text-transform: none; margin-top: 4px;">
            jpg / png / webp, до <?= UPLOAD_MAX_BYTES / 1024 / 1024 ?> МБ. <?= !empty($product['image']) ? 'оставь пустым — сохранится текущая' : '' ?>
        </span>
    </label>

    <label class="wide">Описание
        <textarea name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
    </label>

    <?php if (!$is_new): ?>
        <div class="wide sizes-box">
            <h2>Размеры и остатки</h2>
            <?php if (!$sizes): ?>
                <p class="muted">Размеров пока нет — добавь ниже.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Размер</th><th>Остаток</th><th>Удалить</th></tr></thead>
                <tbody>
                <?php foreach ($sizes as $i => $s): ?>
                    <tr>
                        <td>
                            <input type="hidden" name="sizes[<?= $i ?>][id]" value="<?= $s['id'] ?>">
                            <input type="text" name="sizes[<?= $i ?>][size]" value="<?= htmlspecialchars($s['size']) ?>">
                        </td>
                        <td><input type="number" name="sizes[<?= $i ?>][stock]" value="<?= (int)$s['stock'] ?>" min="0"></td>
                        <td style="text-align:center;"><input type="checkbox" name="sizes[<?= $i ?>][delete]" value="1"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <h3 style="margin-top:18px; font-family:'Space Mono',monospace; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#888;">Добавить размер</h3>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px; max-width: 360px;">
                <input type="text" name="new_size" placeholder="42">
                <input type="number" name="new_stock" placeholder="5" min="0">
            </div>
        </div>
    <?php else: ?>
        <p class="wide muted">Размеры можно будет добавить после первого сохранения.</p>
    <?php endif; ?>

    <div class="actions">
        <button type="submit" class="adm-btn">сохранить</button>
        <a href="/admin/products.php" class="adm-btn ghost">отмена</a>
    </div>
</form>

<?php include '_footer.php'; ?>
