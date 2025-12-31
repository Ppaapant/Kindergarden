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

$selectedGroup = $_GET['group'] ?? ($teacherGroups[0]['ID_Grupy'] ?? '');
$year = intval($_GET['year'] ?? date('Y'));

// Загальна статистика по групі
$groupStats = [
    'total_children' => 0,
    'total_days' => 0,
    'total_present' => 0,
    'total_absent' => 0,
    'avg_attendance' => 0
];

if ($selectedGroup) {
    // Кількість дітей
    $result = dbQuery($conn, "SELECT COUNT(*) as count FROM Dity WHERE ID_Grupy = ?", "s", $selectedGroup);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $groupStats['total_children'] = $row['count'] ?? 0;
    }
    
    // Статистика за рік
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent
              FROM Zhurnal z
              JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny
              WHERE d.ID_Grupy = ? 
              AND YEAR(z.Data_Zapysu) = ?";
    $result = dbQuery($conn, $query, "si", $selectedGroup, $year);
    if ($result) {
        $stats = mysqli_fetch_assoc($result);
        $groupStats['total_days'] = $stats['total'] ?? 0;
        $groupStats['total_present'] = $stats['present'] ?? 0;
        $groupStats['total_absent'] = $stats['absent'] ?? 0;
        $groupStats['avg_attendance'] = $groupStats['total_days'] > 0 
            ? round(($groupStats['total_present'] / $groupStats['total_days']) * 100) 
            : 0;
    }
}

// Статистика по місяцях
$monthlyStats = [];
for ($m = 1; $m <= 12; $m++) {
    $month = sprintf('%04d-%02d', $year, $m);
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present
              FROM Zhurnal z
              JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny
              WHERE d.ID_Grupy = ? 
              AND DATE_FORMAT(z.Data_Zapysu, '%Y-%m') = ?";
    $result = dbQuery($conn, $query, "ss", $selectedGroup, $month);
    if ($result) {
        $stats = mysqli_fetch_assoc($result);
        $total = $stats['total'] ?? 0;
        $present = $stats['present'] ?? 0;
        $percentage = $total > 0 ? round(($present / $total) * 100) : 0;
        
        $monthlyStats[$m] = [
            'total' => $total,
            'present' => $present,
            'percentage' => $percentage
        ];
    } else {
        $monthlyStats[$m] = [
            'total' => 0,
            'present' => 0,
            'percentage' => 0
        ];
    }
}

$months = ['', 'Січень', 'Лютий', 'Березень', 'Квітень', 'Травень', 'Червень',
           'Липень', 'Серпень', 'Вересень', 'Жовтень', 'Листопад', 'Грудень'];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика відвідуваності - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/attendance_statistics.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-chart-line"></i> Статистика відвідуваності</h1>
            <div class="user-info">
                <a href="dashboard_teacher.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <h2>Фільтри</h2>
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Група</label>
                    <select name="group">
                        <?php foreach ($teacherGroups as $group): ?>
                        <option value="<?php echo htmlspecialchars($group['ID_Grupy']); ?>" <?php echo $selectedGroup == $group['ID_Grupy'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Рік</label>
                    <input type="number" name="year" value="<?php echo htmlspecialchars($year); ?>" min="2020" max="2030">
                </div>
                <button type="submit" class="btn-filter">Застосувати</button>
            </form>
        </div>

        <div class="section">
            <h2>Загальна статистика</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $groupStats['total_children']; ?></div>
                    <div class="stat-label">Дітей в групі</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $groupStats['total_days']; ?></div>
                    <div class="stat-label">Всього записів</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $groupStats['total_present']; ?></div>
                    <div class="stat-label">Днів було</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $groupStats['total_absent']; ?></div>
                    <div class="stat-label">Днів не було</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $groupStats['avg_attendance']; ?>%</div>
                    <div class="stat-label">Середня відвідуваність</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Статистика по місяцях (<?php echo $year; ?>)</h2>
            <?php for ($m = 1; $m <= 12; $m++): 
                $stats = $monthlyStats[$m];
                $progressClass = $stats['percentage'] >= 80 ? '' : ($stats['percentage'] >= 50 ? 'medium' : 'low');
            ?>
            <div class="month-item">
                <div class="month-name"><?php echo $months[$m]; ?></div>
                <div class="month-stats">
                    <span style="min-width: 100px;"><?php echo $stats['present']; ?>/<?php echo $stats['total']; ?></span>
                    <div class="progress-bar">
                        <div class="progress-fill <?php echo $progressClass; ?>" style="width: <?php echo $stats['percentage']; ?>%;"></div>
                    </div>
                    <span class="month-percentage"><?php echo $stats['percentage']; ?>%</span>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</body>
</html>
