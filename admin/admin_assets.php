<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$stmt_categories = $pdo->query("SELECT * FROM categories");
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);

$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);

$stmt_users = $pdo->query("SELECT * FROM users");
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $serial_number = $_POST['serial_number'];
    $purchase_date = $_POST['purchase_date'];
    $category_id = $_POST['category_id'] ?: null;
    $company_id = $_POST['company_id'] ?: null;
    $location_id = $_POST['location_id'] ?: null;
    $assigned_to = $_POST['assigned_to'] ?: null;
    $additional_info = $_POST['additional_info'];
    
    $stmt = $pdo->prepare("UPDATE assets SET name = ?, serial_number = ?, purchase_date = ?, category_id = ?, company_id = ?, location_id = ?, assigned_to = ?, additional_info = ? WHERE id = ?");
    $stmt->execute([$name, $serial_number, $purchase_date, $category_id, $company_id, $location_id, $assigned_to, $additional_info, $id]);
    
    $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$id, 'Редактирование', "Обновлено оборудование: $name"]);
    
    header("Location: admin_assets.php");
    exit;
}

$stmt = $pdo->query("SELECT a.*, c.name as category_name, co.name as company_name, l.name as location_name, u.email as assigned_email FROM assets a 
LEFT JOIN categories c ON a.category_id = c.id 
LEFT JOIN companies co ON a.company_id = co.id 
LEFT JOIN locations l ON a.location_id = l.id 
LEFT JOIN users u ON a.assigned_to = u.id");
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление оборудованием</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Управление оборудованием</h1>
        <a href="add_asset.php" class="btn btn-primary mb-3">Добавить новое</a>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Серийный №</th>
                    <th>Категория</th>
                    <th>Компания</th>
                    <th>Местоположение</th>
                    <th>Привязано к</th>
                    <th>Дата покупки</th>
                    <th>Доп. инфо</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assets as $asset): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="id" value="<?php echo $asset['id']; ?>">
                        <td><?php echo $asset['id']; ?></td>
                        <td><input type="text" name="name" value="<?php echo htmlspecialchars($asset['name']); ?>" class="form-control"></td>
                        <td><input type="text" name="serial_number" value="<?php echo htmlspecialchars($asset['serial_number']); ?>" class="form-control"></td>
                        <td>
                            <select name="category_id" class="form-control">
                                <option value="">Не выбрано</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $asset['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="company_id" class="form-control">
                                <option value="">Не выбрано</option>
                                <?php foreach ($companies as $comp): ?>
                                    <option value="<?php echo $comp['id']; ?>" <?php echo $comp['id'] == $asset['company_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($comp['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="location_id" class="form-control">
                                <option value="">Не выбрано</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?php echo $loc['id']; ?>" <?php echo $loc['id'] == $asset['location_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="assigned_to" class="form-control">
                                <option value="">Не привязано</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $user['id'] == $asset['assigned_to'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['email']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="date" name="purchase_date" value="<?php echo $asset['purchase_date']; ?>" class="form-control"></td>
                        <td><textarea name="additional_info" class="form-control"><?php echo htmlspecialchars($asset['additional_info']); ?></textarea></td>
                        <td>
                            <button type="submit" name="edit" class="btn btn-success btn-sm">Сохранить</button>
                            <a href="../asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-info btn-sm">Карточка</a>
                        </td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="admin.php" class="btn btn-secondary">Назад</a>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>