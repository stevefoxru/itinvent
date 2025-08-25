<?php
session_start();
require '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
// Получение ID пользователя
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) {
    header("Location: admin_users.php");
    exit;
}
// Получение данных пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    header("Location: admin_users.php");
    exit;
}
error_log("Debug: Текущие данные пользователя ID $id: " . print_r($user, true));
// Получение списка компаний и локаций
$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);
$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);
// Генерация CSRF-токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Допустимые роли и статусы
$valid_roles = ['admin', 'director', 'hr', 'user'];
$valid_statuses = ['active', 'fired'];
$error = '';
// Обработка формы редактирования
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Ошибка CSRF. Попробуйте снова.";
        error_log("Debug: CSRF error on user edit ID: $id");
    } else {
        // Получение и очистка данных
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
        $location_id = !empty($_POST['location_id']) ? (int)$_POST['location_id'] : null;
        $status = trim($_POST['status'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');
        // Валидация данных
        error_log("Debug: Введенные данные для редактирования ID $id: email=$email, role=$role, first_name=$first_name, last_name=$last_name, middle_name=$middle_name, department=$department, status=$status");
        if (empty($email)) {
            $error = "Email обязателен.";
        } elseif (!in_array($role, $valid_roles)) {
            $error = "Недопустимая роль: " . htmlspecialchars($role ?: '(пусто)') . ". Допустимые значения: " . implode(', ', $valid_roles);
        } elseif (!in_array($status, $valid_statuses)) {
            $error = "Недопустимый статус: " . htmlspecialchars($status ?: '(пусто)') . ". Допустимые значения: " . implode(', ', $valid_statuses);
        } elseif (empty($middle_name)) {
            $error = "Отчество обязательно для заполнения.";
        } elseif (!preg_match('/^[а-яА-ЯёЁ]{2,50}$/u', $middle_name)) {
            $error = "Отчество должно содержать только кириллические символы, длиной от 2 до 50 символов, без пробелов.";
        } else {
            try {
                // Формируем SQL-запрос
                $sql = "UPDATE users SET email = ?, role = ?, first_name = ?, last_name = ?, middle_name = ?, department = ?, company_id = ?, location_id = ?, status = ?";
                $params = [$email, $role, $first_name, $last_name, $middle_name, $department, $company_id, $location_id, $status];
                if (!empty($new_password)) {
                    $sql .= ", password = ?";
                    $params[] = password_hash($new_password, PASSWORD_DEFAULT);
                }
                $sql .= " WHERE id = ?";
                $params[] = $id;
                error_log("Debug: SQL запрос для редактирования ID $id: $sql");
                error_log("Debug: Параметры: " . print_r($params, true));
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute($params);
                if ($result) {
                    error_log("Debug: Пользователь ID $id успешно обновлен, middle_name=$middle_name");
                    header("Location: admin_users.php");
                    exit;
                } else {
                    $error = "Ошибка при обновлении пользователя.";
                    error_log("Debug: Ошибка выполнения запроса для ID $id");
                }
            } catch (PDOException $e) {
                $error = "Ошибка базы данных: " . htmlspecialchars($e->getMessage());
                error_log("Debug: Ошибка PDO при редактировании ID $id: " . $e->getMessage());
            }
        }
    }
}
require '../template/header.php';
?>
<div class="container">
    <h1 class="mt-4">Редактирование пользователя ID: <?php echo $id; ?></h1>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" id="editUserForm">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            <div class="col-md-6">
                <label for="new_password" class="form-label">Новый пароль (оставьте пустым, если не меняете)</label>
                <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Новый пароль">
            </div>
            <div class="col-md-6">
                <label for="first_name" class="form-label">Имя</label>
                <input type="text" name="first_name" id="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>">
            </div>
            <div class="col-md-6">
                <label for="last_name" class="form-label">Фамилия</label>
                <input type="text" name="last_name" id="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>">
            </div>
            <div class="col-md-6">
                <label for="middle_name" class="form-label">Отчество</label>
                <input type="text" name="middle_name" id="middle_name" class="form-control" value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>" required>
                <div id="middle_name_error" class="text-danger"></div>
            </div>
            <div class="col-md-6">
                <label for="department" class="form-label">Отдел</label>
                <input type="text" name="department" id="department" class="form-control" value="<?php echo htmlspecialchars($user['department']); ?>">
            </div>
            <div class="col-md-6">
                <label for="company_id" class="form-label">Компания</label>
                <select name="company_id" id="company_id" class="form-select">
                    <option value="">Не выбрано</option>
                    <?php foreach ($companies as $comp): ?>
                        <option value="<?php echo $comp['id']; ?>" <?php echo $comp['id'] == $user['company_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($comp['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="location_id" class="form-label">Офис</label>
                <select name="location_id" id="location_id" class="form-select">
                    <option value="">Не выбрано</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>" <?php echo $loc['id'] == $user['location_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="role" class="form-label">Роль</label>
                <select name="role" id="role" class="form-select" required>
                    <option value="" disabled <?php echo empty($user['role']) ? 'selected' : ''; ?>>Выберите роль</option>
                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Администратор</option>
                    <option value="director" <?php echo $user['role'] === 'director' ? 'selected' : ''; ?>>Директор</option>
                    <option value="hr" <?php echo $user['role'] === 'hr' ? 'selected' : ''; ?>>HR</option>
                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Пользователь</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="status" class="form-label">Статус</label>
                <select name="status" id="status" class="form-select" required>
                    <option value="" disabled <?php echo empty($user['status']) ? 'selected' : ''; ?>>Выберите статус</option>
                    <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>Активен</option>
                    <option value="fired" <?php echo $user['status'] === 'fired' ? 'selected' : ''; ?>>Уволен</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                <a href="admin_users.php" class="btn btn-secondary">Отмена</a>
            </div>
        </div>
    </form>
</div>
<script>
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    const middleName = document.getElementById('middle_name').value.trim();
    const regex = /^[а-яА-ЯёЁ]{2,50}$/;
    const errorDiv = document.getElementById('middle_name_error');
    if (!middleName || !regex.test(middleName)) {
        e.preventDefault();
        errorDiv.textContent = 'Отчество должно содержать только кириллические символы, длиной от 2 до 50 символов, без пробелов.';
    } else {
        errorDiv.textContent = '';
    }
});
</script>
<?php require '../template/footer.php'; ?>