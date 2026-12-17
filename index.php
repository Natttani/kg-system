<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard', 'children', 'groups', 'employees', 'users', 'attendance'];
if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            case 'save_group':
                require_role(['admin']);
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    trim($_POST['name']),
                    trim($_POST['age_category']),
                    trim($_POST['description'] ?? ''),
                ];
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE groups SET name = ?, age_category = ?, description = ? WHERE id = ?");
                    $stmt->execute([...$data, $id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO groups (name, age_category, description) VALUES (?, ?, ?)");
                    $stmt->execute($data);
                }
                flash('Группа сохранена.');
                break;

            case 'delete_group':
                require_role(['admin']);
                $stmt = $pdo->prepare("DELETE FROM groups WHERE id = ?");
                $stmt->execute([(int)$_POST['id']]);
                flash('Группа удалена.');
                break;

            case 'save_child':
                require_role(['admin']);
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    trim($_POST['last_name']),
                    trim($_POST['first_name']),
                    trim($_POST['middle_name'] ?? ''),
                    $_POST['birth_date'],
                    (int)$_POST['group_id'],
                ];
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE children SET last_name = ?, first_name = ?, middle_name = ?, birth_date = ?, group_id = ? WHERE id = ?");
                    $stmt->execute([...$data, $id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO children (last_name, first_name, middle_name, birth_date, group_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute($data);
                }
                flash('Данные воспитанника сохранены.');
                break;

            case 'delete_child':
                require_role(['admin']);
                $stmt = $pdo->prepare("DELETE FROM children WHERE id = ?");
                $stmt->execute([(int)$_POST['id']]);
                flash('Запись удалена.');
                break;

            case 'save_employee':
                require_role(['admin']);
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    trim($_POST['last_name']),
                    trim($_POST['first_name']),
                    trim($_POST['middle_name'] ?? ''),
                    trim($_POST['position']),
                    trim($_POST['phone'] ?? ''),
                ];
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE employees SET last_name = ?, first_name = ?, middle_name = ?, position = ?, phone = ? WHERE id = ?");
                    $stmt->execute([...$data, $id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO employees (last_name, first_name, middle_name, position, phone) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute($data);
                }
                flash('Сотрудник сохранён.');
                break;

            case 'delete_employee':
                require_role(['admin']);
                $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
                $stmt->execute([(int)$_POST['id']]);
                flash('Сотрудник удалён.');
                break;

            case 'save_user':
                require_role(['admin']);
                $login = trim($_POST['login']);
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'];
                $employeeId = ($_POST['employee_id'] ?? '') !== '' ? (int)$_POST['employee_id'] : null;

                if (!in_array($role, ['admin', 'teacher'], true)) {
                    throw new RuntimeException('Недопустимая роль.');
                }
                if ($role === 'teacher' && !$employeeId) {
                    throw new RuntimeException('Для воспитателя выберите сотрудника.');
                }
                if (strlen($password) < 8) {
                    throw new RuntimeException('Пароль должен содержать не менее 8 символов.');
                }

                $emp = null;
                if ($employeeId) {
                    $stmt = $pdo->prepare("SELECT last_name, first_name, middle_name FROM employees WHERE id = ?");
                    $stmt->execute([$employeeId]);
                    $emp = $stmt->fetch();
                }

                $display = $emp
                    ? trim($emp['last_name'] . ' ' . $emp['first_name'] . ' ' . $emp['middle_name'])
                    : 'Администратор';

                $stmt = $pdo->prepare("INSERT INTO users (employee_id, login, password_hash, role, display_name) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$employeeId, $login, password_hash($password, PASSWORD_DEFAULT), $role, $display]);
                flash('Пользователь создан.');
                break;

            case 'save_attendance':
                require_role(['admin', 'teacher']);
                $date = $_POST['attendance_date'];
                $rows = $_POST['status'] ?? [];
                $stmt = $pdo->prepare(
                    "INSERT INTO attendance (child_id, user_id, attendance_date, status, note)
                     VALUES (?, ?, ?, ?, ?)
                     ON CONFLICT (child_id, attendance_date)
                     DO UPDATE SET user_id = excluded.user_id, status = excluded.status, note = excluded.note"
                );
                foreach ($rows as $childId => $status) {
                    if (in_array($status, ['present', 'absent', 'sick', 'vacation'], true)) {
                        $stmt->execute([
                            (int)$childId,
                            current_user()['id'],
                            $date,
                            $status,
                            trim($_POST['note'][$childId] ?? ''),
                        ]);
                    }
                }
                flash('Посещаемость сохранена.');
                break;
        }
    } catch (Throwable $ex) {
        flash('Не удалось выполнить действие: ' . $ex->getMessage(), 'error');
    }

    $redirect = 'index.php?page=' . urlencode($page);
    if ($page === 'attendance') {
        $redirect .= '&date=' . urlencode($_POST['attendance_date'] ?? date('Y-m-d'));
        if (!empty($_POST['group_id'])) {
            $redirect .= '&group_id=' . (int)$_POST['group_id'];
        }
    }
    redirect($redirect);
}

