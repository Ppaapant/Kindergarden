<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();
$childId = $_GET['child_id'] ?? '';

$success = '';
$error = '';

// Обробка відмітки присутності
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Валідація вхідних даних
    $childId = validateId($_POST['child_id'] ?? '');
    $status = validateStatus($_POST['status'] ?? 'present');
    $date = $_POST['date'] ?? date('Y-m-d');
    // Обробка температури - замінюємо кому на крапку для валідації
    $tempInput = !empty($_POST['temperature']) ? str_replace(',', '.', trim($_POST['temperature'])) : '';
    $temperature = !empty($tempInput) ? filter_var($tempInput, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 35, 'max_range' => 42]]) : null;
    
    // Якщо температура не валідна, встановлюємо null
    if ($temperature === false) {
        $temperature = null;
    }
    
    $reason = !empty($_POST['reason']) && trim($_POST['reason']) !== '' ? trim(substr($_POST['reason'], 0, 255)) : null;
    $notes = !empty($_POST['notes']) && trim($_POST['notes']) !== '' ? trim(substr($_POST['notes'], 0, 1000)) : null;
    
    // Перевірка валідності даних
    if (!$childId || !is_numeric($childId)) {
        $error = 'Невірний ID дитини';
    } elseif (!validateDate($date)) {
        $error = 'Невірний формат дати';
    } elseif ($status === 'absent' && (empty($reason) || trim($reason) === '')) {
        $error = 'Будь ласка, вкажіть причину відсутності';
    } else {
        // Перевірка чи запис вже існує
        $childId = intval($childId);
        error_log("Checking existing record for child_id: $childId, date: $date, status: $status");
        $existing = dbQuery($conn, "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Dytyny = ? AND Data_Zapysu = ?", "is", $childId, $date);
        
        if ($existing === false) {
            $error = 'Помилка перевірки існуючого запису: ' . ($conn->error ?: 'Невідома помилка');
            error_log("dbQuery returned false. Error: " . ($conn->error ?: 'Невідома помилка'));
        } elseif ($existing && mysqli_num_rows($existing) > 0) {
            error_log("Record exists, updating...");
            // Оновлення існуючого запису
            // Перевіряємо структуру таблиці
            $columns = [];
            $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal");
            while ($col = mysqli_fetch_assoc($colResult)) {
                $columns[] = $col['Field'];
            }
            
            // Формуємо SQL запит динамічно
            $setParts = ['Status = ?'];
            $values = [$status];
            $types = "s";
            
            if (in_array('Temperature', $columns) && $temperature !== null) {
                $setParts[] = 'Temperature = ?';
                $values[] = $temperature;
                $types .= "d";
            }
            
            if (in_array('Reason_Absence', $columns)) {
                $setParts[] = 'Reason_Absence = ?';
                $values[] = $reason ?? '';
                $types .= "s";
            }
            
            if (in_array('Notes', $columns)) {
                $setParts[] = 'Notes = ?';
                $values[] = $notes ?? '';
                $types .= "s";
            }
            
            if (in_array('ID_Teacher', $columns)) {
                $setParts[] = 'ID_Teacher = ?';
                $values[] = $userId;
                $types .= "i";
            }
            
            $values[] = $childId;
            $values[] = $date;
            $types .= "is";
            
            $setStr = implode(', ', $setParts);
            $sql = "UPDATE Zhurnal SET $setStr WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
            
            error_log("UPDATE SQL: " . $sql);
            error_log("UPDATE Types: " . $types);
            error_log("UPDATE Values count: " . count($values));
            error_log("UPDATE Values: " . print_r($values, true));
            
            $updateSuccess = dbExecute($conn, $sql, $types, ...$values);
            $affectedRows = $_SESSION['_last_affected_rows'] ?? 0;
            
            error_log("UPDATE Success: " . ($updateSuccess ? 'true' : 'false'));
            error_log("Affected Rows: " . $affectedRows);
            
            if ($updateSuccess) {
                if ($affectedRows > 0) {
                    $success = 'Відвідуваність успішно оновлено';
                    // Очищаємо помилки після успішного збереження
                    $error = '';
                    // Перенаправляємо на журнал відвідуваності після успішного оновлення
                    if ($childId) {
                        $childGroupQuery = dbQuery($conn, "SELECT ID_Grupy FROM Dity WHERE ID_Dytyny = ?", "i", $childId);
                        if ($childGroupQuery) {
                            $childGroup = mysqli_fetch_assoc($childGroupQuery);
                            if ($childGroup) {
                                header("Location: attendance_journal.php?group=" . urlencode($childGroup['ID_Grupy']) . "&date=" . urlencode($date) . "&success=1");
                                exit();
                            }
                        }
                    }
                } else {
                    $success = 'Відвідуваність успішно оновлено (змін не було)';
                }
            } else {
                $dbError = $_SESSION['_last_db_error'] ?? $conn->error ?? 'Невідома помилка';
                error_log("UPDATE Error: " . $dbError);
                error_log("SQL: " . $sql);
                error_log("Types: " . $types);
                error_log("Values count: " . count($values));
                if (!empty($values)) {
                    error_log("Values: " . print_r($values, true));
                }
                $error = 'Помилка оновлення запису: ' . $dbError;
                unset($_SESSION['_last_db_error']);
                }
        } else {
            error_log("Record does not exist, creating new...");
            // Створення нового запису
            // Перевіряємо структуру таблиці
            $columns = [];
            $idZapysuInfo = null;
            $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal");
            while ($col = mysqli_fetch_assoc($colResult)) {
                $columns[] = $col['Field'];
                if ($col['Field'] === 'ID_Zapysu') {
                    $idZapysuInfo = $col;
                }
            }
            
            // Формуємо SQL запит динамічно залежно від наявних колонок
            $fields = ['ID_Dytyny', 'Data_Zapysu', 'Status'];
            $values = [$childId, $date, $status];
            $types = "iss";
            
            // Якщо ID_Zapysu не AUTO_INCREMENT, генеруємо унікальний ID
            if ($idZapysuInfo && strpos(strtolower($idZapysuInfo['Extra']), 'auto_increment') === false) {
                // Генеруємо унікальний ID на основі timestamp та childId
                $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . date('YmdHis');
                $fields = ['ID_Zapysu', 'ID_Dytyny', 'Data_Zapysu', 'Status'];
                $values = [$newId, $childId, $date, $status];
                $types = "siss";
            }
            
            if (in_array('Temperature', $columns) && $temperature !== null) {
                $fields[] = 'Temperature';
                $values[] = $temperature;
                $types .= "d";
            }
            
            if (in_array('Reason_Absence', $columns)) {
                $fields[] = 'Reason_Absence';
                $values[] = $reason ?? '';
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
            
            $insertSuccess = dbExecute($conn, $sql, $types, ...$values);
            $affectedRows = $_SESSION['_last_affected_rows'] ?? 0;
            
            if ($insertSuccess) {
                if ($affectedRows > 0) {
                    $success = 'Відвідуваність успішно додано';
                    // Очищаємо помилки після успішного збереження
                    $error = '';
                    // Перенаправляємо на журнал відвідуваності після успішного збереження
                    if ($childId) {
                        $childGroupQuery = dbQuery($conn, "SELECT ID_Grupy FROM Dity WHERE ID_Dytyny = ?", "i", $childId);
                        if ($childGroupQuery) {
                            $childGroup = mysqli_fetch_assoc($childGroupQuery);
                            if ($childGroup) {
                                header("Location: attendance_journal.php?group=" . urlencode($childGroup['ID_Grupy']) . "&date=" . urlencode($date) . "&success=1");
                                exit();
                            }
                        }
                    }
                } else {
                    // Можливо запис вже існує через UNIQUE constraint, спробуємо оновити
                    $updateSql = "UPDATE Zhurnal SET Status = ?";
                    $updateValues = [$status];
                    $updateTypes = "s";
                    
                    if (in_array('Reason_Absence', $columns)) {
                        $updateSql .= ", Reason_Absence = ?";
                        $updateValues[] = $reason ?? '';
                        $updateTypes .= "s";
                    }
                    if (in_array('Notes', $columns)) {
                        $updateSql .= ", Notes = ?";
                        $updateValues[] = $notes ?? '';
                        $updateTypes .= "s";
                    }
                    if (in_array('ID_Teacher', $columns)) {
                        $updateSql .= ", ID_Teacher = ?";
                        $updateValues[] = $userId;
                        $updateTypes .= "i";
                    }
                    if (in_array('Temperature', $columns) && $temperature !== null) {
                        $updateSql .= ", Temperature = ?";
                        $updateValues[] = $temperature;
                        $updateTypes .= "d";
                    }
                    
                    $updateSql .= " WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
                    $updateValues[] = $childId;
                    $updateValues[] = $date;
                    $updateTypes .= "is";
                    
                    $updateSuccess = dbExecute($conn, $updateSql, $updateTypes, ...$updateValues);
                    $updateAffected = $_SESSION['_last_affected_rows'] ?? 0;
                    
                    if ($updateSuccess && $updateAffected > 0) {
                        $success = 'Відвідуваність успішно оновлено';
                    } else {
                        $dbError = $_SESSION['_last_db_error'] ?? $conn->error ?? 'Невідома помилка';
                        error_log("UPDATE Fallback Error: " . $dbError);
                        error_log("SQL: " . $updateSql);
                        error_log("Types: " . $updateTypes);
                        if (!empty($updateValues)) {
                            error_log("Values: " . print_r($updateValues, true));
                        }
                        $error = 'Помилка додавання запису. Можливо запис вже існує для цієї дати. ' . $dbError;
                        unset($_SESSION['_last_db_error']);
                    }
                }
            } else {
                $dbError = $_SESSION['_last_db_error'] ?? $conn->error ?? 'Невідома помилка';
                error_log("INSERT Error: " . $dbError);
                error_log("SQL: " . $sql);
                error_log("Types: " . $types);
                error_log("Values count: " . count($values));
                error_log("Fields: " . $fieldsStr);
                if (!empty($values)) {
                    error_log("Values: " . print_r($values, true));
                }
                $error = 'Помилка додавання запису: ' . $dbError;
                unset($_SESSION['_last_db_error']);
            }
        }
    }
}

