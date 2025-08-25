<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || !($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'hr')) {
    error_log("Debug: assets/edit_asset.php - Сессия не активна или недостаточно прав, перенаправление на login.php");
    header("Location: ../login.php");
    exit;
}

$asset_id = $_GET['id'] ?? null;
if (!$asset_id) die("ID оборудования не указан");

$stmt = $pdo->prepare("SELECT a.*, c.name as category_name, co.name as company_name, l.name as location_name, 
                       CONCAT(u.first_name, ' ', u.last_name, ' (', u.email, ')') as assigned_user 
                       FROM assets a 
                       LEFT JOIN categories c ON a.category_id = c.id 
                       LEFT JOIN companies co ON a.company_id = co.id 
                       LEFT JOIN locations l ON a.location_id = l.id 
                       LEFT JOIN users u ON a.assigned_to = u.id 
                       WHERE a.id = ?");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$asset) die("Оборудование не найдено");

$page_title = 'Редактировать оборудование: ' . htmlspecialchars($asset['name']);

$stmt_categories = $pdo->query("SELECT * FROM categories");
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);

$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);

$stmt_users = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name, ' (', email, ')') as user_name FROM users WHERE status = 'active'");
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Кастомные поля
$stmt_custom_fields = $pdo->query("SELECT * FROM custom_fields");
$custom_fields = $stmt_custom_fields->fetchAll(PDO::FETCH_ASSOC);

$stmt_custom_values = $pdo->prepare("SELECT * FROM custom_field_values WHERE asset_id = ?");
$stmt_custom_values->execute([$asset_id]);
$custom_values = $stmt_custom_values->fetchAll(PDO::FETCH_ASSOC);
$custom_value_map = [];
foreach ($custom_values as $val) {
    $custom_value_map[$val['field_id']] = $val['value'];
}

// Файлы
$stmt_files = $pdo->prepare("SELECT * FROM asset_files WHERE asset_id = ?");
$stmt_files->execute([$asset_id]);
$files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF');
    }

    if (isset($_POST['update_asset'])) {
        $category_id = $_POST['category_id'] ?: null;
        $company_id = $_POST['company_id'] ?: null;
        $location_id = $_POST['location_id'] ?: null;
        $assigned_to = $_POST['assigned_to'] ?: null;
        $additional_info = $_POST['additional_info'];
        
        $assigned_date_sql = $assigned_to ? ', assigned_date = CURRENT_TIMESTAMP' : '';
        $stmt = $pdo->prepare("UPDATE assets SET category_id = ?, company_id = ?, location_id = ?, assigned_to = ?, additional_info = ? $assigned_date_sql WHERE id = ?");
        $stmt->execute([$category_id, $company_id, $location_id, $assigned_to, $additional_info, $asset_id]);
        
        $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$asset_id, 'Обновление', "Обновлены данные оборудования"]);
    } elseif (isset($_POST['update_photo'])) {
        if (isset($_FILES['new_photo']) && $_FILES['new_photo']['error'] === UPLOAD_ERR_OK) {
            if ($asset['photo'] && file_exists($asset['photo'])) {
                unlink($asset['photo']);
            }
            $photo = '../Uploads/' . basename($_FILES['new_photo']['name']);
            move_uploaded_file($_FILES['new_photo']['tmp_name'], $photo);
            $stmt = $pdo->prepare("UPDATE assets SET photo = ? WHERE id = ?");
            $stmt->execute([$photo, $asset_id]);
            
            $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
            $stmt->execute([$asset_id, 'Обновлено фото', "Новое фото: $photo"]);
        }
    } elseif (isset($_POST['add_file'])) {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $file_path = '../Uploads/' . basename($_FILES['file']['name']);
            move_uploaded_file($_FILES['file']['tmp_name'], $file_path);
            $stmt = $pdo->prepare("INSERT INTO asset_files (asset_id, file_path) VALUES (?, ?)");
            $stmt->execute([$asset_id, $file_path]);
            
            $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
            $stmt->execute([$asset_id, 'Добавлен файл', "Файл: $file_path"]);
        }
    } elseif (isset($_POST['delete_file'])) {
        $file_id = $_POST['file_id'];
        $stmt = $pdo->prepare("SELECT file_path FROM asset_files WHERE id = ? AND asset_id = ?");
        $stmt->execute([$file_id, $asset_id]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($file && file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        $stmt = $pdo->prepare("DELETE FROM asset_files WHERE id = ? AND asset_id = ?");
        $stmt->execute([$file_id, $asset_id]);
        
        $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$asset_id, 'Удален файл', "Файл ID: $file_id"]);
    } elseif (isset($_POST['update_custom'])) {
        foreach ($custom_fields as $field) {
            $field_id = $field['id'];
            $value = $_POST["custom_$field_id"] ?? null;
            if (isset($custom_value_map[$field_id])) {
                $stmt = $pdo->prepare("UPDATE custom_field_values SET value = ? WHERE field_id = ? AND asset_id = ?");
                $stmt->execute([$value, $field_id, $asset_id]);
            } else if ($value) {
                $stmt = $pdo->prepare("INSERT INTO custom_field_values (field_id, asset_id, value) VALUES (?, ?, ?)");
                $stmt->execute([$field_id, $asset_id, $value]);
            }
        }
        $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$asset_id, 'Обновлены кастомные поля', "Обновлены кастомные значения"]);
    }
    header("Location: asset.php?id=$asset_id");
}

// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

require '../template/header.php';
?>
<h1 class="mt-4 mb-4 text-center">Редактировать: <?php echo htmlspecialchars($asset['name']); ?></h1>
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-image me-2"></i>Фото и файлы</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Обновить фото</label>
                        <input type="file" name="new_photo" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" name="update_photo" class="btn btn-primary">Загрузить новое фото</button>
                </form>
                <form method="POST" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Добавить файл</label>
                        <input type="file" name="file" class="form-control">
                    </div>
                    <button type="submit" name="add_file" class="btn btn-primary">Загрузить файл</button>
                </form>
                <?php if ($files): ?>
                    <h5>Текущие файлы</h5>
                    <ul class="list-group mb-4">
                        <?php foreach ($files as $file): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <a href="../<?php echo $file['file_path']; ?>"><i class="bi bi-file-earmark me-2"></i><?php echo htmlspecialchars(basename($file['file_path'])); ?></a>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="file_id" value="<?php echo $file['id']; ?>">
                                    <button type="submit" name="delete_file" class="btn btn-danger btn-sm" onclick="return confirm('Удалить файл?');"><i class="bi bi-trash me-1"></i>Удалить</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-pencil-square me-2"></i>Данные оборудования</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-tag me-2"></i>Категория</label>
                        <select name="category_id" class="form-control">
                            <option value="">Не выбрано</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $asset['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-building me-2"></i>Компания</label>
                        <select name="company_id" class="form-control">
                            <option value="">Не выбрано</option>
                            <?php foreach ($companies as $comp): ?>
                                <option value="<?php echo $comp['id']; ?>" <?php echo $comp['id'] == $asset['company_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($comp['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-geo-alt me-2"></i>Местоположение</label>
                        <select name="location_id" class="form-control">
                            <option value="">Не выбрано</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>" <?php echo $loc['id'] == $asset['location_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-person me-2"></i>Привязать к пользователю</label>
                        <select name="assigned_to" class="form-control">
                            <option value="">Не привязывать</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $user['id'] == $asset['assigned_to'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['user_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-info-circle me-2"></i>Дополнительная информация</label>
                        <textarea name="additional_info" class="form-control"><?php echo htmlspecialchars($asset['additional_info'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" name="update_asset" class="btn btn-primary"><i class="bi bi-save me-2"></i>Сохранить изменения</button>
                </form>
                <?php if ($custom_fields): ?>
                    <h5 class="mt-4">Кастомные поля</h5>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <?php foreach ($custom_fields as $field): ?>
                            <div class="mb-3">
                                <label class="form-label"><?php echo htmlspecialchars($field['name']); ?></label>
                                <?php $value = $custom_value_map[$field['id']] ?? ''; ?>
                                <?php if ($field['type'] === 'text'): ?>
                                    <input type="text" name="custom_<?php echo $field['id']; ?>" value="<?php echo htmlspecialchars($value); ?>" class="form-control">
                                <?php elseif ($field['type'] === 'date'): ?>
                                    <input type="date" name="custom_<?php echo $field['id']; ?>" value="<?php echo htmlspecialchars($value); ?>" class="form-control">
                                <?php elseif ($field['type'] === 'number'): ?>
                                    <input type="number" name="custom_<?php echo $field['id']; ?>" value="<?php echo htmlspecialchars($value); ?>" class="form-control">
                                <?php elseif ($field['type'] === 'checkbox'): ?>
                                    <input type="checkbox" name="custom_<?php echo $field['id']; ?>" <?php echo $value ? 'checked' : ''; ?>>
                                <?php elseif ($field['type'] === 'select'): ?>
                                    <select name="custom_<?php echo $field['id']; ?>" class="form-control">
                                        <option value="">Не выбрано</option>
                                        <?php foreach (json_decode($field['options'] ?? '[]', true) as $opt): ?>
                                            <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $opt == $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" name="update_custom" class="btn btn-primary"><i class="bi bi-save me-2"></i>Сохранить кастомные поля</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<div class="btn-group mb-4">
    <a href="asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-secondary"><i class="bi bi-eye me-2"></i>Назад к карточке</a>
    <a href="../index.php" class="btn btn-secondary"><i class="bi bi-house me-2"></i>Назад к дашборду</a>
</div>

<?php require '../template/footer.php'; ?>