$pageTitle = [
    'dashboard'  => 'Обзор',
    'children'   => 'Воспитанники',
    'groups'     => 'Группы',
    'employees'  => 'Сотрудники',
    'users'      => 'Пользователи',
    'attendance' => 'Посещаемость',
][$page];

require __DIR__ . '/includes/header.php';


if ($page === 'dashboard') {
    $children = (int)$pdo->query("SELECT COUNT(*) FROM children")->fetchColumn();
    $groups   = (int)$pdo->query("SELECT COUNT(*) FROM groups")->fetchColumn();
    $employees = (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE attendance_date = ? AND status = 'present'");
    $stmt->execute([date('Y-m-d')]);
    $today = (int)$stmt->fetchColumn();
    ?>
    <section class="welcome">
        <div>
            <span class="eyebrow">СИСТЕМА УЧЁТА И УПРАВЛЕНИЯ</span>
            <h2>Здравствуйте, <?= e(current_user()['name']) ?>!</h2>
            <p>Здесь собрана основная информация о воспитанниках, группах и посещаемости.</p>
        </div>
        <div class="welcome-icon">✿</div>
    </section>

    <div class="stats">
        <article class="stat">
            <span>Воспитанники</span>
            <strong><?= $children ?></strong>
            <small>Всего в базе</small>
        </article>
        <article class="stat">
            <span>Группы</span>
            <strong><?= $groups ?></strong>
            <small>Организованные группы</small>
        </article>
        <article class="stat">
            <span>Сотрудники</span>
            <strong><?= $employees ?></strong>
            <small>Сотрудники детского сада</small>
        </article>
        <article class="stat">
            <span>Присутствуют сегодня</span>
            <strong><?= $today ?></strong>
            <small>По отметкам посещаемости</small>
        </article>
    </div>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Быстрый доступ</h3>
                <p>Перейдите к нужному разделу</p>
            </div>
        </div>
        <div class="quick-links">
            <a href="index.php?page=children">Воспитанники <b>→</b></a>
            <a href="index.php?page=groups">Группы <b>→</b></a>
            <a href="index.php?page=attendance">Посещаемость <b>→</b></a>
        </div>
    </section>
    <?php
}


elseif ($page === 'groups') {
    require_role(['admin']);

    $edit = null;
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM groups WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $edit = $stmt->fetch();
    }

    $rows = $pdo->query(
        "SELECT g.*, COUNT(c.id) AS child_count
         FROM groups g
         LEFT JOIN children c ON c.group_id = g.id
         GROUP BY g.id
         ORDER BY g.name"
    )->fetchAll();
    ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3><?= $edit ? 'Изменить группу' : 'Добавить группу' ?></h3>
                <p>Название и возрастная категория</p>
            </div>
        </div>

        <form class="form-grid" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_group">
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

            <label>Название группы
                <input name="name" required value="<?= e($edit['name'] ?? '') ?>">
            </label>
            <label>Возрастная категория
                <input name="age_category" required placeholder="Например, старшая" value="<?= e($edit['age_category'] ?? '') ?>">
            </label>
            <label class="wide">Описание
                <input name="description" value="<?= e($edit['description'] ?? '') ?>">
            </label>

            <div class="wide actions">
                <button class="btn primary">Сохранить</button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="index.php?page=groups">Отмена</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Список групп</h3>
                <p><?= count($rows) ?> записей</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Возрастная категория</th>
                        <th>Воспитанников</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= e($r['name']) ?></b></td>
                        <td><?= e($r['age_category']) ?></td>
                        <td><?= (int)$r['child_count'] ?></td>
                        <td class="actions">
                            <a href="index.php?page=groups&edit=<?= $r['id'] ?>">Изменить</a>
                            <form method="post" onsubmit="return confirm('Удалить группу?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_group">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button class="link danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr><td colspan="4" class="empty">Групп пока нет.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}


elseif ($page === 'children') {
    $isAdmin = current_user()['role'] === 'admin';

    $edit = null;
    if ($isAdmin && isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $edit = $stmt->fetch();
    }

    $groups = $pdo->query("SELECT * FROM groups ORDER BY name")->fetchAll();
    $rows = $pdo->query(
        "SELECT c.*, g.name AS group_name
         FROM children c
         JOIN groups g ON g.id = c.group_id
         ORDER BY c.last_name, c.first_name"
    )->fetchAll();
    ?>
    <?php if ($isAdmin): ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3><?= $edit ? 'Изменить данные' : 'Добавить воспитанника' ?></h3>
                <p>Заполните основные сведения о ребёнке</p>
            </div>
        </div>

        <form class="form-grid" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_child">
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

            <label>Фамилия
                <input name="last_name" required value="<?= e($edit['last_name'] ?? '') ?>">
            </label>
            <label>Имя
                <input name="first_name" required value="<?= e($edit['first_name'] ?? '') ?>">
            </label>
            <label>Отчество
                <input name="middle_name" value="<?= e($edit['middle_name'] ?? '') ?>">
            </label>
            <label>Дата рождения
                <input type="date" name="birth_date" required value="<?= e($edit['birth_date'] ?? '') ?>">
            </label>
            <label class="wide">Группа
                <select name="group_id" required>
                    <option value="">Выберите группу</option>
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= $g['id'] ?>" <?= (int)($edit['group_id'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>>
                            <?= e($g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="wide actions">
                <button class="btn primary">Сохранить</button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="index.php?page=children">Отмена</a>
                <?php endif; ?>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Список воспитанников</h3>
                <p><?= count($rows) ?> записей</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ФИО</th>
                        <th>Дата рождения</th>
                        <th>Группа</th>
                        <?php if ($isAdmin): ?><th>Действия</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= e(trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . $r['middle_name'])) ?></b></td>
                        <td><?= e(date('d.m.Y', strtotime($r['birth_date']))) ?></td>
                        <td><?= e($r['group_name']) ?></td>
                        <?php if ($isAdmin): ?>
                        <td class="actions">
                            <a href="index.php?page=children&edit=<?= $r['id'] ?>">Изменить</a>
                            <form method="post" onsubmit="return confirm('Удалить запись?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_child">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button class="link danger">Удалить</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr><td colspan="4" class="empty">Воспитанников пока нет. Добавьте группу и внесите данные детей.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}


elseif ($page === 'employees') {
    require_role(['admin']);

    $edit = null;
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $edit = $stmt->fetch();
    }

    $rows = $pdo->query("SELECT * FROM employees ORDER BY last_name, first_name")->fetchAll();
    ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3><?= $edit ? 'Изменить сотрудника' : 'Добавить сотрудника' ?></h3>
                <p>Карточка сотрудника детского сада</p>
            </div>
        </div>

        <form class="form-grid" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_employee">
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

            <label>Фамилия
                <input name="last_name" required value="<?= e($edit['last_name'] ?? '') ?>">
            </label>
            <label>Имя
                <input name="first_name" required value="<?= e($edit['first_name'] ?? '') ?>">
            </label>
            <label>Отчество
                <input name="middle_name" value="<?= e($edit['middle_name'] ?? '') ?>">
            </label>
            <label>Должность
                <input name="position" required value="<?= e($edit['position'] ?? 'Воспитатель') ?>">
            </label>
            <label class="wide">Телефон
                <input name="phone" value="<?= e($edit['phone'] ?? '') ?>">
            </label>

            <div class="wide actions">
                <button class="btn primary">Сохранить</button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="index.php?page=employees">Отмена</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Сотрудники</h3>
                <p><?= count($rows) ?> записей</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ФИО</th>
                        <th>Должность</th>
                        <th>Телефон</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= e(trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . $r['middle_name'])) ?></b></td>
                        <td><?= e($r['position']) ?></td>
                        <td><?= e($r['phone']) ?></td>
                        <td class="actions">
                            <a href="index.php?page=employees&edit=<?= $r['id'] ?>">Изменить</a>
                            <form method="post" onsubmit="return confirm('Удалить сотрудника?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_employee">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button class="link danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr><td colspan="4" class="empty">Сотрудников пока нет.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}


