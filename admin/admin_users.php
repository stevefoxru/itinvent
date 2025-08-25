<?php
session_start();
require '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
// Генерация CSRF-токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Обработка добавления пользователя
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Ошибка CSRF. Попробуйте снова.';
        error_log("Debug: CSRF error on user add");
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
        $location_id = !empty($_POST['location_id']) ? (int)$_POST['location_id'] : null;

        // Валидация данных
        error_log("Debug: Введенные данные: email=$email, role=$role, first_name=$first_name, last_name=$last_name, middle_name=$middle_name, department=$department");
        if (empty($email)) {
            $error = 'Email обязателен.';
        } elseif (empty($password)) {
            $error = 'Пароль обязателен.';
        } elseif (!in_array($role, ['admin', 'director', 'hr', 'user'])) {
            $error = 'Недопустимая роль.';
        } elseif (empty($middle_name)) {
            $error = 'Отчество обязательно для заполнения.';
        } elseif (!preg_match('/^[а-яА-ЯёЁ]{2,50}$/u', $middle_name)) {
            $error = 'Отчество должно содержать только кириллические символы, длиной от 2 до 50 символов, без пробелов.';
        } else {
            try {
                $password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (email, password, role, first_name, last_name, middle_name, department, company_id, location_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
                $params = [$email, $password, $role, $first_name, $last_name, $middle_name, $department, $company_id, $location_id];
                error_log("Debug: SQL запрос: $sql");
                error_log("Debug: Параметры: " . print_r($params, true));
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                error_log("Debug: Пользователь успешно добавлен: email=$email, middle_name=$middle_name");
                header("Location: admin_users.php");
                exit;
            } catch (PDOException $e) {
                $error = "Ошибка базы данных: " . htmlspecialchars($e->getMessage());
                error_log("Debug: Ошибка PDO при добавлении: " . $e->getMessage());
            }
        }
    }
}
// Получение списка компаний и локаций
$stmt_companies = $pdo->query("SELECT * FROM companies");
$companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);
$stmt_locations = $pdo->query("SELECT * FROM locations");
$locations = $stmt_locations->fetchAll(PDO::FETCH_ASSOC);
// Поиск
$search = isset($_GET['search']) ? $_GET['search'] : '';
$search_param = '%' . $search . '%';
$stmt = $pdo->prepare("SELECT u.*, c.name as company_name, l.name as location_name FROM users u
                       LEFT JOIN companies c ON u.company_id = c.id
                       LEFT JOIN locations l ON u.location_id = l.id
                       WHERE u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.middle_name LIKE ? OR u.department LIKE ?
                       ORDER BY u.id");
$stmt->execute([$search_param, $search_param, $search_param, $search_param, $search_param]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
require '../template/header.php';
?>
<h1 class="mt-4">Управление пользователями</h1>
<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<!-- Форма поиска -->
<form method="GET" class="mb-4">
    <div class="input-group">
        <input type="text" name="search" class="form-control" placeholder="Поиск по email, имени, фамилии, отчеству или отделу" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">Поиск</button>
    </div>
</form>
<!-- Форма добавления пользователя -->
<form method="POST" class="mb-4" id="addUserForm">
    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
    <div class="row g-3">
        <div class="col-md-3">
            <input type="email" name="email" class="form-control" placeholder="Email" required>
        </div>
        <div class="col-md-3">
            <input type="password" name="password" class="form-control" placeholder="Пароль" required>
        </div>
        <div class="col-md-3">
            <input type="text" name="first_name" class="form-control" placeholder="Имя">
        </div>
        <div class="col-md-3">
            <input type="text" name="last_name" class="form-control" placeholder="Фамилия">
        </div>
        <div class="col-md-3">
            <input type="text" name="middle_name" id="middle_name" class="form-control" placeholder="Отчество" required>
            <div id="middle_name_error" class="text-danger"></div>
        </div>
        <div class="col-md-3">
            <input type="text" name="department" class="form-control" placeholder="Отдел">
        </div>
        <div class="col-md-3">
            <select name="company_id" class="form-select">
                <option value="">Компания</option>
                <?php foreach ($companies as $comp): ?>
                    <option value="<?php echo $comp['id']; ?>"><?php echo htmlspecialchars($comp['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="location_id" class="form-select">
                <option value="">Офис</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select" required>
                <option value="" disabled>Выберите роль</option>
                <option value="admin">Администратор</option>
                <option value="director">Директор</option>
                <option value="hr">HR</option>
                <option value="user">Пользователь</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" name="add" class="btn btn-primary w-100">Добавить</button>
        </div>
    </div>
</form>
<!-- Таблица пользователей -->
<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>Email</th>
            <th>Имя</th>
            <th>Фамилия</th>
            <th>Отчество</th>
            <th>Отдел</th>
            <th>Компания</th>
            <th>Офис</th>
            <th>Роль</th>
            <th>Статус</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?php echo $user['id']; ?></td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
            <td><?php echo htmlspecialchars($user['first_name']); ?></td>
            <td><?php echo htmlspecialchars($user['last_name']); ?></td>
            <td><?php echo htmlspecialchars($user['middle_name'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['department']); ?></td>
            <td><?php echo htmlspecialchars($user['company_name'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['location_name'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['role']); ?></td>
            <td><?php echo htmlspecialchars($user['status']); ?></td>
            <td>
                <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-success btn-sm">Редактировать</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<a href="../admin/index.php" class="btn btn-secondary">Назад в админ-панель</a>
<script>
document.getElementById('addUserForm').addEventListener('submit', function(e) {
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