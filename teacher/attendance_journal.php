<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();

// Отримуємо групи викладача (без дублювання)
$teacherGroups = [];
$query = "SELECT DISTINCT tg.ID_Grupy, g.Nazva_Grupy 
          FROM Teacher_Groups tg 
          JOIN Grupy g ON tg.ID_Grupy = g.ID_Grupy 
          WHERE tg.ID_User = ?
          ORDER BY g.Nazva_Grupy";
$result = dbQuery($conn, $query, "i", $userId);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $teacherGroups[] = $row;
    }
}

// Якщо немає груп, показуємо всі
if (empty($teacherGroups)) {
    $query = "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $teacherGroups[] = $row;
    }
}

$selectedGroup = $_GET['group'] ?? $_POST['group'] ?? ($teacherGroups[0]['ID_Grupy'] ?? '');
$selectedDate = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');

// Обробка відмітки присутності
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Валідація вхідних даних
    $childId = validateId($_POST['child_id'] ?? '');
    $status = validateStatus($_POST['status'] ?? 'present');
    $date = $_POST['date'] ?? $selectedDate;
    
    // Обробка температури
    $tempInput = !empty($_POST['temperature']) ? str_replace(',', '.', trim($_POST['temperature'])) : '';
    $temperature = !empty($tempInput) ? filter_var($tempInput, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 35, 'max_range' => 42]]) : null;
    if ($temperature === false) {
        $temperature = null;
    }
    
    // Причина відсутності - тільки якщо статус absent
    $reason = null;
    if ($status === 'absent') {
        $reason = !empty($_POST['reason']) && trim($_POST['reason']) !== '' ? trim(substr($_POST['reason'], 0, 255)) : null;
        if (empty($reason)) {
            $error = 'Будь ласка, вкажіть причину відсутності';
        }
    }
    
    $notes = !empty($_POST['notes']) && trim($_POST['notes']) !== '' ? trim(substr($_POST['notes'], 0, 1000)) : null;
    
    if ($childId && validateDate($date) && !isset($error)) {
        $childId = intval($childId);
        
        // Перевіряємо структуру таблиці один раз
        $columns = [];
        $idZapysuInfo = null;
        $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal");
        while ($col = mysqli_fetch_assoc($colResult)) {
            $columns[] = $col['Field'];
            if ($col['Field'] === 'ID_Zapysu') {
                $idZapysuInfo = $col;
            }
        }
        
        // Спочатку перевіряємо, чи існує запис для цієї дитини на цю дату
        $existingQuery = "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
        $existingStmt = $conn->prepare($existingQuery);
        $existingStmt->bind_param("is", $childId, $date);
        $existingStmt->execute();
        $existingResult = $existingStmt->get_result();
        $existingRecord = $existingResult->fetch_assoc();
        $existingStmt->close();
        
        // Формуємо поля та значення для UPDATE/INSERT
        $updateParts = ['Status = ?'];
        $updateValues = [$status];
        $updateTypes = "s";
        
        if (in_array('Temperature', $columns)) {
            $updateParts[] = 'Temperature = ?';
            $updateValues[] = $temperature;
            $updateTypes .= "d";
        }
        
        if (in_array('Reason_Absence', $columns)) {
            $updateParts[] = 'Reason_Absence = ?';
            if ($status === 'absent' && $reason !== null) {
                $updateValues[] = $reason;
            } else {
                $updateValues[] = null;
            }
            $updateTypes .= "s";
        }
        
        if (in_array('Notes', $columns)) {
            $updateParts[] = 'Notes = ?';
            $updateValues[] = $notes ?? '';
            $updateTypes .= "s";
        }
        
        if (in_array('ID_Teacher', $columns)) {
            $updateParts[] = 'ID_Teacher = ?';
            $updateValues[] = $userId;
            $updateTypes .= "i";
        }
        
        if ($existingRecord) {
            // Запис існує - виконуємо UPDATE
        $updateSql = "UPDATE Zhurnal SET " . implode(', ', $updateParts) . " WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
        $updateValues[] = $childId;
        $updateValues[] = $date;
        $updateTypes .= "is";
        
        $updateStmt = $conn->prepare($updateSql);
        if ($updateStmt) {
            $refUpdateValues = [];
            foreach ($updateValues as $key => $value) {
                $refUpdateValues[$key] = &$updateValues[$key];
            }
            call_user_func_array([$updateStmt, 'bind_param'], array_merge([$updateTypes], $refUpdateValues));
            
                if ($updateStmt->execute()) {
            $updateStmt->close();
                header("Location: attendance_journal.php?group=" . urlencode($selectedGroup) . "&date=" . urlencode($selectedDate) . "&success=1");
                exit();
                } else {
                    $error = $updateStmt->error ?: 'Помилка оновлення запису';
                    $updateStmt->close();
                }
            } else {
                $error = $conn->error ?: 'Помилка підготовки запиту UPDATE';
            }
        } else {
            // Запис не існує - виконуємо INSERT
        $fields = ['ID_Dytyny', 'Data_Zapysu', 'Status'];
        $values = [$childId, $date, $status];
        $types = "iss";
            
            // Якщо ID_Zapysu не AUTO_INCREMENT, генеруємо унікальний ID
            if ($idZapysuInfo && strpos(strtolower($idZapysuInfo['Extra']), 'auto_increment') === false) {
                // Генеруємо унікальний ID з мікросекундами та перевіркою на дублікат
                $maxAttempts = 10;
                $attempt = 0;
                do {
                    $timestamp = date('Ymd') . str_pad((microtime(true) * 10000) % 100000, 5, '0', STR_PAD_LEFT);
                    $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . $timestamp;
                    
                    // Перевіряємо чи такий ID вже існує
                    $checkIdStmt = $conn->prepare("SELECT ID_Zapysu FROM Zhurnal WHERE ID_Zapysu = ?");
                    $checkIdStmt->bind_param("s", $newId);
                    $checkIdStmt->execute();
                    $idExists = $checkIdStmt->get_result()->num_rows > 0;
                    $checkIdStmt->close();
                    
                    $attempt++;
                    if ($attempt >= $maxAttempts) {
                        // Якщо не вдалося згенерувати унікальний ID, використовуємо timestamp з рандомним числом
                        $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . date('YmdHis') . rand(1000, 9999);
                        break;
                    }
                } while ($idExists);
                
                $fields = ['ID_Zapysu', 'ID_Dytyny', 'Data_Zapysu', 'Status'];
                $values = [$newId, $childId, $date, $status];
                $types = "siss";
            }
        
        if (in_array('Temperature', $columns)) {
            $fields[] = 'Temperature';
            $values[] = $temperature;
            $types .= "d";
        }
        
        if (in_array('Reason_Absence', $columns)) {
            $fields[] = 'Reason_Absence';
            if ($status === 'absent' && $reason !== null) {
                $values[] = $reason;
            } else {
                $values[] = null;
            }
            $types .= "s";
        }
        
        if (in_array('Notes', $columns)) {
            $fields[] = 'Notes';
            $values[] = $notes ?? '';
            $types .= "s";
        }
        
        if (in_array('ID_Teacher', $columns)) {
            $fields[] = 'ID_Teacher';
            $values[] = $userId;
            $types .= "i";
        }
        
        $fieldsStr = implode(', ', $fields);
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $sql = "INSERT INTO Zhurnal ($fieldsStr) VALUES ($placeholders)";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $refValues = [];
            foreach ($values as $key => $value) {
                $refValues[$key] = &$values[$key];
            }
            call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $refValues));
            
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: attendance_journal.php?group=" . urlencode($selectedGroup) . "&date=" . urlencode($selectedDate) . "&success=1");
                exit();
            } else {
                $error = $stmt->error ?: 'Помилка додавання запису';
                $stmt->close();
            }
        } else {
            $error = $conn->error ?: 'Помилка підготовки запиту INSERT';
            }
        }
    }
}

