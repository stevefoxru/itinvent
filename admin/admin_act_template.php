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
   
    // Убедимся, что текст в UTF-8
    $template_text = mb_convert_encoding($template_text, 'UTF-8', 'UTF-8');
   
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
$template_transfer = $stmt_transfer->fetch(PDO::FETCH_ASSOC) ?? [
    'template_text' => '
        <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;">
            <h1 style="text-align: center;">АКТ ПРИЕМА-ПЕРЕДАЧИ ОБОРУДОВАНИЯ</h1>
            <p style="text-align: right;">г. {city}<br>"{act_date}"</p>
            <p>Общество с ограниченной ответственностью {company_to}, именуемое в дальнейшем "Работодатель", в лице Генерального директора {director_to}, действующего на основании Устава, с одной стороны, и {employee}, именуемый(-ая) в дальнейшем "Работник", с другой стороны, совместно именуемые "Стороны", заключили настоящий Акт о нижеследующем:</p>
            <p><strong>1.</strong> Для исполнения должностных обязанностей Работодатель передаёт Работнику, а Работник принимает от Работодателя во временное владение и пользование следующее имущество компании:</p>
            <table border="1" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr>
                        <th style="padding: 8px;">№</th>
                        <th style="padding: 8px;">Наименование оборудования</th>
                        <th style="padding: 8px;">Серийный номер</th>
                        <th style="padding: 8px;">Количество</th>
                        <th style="padding: 8px;">Дата получения</th>
                        <th style="padding: 8px;">Подпись</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 8px;">1</td>
                        <td style="padding: 8px;">{name}</td>
                        <td style="padding: 8px;">{serial_number}</td>
                        <td style="padding: 8px;">{quantity}</td>
                        <td style="padding: 8px;">{act_date}</td>
                        <td style="padding: 8px;"></td>
                    </tr>
                </tbody>
            </table>
            <p><strong>2.</strong> Имущество получено в рабочем состоянии и пригодно к эксплуатации по назначению.</p>
            <p><strong>3.</strong> Работник уведомлен, что принимает на себя полную материальную ответственность за переданное в индивидуальное владение и пользование имущество.</p>
            <p><strong>3.1.</strong> По просьбе Работника, Работодатель может передать дополнительное оборудование во временное владение и пользование для выполнения своих трудовых обязанностей.</p>
            <p><strong>4.</strong> Работник обязуется вернуть имущество компании по требованию Работодателя в рабочем состоянии и в той же комплектации.</p>
            <p style="margin-top: 40px;">
                <strong>Передал:</strong> Генеральный директор ___________________________ {director_to}<br>
                <strong>Принял:</strong> Работник ___________________________ {employee}
            </p>
            <p style="text-align: center;">&copy; zuev.pw</p>
        </div>'
];

$stmt_return = $pdo->query("SELECT * FROM act_templates WHERE type = 'return' LIMIT 1");
$template_return = $stmt_return->fetch(PDO::FETCH_ASSOC) ?? [
    'template_text' => '
        <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;">
            <h1 style="text-align: center;">АКТ ВОЗВРАТА ОБОРУДОВАНИЯ</h1>
            <p style="text-align: right;">г. {city}<br>"{act_date}"</p>
            <p>Общество с ограниченной ответственностью {company_to}, именуемое в дальнейшем "Работодатель", в лице Генерального директора {director_to}, действующего на основании Устава, с одной стороны, и {employee}, именуемый(-ая) в дальнейшем "Работник", с другой стороны, совместно именуемые "Стороны", заключили настоящий Акт о нижеследующем:</p>
            <p><strong>1.</strong> Для исполнения должностных обязанностей Работник возвращает Работодателю, а Работодатель принимает от Работника следующее имущество компании:</p>
            <table border="1" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr>
                        <th style="padding: 8px;">№</th>
                        <th style="padding: 8px;">Наименование оборудования</th>
                        <th style="padding: 8px;">Серийный номер</th>
                        <th style="padding: 8px;">Количество</th>
                        <th style="padding: 8px;">Дата возврата</th>
                        <th style="padding: 8px;">Подпись</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 8px;">1</td>
                        <td style="padding: 8px;">{name}</td>
                        <td style="padding: 8px;">{serial_number}</td>
                        <td style="padding: 8px;">{quantity}</td>
                        <td style="padding: 8px;">{act_date}</td>
                        <td style="padding: 8px;"></td>
                    </tr>
                </tbody>
            </table>
            <p><strong>2.</strong> Имущество возвращено в целостном и рабочем состоянии.</p>
            <p style="margin-top: 40px;">
                <strong>Передал:</strong> Работник ___________________________ {employee}<br>
                <strong>Принял:</strong> Генеральный директор ___________________________ {director_to}
            </p>
            <p style="text-align: center;">&copy; zuev.pw</p>
        </div>'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                <textarea name="template_text" class="form-control" rows="15" required><?php echo htmlspecialchars($template_transfer['template_text'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Сохранить шаблон передачи</button>
        </form>
        <h3 class="mt-4">Шаблон возврата</h3>
        <form method="POST">
            <input type="hidden" name="type" value="return">
            <div class="mb-3">
                <textarea name="template_text" class="form-control" rows="15" required><?php echo htmlspecialchars($template_return['template_text'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Сохранить шаблон возврата</button>
        </form>
        <p class="mt-3 text-muted">Плейсхолдеры: {name}, {serial_number}, {inventory_tag}, {company_from}, {company_from_inn}, {company_from_address}, {company_from_phone}, {company_to}, {company_to_inn}, {company_to_address}, {company_to_phone}, {employee}, {act_date}, {city}, {quantity}, {director_to}</p>
        <a href="index.php" class="btn btn-secondary mt-3">Назад в админ-панель</a>
        <footer class="mt-5">
            <p>&copy; <?php echo date('Y'); ?> zuev.pw</p>
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>