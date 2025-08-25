<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF');
    }
    $prefix = $_POST['inventory_tag_prefix'];
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('inventory_tag_prefix', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$prefix, $prefix]);
    header("Location: admin_settings.php");
    exit;
}

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'inventory_tag_prefix'");
$prefix = $stmt->fetch(PDO::FETCH_ASSOC)['setting_value'] ?? 'INV-';

// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Настройки инвентаризации</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Настройки инвентаризации</h1>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="mb-3">
                <label>Префикс внутреннего тега</label>
                <input type="text" name="inventory_tag_prefix" value="<?php echo htmlspecialchars($prefix); ?>" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="admin.php" class="btn btn-secondary">Назад</a>
        </form>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>