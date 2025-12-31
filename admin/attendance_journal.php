<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$userId = getUserId();


$groups = mysqli_query($conn, "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy");
$allGroups = [];
while ($row = mysqli_fetch_assoc($groups)) {
    $allGroups[] = $row;
}
$selectedGroup = $_GET['group'] ?? $_POST['group'] ?? ($allGroups[0]['ID_Grupy'] ?? '');
$selectedDate = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['child_id']) && !empty($_POST['child_id'])) {
    if (isset($_POST['group'])) {
        $selectedGroup = $_POST['group'];
    }
    if (isset($_POST['date'])) {
        $selectedDate = $_POST['date'];
    }
    $childId = validateId($_POST['child_id'] ?? '');
    $status = validateStatus($_POST['status'] ?? 'present');
    $date = $_POST['date'] ?? $selectedDate;
    $tempInput = !empty($_POST['temperature']) ? str_replace(',', '.', trim($_POST['temperature'])) : '';
    $temperature = !empty($tempInput) ? filter_var($tempInput, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 35, 'max_range' => 42]]) : null;
    if ($temperature === false) {
        $temperature = null;
    }
    
    $reason = null;
    if ($status === 'absent') {
        $reason = !empty($_POST['reason']) && trim($_POST['reason']) !== '' ? trim(substr($_POST['reason'], 0, 255)) : null;
        if (empty($reason)) {
            $error = 'Будь ласка, вкажіть причину відсутності';
        }
    }
    
    $notes = !empty($_POST['notes']) && trim($_POST['notes']) !== '' ? trim(substr($_POST['notes'], 0, 1000)) : null;
    
    if (!$childId) {
        $error = 'Невірний ID дитини';
    } elseif (!validateDate($date)) {
        $error = 'Невірний формат дати';
    } elseif ($status === 'absent' && empty($reason)) {
        $error = 'Будь ласка, вкажіть причину відсутності';
    }
    
    if ($childId && validateDate($date) && empty($error)) {
        $childId = intval($childId);
        
        $columns = [];
        $idZapysuInfo = null;
        $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal");
        while ($col = mysqli_fetch_assoc($colResult)) {
            $columns[] = $col['Field'];
            if ($col['Field'] === 'ID_Zapysu') {
                $idZapysuInfo = $col;
            }
        }
        
        $existingQuery = "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
        $existingStmt = $conn->prepare($existingQuery);
        $existingStmt->bind_param("is", $childId, $date);
        $existingStmt->execute();
        $existingResult = $existingStmt->get_result();
        $existingRecord = $existingResult->fetch_assoc();
        $existingStmt->close();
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
            $fields = ['ID_Dytyny', 'Data_Zapysu', 'Status'];
            $values = [$childId, $date, $status];
            $types = "iss";
            if ($idZapysuInfo && strpos(strtolower($idZapysuInfo['Extra']), 'auto_increment') === false) {
                $maxAttempts = 10;
                $attempt = 0;
                do {
                    $timestamp = date('Ymd') . str_pad((microtime(true) * 10000) % 100000, 5, '0', STR_PAD_LEFT);
                    $newId = 'REC' . str_pad($childId, 3, '0', STR_PAD_LEFT) . $timestamp;
                    $checkIdStmt = $conn->prepare("SELECT ID_Zapysu FROM Zhurnal WHERE ID_Zapysu = ?");
                    $checkIdStmt->bind_param("s", $newId);
                    $checkIdStmt->execute();
                    $idExists = $checkIdStmt->get_result()->num_rows > 0;
                    $checkIdStmt->close();
                    
                    $attempt++;
                    if ($attempt >= $maxAttempts) {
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
    } else {
        if (empty($error)) {
            $error = 'Помилка валідації даних. Перевірте введені дані.';
        }
    }
}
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
    <link rel="stylesheet" href="css/manage_children.css">
    <style>
        .children-list {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .child-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        .child-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        .status-select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
        }
        .reason-group {
            margin-top: 10px;
        }
        .btn-save {
            margin-top: 10px;
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-save:hover {
            background: #218838;
        }
        input[type="number"], input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-clipboard-check"></i> Журнал відвідувань</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="success" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i> <span>Відвідуваність успішно збережено!</span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-circle"></i> <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Група:</label>
                    <select name="group" class="select-input" onchange="this.form.submit()">
                        <option value="">Виберіть групу</option>
                        <?php foreach ($allGroups as $group): ?>
                            <option value="<?php echo $group['ID_Grupy']; ?>" 
                                    <?php echo $selectedGroup === $group['ID_Grupy'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Дата:</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" 
                           onchange="this.form.submit()" class="search-input">
                </div>
            </form>
        </div>
        <?php if ($selectedGroup && !empty($children)): ?>
        <div class="children-list">
            <h2 style="margin-bottom: 20px; color: #333;">
                <i class="fas fa-users"></i> Діти групи "<?php 
                    $groupName = '';
                    foreach ($allGroups as $g) {
                        if ($g['ID_Grupy'] === $selectedGroup) {
                            $groupName = $g['Nazva_Grupy'];
                            break;
                        }
                    }
                    echo htmlspecialchars($groupName);
                ?>" - <?php echo date('d.m.Y', strtotime($selectedDate)); ?> (<?php echo count($children); ?>)
            </h2>
            
            <?php foreach ($children as $index => $child): 
                $isMarked = !empty($child['Today_Status']); 
            ?>
            <div class="child-item" style="position: relative;">
                <?php if ($isMarked): ?>
                    <div style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                        <i class="fas fa-check-circle"></i> Відмічено
                    </div>
                <?php endif; ?>
                
                <div class="child-name">
                    <strong><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></strong>
                    <?php if ($isMarked): ?>
                        <div style="margin-top: 10px; padding: 12px; background: <?php echo ($child['Today_Status'] === 'present') ? '#d4edda' : '#f8d7da'; ?>; border-radius: 8px; border-left: 4px solid <?php echo ($child['Today_Status'] === 'present') ? '#28a745' : '#dc3545'; ?>;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                <i class="fas fa-<?php echo ($child['Today_Status'] === 'present') ? 'check-circle' : 'times-circle'; ?>" 
                                   style="color: <?php echo ($child['Today_Status'] === 'present') ? '#28a745' : '#dc3545'; ?>; font-size: 20px;"></i>
                                <strong style="color: <?php echo ($child['Today_Status'] === 'present') ? '#155724' : '#721c24'; ?>;">
                                    Статус: <?php echo ($child['Today_Status'] === 'present') ? 'Був' : 'Не був'; ?>
                                </strong>
                            </div>
                            <?php if (!empty($child['Temperature'])): ?>
                                <div style="margin-top: 5px; color: #495057;">
                                    <i class="fas fa-thermometer-half"></i> Температура: <?php echo htmlspecialchars($child['Temperature']); ?>°C
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($child['Reason_Absence'])): ?>
                                <div style="margin-top: 5px; color: #495057;">
                                    <i class="fas fa-info-circle"></i> Причина: <?php echo htmlspecialchars($child['Reason_Absence']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($child['Today_Notes'])): ?>
                                <div style="margin-top: 5px; color: #495057;">
                                    <i class="fas fa-sticky-note"></i> Примітки: <?php echo htmlspecialchars($child['Today_Notes']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!$isMarked): ?>
                <form method="POST" id="form-<?php echo $child['ID_Dytyny']; ?>" onsubmit="return validateForm(<?php echo $child['ID_Dytyny']; ?>)">
                    <input type="hidden" name="child_id" value="<?php echo $child['ID_Dytyny']; ?>">
                    <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    <input type="hidden" name="group" value="<?php echo htmlspecialchars($selectedGroup); ?>">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label>Статус: <span style="color: red;">*</span></label>
                            <select name="status" class="status-select" required data-child-id="<?php echo $child['ID_Dytyny']; ?>" id="status-<?php echo $child['ID_Dytyny']; ?>">
                                <option value="present">Був</option>
                                <option value="absent">Не був</option>
                            </select>
                        </div>
                        
                        <div>
                            <label>Температура (°C):</label>
                            <input type="number" name="temperature" step="0.1" min="35" max="42" placeholder="36.6">
                        </div>
                    </div>
                    
                    <div class="reason-group" id="reason-group-<?php echo $child['ID_Dytyny']; ?>" 
                         style="display: none; margin-bottom: 15px;">
                        <label>Причина відсутності: <span style="color: red;">*</span></label>
                        <input type="text" name="reason" id="reason-<?php echo $child['ID_Dytyny']; ?>" 
                               placeholder="Наприклад: хвороба, сімейні обставини">
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label>Примітки:</label>
                        <input type="text" name="notes" placeholder="Додаткові примітки">
                    </div>
                    
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Зберегти
                    </button>
                </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 20px; background: #e9ecef; border-radius: 8px; color: #6c757d;">
                        <i class="fas fa-info-circle"></i> Дитина вже відмічена за цей день
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php elseif ($selectedGroup && empty($children)): ?>
            <div class="control-panel">
                <p style="text-align: center; color: #6c757d; padding: 40px;">
                    У вибраній групі немає дітей
                </p>
            </div>
        <?php else: ?>
            <div class="control-panel">
                <p style="text-align: center; color: #6c757d; padding: 40px;">
                    Виберіть групу та дату для відмітки відвідуваності
                </p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.querySelectorAll('.status-select').forEach(function(select) {
            const childId = select.getAttribute('data-child-id');
            const reasonGroup = document.getElementById('reason-group-' + childId);
            const reasonInput = document.getElementById('reason-' + childId);
            
            function toggleReasonField() {
                if (select.value === 'absent') {
                    if (reasonGroup) reasonGroup.style.display = 'block';
                    if (reasonInput) {
                        reasonInput.required = true;
                    }
                } else {
                    if (reasonGroup) reasonGroup.style.display = 'none';
                    if (reasonInput) {
                        reasonInput.required = false;
                        reasonInput.value = '';
                    }
                }
            }
            
            toggleReasonField();
            select.addEventListener('change', toggleReasonField);
        });
        function validateForm(childId) {
            const statusSelect = document.getElementById('status-' + childId);
            const reasonInput = document.getElementById('reason-' + childId);
            const form = document.getElementById('form-' + childId);
            
            if (!statusSelect) {
                console.error('Не знайдено select статусу для дитини:', childId);
                return true; 
            }
            
            if (statusSelect.value === 'absent') {
                if (!reasonInput || !reasonInput.value.trim()) {
                    alert('Будь ласка, вкажіть причину відсутності');
                    if (reasonInput) {
                        reasonInput.focus();
                        reasonInput.style.borderColor = '#dc3545';
                    }
                    return false;
                }
            }
            if (form) {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Збереження...';
                }
            }
            
            return true;
        }
    </script>
</body>
</html>
