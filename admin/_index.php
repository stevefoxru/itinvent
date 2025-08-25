<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Админ-панель</h1>
        <div class="list-group mt-3">
            <a href="admin_categories.php" class="list-group-item list-group-item-action">Управление категориями</a>
            <a href="admin_companies.php" class="list-group-item list-group-item-action">Управление компаниями</a>
            <a href="admin_locations.php" class="list-group-item list-group-item-action">Управление местоположениями</a>
            <a href="admin_users.php" class="list-group-item list-group-item-action">Управление пользователями</a>
            <a href="admin_assets.php" class="list-group-item list-group-item-action">Управление оборудованием</a>
            <a href="admin_custom_fields.php" class="list-group-item list-group-item-action">Управление кастомными полями</a>
        </div>
        <a href="../index.php" class="btn btn-secondary mt-3">Назад в дашборд</a>
        <a href="../logout.php" class="btn btn-danger mt-3">Выход</a>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>