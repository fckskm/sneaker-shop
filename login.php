<?php
require 'db.php';

$err = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $err = 'Заполни оба поля.';
    } else {
        $stmt = $mysqli->prepare("SELECT id, password_hash FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();

        if ($u && password_verify($pass, $u['password_hash'])) {
            $_SESSION['user_id'] = $u['id'];
            // куда вернуть после входа
            $back = $_GET['back'] ?? '/';
            header('Location: ' . $back);
            exit;
        }
        $err = 'Неверный email или пароль.';
    }
}

$page_title = 'Вход';
include 'header.php';
?>

<div class="mono">вход для своих</div>
<h1>Войти</h1>

<?php if ($err): ?>
    <div class="err"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<form method="post" class="form">
    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
    </label>
    <label>Пароль
        <input type="password" name="password" required>
    </label>
    <button class="btn" type="submit"><span>войти</span></button>
</form>

<p class="muted">Ещё нет аккаунта? <a href="/register.php">→ зарегаться</a></p>

<?php include 'footer.php'; ?>
