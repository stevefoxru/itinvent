<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id'])) {
    error_log("Debug: assets/asset.php - Сессия не активна, перенаправление на login.php");
    header("Location: ../login.php");
    exit;
}

$is_admin_hr = ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'hr');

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

$page_title = 'Карточка оборудования: ' . htmlspecialchars($asset['name']);

$stmt_files = $pdo->prepare("SELECT * FROM asset_files WHERE asset_id = ?");
$stmt_files->execute([$asset_id]);
$files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);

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

// Обработка загрузки фото и файлов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin_hr) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF');
    }

    if (isset($_POST['update_photo'])) {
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
    }
    header("Location: asset.php?id=$asset_id");
    exit;
}

// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

require '../template/header.php';
?>
<h1 class="mt-4 mb-4 text-center"><?php echo htmlspecialchars($asset['name']); ?></h1>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-image me-2"></i>Фото</div>
            <div class="card-body text-center">
                <?php if ($asset['photo']): ?>
                    <img src="../<?php echo $asset['photo']; ?>" class="img-fluid rounded" alt="Фото оборудования">
                <?php else: ?>
                    <p class="text-muted">Фото отсутствует</p>
                <?php endif; ?>
                <?php if ($is_admin_hr): ?>
                    <form method="POST" enctype="multipart/form-data" class="mt-3">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Обновить фото</label>
                            <input type="file" name="new_photo" class="form-control" accept="image/*">
                        </div>
                        <button type="submit" name="update_photo" class="btn btn-primary btn-sm">Загрузить фото</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-8 mb-4">
        <ul class="nav nav-tabs">
            <li class="nav-item">
                <a class="nav-link active" href="#info" data-bs-toggle="tab">Информация</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#files" data-bs-toggle="tab">Файлы</a>
            </li>
        </ul>
        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="info">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="card-text"><i class="bi bi-upc-scan me-2"></i><strong>Серийный номер:</strong> <?php echo htmlspecialchars($asset['serial_number'] ?? 'Не указан'); ?></p>
                        <p class="card-text"><i class="bi bi-tag me-2"></i><strong>Категория:</strong> <?php echo htmlspecialchars($asset['category_name'] ?? 'Не указана'); ?></p>
                        <p class="card-text"><i class="bi bi-building me-2"></i><strong>Компания:</strong> <?php echo htmlspecialchars($asset['company_name'] ?? 'Не указана'); ?></p>
                        <p class="card-text"><i class="bi bi-geo-alt me-2"></i><strong>Местоположение:</strong> <?php echo htmlspecialchars($asset['location_name'] ?? 'Не указано'); ?></p>
                        <p class="card-text"><i class="bi bi-person me-2"></i><strong>Привязано к:</strong> <?php echo htmlspecialchars($asset['assigned_user'] ?? 'Не привязано'); ?></p>
                        <p class="card-text"><i class="bi bi-calendar-event me-2"></i><strong>Дата привязки:</strong> <?php echo $asset['assigned_date'] ?? 'Не привязывалось'; ?></p>
                        <p class="card-text"><i class="bi bi-barcode me-2"></i><strong>Внутренний тег:</strong> <?php echo htmlspecialchars($asset['inventory_tag'] ?? 'Не указан'); ?></p>
                        <p class="card-text"><i class="bi bi-calendar me-2"></i><strong>Дата покупки:</strong> <?php echo $asset['purchase_date'] ?? '-'; ?></p>
                        <p class="card-text"><i class="bi bi-info-circle me-2"></i><strong>Дополнительно:</strong> <?php echo htmlspecialchars($asset['additional_info'] ?? 'Не указано'); ?></p>
                        <?php if ($custom_fields): ?>
                            <h5 class="mt-3">Кастомные поля</h5>
                            <?php foreach ($custom_fields as $field): ?>
                                <p class="card-text"><i class="bi bi-card-text me-2"></i><strong><?php echo htmlspecialchars($field['name']); ?>:</strong> 
                                   <?php echo htmlspecialchars($custom_value_map[$field['id']] ?? 'Не указано'); ?>
                                </p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="files">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if ($is_admin_hr): ?>
                            <form method="POST" enctype="multipart/form-data" class="mb-3">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Добавить файл</label>
                                    <input type="file" name="file" class="form-control">
                                </div>
                                <button type="submit" name="add_file" class="btn btn-primary btn-sm">Загрузить файл</button>
                            </form>
                        <?php endif; ?>
                        <ul class="list-group">
                            <?php foreach ($files as $file): ?>
                                <li class="list-group-item"><a href="../<?php echo $file['file_path']; ?>"><i class="bi bi-file-earmark me-2"></i><?php echo htmlspecialchars(basename($file['file_path'])); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="btn-group mb-4">
    <?php if ($is_admin_hr): ?>
        <a href="edit_asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-primary"><i class="bi bi-pencil me-2"></i>Редактировать данные</a>
    <?php endif; ?>
    <a href="../generate_act.php?asset_id=<?php echo $asset['id']; ?>" class="btn btn-success"><i class="bi bi-file-earmark-text me-2"></i>Сгенерировать акт</a>
    <a href="../index.php" class="btn btn-secondary"><i class="bi bi-house me-2"></i>Назад к дашборду</a>
    <a href="list.php" class="btn btn-secondary"><i class="bi bi-list-ul me-2"></i>К списку оборудования</a>
</div>

<?php require '../template/footer.php'; ?>