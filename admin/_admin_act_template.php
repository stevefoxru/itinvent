<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $template_text = $_POST['template_text'];
    
    $stmt = $pdo->prepare("SELECT id FROM act_templates WHERE type = ?");
    $stmt->execute([$type]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE act_templates SET template_text = ? WHERE type = ?");
        $stmt->execute([$template_text, $type]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO act_templates (template_text, type) VALUES (?, ?)");
        $stmt->execute([$template_text, $type]);
    }
    header("Location: admin_act_template.php");
    exit;
}

$stmt_transfer = $pdo->query("SELECT * FROM act_templates WHERE type = 'transfer' LIMIT 1");
$template_transfer = $stmt_transfer->fetch(PDO::FETCH_ASSOC) ?? ['template_text' => '<h1>Акт передачи оборудования</h1>
<p><strong>Оборудование:</strong> {name}</p>
<p><strong>Серийный номер:</strong> {serial_number}</p>
<p><strong>Внутренний тег:</strong> {inventory_tag}</p>
<p><strong>От компании:</strong> {company_from} (ИНН: {company_from_inn}, Адрес: {company_from_address}, Телефон: {company_from_phone})</p>
<p><strong>К компании:</strong> {company_to} (ИНН: {company_to_inn}, Адрес: {company_to_address}, Телефон: {company_to_phone})</p>
<p><strong>Сотрудник:</strong> {employee}</p>
<p><strong>Дата:</strong> {act_date}</p>
<p>&copy; zuev.pw</p>'];

$stmt_return = $pdo->query("SELECT * FROM act_templates WHERE type = 'return' LIMIT 1");
$template_return = $stmt_return->fetch(PDO::FETCH_ASSOC) ?? ['template_text' => '<h1>Акт возврата оборудования</h1>
<p><strong>Оборудование:</strong> {name}</p>
<p><strong>Серийный номер:</strong> {serial_number}</p>
<p><strong>Внутренний тег:</strong> {inventory_tag}</p>
<p><strong>От сотрудника:</strong> {employee}</p>
<p><strong>К компании:</strong> {company_to} (ИНН: {company_to_inn}, Адрес: {company_to_address}, Телефон: {company_to_phone})</p>
<p><strong>Дата:</strong> {act_date}</p>
<p>&copy; zuev.pw</p>'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование шаблонов актов</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-4">Редактирование шаблонов актов</h1>
        <h3>Шаблон передачи</h3>
        <form method="POST">
            <input type="hidden" name="type" value="transfer">
            <div class="mb-3">
                <textarea name="template_text" class="form-control" rows="15" required><?php echo htmlspecialchars($template_transfer['template_text']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Сохранить шаблон передачи</button>
        </form>
        <h3 class="mt-4">Шаблон возврата</h3>
        <form method="POST">
            <input type="hidden" name="type" value="return">
            <div class="mb-3">
                <textarea name="template_text" class="form-control" rows="15" required><?php echo htmlspecialchars($template_return['template_text']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Сохранить шаблон возврата</button>
        </form>
        <p class="mt-3 text-muted">Плейсхолдеры: {name}, {serial_number}, {inventory_tag}, {company_from}, {company_from_inn}, {company_from_address}, {company_from_phone}, {company_to}, {company_to_inn}, {company_to_address}, {company_to_phone}, {employee}, {act_date}</p>
        <a href="admin.php" class="btn btn-secondary mt-3">Назад</a>
        <footer class="mt-5">
            <p>&copy; zuev.pw</p>
        </footer>
    </div>
</body>
</html>