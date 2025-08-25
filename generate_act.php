<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    error_log("Debug: generate_act.php - Сессия не активна, перенаправление на login.php");
    header("Location: login.php");
    exit;
}
if (!file_exists('tcpdf/tcpdf.php')) {
    die('Ошибка: Библиотека TCPDF не найдена в /tcpdf/tcpdf.php. Установите её.');
}
require 'tcpdf/tcpdf.php';
$asset_id = $_GET['asset_id'] ?? null;
if (!$asset_id) die("ID оборудования не указан");
try {
    // Получение данных оборудования с категорией
    $stmt = $pdo->prepare("SELECT a.*, c.name as category_name FROM assets a LEFT JOIN categories c ON a.category_id = c.id WHERE a.id = ?");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$asset) {
        die('Ошибка: Оборудование не найдено');
    }
    $page_title = 'Генерация акта для ' . htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8');
    // Получение списка пользователей
    $stmt_users = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name, ' ', COALESCE(middle_name, '')) as user_name FROM users WHERE status = 'active'");
    $users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
    // Получение списка компаний
    $stmt_companies = $pdo->query("SELECT c.*, u.first_name, u.last_name, u.middle_name, CONCAT(u.first_name, ' ', u.last_name, ' ', COALESCE(u.middle_name, '')) as director_name FROM companies c LEFT JOIN users u ON c.director_id = u.id");
    $companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);
    // Получение шаблонов
    $stmt_template = $pdo->query("SELECT template_text, type FROM act_templates");
    $templates = $stmt_template->fetchAll(PDO::FETCH_ASSOC);
    $template_map = [];
    foreach ($templates as $t) {
        $template_map[$t['type']] = mb_convert_encoding($t['template_text'], 'UTF-8', 'UTF-8');
    }
    // Шаблоны по умолчанию
    $default_transfer = '<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;">
            <h1 style="text-align: center;">АКТ ПРИЕМА-ПЕРЕДАЧИ ОБОРУДОВАНИЯ</h1>
            <p style="text-align: right;">г. {city}<br>"{act_date}"</p>
            <p>Общество с ограниченной ответственностью {company_to}, именуемое в дальнейшем "Работодатель", в лице Генерального директора {director_to}, действующего на основании Устава, с одной стороны, и {employee}, именуемый(-ая) в дальнейшем "Работник", с другой стороны, совместно именуемые "Стороны", заключили настоящий Акт о нижеследующем:</p>
            <p><strong>1.</strong> Для исполнения должностных обязанностей Работодатель передаёт Работнику, а Работник принимает от Работодателя во временное владение и пользование следующее имущество компании:</p>
            <table border="1" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr>
                        <th style="padding: 8px;">№</th>
                        <th style="padding: 8px;">Категория</th>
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
                        <td style="padding: 8px;">{category_name}</td>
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
        </div>';
    $default_return = '<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;">
            <h1 style="text-align: center;">АКТ ВОЗВРАТА ОБОРУДОВАНИЯ</h1>
            <p style="text-align: right;">г. {city}<br>"{act_date}"</p>
            <p>Общество с ограниченной ответственностью {company_to}, именуемое в дальнейшем "Работодатель", в лице Генерального директора {director_to}, действующего на основании Устава, с одной стороны, и {employee}, именуемый(-ая) в дальнейшем "Работник", с другой стороны, совместно именуемые "Стороны", заключили настоящий Акт о нижеследующем:</p>
            <p><strong>1.</strong> Для исполнения должностных обязанностей Работник возвращает Работодателю, а Работодатель принимает от Работника следующее имущество компании:</p>
            <table border="1" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr>
                        <th style="padding: 8px;">№</th>
                        <th style="padding: 8px;">Категория</th>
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
                        <td style="padding: 8px;">{category_name}</td>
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
        </div>';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die('Ошибка: Неверный CSRF-токен');
        }
        $act_type = $_POST['act_type'] ?? '';
        $company_from_id = $_POST['company_from'] ?? null;
        $company_to_id = ($act_type === 'transfer_company' || $act_type === 'return') ? ($_POST['company_to'] ?? null) : null;
        $employee_id = $_POST['employee'] ?? null;
        $act_date = $_POST['act_date'] ?? '';
        $city = $_POST['city'] ?? 'Москва';
        $quantity = $_POST['quantity'] ?? 1;
        if (!$act_type || !in_array($act_type, ['transfer_company', 'transfer_employee', 'return'])) {
            die('Ошибка: Неверный тип акта');
        }
        if (!$company_from_id && $act_type !== 'return') {
            die('Ошибка: Не выбрана компания отправителя');
        }
        if (!$company_to_id && ($act_type === 'transfer_company' || $act_type === 'return')) {
            die('Ошибка: Не выбрана компания получателя');
        }
        if (!$employee_id) {
            die('Ошибка: Не выбран сотрудник');
        }
        if (!$act_date) {
            die('Ошибка: Не указана дата акта');
        }
        // Получаем данные компаний
        $company_from_data = null;
        $company_to_data = null;
        if ($company_from_id) {
            $stmt = $pdo->prepare("SELECT c.*, u.first_name, u.last_name, u.middle_name, CONCAT(u.first_name, ' ', u.last_name, ' ', COALESCE(u.middle_name, '')) as director_name FROM companies c LEFT JOIN users u ON c.director_id = u.id WHERE c.id = ?");
            $stmt->execute([$company_from_id]);
            $company_from_data = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$company_from_data) {
                die('Ошибка: Компания отправителя не найдена');
            }
        }
        if ($company_to_id) {
            $stmt = $pdo->prepare("SELECT c.*, u.first_name, u.last_name, u.middle_name, CONCAT(u.first_name, ' ', u.last_name, ' ', COALESCE(u.middle_name, '')) as director_name FROM companies c LEFT JOIN users u ON c.director_id = u.id WHERE c.id = ?");
            $stmt->execute([$company_to_id]);
            $company_to_data = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$company_to_data) {
                die('Ошибка: Компания получателя не найдена');
            }
        }
        // Для transfer_employee используем company_from как company_to
        if ($act_type === 'transfer_employee') {
            $company_to_data = $company_from_data;
        }
        // Получаем данные сотрудника
        $stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name, ' ', COALESCE(middle_name, '')) as user_name FROM users WHERE id = ?");
        $stmt->execute([$employee_id]);
        $employee_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$employee_data) {
            die('Ошибка: Сотрудник не найден');
        }
        // Сохраняем акт
        $stmt = $pdo->prepare("INSERT INTO acts (asset_id, act_type, company_from, company_to, employee, act_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$asset_id, $act_type, $company_from_data['name'] ?? '', $company_to_data['name'] ?? '', $employee_data['user_name'], $act_date]);
        // Логирование в историю
        $stmt = $pdo->prepare("INSERT INTO history (asset_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$asset_id, 'Создан акт', "Акт типа $act_type между " . ($company_from_data['name'] ?? '') . " и " . ($company_to_data['name'] ?? '') . " для " . $employee_data['user_name']]);
        // Выбор шаблона
        $template_type = $act_type === 'return' ? 'return' : 'transfer';
        $template_text = $template_map[$template_type] ?? ($template_type === 'return' ? $default_return : $default_transfer);
        // Подстановка данных в шаблон
        $html = mb_convert_encoding($template_text, 'UTF-8', 'UTF-8');
        $replacements = [
            '{name}' => htmlspecialchars($asset['name'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{category_name}' => htmlspecialchars($asset['category_name'] ?? 'Не указана', ENT_QUOTES, 'UTF-8'),
            '{serial_number}' => htmlspecialchars($asset['serial_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{inventory_tag}' => htmlspecialchars($asset['inventory_tag'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_from}' => htmlspecialchars($company_from_data['name'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_from_inn}' => htmlspecialchars($company_from_data['inn'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_from_address}' => htmlspecialchars($company_from_data['address'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_from_phone}' => htmlspecialchars($company_from_data['phone'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_to}' => htmlspecialchars($company_to_data['name'] ?? 'СЭМИ КОСМЕТИК', ENT_QUOTES, 'UTF-8'),
            '{company_to_inn}' => htmlspecialchars($company_to_data['inn'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_to_address}' => htmlspecialchars($company_to_data['address'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{company_to_phone}' => htmlspecialchars($company_to_data['phone'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{employee}' => htmlspecialchars($employee_data['user_name'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{act_date}' => htmlspecialchars($act_date, ENT_QUOTES, 'UTF-8'),
            '{city}' => htmlspecialchars($city, ENT_QUOTES, 'UTF-8'),
            '{quantity}' => htmlspecialchars($quantity, ENT_QUOTES, 'UTF-8'),
            '{director_to}' => htmlspecialchars($company_to_data['director_name'] ?? 'Соловьёв Семён Алексеевич', ENT_QUOTES, 'UTF-8'),
        ];
        $html = str_replace(array_keys($replacements), array_values($replacements), $html);
        // Отладка: логируем HTML перед генерацией PDF
        error_log("Debug: HTML для PDF: " . $html);
        error_log("Debug: act_type=$act_type, company_from_id=$company_from_id, company_to_id=$company_to_id, employee_id=$employee_id");
        // Генерация PDF
        ob_end_clean();
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setFontSubsetting(false);
        $pdf->SetAutoPageBreak(true, 10);
        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 12);
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output("act_{$asset_id}.pdf", 'D');
        exit;
    }
} catch (Exception $e) {
    error_log("Debug: Ошибка в generate_act.php: " . $e->getMessage());
    die('Ошибка: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
// Генерация CSRF-токена
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
require 'template/header.php';
?>
<h1 class="mt-4 mb-4 text-center">Генерация акта для <?php echo htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-file-earmark-text me-2"></i>Тип акта</label>
                <select name="act_type" id="act_type" class="form-control" onchange="toggleFields()" required>
                    <option value="transfer_company">Передача компании</option>
                    <option value="transfer_employee">Передача сотруднику</option>
                    <option value="return">Возврат</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-box me-2"></i>Категория оборудования</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($asset['category_name'] ?? 'Не указана', ENT_QUOTES, 'UTF-8'); ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-building me-2"></i>От компании</label>
                <select name="company_from" class="form-control" required>
                    <option value="">Выберите компанию</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>"><?php echo htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3" id="company_to_group">
                <label class="form-label"><i class="bi bi-building me-2"></i>К компании</label>
                <select name="company_to" class="form-control">
                    <option value="">Выберите компанию</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>"><?php echo htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" id="employee_label"><i class="bi bi-person me-2"></i>Сотрудник</label>
                <select name="employee" class="form-control" required>
                    <option value="">Выберите сотрудника</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['user_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-calendar me-2"></i>Дата акта</label>
                <input type="date" name="act_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-geo-alt me-2"></i>Город</label>
                <input type="text" name="city" class="form-control" value="Москва" required>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-boxes me-2"></i>Количество</label>
                <input type="number" name="quantity" class="form-control" value="1" min="1" required>
            </div>
            <div class="btn-group">
                <button type="submit" class="btn btn-success"><i class="bi bi-file-earmark-text me-2"></i>Сгенерировать PDF</button>
                <a href="assets/asset.php?id=<?php echo $asset_id; ?>" class="btn btn-secondary"><i class="bi bi-x-circle me-2"></i>Отмена</a>
            </div>
        </form>
    </div>
</div>
<script>
    function toggleFields() {
        var actType = document.getElementById('act_type').value;
        var companyTo = document.getElementById('company_to_group');
        var employeeLabel = document.getElementById('employee_label');
        if (actType === 'transfer_employee' || actType === 'return') {
            companyTo.style.display = 'none';
            companyTo.querySelector('select').required = false;
        } else {
            companyTo.style.display = 'block';
            companyTo.querySelector('select').required = true;
        }
        employeeLabel.textContent = actType === 'return' ? 'От сотрудника' : 'Сотрудник';
    }
    toggleFields();
</script>
<?php require 'template/footer.php'; ?>