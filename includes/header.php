<?php
require_once __DIR__ . '/auth.php';

$user         = current_user();
$flashMessage = get_flash();
$pageTitle    = $pageTitle ?? 'Панель управления';

$activePage = $_GET['page'] ?? 'dashboard';
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">

<?php if ($user): ?>
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-mark">Д</div>
            <div>
                <strong>Детский сад №154</strong>
                <small>Информационная система</small>
            </div>
        </div>

        <nav>
            <a href="index.php"
               class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                Обзор
            </a>

            <?php if ($user['role'] === 'admin'): ?>
                <a href="index.php?page=children"
                   class="<?= $activePage === 'children' ? 'active' : '' ?>">
                    Воспитанники
                </a>
                <a href="index.php?page=groups"
                   class="<?= $activePage === 'groups' ? 'active' : '' ?>">
                    Группы
                </a>
                <a href="index.php?page=employees"
                   class="<?= $activePage === 'employees' ? 'active' : '' ?>">
                    Сотрудники
                </a>
                <a href="index.php?page=users"
                   class="<?= $activePage === 'users' ? 'active' : '' ?>">
                    Пользователи
                </a>
            <?php else: ?>
                <a href="index.php?page=children"
                   class="<?= $activePage === 'children' ? 'active' : '' ?>">
                    Мои воспитанники
                </a>
            <?php endif; ?>

            <a href="index.php?page=attendance"
               class="<?= $activePage === 'attendance' ? 'active' : '' ?>">
                Посещаемость
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="user-chip">
                <span class="avatar"><?= e(substr($user['name'], 0, 1)) ?></span>
                <div>
                    <b><?= e($user['name']) ?></b>
                    <small><?= $user['role'] === 'admin' ? 'Администратор' : 'Воспитатель' ?></small>
                </div>
            </div>
            <a class="logout" href="logout.php">Выйти</a>
        </div>

    </aside>
<?php endif; ?>

    <main class="main">
        <?php if ($user): ?>
            <header class="topbar">
                <div>
                    <span class="eyebrow">РАБОЧЕЕ ПРОСТРАНСТВО</span>
                    <h1><?= e($pageTitle) ?></h1>
                </div>
                <div class="top-date"><?= date('d.m.Y') ?></div>
            </header>
        <?php endif; ?>

        <?php if ($flashMessage): ?>
            <div class="alert <?= e($flashMessage['type']) ?>">
                <?= e($flashMessage['message']) ?>
            </div>
        <?php endif; ?>