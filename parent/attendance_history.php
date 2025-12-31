<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'] ?? null;

// Отримуємо ID дитини
if (!$idDytyny) {
    $stmt = $conn->prepare("SELECT ID_Dytyny FROM Users WHERE ID_User = ? AND Role = 'parent'");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $idDytyny = $row['ID_Dytyny'];
        $_SESSION['id_dytyny'] = $idDytyny;
    }
    $stmt->close();
}

if (!$idDytyny) {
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

// Отримуємо дані дитини
$stmt = $conn->prepare("SELECT d.*, g.Nazva_Grupy FROM Dity d LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy WHERE d.ID_Dytyny = ?");
$stmt->bind_param("i", $idDytyny);
$stmt->execute();
$child = $stmt->get_result()->fetch_assoc();
$stmt->close();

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

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Data_Zapysu';
$sortOrder = $_GET['order'] ?? 'DESC';
$month = $_GET['month'] ?? date('Y-m');
$statusFilter = $_GET['status'] ?? '';

$allowedSorts = ['Data_Zapysu', 'Status', 'Temperature'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Data_Zapysu';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Формуємо запит
$query = "SELECT z.*, u.Login as Teacher_Login
          FROM Zhurnal z
          LEFT JOIN Users u ON z.ID_Teacher = u.ID_User
          WHERE z.ID_Dytyny = ?";
$params = [$idDytyny];
$types = 'i';

if ($month) {
    $query .= " AND DATE_FORMAT(z.Data_Zapysu, '%Y-%m') = ?";
    $params[] = $month;
    $types .= 's';
}

if ($statusFilter) {
    $query .= " AND z.Status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$query .= " ORDER BY z.$sortBy $sortOrder LIMIT 200";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Статистика
$statsQuery = "SELECT 
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END), 0) as present,
                COALESCE(SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END), 0) as absent
               FROM Zhurnal 
               WHERE ID_Dytyny = ?";
if ($month) {
    $statsQuery .= " AND DATE_FORMAT(Data_Zapysu, '%Y-%m') = ?";
}
$stmt = $conn->prepare($statsQuery);
if ($month) {
    $stmt->bind_param("is", $idDytyny, $month);
} else {
    $stmt->bind_param("i", $idDytyny);
}
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Переконуємося що значення не NULL
$stats['total'] = intval($stats['total'] ?? 0);
$stats['present'] = intval($stats['present'] ?? 0);
$stats['absent'] = intval($stats['absent'] ?? 0);

function getSortUrl($field) {
    global $sortBy, $sortOrder, $month, $statusFilter;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if ($month) $params['month'] = $month;
    if ($statusFilter) $params['status'] = $statusFilter;
    return '?' . http_build_query($params);
}

