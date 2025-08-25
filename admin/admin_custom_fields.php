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
        $type = $_POST['type'];
        $options = ($type === 'select') ? json_encode(explode(',', $_POST['options'])) : null;
        $stmt = $pdo->prepare("INSERT INTO custom_fields (name, type, options) VALUES (?, ?, ?)");
        $stmt->execute([$name, $type, $options]);
    } elseif (isset($_POST['edit'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $type = $_POST['type'];
        $options = ($type === 'select') ? json_encode(explode(',', $_POST['options'])) : null;
        $stmt = $pdo->prepare("UPDATE custom_fields SET name = ?, type = ?, options = ? WHERE id = ?");
        $stmt->execute([$name, $type, $options, $id]);
    } elseif (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM custom_fields WHERE id = ?");
        $stmt->execute([$id]);
        // Удалить связанные значения
        $stmt = $pdo->prepare("DELETE FROM custom_field_values WHERE field_id = ?");
        $stmt->execute([$id]);
    }
    header("Location: admin_custom_fields.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM custom_fields");
$fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление кастомными полями</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Управление кастомными полями</h1>
        <form method="POST" class="mb-4">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" name="name" class="form-control" placeholder="Название поля" required>
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-control">
                        <option value="text">Текст</option>
                        <option value="date">Дата</option>
                        <option value="select">Выбор</option>
                        <option value="number">Число</option>
                        <option value="checkbox">Чекбокс</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="options" class="form-control" placeholder="Опции для select (через запятую)">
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
                    <th>Тип</th>
                    <th>Опции</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fields as $field): ?>
                <tr>
                    <td><?php echo $field['id']; ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="id" value="<?php echo $field['id']; ?>">
                            <input type="text" name="name" value="<?php echo htmlspecialchars($field['name']); ?>" class="form-control d-inline-block w-auto">
                    </td>
                    <td>
                        <select name="type" class="form-control d-inline-block w-auto">
                            <option value="text" <?php echo $field['type'] === 'text' ? 'selected' : ''; ?>>Текст</option>
                            <option value="date" <?php echo $field['type'] === 'date' ? 'selected' : ''; ?>>Дата</option>
                            <option value="select" <?php echo $field['type'] === 'select' ? 'selected' : ''; ?>>Выбор</option>
                            <option value="number" <?php echo $field['type'] === 'number' ? 'selected' : ''; ?>>Число</option>
                            <option value="checkbox" <?php echo $field['type'] === 'checkbox' ? 'selected' : ''; ?>>Чекбокс</option>
                        </select>
                    </td>
                    <td><input type="text" name="options" value="<?php echo htmlspecialchars(implode(',', json_decode($field['options'] ?? '[]', true))); ?>" class="form-control d-inline-block w-auto"></td>
                    <td>
                            <button type="submit" name="edit" class="btn btn-success btn-sm">Редактировать</button>
                            <button type="submit" name="delete" class="btn btn-danger btn-sm" onclick="return confirm('Удалить поле и все значения?');">Удалить</button>
                        </form>
                    </td>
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