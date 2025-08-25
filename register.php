<?php
session_start();
require 'config.php';

// Проверяем, есть ли уже админ в базе
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$admin_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Если админов нет, разрешаем доступ без проверки сессии
if ($admin_count > 0 && (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin')) {
    header("Location: login.php");
    exit;
}

$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);

$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $role = in_array($_POST['role'], ['admin', 'director', 'hr', 'user']) ? $_POST['role'] : 'user';
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $department = $_POST['department'];
    $company_id = $_POST['company_id'] ?: null;
    $location_id = $_POST['location_id'] ?: null;
    
    if (strlen($password) < 6) {
        $error = "Пароль должен быть не короче 6 символов.";
    } else {
        $password_hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password, role, first_name, last_name, department, company_id, location_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        try {
            $stmt->execute([$email, $password_hashed, $role, $first_name, $last_name, $department, $company_id, $location_id]);
            $success = "Пользователь $email успешно добавлен.";
            if ($admin_count == 0) {
                header("Location: login.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Ошибка: email уже существует или некорректные данные.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация пользователя</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Регистрация нового пользователя</h1>
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row">
                <div class="col-md-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Пароль</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Имя</label>
                    <input type="text" name="first_name" class="form-control">
                </div>
                <div class="col-md-3">
                    <label>Фамилия</label>
                    <input type="text" name="last_name" class="form-control">
                </div>
                <div class="col-md-3">
                    <label>Отдел</label>
                    <input type="text" name="department" class="form-control">
                </div>
                <div class="col-md-3">
                    <label>Компания</label>
                    <select name="company_id" class="form-control">
                        <option value="">Не выбрано</option>
                        <?php foreach ($companies as $comp): ?>
                            <option value="<?php echo $comp['id']; ?>"><?php echo htmlspecialchars($comp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Офис</label>
                    <select name="location_id" class="form-control">
                        <option value="">Не выбрано</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Роль</label>
                    <select name="role" class="form-control">
                        <option value="admin">Администратор</option>
                        <option value="director">Директор</option>
                        <option value="hr">HR</option>
                        <option value="user">Пользователь</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Зарегистрировать</button>
            <?php if ($admin_count > 0): ?>
                <a href="index.php" class="btn btn-secondary mt-3">Назад</a>
                <a href="logout.php" class="btn btn-danger mt-3">Выход</a>
            <?php endif; ?>
        </form>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>