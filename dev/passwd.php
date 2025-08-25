<?php
// Включаем отображение ошибок для отладки
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Функция для генерации случайного пароля
function generatePassword($length = 12) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*()';
    $charactersLength = strlen($characters);
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, $charactersLength - 1)];
    }
    return $password;
}

// Обработка формы
$password = '';
$hashed_password = '';
$length = 12; // Длина пароля по умолчанию

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $length = isset($_POST['length']) && is_numeric($_POST['length']) ? (int)$_POST['length'] : 12;
    if ($length < 6) $length = 6; // Минимальная длина
    $password = generatePassword($length);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Генерация пароля</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Генерация пароля</h1>
        <form method="POST">
            <div class="mb-3">
                <label>Длина пароля (мин. 6)</label>
                <input type="number" name="length" class="form-control" value="<?php echo $length; ?>" min="6">
            </div>
            <button type="submit" class="btn btn-primary">Сгенерировать</button>
            <a href="index.php" class="btn btn-secondary">Назад</a>
        </form>
        <?php if ($password): ?>
            <div class="mt-3">
                <h5>Сгенерированный пароль:</h5>
                <p class="alert alert-info"><?php echo htmlspecialchars($password); ?></p>
                <h5>Хэш пароля (для MySQL):</h5>
                <p class="alert alert-secondary"><?php echo htmlspecialchars($hashed_password); ?></p>
                <p>Скопируйте хэш для использования в SQL-запросе, например:</p>
                <pre>INSERT INTO users (email, password, role) VALUES ('user@example.com', '<?php echo htmlspecialchars($hashed_password); ?>', 'admin');</pre>
            </div>
        <?php endif; ?>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>