<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'] ?? null;

// Якщо id_dytyny немає в сесії, отримуємо з таблиці Users
if (!$idDytyny) {
    $userQuery = "SELECT ID_Dytyny FROM Users WHERE ID_User = $userId AND Role = 'parent'";
    $userResult = mysqli_query($conn, $userQuery);
    if ($userRow = mysqli_fetch_assoc($userResult)) {
        $idDytyny = $userRow['ID_Dytyny'];
        $_SESSION['id_dytyny'] = $idDytyny; // Зберігаємо в сесію
    }
}

// Отримуємо дані дитини
$child = null;
if ($idDytyny) {
    $query = "SELECT d.*, g.Nazva_Grupy 
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE d.ID_Dytyny = " . intval($idDytyny);
    $result = mysqli_query($conn, $query);
    $child = mysqli_fetch_assoc($result);
}

if (!$child) {
    ?>
    <!DOCTYPE html>
    <html lang="uk">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Помилка - ІС "Дитячий Садочок"</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
        <style>
            body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f5; }
            .error-container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
            .error-icon { font-size: 64px; color: #dc3545; margin-bottom: 20px; }
            .error-title { font-size: 24px; color: #333; margin-bottom: 15px; }
            .error-message { color: #666; margin-bottom: 30px; line-height: 1.6; }
            .btn-back { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: background 0.3s; margin: 5px; }
            .btn-back:hover { background: #5568d3; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <h1 class="error-title">Дані про дитину не знайдено</h1>
            <p class="error-message">На жаль, не вдалося знайти дані про дитину. Будь ласка, зверніться до адміністратора.</p>
            <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
            <a href="../common/logout.php" class="btn-back"><i class="fas fa-sign-out-alt"></i> Вийти з системи</a>
            <a href="../common/login.php" class="btn-back" style="background: #6c757d;"><i class="fas fa-home"></i> На головну</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Отримуємо медичні записи
$query = "SELECT * FROM Medical_Records 
          WHERE ID_Dytyny = " . intval($idDytyny) . " 
          ORDER BY Date DESC";
$result = mysqli_query($conn, $query);

$recordTypes = [
    'vaccination' => 'Вакцинація',
    'allergy' => 'Алергія',
    'chronic' => 'Хронічне захворювання',
    'note' => 'Примітка'
];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Медичні записи - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="css/medical_records.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏥 Медичні записи</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></span>
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <h2>Медична інформація</h2>
            
            <!-- Фільтри -->
            <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                <input type="text" name="search" placeholder="Пошук по опису..." 
                       value="<?php echo htmlspecialchars($searchTerm); ?>" 
                       style="flex: 1; min-width: 200px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <select name="type" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">Всі типи</option>
                    <?php foreach ($recordTypes as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filterType === $key ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date_from" placeholder="Дата від" 
                       value="<?php echo htmlspecialchars($filterDateFrom); ?>" 
                       style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <input type="date" name="date_to" placeholder="Дата до" 
                       value="<?php echo htmlspecialchars($filterDateTo); ?>" 
                       style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchTerm) || !empty($filterType) || !empty($filterDateFrom) || !empty($filterDateTo)): ?>
                    <a href="medical_records.php" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($record = mysqli_fetch_assoc($result)): ?>
                <div class="record-item <?php echo $record['Record_Type']; ?>">
                    <div class="record-header">
                        <div>
                            <span class="record-type type-<?php echo $record['Record_Type']; ?>">
                                <?php echo $recordTypes[$record['Record_Type']] ?? $record['Record_Type']; ?>
                            </span>
                        </div>
                        <div class="record-date"><?php echo date('d.m.Y', strtotime($record['Date'])); ?></div>
                    </div>
                    <div class="record-content">
                        <?php echo nl2br(htmlspecialchars($record['Description'])); ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏥</div>
                    <h3>Немає медичних записів</h3>
                    <p>Медична інформація ще не додана</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