// Отримуємо дітей вибраної групи з відвідуваністю за вибрану дату
$children = [];
if ($selectedGroup && validateDate($selectedDate)) {
    $query = "SELECT d.*, g.Nazva_Grupy,
              z.Status as Today_Status,
              z.Notes as Today_Notes,
              z.Temperature as Temperature,
              z.Reason_Absence as Reason_Absence
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy
              LEFT JOIN Zhurnal z ON d.ID_Dytyny = z.ID_Dytyny AND z.Data_Zapysu = ?
              WHERE d.ID_Grupy = ? 
              ORDER BY d.Prizvyshche, d.Imya";
    $result = dbQuery($conn, $query, "ss", $selectedDate, $selectedGroup);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $children[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Журнал відвідувань - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/attendance_journal.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-clipboard-list"></i> Журнал відвідувань</h1>
            <a href="dashboard_teacher.php" style="color: white; text-decoration: none; display: flex; align-items: center; gap: 5px;"><i class="fas fa-arrow-left"></i> Назад</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="success" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i> <span>Відвідуваність успішно збережено!</span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-circle"></i> <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="GET" class="filters">
            <div class="filter-group">
                <label>Група:</label>
                <select name="group" onchange="this.form.submit()">
                    <?php foreach ($teacherGroups as $group): ?>
                        <option value="<?php echo htmlspecialchars($group['ID_Grupy']); ?>" 
                                <?php echo $selectedGroup === $group['ID_Grupy'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Дата:</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()">
            </div>
        </form>

        <div class="children-list">
            <h2 style="margin-bottom: 20px; color: #28a745;">Діти групи (<?php echo count($children); ?>)</h2>
            
            <?php foreach ($children as $index => $child): ?>
            <form method="POST" class="child-item" id="form-<?php echo $child['ID_Dytyny']; ?>">
                <div class="child-name">
                    <strong><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></strong>
                    <input type="hidden" name="child_id" value="<?php echo $child['ID_Dytyny']; ?>">
                    <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    <input type="hidden" name="group" value="<?php echo htmlspecialchars($selectedGroup); ?>">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Статус:</label>
                    <select name="status" class="status-select" required data-child-id="<?php echo $child['ID_Dytyny']; ?>" style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="present" <?php echo ($child['Today_Status'] ?? '') === 'present' ? 'selected' : ''; ?>>Був</option>
                        <option value="absent" <?php echo ($child['Today_Status'] ?? '') === 'absent' ? 'selected' : ''; ?>>Не був</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Температура (°C):</label>
                    <input type="number" name="temperature" step="0.1" placeholder="36.6" 
                           value="<?php echo isset($child['Temperature']) && $child['Temperature'] !== null ? htmlspecialchars($child['Temperature']) : ''; ?>" 
                           style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
                
                <div class="reason-group" id="reason-group-<?php echo $child['ID_Dytyny']; ?>" style="display: <?php echo ($child['Today_Status'] ?? '') === 'absent' ? 'block' : 'none'; ?>;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Причина відсутності:</label>
                    <input type="text" name="reason" id="reason-<?php echo $child['ID_Dytyny']; ?>" 
                           placeholder="Наприклад: хвороба, сімейні обставини" 
                           value="<?php echo htmlspecialchars($child['Reason_Absence'] ?? ''); ?>" 
                           style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Примітки:</label>
                    <input type="text" name="notes" placeholder="Додаткові примітки" 
                           value="<?php echo htmlspecialchars($child['Today_Notes'] ?? ''); ?>" 
                           style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                    <button type="submit" class="btn-save" style="margin-top: 10px; width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-save"></i> Зберегти
                    </button>
                </div>
            </form>
            <?php endforeach; ?>
            
            <?php if (empty($children)): ?>
                <p style="text-align: center; color: #6c757d; padding: 40px;">Дітей в цій групі не знайдено</p>
            <?php endif; ?>
        </div>

        <a href="dashboard_teacher.php" class="back-link" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; transition: all 0.3s;">
            <i class="fas fa-arrow-left"></i> Повернутися до кабінету
        </a>
    </div>

    <script>
        // Показуємо/приховуємо поле "Причина відсутності" залежно від статусу
        document.querySelectorAll('.status-select').forEach(function(select) {
            const childId = select.getAttribute('data-child-id');
            const reasonGroup = document.getElementById('reason-group-' + childId);
            const reasonInput = document.getElementById('reason-' + childId);
            
            function toggleReasonField() {
                if (select.value === 'absent') {
                    reasonGroup.style.display = 'block';
                    if (reasonInput) {
                        reasonInput.required = true;
                    }
                } else {
                    reasonGroup.style.display = 'none';
                    if (reasonInput) {
                        reasonInput.required = false;
                        reasonInput.value = ''; // Очищаємо поле якщо статус не "absent"
                    }
                }
            }
            
            // Ініціалізуємо стан при завантаженні сторінки
            toggleReasonField();
            
            // Додаємо слухач подій для зміни статусу
            select.addEventListener('change', toggleReasonField);
        });
    </script>
</body>
</html>
