<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();

$success = '';
$error = '';

// Обробка додавання примітки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $childId = $_POST['child_id'] ?? '';
    $date = $_POST['date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($childId && $notes) {
        // Перевірка чи є запис у журналі
        $checkQuery = "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Dytyny = " . intval($childId) . " AND Data_Zapysu = '" . mysqli_real_escape_string($conn, $date) . "'";
        $existing = mysqli_query($conn, $checkQuery);
        
        if (mysqli_num_rows($existing) > 0) {
            // Оновлюємо існуючий запис
            $updateQuery = "UPDATE Zhurnal SET Notes = '" . mysqli_real_escape_string($conn, $notes) . "', ID_Teacher = " . intval($userId) . " WHERE ID_Dytyny = " . intval($childId) . " AND Data_Zapysu = '" . mysqli_real_escape_string($conn, $date) . "'";
            if (mysqli_query($conn, $updateQuery)) {
                $success = 'Примітку успішно оновлено';
            } else {
                $error = 'Помилка: ' . mysqli_error($conn);
            }
        } else {
            // Створюємо новий запис
            // Перевіряємо структуру таблиці для ID_Zapysu
            $idZapysuInfo = null;
            $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal WHERE Field = 'ID_Zapysu'");
            if ($colResult && mysqli_num_rows($colResult) > 0) {
                $idZapysuInfo = mysqli_fetch_assoc($colResult);
            }
            
            // Формуємо INSERT запит
            $fields = ['ID_Dytyny', 'Data_Zapysu', 'Status', 'Notes', 'ID_Teacher'];
            $values = [intval($childId), mysqli_real_escape_string($conn, $date), 'present', mysqli_real_escape_string($conn, $notes), intval($userId)];
            
            // Якщо ID_Zapysu не AUTO_INCREMENT, генеруємо унікальний ID
            if ($idZapysuInfo && strpos(strtolower($idZapysuInfo['Extra']), 'auto_increment') === false) {
                // Генеруємо унікальний ID з мікросекундами та перевіркою на дублікат
                $maxAttempts = 10;
                $attempt = 0;
                do {
                    $timestamp = date('Ymd') . str_pad((microtime(true) * 10000) % 100000, 5, '0', STR_PAD_LEFT);
                    $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . $timestamp;
                    
                    // Перевіряємо чи такий ID вже існує
                    $checkIdQuery = "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Zapysu = '" . mysqli_real_escape_string($conn, $newId) . "'";
                    $checkIdResult = mysqli_query($conn, $checkIdQuery);
                    $idExists = mysqli_num_rows($checkIdResult) > 0;
                    
                    $attempt++;
                    if ($attempt >= $maxAttempts) {
                        // Якщо не вдалося згенерувати унікальний ID, використовуємо timestamp з рандомним числом
                        $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . date('YmdHis') . rand(1000, 9999);
                        break;
                    }
                } while ($idExists);
                
                $fields = ['ID_Zapysu', 'ID_Dytyny', 'Data_Zapysu', 'Status', 'Notes', 'ID_Teacher'];
                $values = [mysqli_real_escape_string($conn, $newId), intval($childId), mysqli_real_escape_string($conn, $date), 'present', mysqli_real_escape_string($conn, $notes), intval($userId)];
            }
            
            $fieldsStr = implode(', ', $fields);
            $valuesStr = "'" . implode("', '", $values) . "'";
            $insertQuery = "INSERT INTO Zhurnal ($fieldsStr) VALUES ($valuesStr)";
            
            if (mysqli_query($conn, $insertQuery)) {
                if (mysqli_affected_rows($conn) > 0) {
                    $success = 'Примітку успішно додано';
                } else {
                    // Якщо запис вже існує, оновлюємо його
                    $updateQuery = "UPDATE Zhurnal SET Notes = '" . mysqli_real_escape_string($conn, $notes) . "', ID_Teacher = " . intval($userId) . " WHERE ID_Dytyny = " . intval($childId) . " AND Data_Zapysu = '" . mysqli_real_escape_string($conn, $date) . "'";
                    if (mysqli_query($conn, $updateQuery)) {
                        $success = 'Примітку успішно оновлено';
                    } else {
                        $error = 'Помилка: ' . mysqli_error($conn);
                    }
                }
            } else {
                $error = 'Помилка: ' . mysqli_error($conn);
            }
        }
    } else {
        $error = 'Заповніть всі поля';
    }
}

// Отримуємо групи викладача
$teacherGroups = [];
$query = "SELECT tg.ID_Grupy, g.Nazva_Grupy 
          FROM Teacher_Groups tg 
          JOIN Grupy g ON tg.ID_Grupy = g.ID_Grupy 
          WHERE tg.ID_User = " . intval($userId);
$result = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($result)) {
    $teacherGroups[] = $row;
}

$selectedGroup = $_GET['group'] ?? ($teacherGroups[0]['ID_Grupy'] ?? '');
$selectedChild = $_GET['child_id'] ?? '';

// Отримуємо дітей з вибраної групи
$children = [];
if ($selectedGroup) {
    $query = "SELECT * FROM Dity WHERE ID_Grupy = '" . mysqli_real_escape_string($conn, $selectedGroup) . "' ORDER BY Prizvyshche, Imya";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $children[] = $row;
    }
}

// Отримуємо дані вибраної дитини
$child = null;
if ($selectedChild) {
    $query = "SELECT * FROM Dity WHERE ID_Dytyny = " . intval($selectedChild);
    $result = mysqli_query($conn, $query);
    $child = mysqli_fetch_assoc($result);
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Додати примітку - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/add_notes.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-sticky-note"></i> Додати примітку</h1>
            <div class="user-info">
                <a href="dashboard_teacher.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="section">
            <h2>Вибір дитини</h2>
            <form method="GET" style="display: flex; gap: 15px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label>Група</label>
                    <select name="group" onchange="this.form.submit()">
                        <option value="">Виберіть групу</option>
                        <?php foreach ($teacherGroups as $group): ?>
                        <option value="<?php echo $group['ID_Grupy']; ?>" <?php echo $selectedGroup == $group['ID_Grupy'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label>Дитина</label>
                    <select name="child_id" onchange="this.form.submit()">
                        <option value="">Виберіть дитину</option>
                        <?php foreach ($children as $c): ?>
                        <option value="<?php echo $c['ID_Dytyny']; ?>" <?php echo $selectedChild == $c['ID_Dytyny'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['Prizvyshche'] . ' ' . $c['Imya']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <?php if ($child): ?>
        <div class="section">
            <h2>Додати примітку для <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></h2>
            <form method="POST">
                <input type="hidden" name="child_id" value="<?php echo $child['ID_Dytyny']; ?>">
                
                <div class="form-group">
                    <label>Дата</label>
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Примітка</label>
                    <textarea name="notes" placeholder="Введіть примітку про дитину..." required></textarea>
                </div>

                <button type="submit" class="btn-submit">Зберегти примітку</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

