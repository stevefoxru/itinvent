<?php
session_start();
require 'config.php';

if (isset($_SESSION['user_id'])) {
    error_log("Debug: login.php - Пользователь уже авторизован, перенаправление на index.php");
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    error_log("Debug: login.php - Попытка входа с email: $email");

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        error_log("Debug: login.php - Успешный вход, user_id: {$_SESSION['user_id']}, перенаправление на index.php");
        header("Location: index.php");
        exit;
    } else {
        $error = "Неверный email или пароль";
        error_log("Debug: login.php - Ошибка входа: неверный email или пароль");
    }
}

$page_title = 'Авторизация';
require 'template/header.php';
?>
<h1 class="mt-4 mb-4 text-center">Авторизация</h1>
<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-envelope me-2"></i>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock me-2"></i>Пароль</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-2"></i>Войти</button>
        </form>
    </div>
</div>

<?php require 'template/footer.php'; ?>