<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->query("SELECT h.*, a.name as asset_name FROM history h JOIN assets a ON h.asset_id = a.id ORDER BY h.created_at DESC");
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Журнал изменений</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Журнал изменений</h1>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Оборудование</th>
                    <th>Действие</th>
                    <th>Детали</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $entry): ?>
                <tr>
                    <td><?php echo $entry['created_at']; ?></td>
                    <td><a href="assets/asset.php?id=<?php echo $entry['asset_id']; ?>"><?php echo htmlspecialchars($entry['asset_name']); ?></a></td>
                    <td><?php echo htmlspecialchars($entry['action']); ?></td>
                    <td><?php echo htmlspecialchars($entry['details']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="index.php" class="btn btn-secondary">Назад к дашборду</a>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>