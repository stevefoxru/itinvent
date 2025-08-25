<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$stmt_categories = $pdo->query("SELECT * FROM categories");
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);

$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);

$stmt_users = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name, ' (', email, ')') as user_name FROM users");
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF');
    }

    $name = $_POST['name'];
    $serial_number = $_POST['serial_number'];
    $category_id = $_POST['category_id'] ?: null;
    $company_id = $_POST['company_id'] ?: null;
    $location_id = $_POST['location_id'] ?: null;
    $purchase_date = $_POST['purchase_date'];
    $additional_info = $_POST['additional_info'];
    $assigned_to = ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'hr') ? ($_POST['assigned_to'] ?: null) : null;

    // Генерация inventory_tag
    $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'inventory_tag_prefix'");
    $prefix = $stmt->fetch(PDO::FETCH_ASSOC)['setting_value'] ?? 'INV-';
    $stmt = $pdo->query("SELECT MAX(id) as max_id FROM assets");
    $max_id = $stmt->fetch(PDO::FETCH_ASSOC)['max_id'] ?? 0;
    $inventory_tag = $prefix . str_pad($max_id + 1, 6, '0', STR_PAD_LEFT);

    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $photo = '../uploads/' . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
    }

    $stmt = $pdo->prepare("INSERT INTO assets (name, serial_number, category_id, company_id, location_id, purchase_date, photo, additional_info, assigned_to, inventory_tag, assigned_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $serial_number, $category_id, $company_id, $location_id, $purchase_date, $photo, $additional_info, $assigned_to, $inventory_tag, $assigned_to ? date('Y-m-d H:i:s') : null]);
    $asset_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$asset_id, 'Добавление', "Добавлено оборудование: $name с тегом $inventory_tag" . ($assigned_to ? " привязано к ID $assigned_to" : "")]);

    header("Location: /list.php");
}

// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить оборудование</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Добавить оборудование</h1>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="mb-3">
                <label>Название</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Серийный номер</label>
                <input type="text" name="serial_number" class="form-control">
            </div>
            <div class="mb-3">
                <label>Категория</label>
                <select name="category_id" class="form-control">
                    <option value="">Не выбрано</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Компания</label>
                <select name="company_id" class="form-control">
                    <option value="">Не выбрано</option>
                    <?php foreach ($companies as $comp): ?>
                        <option value="<?php echo $comp['id']; ?>"><?php echo htmlspecialchars($comp['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Местоположение</label>
                <select name="location_id" class="form-control">
                    <option value="">Не выбрано</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Дата покупки</label>
                <input type="date" name="purchase_date" class="form-control">
            </div>
            <div class="mb-3">
                <label>Фото</label>
                <input type="file" name="photo" class="form-control" accept="image/*">
            </div>
            <div class="mb-3">
                <label>Дополнительная информация</label>
                <textarea name="additional_info" class="form-control"></textarea>
            </div>
            <?php if ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'hr'): ?>
            <div class="mb-3">
                <label>Привязать к пользователю</label>
                <select name="assigned_to" class="form-control">
                    <option value="">Не привязывать</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['user_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="/list.php" class="btn btn-secondary">Отмена</a>
        </form>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>