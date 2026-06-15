<?php
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? 'home';
$error = '';

function upload_image(?string $oldPath = null): ?string
{
    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        return $oldPath;
    }

    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        return $oldPath;
    }

    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $allowed, true)) {
        return $oldPath;
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = uniqid('request_', true) . '.' . $extension;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . '/' . $fileName)) {
        return 'uploads/' . $fileName;
    }

    return $oldPath;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    $stmt = db()->prepare('SELECT * FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([trim($_POST['login'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ];
        header('Location: index.php');
        exit;
    }

    $error = 'Неверный логин или пароль';
}

if ($action === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save') {
    require_login();

    $id = (int)($_POST['id'] ?? 0);
    $imagePath = null;

    if ($id > 0) {
        $stmt = db()->prepare('SELECT image_path FROM requests WHERE id = ?');
        $stmt->execute([$id]);
        $imagePath = $stmt->fetchColumn() ?: null;
    }

    $imagePath = upload_image($imagePath);

    $data = [
        trim($_POST['client_name'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['device'] ?? ''),
        trim($_POST['problem'] ?? ''),
        $_POST['status'] ?? 'new',
        trim($_POST['master_name'] ?? ''),
        trim($_POST['comment'] ?? ''),
        $imagePath,
    ];

    if ($id > 0) {
        $stmt = db()->prepare(
            'UPDATE requests
             SET client_name=?, phone=?, device=?, problem=?, status=?, master_name=?, comment=?, image_path=?
             WHERE id=?'
        );
        $stmt->execute([...$data, $id]);
    } else {
        $stmt = db()->prepare(
            'INSERT INTO requests (client_name, phone, device, problem, status, master_name, comment, image_path, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([...$data, current_user()['id']]);
    }

    header('Location: index.php');
    exit;
}

if ($action === 'delete') {
    require_login();
    if (is_admin()) {
        $stmt = db()->prepare('DELETE FROM requests WHERE id = ?');
        $stmt->execute([(int)($_GET['id'] ?? 0)]);
    }
    header('Location: index.php');
    exit;
}

$user = current_user();
$status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if ($status !== '') {
    $where[] = 'r.status = ?';
    $params[] = $status;
}

if ($search !== '') {
    $where[] = '(r.client_name LIKE ? OR r.device LIKE ? OR r.problem LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql = 'SELECT r.*, u.full_name AS author
        FROM requests r
        LEFT JOIN users u ON u.id = r.created_by';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY r.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$editRequest = null;
if ($user && isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM requests WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRequest = $stmt->fetch();
}

$statuses = [
    'new' => 'Новая',
    'in_progress' => 'В работе',
    'done' => 'Готово',
    'cancelled' => 'Отменена',
];
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Демо-экзамен PHP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="layout">
    <header class="top">
        <div>
            <h1>Сервисный центр</h1>
            <p>Учет заявок на ремонт оборудования</p>
        </div>
        <?php if ($user): ?>
            <div class="user">
                <span><?= h($user['full_name']) ?>, <?= h($user['role']) ?></span>
                <a class="button ghost" href="?action=logout">Выйти</a>
            </div>
        <?php endif; ?>
    </header>

    <?php if (!$user): ?>
        <section class="panel login">
            <h2>Вход</h2>
            <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="post" action="?action=login">
                <label>Логин <input name="login" required value="admin"></label>
                <label>Пароль <input name="password" type="password" required value="admin123"></label>
                <button class="button" type="submit">Войти</button>
            </form>
            <p class="hint">Тестовые пользователи: admin/admin123, operator/operator123.</p>
        </section>
    <?php else: ?>
        <section class="panel">
            <h2><?= $editRequest ? 'Редактирование заявки' : 'Новая заявка' ?></h2>
            <form class="grid-form" method="post" action="?action=save" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= h((string)($editRequest['id'] ?? 0)) ?>">
                <label>Клиент <input name="client_name" required value="<?= h($editRequest['client_name'] ?? '') ?>"></label>
                <label>Телефон <input name="phone" required value="<?= h($editRequest['phone'] ?? '') ?>"></label>
                <label>Оборудование <input name="device" required value="<?= h($editRequest['device'] ?? '') ?>"></label>
                <label>Статус
                    <select name="status">
                        <?php foreach ($statuses as $key => $label): ?>
                            <option value="<?= h($key) ?>" <?= ($editRequest['status'] ?? 'new') === $key ? 'selected' : '' ?>>
                                <?= h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Мастер <input name="master_name" value="<?= h($editRequest['master_name'] ?? '') ?>"></label>
                <label>Фото
                    <input name="image" type="file" accept="image/*">
                    <?php if (!empty($editRequest['image_path'])): ?>
                        <small>Сейчас: <?= h($editRequest['image_path']) ?></small>
                    <?php endif; ?>
                </label>
                <label class="wide">Проблема <textarea name="problem" required><?= h($editRequest['problem'] ?? '') ?></textarea></label>
                <label class="wide">Комментарий <textarea name="comment"><?= h($editRequest['comment'] ?? '') ?></textarea></label>
                <div class="actions">
                    <button class="button" type="submit">Сохранить</button>
                    <?php if ($editRequest): ?><a class="button ghost" href="index.php">Отмена</a><?php endif; ?>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="section-head">
                <h2>Заявки</h2>
                <form class="filters" method="get">
                    <input name="search" placeholder="Поиск" value="<?= h($search) ?>">
                    <select name="status">
                        <option value="">Все статусы</option>
                        <?php foreach ($statuses as $key => $label): ?>
                            <option value="<?= h($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button ghost" type="submit">Фильтр</button>
                </form>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Фото</th>
                        <th>Клиент</th>
                        <th>Оборудование</th>
                        <th>Проблема</th>
                        <th>Статус</th>
                        <th>Мастер</th>
                        <th>Дата</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td><?= (int)$request['id'] ?></td>
                            <td>
                                <?php if (!empty($request['image_path'])): ?>
                                    <a href="<?= h($request['image_path']) ?>" target="_blank">
                                        <img class="thumb" src="<?= h($request['image_path']) ?>" alt="Фото заявки">
                                    </a>
                                <?php else: ?>
                                    <span class="no-photo">Нет</span>
                                <?php endif; ?>
                            </td>
                            <td><?= h($request['client_name']) ?><br><small><?= h($request['phone']) ?></small></td>
                            <td><?= h($request['device']) ?></td>
                            <td><?= h($request['problem']) ?><br><small><?= h($request['comment'] ?? '') ?></small></td>
                            <td><span class="status <?= h($request['status']) ?>"><?= h($statuses[$request['status']] ?? $request['status']) ?></span></td>
                            <td><?= h($request['master_name'] ?: '-') ?></td>
                            <td><?= h($request['created_at']) ?></td>
                            <td class="row-actions">
                                <a href="?edit=<?= (int)$request['id'] ?>">Изм.</a>
                                <?php if (is_admin()): ?>
                                    <a href="?action=delete&id=<?= (int)$request['id'] ?>" onclick="return confirm('Удалить заявку?')">Удал.</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$requests): ?>
                        <tr><td colspan="9" class="empty">Заявки не найдены</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
