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

// Фільтр по місяцю
$selectedMonth = $_GET['month'] ?? date('Y-m');

// Статистика за місяць
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent,
    AVG(CASE WHEN Status = 'present' AND Temperature IS NOT NULL THEN Temperature ELSE NULL END) as avg_temp
    FROM Zhurnal 
    WHERE ID_Dytyny = ? AND DATE_FORMAT(Data_Zapysu, '%Y-%m') = ?");
$stmt->bind_param("is", $idDytyny, $selectedMonth);
$stmt->execute();
$monthStats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Статистика за весь період
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM Zhurnal 
    WHERE ID_Dytyny = ?");
$stmt->bind_param("i", $idDytyny);
$stmt->execute();
$allTimeStats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Статистика по місяцях
$stmt = $conn->prepare("SELECT 
    DATE_FORMAT(Data_Zapysu, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present
    FROM Zhurnal 
    WHERE ID_Dytyny = ?
    GROUP BY DATE_FORMAT(Data_Zapysu, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12");
$stmt->bind_param("i", $idDytyny);
$stmt->execute();
$monthlyStats = $stmt->get_result();

// Останні записи
$stmt = $conn->prepare("SELECT * FROM Zhurnal WHERE ID_Dytyny = ? ORDER BY Data_Zapysu DESC LIMIT 10");
$stmt->bind_param("i", $idDytyny);
$stmt->execute();
$recentRecords = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Детальна статистика - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-line"></i> Детальна статистика</h1>
        <a href="dashboard_parent.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Профіль дитини -->
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 15px; color: #333;">
                <i class="fas fa-child"></i> <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?>
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div><strong>Група:</strong> <?php echo htmlspecialchars($child['Nazva_Grupy'] ?? '-'); ?></div>
                <div><strong>Дата народження:</strong> <?php echo htmlspecialchars($child['Data_Narodzhennya']); ?></div>
                <div><strong>Дата вступу:</strong> <?php echo htmlspecialchars($child['Data_Vstupu']); ?></div>
            </div>
        </div>

        <!-- Фільтр по місяцю -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Місяць:</label>
                    <input type="month" name="month" value="<?php echo htmlspecialchars($selectedMonth); ?>" 
                           onchange="this.form.submit()" class="search-input">
                </div>
            </form>
        </div>

        <!-- Статистика за місяць -->
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-calendar-alt"></i> Статистика за <?php echo date('F Y', strtotime($selectedMonth . '-01')); ?>
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #0066cc; margin-bottom: 10px;">
                        <?php echo $monthStats['total']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Всього днів</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #28a745; margin-bottom: 10px;">
                        <?php echo $monthStats['present']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Днів було</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #dc3545; margin-bottom: 10px;">
                        <?php echo $monthStats['absent']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Днів не було</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #856404; margin-bottom: 10px;">
                        <?php echo $monthStats['total'] > 0 ? round(($monthStats['present'] / $monthStats['total']) * 100, 1) : 0; ?>%
                    </div>
                    <div style="font-size: 14px; color: #666;">Відвідуваність</div>
                </div>
                <?php if ($monthStats['avg_temp']): ?>
                <div style="text-align: center; padding: 20px; background: #d1ecf1; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #0c5460; margin-bottom: 10px;">
                        <?php echo round($monthStats['avg_temp'], 1); ?>°C
                    </div>
                    <div style="font-size: 14px; color: #666;">Середня температура</div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Статистика за весь період -->
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-chart-bar"></i> Статистика за весь період
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #0066cc; margin-bottom: 10px;">
                        <?php echo $allTimeStats['total']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Всього записів</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #28a745; margin-bottom: 10px;">
                        <?php echo $allTimeStats['present']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Днів було</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #dc3545; margin-bottom: 10px;">
                        <?php echo $allTimeStats['absent']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Днів не було</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #856404; margin-bottom: 10px;">
                        <?php echo $allTimeStats['total'] > 0 ? round(($allTimeStats['present'] / $allTimeStats['total']) * 100, 1) : 0; ?>%
                    </div>
                    <div style="font-size: 14px; color: #666;">Загальна відвідуваність</div>
                </div>
            </div>
        </div>

        <!-- Статистика по місяцях -->
        <?php if ($monthlyStats && mysqli_num_rows($monthlyStats) > 0): ?>
        <div class="table-wrapper" style="margin-bottom: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-chart-area"></i> Відвідуваність по місяцях</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Місяць</th>
                        <th>Всього днів</th>
                        <th>Днів було</th>
                        <th>Відвідуваність</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($monthlyStats, 0);
                    while ($row = $monthlyStats->fetch_assoc()): 
                        $monthName = date('F Y', strtotime($row['month'] . '-01'));
                        $percentage = $row['total'] > 0 ? round(($row['present'] / $row['total']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($monthName); ?></td>
                        <td><?php echo $row['total']; ?></td>
                        <td><?php echo $row['present']; ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="flex: 1; background: #e9ecef; border-radius: 10px; height: 20px; overflow: hidden;">
                                    <div style="background: <?php echo $percentage >= 90 ? '#28a745' : ($percentage >= 70 ? '#ffc107' : '#dc3545'); ?>; 
                                                height: 100%; width: <?php echo $percentage; ?>%; 
                                                display: flex; align-items: center; justify-content: center; 
                                                color: white; font-size: 12px; font-weight: 600;">
                                        <?php echo $percentage; ?>%
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Останні записи -->
        <?php if ($recentRecords && mysqli_num_rows($recentRecords) > 0): ?>
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-history"></i> Останні записи</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Температура</th>
                        <th>Примітки</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($record = $recentRecords->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d.m.Y', strtotime($record['Data_Zapysu'])); ?></td>
                        <td>
                            <span class="badge <?php echo $record['Status'] == 'present' ? 'badge-present' : 'badge-absent'; ?>">
                                <?php echo $record['Status'] == 'present' ? 'Був' : 'Не був'; ?>
                            </span>
                        </td>
                        <td><?php echo $record['Temperature'] ? htmlspecialchars($record['Temperature']) . '°C' : '-'; ?></td>
                        <td><?php echo htmlspecialchars(mb_substr($record['Notes'] ?? '-', 0, 50)); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