elseif ($page === 'users') {
    require_role(['admin']);

    $employees = $pdo->query("SELECT id, last_name, first_name, middle_name FROM employees ORDER BY last_name")->fetchAll();
    $rows = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
    ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Создать учётную запись</h3>
                <p>Доступны две роли: администратор и воспитатель</p>
            </div>
        </div>

        <form class="form-grid" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_user">

            <label>Логин
                <input name="login" required>
            </label>
            <label>Пароль (минимум 8 символов)
                <input type="password" name="password" minlength="8" required>
            </label>
            <label>Роль
                <select name="role" id="role">
                    <option value="teacher">Воспитатель</option>
                    <option value="admin">Администратор</option>
                </select>
            </label>
            <label>Сотрудник (для воспитателя)
                <select name="employee_id">
                    <option value="">Не выбран</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>">
                            <?= e(trim($emp['last_name'] . ' ' . $emp['first_name'] . ' ' . $emp['middle_name'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="wide">
                <button class="btn primary">Создать пользователя</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Учётные записи</h3>
                <p><?= count($rows) ?> пользователей</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Логин</th>
                        <th>Имя</th>
                        <th>Роль</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= e($r['login']) ?></b></td>
                        <td><?= e($r['display_name']) ?></td>
                        <td><?= $r['role'] === 'admin' ? 'Администратор' : 'Воспитатель' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}


elseif ($page === 'attendance') {
    $date    = $_GET['date'] ?? date('Y-m-d');
    $groupId = isset($_GET['group_id']) && $_GET['group_id'] !== '' ? (int)$_GET['group_id'] : 0;

    $groups = $pdo->query("SELECT id, name FROM groups ORDER BY name")->fetchAll();

    $rows = [];
    $existing = [];

    if ($groupId) {
        $stmt = $pdo->prepare(
            "SELECT c.id, c.last_name, c.first_name, c.middle_name, g.name AS group_name
             FROM children c
             JOIN groups g ON g.id = c.group_id
             WHERE c.group_id = ?
             ORDER BY c.last_name, c.first_name"
        );
        $stmt->execute([$groupId]);
        $rows = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT child_id, status, note
             FROM attendance
             WHERE attendance_date = ?
               AND child_id IN (SELECT id FROM children WHERE group_id = ?)"
        );
        $stmt->execute([$date, $groupId]);
        foreach ($stmt->fetchAll() as $a) {
            $existing[$a['child_id']] = $a;
        }
    }

    $currentGroup = null;
    foreach ($groups as $g) {
        if ((int)$g['id'] === $groupId) {
            $currentGroup = $g;
            break;
        }
    }
    ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Ежедневная отметка</h3>
                <p>Выберите группу и дату, затем отметьте посещаемость</p>
            </div>
        </div>

        <form method="get" class="date-filter">
            <input type="hidden" name="page" value="attendance">
            <label>Дата
                <input type="date" name="date" value="<?= e($date) ?>">
            </label>
            <label>Группа
                <select name="group_id" required>
                    <option value="">— Выберите группу —</option>
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= (int)$g['id'] ?>" <?= (int)$g['id'] === $groupId ? 'selected' : '' ?>>
                            <?= e($g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn secondary">Показать</button>
        </form>
    </section>

    <?php if (!$groupId): ?>
        <section class="panel">
            <div class="empty" style="padding:32px;text-align:center">
                Выберите группу, чтобы отметить посещаемость.
            </div>
        </section>

    <?php elseif (!$rows): ?>
        <section class="panel">
            <div class="empty" style="padding:32px;text-align:center">
                В группе «<?= e($currentGroup['name'] ?? '') ?>» пока нет воспитанников.
                <a href="index.php?page=children">Добавить воспитанников</a>
            </div>
        </section>

    <?php else: ?>
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h3>Группа «<?= e($currentGroup['name']) ?>» — <?= e(date('d.m.Y', strtotime($date))) ?></h3>
                    <p><?= count($rows) ?> воспитанник(ов)</p>
                </div>
            </div>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_attendance">
                <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
                <input type="hidden" name="group_id" value="<?= (int)$groupId ?>">

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Воспитанник</th>
                                <th>Статус</th>
                                <th>Примечание</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r):
                            $old = $existing[$r['id']] ?? [];
                        ?>
                            <tr>
                                <td><b><?= e(trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . $r['middle_name'])) ?></b></td>
                                <td>
                                    <select name="status[<?= (int)$r['id'] ?>]">
                                        <option value="present"  <?= ($old['status'] ?? 'present') === 'present'  ? 'selected' : '' ?>>Присутствует</option>
                                        <option value="absent"   <?= ($old['status'] ?? '')        === 'absent'   ? 'selected' : '' ?>>Отсутствует</option>
                                        <option value="sick"     <?= ($old['status'] ?? '')        === 'sick'     ? 'selected' : '' ?>>Болеет</option>
                                        <option value="vacation" <?= ($old['status'] ?? '')        === 'vacation' ? 'selected' : '' ?>>Отпуск</option>
                                    </select>
                                </td>
                                <td>
                                    <input name="note[<?= (int)$r['id'] ?>]"
                                           value="<?= e($old['note'] ?? '') ?>"
                                           placeholder="Необязательно">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="actions end">
                    <button class="btn primary">Сохранить посещаемость</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
    <?php
}

require __DIR__ . '/includes/footer.php';