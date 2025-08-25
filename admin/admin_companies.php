<?php
session_start();
require '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $name = $_POST['name'];
        $inn = $_POST['inn'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $director_id = !empty($_POST['director_id']) ? (int)$_POST['director_id'] : null;
        
        $stmt = $pdo->prepare("INSERT INTO companies (name, inn, address, phone, director_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $inn, $address, $phone, $director_id]);
    } elseif (isset($_POST['edit'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $inn = $_POST['inn'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $director_id = !empty($_POST['director_id']) ? (int)$_POST['director_id'] : null;
        
        $stmt = $pdo->prepare("UPDATE companies SET name = ?, inn = ?, address = ?, phone = ?, director_id = ? WHERE id = ?");
        $stmt->execute([$name, $inn, $address, $phone, $director_id, $id]);
    } elseif (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: admin_companies.php");
    exit;
}

// Получение списка компаний
$stmt = $pdo->query("SELECT c.*, u.first_name, u.last_name FROM companies c LEFT JOIN users u ON c.director_id = u.id");
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получение списка директоров
$stmt_directors = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as director_name FROM users WHERE role = 'director'");
$directors = $stmt_directors->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление компаниями</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Управление компаниями</h1>
        <form method="POST" class="mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="name" class="form-control" placeholder="Название компании" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="inn" class="form-control" placeholder="ИНН">
                </div>
                <div class="col-md-3">
                    <input type="text" name="address" class="form-control" placeholder="Адрес">
                </div>
                <div class="col-md-2">
                    <input type="text" name="phone" class="form-control" placeholder="Телефон">
                </div>
                <div class="col-md-2">
                    <select name="director_id" class="form-control">
                        <option value="">Выберите директора</option>
                        <?php foreach ($directors as $director): ?>
                            <option value="<?php echo $director['id']; ?>"><?php echo htmlspecialchars($director['director_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add" class="btn btn-primary">Добавить</button>
                </div>
            </div>
        </form>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>ИНН</th>
                    <th>Адрес</th>
                    <th>Телефон</th>
                    <th>Директор</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($companies as $company): ?>
                <tr>
                    <td><?php echo $company['id']; ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="id" value="<?php echo $company['id']; ?>">
                            <input type="text" name="name" value="<?php echo htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control d-inline-block w-auto">
                    </td>
                    <td><input type="text" name="inn" value="<?php echo htmlspecialchars($company['inn'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control d-inline-block w-auto"></td>
                    <td><input type="text" name="address" value="<?php echo htmlspecialchars($company['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control d-inline-block w-auto"></td>
                    <td><input type="text" name="phone" value="<?php echo htmlspecialchars($company['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control d-inline-block w-auto"></td>
                    <td>
                        <select name="director_id" class="form-control d-inline-block w-auto">
                            <option value="">Нет директора</option>
                            <?php foreach ($directors as $director): ?>
                                <option value="<?php echo $director['id']; ?>" <?php echo $director['id'] == $company['director_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($director['director_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                            <button type="submit" name="edit" class="btn btn-success btn-sm">Редактировать</button>
                            <button type="submit" name="delete" class="btn btn-danger btn-sm" onclick="return confirm('Удалить?');">Удалить</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="index.php" class="btn btn-secondary">Назад</a>
        <footer class="mt-5">
            <p>&copy; <?php echo date('Y'); ?> zuev.pw</p>
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>