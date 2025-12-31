<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$userId = getUserId();

$success = '';
$error = '';

// Обробка додавання примітки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $childId = validateId($_POST['child_id'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($childId && $notes) {
        // Перевірка чи є запис у журналі
        $checkQuery = "SELECT ID_Zapysu FROM Zhurnal WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("is", $childId, $date);
        $checkStmt->execute();
        $existing = $checkStmt->get_result();
        $checkStmt->close();
        
        if (mysqli_num_rows($existing) > 0) {
            // Оновлюємо існуючий запис
            $updateQuery = "UPDATE Zhurnal SET Notes = ?, ID_Teacher = ? WHERE ID_Dytyny = ? AND Data_Zapysu = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param("siis", $notes, $userId, $childId, $date);
            if ($updateStmt->execute()) {
                $success = 'Примітку успішно оновлено';
            } else {
                $error = 'Помилка: ' . $updateStmt->error;
            }
            $updateStmt->close();
        } else {
            // Створюємо новий запис
            $idZapysuInfo = null;
            $colResult = mysqli_query($conn, "SHOW COLUMNS FROM Zhurnal WHERE Field = 'ID_Zapysu'");
            if ($colResult && mysqli_num_rows($colResult) > 0) {
                $idZapysuInfo = mysqli_fetch_assoc($colResult);
            }
            
            $fields = ['ID_Dytyny', 'Data_Zapysu', 'Status', 'Notes', 'ID_Teacher'];
            $values = [$childId, $date, 'present', $notes, $userId];
            $types = "isssi";
            
            // Якщо ID_Zapysu не AUTO_INCREMENT, генеруємо унікальний ID
            if ($idZapysuInfo && strpos(strtolower($idZapysuInfo['Extra']), 'auto_increment') === false) {
                // Генеруємо унікальний ID з мікросекундами та перевіркою на дублікат
                $maxAttempts = 10;
                $attempt = 0;
                do {
                    $timestamp = date('Ymd') . str_pad(microtime(true) * 10000 % 100000, 5, '0', STR_PAD_LEFT);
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
                
                array_unshift($fields, 'ID_Zapysu');
                array_unshift($values, $newId);
                $types = "s" . $types;
            }
            
            $fieldsStr = implode(', ', $fields);
            $placeholders = implode(', ', array_fill(0, count($values), '?'));
            $insertQuery = "INSERT INTO Zhurnal ($fieldsStr) VALUES ($placeholders)";
            
            $insertStmt = $conn->prepare($insertQuery);
            if ($insertStmt) {
                $insertStmt->bind_param($types, ...$values);
                if ($insertStmt->execute()) {
                    $success = 'Примітку успішно додано';
                } else {
                    $error = 'Помилка: ' . $insertStmt->error;
                }
                $insertStmt->close();
            } else {
                $error = 'Помилка підготовки запиту: ' . $conn->error;
            }
        }
    } else {
        $error = 'Заповніть всі поля';
    }
}

// Отримуємо всі групи
$groups = mysqli_query($conn, "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy");
$allGroups = [];
while ($row = mysqli_fetch_assoc($groups)) {
    $allGroups[] = $row;
}

$selectedGroup = $_GET['group'] ?? ($allGroups[0]['ID_Grupy'] ?? '');
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Отримуємо дітей вибраної групи
$children = [];
if ($selectedGroup) {
    $query = "SELECT d.*, g.Nazva_Grupy FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE d.ID_Grupy = ? 
              ORDER BY d.Prizvyshche, d.Imya";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $selectedGroup);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $children[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Додати примітки - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-sticky-note"></i> Додати примітки</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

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

        <!-- Форма додавання приміток -->
        <?php if ($selectedGroup && !empty($children)): ?>
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-list"></i> Додати примітки для групи "<?php 
                        $groupName = '';
                        foreach ($allGroups as $g) {
                            if ($g['ID_Grupy'] === $selectedGroup) {
                                $groupName = $g['Nazva_Grupy'];
                                break;
                            }
                        }
                        echo htmlspecialchars($groupName);
                    ?>" - <?php echo date('d.m.Y', strtotime($selectedDate)); ?>
                </h2>
            </div>
            
            <?php foreach ($children as $child): ?>
            <form method="POST" style="background: white; padding: 20px; margin-bottom: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px;">
                        <strong><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></strong>
                        <input type="hidden" name="child_id" value="<?php echo $child['ID_Dytyny']; ?>">
                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    </div>
                    <div style="flex: 2; min-width: 300px;">
                        <input type="text" name="notes" placeholder="Введіть примітку..." 
                               required style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px;">
                    </div>
                    <div>
                        <button type="submit" name="add_note" class="btn btn-primary">
                            <i class="fas fa-save"></i> Зберегти
                        </button>
                    </div>
                </div>
            </form>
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
                    Виберіть групу та дату для додавання приміток
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

