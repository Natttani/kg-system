<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'          => (int)$user['id'],
            'login'       => $user['login'],
            'role'        => $user['role'],
            'name'        => $user['display_name'],
            'employee_id' => $user['employee_id'],
        ];

        redirect('index.php');
    }

    $error = 'Неверный логин или пароль.';
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Детский сад №154</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

    <section class="auth-card">

        <div class="brand-mark big">Д</div>
        <span class="eyebrow">ДЕТСКИЙ САД №154</span>
        <h1>Добро пожаловать</h1>
        <p class="muted">Войдите в информационную систему</p>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                Логин
                <input name="login" required autocomplete="username">
            </label>

            <label>
                Пароль
                <input type="password" name="password" required autocomplete="current-password">
            </label>

            <button class="btn primary full">Войти в систему</button>
        </form>

        <p class="hint">Первый вход: <b>admin</b> / <b>admin123</b></p>

    </section>

</body>
</html>