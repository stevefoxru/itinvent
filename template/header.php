<?php
$base_path = dirname(__DIR__); // Корень сайта
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Инвентаризация'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="/index.php">
                <img src="/logo.png" alt="Логотип" onerror="this.style.display='none'"> Инвентаризация
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="/index.php"><i class="bi bi-house me-1"></i>Дашборд</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo in_array($current_page, ['list.php', 'asset.php', 'edit_asset.php']) ? 'active' : ''; ?>" href="/assets/list.php"><i class="bi bi-list-ul me-1"></i>Оборудование</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'history.php' ? 'active' : ''; ?>" href="/history.php"><i class="bi bi-clock-history me-1"></i>Журнал</a>
                    </li>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($current_page, 'admin_') === 0 ? 'active' : ''; ?>" href="/admin/"><i class="bi bi-gear me-1"></i>Админ-панель</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout.php"><i class="bi bi-box-arrow-right me-1"></i>Выход</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-5 pt-4">