<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id'])) {
    error_log("Debug: assets/list.php - Сессия не активна, перенаправление на login.php");
    header("Location: ../login.php");
    exit;
}

$page_title = 'Список оборудования';

// Параметры поиска и сортировки
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'ASC';

// Допустимые столбцы для сортировки
$valid_sort_columns = ['id', 'name', 'serial_number', 'category_name', 'company_name', 'location_name', 'assigned_user', 'inventory_tag', 'assigned_date', 'purchase_date'];
if (!in_array($sort, $valid_sort_columns)) {
    $sort = 'id';
}
$order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

// Формирование SQL-запроса
$sql = "SELECT a.*, c.name as category_name, co.name as company_name, l.name as location_name, 
        CONCAT(u.first_name, ' ', u.last_name, ' (', u.email, ')') as assigned_user, a.inventory_tag, a.assigned_date 
        FROM assets a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN companies co ON a.company_id = co.id 
        LEFT JOIN locations l ON a.location_id = l.id 
        LEFT JOIN users u ON a.assigned_to = u.id 
        WHERE 1=1";

$params = [];
if ($search) {
    $sql .= " AND (a.name LIKE ? OR a.serial_number LIKE ? OR a.inventory_tag LIKE ?)";
    $search_param = '%' . $search . '%';
    $params = [$search_param, $search_param, $search_param];
}

$sql .= " ORDER BY $sort $order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Определяем обратный порядок для следующего клика
$next_order = $order === 'ASC' ? 'DESC' : 'ASC';

// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

require '../template/header.php';
?>
<h1 class="mt-4 mb-4 text-center">Список оборудования</h1>
<div class="row mb-4">
    <div class="col-md-6">
        <form method="GET" class="d-flex">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="text" name="search" class="form-control me-2" placeholder="Поиск по названию, серийному номеру или тегу" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-2"></i>Поиск</button>
        </form>
    </div>
    <div class="col-md-6 text-end">
        <div class="btn-group">
            <a href="../add_asset.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Добавить оборудование</a>
            <a href="../index.php" class="btn btn-secondary"><i class="bi bi-house me-2"></i>Назад к дашборду</a>
        </div>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><a href="?sort=id&order=<?php echo $sort === 'id' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">ID <?php echo $sort === 'id' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=name&order=<?php echo $sort === 'name' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Название <?php echo $sort === 'name' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=serial_number&order=<?php echo $sort === 'serial_number' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Серийный номер <?php echo $sort === 'serial_number' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=category_name&order=<?php echo $sort === 'category_name' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Категория <?php echo $sort === 'category_name' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=company_name&order=<?php echo $sort === 'company_name' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Компания <?php echo $sort === 'company_name' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=location_name&order=<?php echo $sort === 'location_name' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Местоположение <?php echo $sort === 'location_name' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=assigned_user&order=<?php echo $sort === 'assigned_user' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Привязано к <?php echo $sort === 'assigned_user' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=inventory_tag&order=<?php echo $sort === 'inventory_tag' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Внутренний тег <?php echo $sort === 'inventory_tag' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=assigned_date&order=<?php echo $sort === 'assigned_date' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Дата привязки <?php echo $sort === 'assigned_date' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th><a href="?sort=purchase_date&order=<?php echo $sort === 'purchase_date' ? $next_order : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">Дата покупки <?php echo $sort === 'purchase_date' ? ($order === 'ASC' ? '↑' : '↓') : ''; ?></a></th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assets as $asset): ?>
                <tr>
                    <td><?php echo $asset['id']; ?></td>
                    <td><?php echo htmlspecialchars($asset['name']); ?></td>
                    <td><?php echo htmlspecialchars($asset['serial_number'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($asset['category_name'] ?? 'Не указана'); ?></td>
                    <td><?php echo htmlspecialchars($asset['company_name'] ?? 'Не указана'); ?></td>
                    <td><?php echo htmlspecialchars($asset['location_name'] ?? 'Не указано'); ?></td>
                    <td><?php echo htmlspecialchars($asset['assigned_user'] ?? 'Не привязано'); ?></td>
                    <td><?php echo htmlspecialchars($asset['inventory_tag'] ?? 'Не указан'); ?></td>
                    <td><?php echo $asset['assigned_date'] ?? '-'; ?></td>
                    <td><?php echo $asset['purchase_date'] ?? '-'; ?></td>
                    <td><a href="asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-info btn-sm"><i class="bi bi-eye me-1"></i>Подробно</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../template/footer.php'; ?>