function getSortIcon($field) {
    global $sortBy, $sortOrder;
    if ($sortBy !== $field) {
        return '<i class="fas fa-sort" style="color: #ccc;"></i>';
    }
    return $sortOrder === 'ASC' 
        ? '<i class="fas fa-sort-up" style="color: #667eea;"></i>'
        : '<i class="fas fa-sort-down" style="color: #667eea;"></i>';
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Історія відвідувань - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-history"></i> Історія відвідувань</h1>
        <a href="dashboard_parent.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Статистика -->
        <div style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-chart-bar"></i> Статистика
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 25px; background: #e7f3ff; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 42px; font-weight: bold; color: #0066cc; margin-bottom: 10px; min-height: 50px; display: flex; align-items: center; justify-content: center;">
                        <?php echo $stats['total']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666; font-weight: 500;">Всього записів</div>
                </div>
                <div style="text-align: center; padding: 25px; background: #d4edda; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 42px; font-weight: bold; color: #28a745; margin-bottom: 10px; min-height: 50px; display: flex; align-items: center; justify-content: center;">
                        <?php echo $stats['present']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666; font-weight: 500;">Днів було</div>
                </div>
                <div style="text-align: center; padding: 25px; background: #f8d7da; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 42px; font-weight: bold; color: #dc3545; margin-bottom: 10px; min-height: 50px; display: flex; align-items: center; justify-content: center;">
                        <?php echo $stats['absent']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666; font-weight: 500;">Днів не було</div>
                </div>
                <div style="text-align: center; padding: 25px; background: #fff3cd; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 42px; font-weight: bold; color: #856404; margin-bottom: 10px; min-height: 50px; display: flex; align-items: center; justify-content: center;">
                        <?php echo $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0; ?>%
                    </div>
                    <div style="font-size: 14px; color: #666; font-weight: 500;">Відвідуваність</div>
                </div>
            </div>
        </div>

        <!-- Фільтри -->
        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Місяць:</label>
                    <input type="month" name="month" value="<?php echo htmlspecialchars($month); ?>" 
                           style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Статус:</label>
                    <select name="status" style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="">Всі</option>
                        <option value="present" <?php echo $statusFilter == 'present' ? 'selected' : ''; ?>>Був</option>
                        <option value="absent" <?php echo $statusFilter == 'absent' ? 'selected' : ''; ?>>Не був</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-filter"></i> Застосувати
                    </button>
                    <?php if ($month != date('Y-m') || $statusFilter): ?>
                        <a href="attendance_history.php" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-times"></i> Очистити
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Таблиця записів -->
        <div style="background: white; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow: hidden;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-list"></i> Записи відвідуваності
                </h2>
            </div>
            <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 15px; text-align: left; font-weight: 600; color: #495057; border-bottom: 2px solid #dee2e6;">
                            <a href="<?php echo getSortUrl('Data_Zapysu'); ?>" style="color: #495057; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                                Дата <?php echo getSortIcon('Data_Zapysu'); ?>
                            </a>
                        </th>
                        <th style="padding: 15px; text-align: left; font-weight: 600; color: #495057; border-bottom: 2px solid #dee2e6;">
                            <a href="<?php echo getSortUrl('Status'); ?>" style="color: #495057; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                                Статус <?php echo getSortIcon('Status'); ?>
                            </a>
                        </th>
                        <th style="padding: 15px; text-align: left; font-weight: 600; color: #495057; border-bottom: 2px solid #dee2e6;">
                            <a href="<?php echo getSortUrl('Temperature'); ?>" style="color: #495057; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                                Температура <?php echo getSortIcon('Temperature'); ?>
                            </a>
                        </th>
                        <th style="padding: 15px; text-align: left; font-weight: 600; color: #495057; border-bottom: 2px solid #dee2e6;">Примітки</th>
                        <th style="padding: 15px; text-align: left; font-weight: 600; color: #495057; border-bottom: 2px solid #dee2e6;">Вихователь</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #e9ecef; transition: background 0.2s;">
                            <td style="padding: 15px; color: #212529;"><?php echo date('d.m.Y', strtotime($row['Data_Zapysu'])); ?></td>
                            <td style="padding: 15px;">
                                <span style="display: inline-block; padding: 6px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; <?php echo $row['Status'] == 'present' ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;'; ?>">
                                    <?php echo $row['Status'] == 'present' ? 'Був' : 'Не був'; ?>
                                </span>
                            </td>
                            <td style="padding: 15px; color: #212529;">
                                <?php if ($row['Temperature']): ?>
                                    <?php echo htmlspecialchars($row['Temperature']); ?>°C
                                <?php else: ?>
                                    <span style="color: #6c757d;">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 15px; color: #212529; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?php 
                                $notes = $row['Notes'] ?? $row['Prymitka'] ?? '-';
                                if ($notes !== '-') {
                                    echo htmlspecialchars(mb_substr($notes, 0, 50));
                                    if (mb_strlen($notes) > 50) echo '...';
                                } else {
                                    echo '<span style="color: #6c757d;">-</span>';
                                }
                                ?>
                            </td>
                            <td style="padding: 15px; color: #212529;"><?php echo htmlspecialchars($row['Teacher_Login'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="padding: 40px; text-align: center; color: #6c757d;">
                                <i class="fas fa-inbox" style="font-size: 48px; color: #dee2e6; margin-bottom: 15px; display: block;"></i>
                                Записи не знайдено
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</body>
</html>