// Отримуємо дані дитини
$child = null;
if ($childId && validateId($childId)) {
    $result = dbQuery($conn, "SELECT d.*, g.Nazva_Grupy 
                              FROM Dity d 
                              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
                              WHERE d.ID_Dytyny = ?", "i", $childId);
    if ($result) {
        $child = mysqli_fetch_assoc($result);
    }
}

// Отримуємо останній запис для цієї дитини
$lastRecord = null;
if ($childId && validateId($childId)) {
    $result = dbQuery($conn, "SELECT * FROM Zhurnal WHERE ID_Dytyny = ? ORDER BY Data_Zapysu DESC LIMIT 1", "i", $childId);
    if ($result) {
        $lastRecord = mysqli_fetch_assoc($result);
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Відмітити присутність - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/add_attendance.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-check-circle"></i> Відмітити присутність</h1>
            <div class="user-info">
                <a href="dashboard_teacher.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
                <?php if (isset($_SESSION['_last_db_error'])): ?>
                    <br><small style="font-size: 11px; color: #666;">Деталі: <?php echo htmlspecialchars($_SESSION['_last_db_error']); ?></small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($child): ?>
        <div class="section">
            <div class="child-info">
                <strong>Дитина:</strong> <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?><br>
                <strong>Група:</strong> <?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy']); ?>
            </div>

            <h2>Відмітка присутності</h2>
            <form method="POST">
                <input type="hidden" name="child_id" value="<?php echo $child['ID_Dytyny']; ?>">
                
                <div class="form-group">
                    <label>Дата *</label>
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Статус *</label>
                    <div class="radio-group">
                        <div class="radio-item">
                            <input type="radio" name="status" value="present" id="present" checked>
                            <label for="present">Був</label>
                        </div>
                        <div class="radio-item">
                            <input type="radio" name="status" value="absent" id="absent">
                            <label for="absent">Не був</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Температура (°C)</label>
                    <input type="text" name="temperature" id="temperature" pattern="[0-9]+[,\.][0-9]" placeholder="36,6" inputmode="decimal">
                    <small style="color: #718096; font-size: 12px;">Введіть температуру з комою (наприклад: 36,6)</small>
                </div>

                <div class="form-group" id="reason-group" style="display: none;">
                    <label>Причина відсутності *</label>
                    <input type="text" name="reason" id="reason" placeholder="Наприклад: хвороба, сімейні обставини">
                </div>

                <div class="form-group">
                    <label>Примітки</label>
                    <textarea name="notes" placeholder="Додаткові примітки про дитину"></textarea>
                </div>

                <button type="submit" class="btn-submit">Зберегти</button>
            </form>
        </div>
        
        <script>
            // Показуємо/приховуємо поле "Причина відсутності" залежно від статусу
            const statusRadios = document.querySelectorAll('input[name="status"]');
            const reasonGroup = document.getElementById('reason-group');
            const reasonInput = document.getElementById('reason');
            
            function toggleReasonField() {
                const selectedStatus = document.querySelector('input[name="status"]:checked').value;
                if (selectedStatus === 'absent') {
                    reasonGroup.style.display = 'block';
                    reasonInput.required = true;
                } else {
                    reasonGroup.style.display = 'none';
                    reasonInput.required = false;
                    reasonInput.value = '';
                }
            }
            
            statusRadios.forEach(radio => {
                radio.addEventListener('change', toggleReasonField);
            });
            
            // Викликаємо при завантаженні сторінки
            toggleReasonField();
            
            // Конвертуємо кому в крапку для температури перед відправкою форми
            const form = document.querySelector('form');
            const temperatureInput = document.getElementById('temperature');
            
            form.addEventListener('submit', function(e) {
                // Замінюємо кому на крапку для температури
                if (temperatureInput.value) {
                    temperatureInput.value = temperatureInput.value.replace(',', '.');
                }
            });
        </script>
        <?php else: ?>
        <div class="section">
            <p style="text-align: center; color: #6c757d; padding: 40px;">
                Дитину не знайдено. <a href="view_my_children.php">Повернутися до списку дітей</a>
            </p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

