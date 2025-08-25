<?php
session_start();
require '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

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
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - ИТ Инвентаризация</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            transition: transform 0.3s ease-in-out;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                z-index: 1000;
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Навигационная панель -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">ИТ Инвентаризация - Админ</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#">Привет, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Админ'); ?>!</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Выход</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="d-flex">
        <!-- Боковая панель -->
        <div class="sidebar bg-light border-end" id="sidebar">
            <div class="p-3">
                <h5 class="mb-4">Навигация</h5>
                <div class="list-group list-group-flush">
                    <a href="admin_categories.php" class="list-group-item list-group-item-action">Управление категориями</a>
                    <a href="admin_companies.php" class="list-group-item list-group-item-action">Управление компаниями</a>
                    <a href="admin_locations.php" class="list-group-item list-group-item-action">Управление местоположениями</a>
                    <a href="admin_users.php" class="list-group-item list-group-item-action">Управление пользователями</a>
                    <a href="admin_assets.php" class="list-group-item list-group-item-action">Управление оборудованием</a>
                    <a href="admin_custom_fields.php" class="list-group-item list-group-item-action">Управление кастомными полями</a>
                    <a href="../index.php" class="list-group-item list-group-item-action text-muted">Назад в дашборд</a>
                </div>
            </div>
        </div>

        <!-- Основной контент -->
        <div class="content flex-grow-1">
            <div class="container-fluid">
                <h1 class="mt-4 mb-4">Админ-панель - Дашборд</h1>

                <!-- Карточки со статистикой -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card text-white bg-primary shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-box-seam me-2"></i>Оборудование</h5>
                                <p class="card-text"><strong>Всего:</strong> <?php echo $stats['total']; ?></p>
                                <p class="card-text"><strong>Нового (за год):</strong> <?php echo $stats['new']; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-success shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-people me-2"></i>Пользователи</h5>
                                <p class="card-text"><strong>Активных:</strong> <?php echo $user_stats['active_users']; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-info shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-building me-2"></i>По компаниям</h5>
                                <?php foreach ($company_stats as $comp): ?>
                                    <p class="card-text"><strong><?php echo htmlspecialchars($comp['name'] ?? 'Без компании'); ?>:</strong> <?php echo $comp['count']; ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-warning shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-tag me-2"></i>По категориям</h5>
                                <?php foreach ($category_stats as $cat): ?>
                                    <p class="card-text"><strong><?php echo htmlspecialchars($cat['name'] ?? 'Без категории'); ?>:</strong> <?php echo $cat['count']; ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-secondary shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-geo-alt me-2"></i>По местоположениям</h5>
                                <?php foreach ($location_stats as $loc): ?>
                                    <p class="card-text"><strong><?php echo htmlspecialchars($loc['name'] ?? 'Без местоположения'); ?>:</strong> <?php echo $loc['count']; ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Журнал изменений -->
                <h2 class="mt-4">Последние изменения</h2>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <table class="table table-striped table-hover">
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
                                    <td><a href="../assets/asset.php?id=<?php echo $entry['asset_id']; ?>"><?php echo htmlspecialchars($entry['asset_name']); ?></a></td>
                                    <td><?php echo htmlspecialchars($entry['action']); ?></td>
                                    <td><?php echo htmlspecialchars($entry['details']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Кнопки действий -->
                <div class="btn-group mt-4">
                    <a href="../assets/list.php" class="btn btn-primary"><i class="bi bi-list-ul me-2"></i>Список оборудования</a>
                    <a href="../add_asset.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Добавить оборудование</a>
                    <a href="../history.php" class="btn btn-info"><i class="bi bi-clock-history me-2"></i>Весь журнал</a>
                    <a href="../index.php" class="btn btn-secondary"><i class="bi bi-house me-2"></i>Назад в дашборд</a>
                    <a href="../logout.php" class="btn btn-danger"><i class="bi bi-box-arrow-right me-2"></i>Выход</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Футер -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p>&copy; <?php echo date('Y'); ?> zuev.pw</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Переключение боковой панели на мобильных устройствах
        document.querySelector('.navbar-toggler').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>