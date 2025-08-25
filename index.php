<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    error_log("Debug: index.php - Сессия не активна, перенаправление на login.php");
    header("Location: login.php");
    exit;
}

$page_title = 'Дашборд инвентаризации';

// Статистика оборудования
$stmt = $pdo->query("SELECT COUNT(*) as total, 
                     SUM(CASE WHEN purchase_date > DATE_SUB(CURDATE(), INTERVAL 1 YEAR) THEN 1 ELSE 0 END) as new 
                     FROM assets");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Статистика пользователей
$stmt = $pdo->query("SELECT COUNT(*) as active_users FROM users WHERE status = 'active'");
$user_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Статистика по категориям
$stmt = $pdo->query("SELECT c.name, COUNT(a.id) as count 
                     FROM categories c 
                     LEFT JOIN assets a ON c.id = a.category_id 
                     GROUP BY c.id");
$category_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Статистика по компаниям
$stmt = $pdo->query("SELECT co.name, COUNT(a.id) as count 
                     FROM companies co 
                     LEFT JOIN assets a ON co.id = a.company_id 
                     GROUP BY co.id");
$company_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Статистика по местоположениям
$stmt = $pdo->query("SELECT l.name, COUNT(a.id) as count 
                     FROM locations l 
                     LEFT JOIN assets a ON l.id = a.location_id 
                     GROUP BY l.id");
$location_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Журнал изменений (последние 10)
$stmt = $pdo->query("SELECT h.*, a.name as asset_name FROM history h JOIN assets a ON h.asset_id = a.id ORDER BY h.created_at DESC LIMIT 10");
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

require 'template/header.php';
?>
<h1 class="mt-4 mb-4 text-center">Дашборд инвентаризации</h1>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-box-seam me-2"></i>Оборудование</div>
            <div class="card-body">
                <p class="card-text"><strong>Всего:</strong> <?php echo $stats['total']; ?></p>
                <p class="card-text"><strong>Нового (за год):</strong> <?php echo $stats['new']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-people me-2"></i>Пользователи</div>
            <div class="card-body">
                <p class="card-text"><strong>Активных:</strong> <?php echo $user_stats['active_users']; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-building me-2"></i>По компаниям</div>
            <div class="card-body">
                <?php foreach ($company_stats as $comp): ?>
                    <p class="card-text"><strong><?php echo htmlspecialchars($comp['name'] ?? 'Без компании'); ?>:</strong> <?php echo $comp['count']; ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-tag me-2"></i>По категориям</div>
            <div class="card-body">
                <?php foreach ($category_stats as $cat): ?>
                    <p class="card-text"><strong><?php echo htmlspecialchars($cat['name'] ?? 'Без категории'); ?>:</strong> <?php echo $cat['count']; ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-geo-alt me-2"></i>По местоположениям</div>
            <div class="card-body">
                <?php foreach ($location_stats as $loc): ?>
                    <p class="card-text"><strong><?php echo htmlspecialchars($loc['name'] ?? 'Без местоположения'); ?>:</strong> <?php echo $loc['count']; ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<div class="btn-group mb-4">
    <a href="assets/list.php" class="btn btn-primary"><i class="bi bi-list-ul me-2"></i>Список оборудования</a>
    <a href="add_asset.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Добавить оборудование</a>
    <a href="history.php" class="btn btn-info"><i class="bi bi-clock-history me-2"></i>Весь журнал</a>
    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
        <a href="admin/index.php" class="btn btn-warning"><i class="bi bi-gear me-2"></i>Админ-панель</a>
    <?php endif; ?>
    <a href="logout.php" class="btn btn-danger"><i class="bi bi-box-arrow-right me-2"></i>Выход</a>
</div>
<h2 class="mt-4">Последние изменения</h2>
<div class="card shadow-sm">
    <div class="card-body">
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
    </div>
</div>

<?php require 'template/footer.php'; ?>