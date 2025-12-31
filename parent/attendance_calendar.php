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

// Отримуємо місяць та рік з параметрів
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Отримуємо всі записи відвідуваності за місяць
$startDate = "$year-$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

$attendanceQuery = "SELECT Data_Zapysu, Status, Prymitka, Notes 
                    FROM Zhurnal 
                    WHERE ID_Dytyny = " . intval($idDytyny) . " 
                    AND Data_Zapysu >= '$startDate' 
                    AND Data_Zapysu <= '$endDate'
                    ORDER BY Data_Zapysu";
$attendanceResult = mysqli_query($conn, $attendanceQuery);

$attendanceData = [];
if ($attendanceResult) {
    while ($row = mysqli_fetch_assoc($attendanceResult)) {
        $day = date('j', strtotime($row['Data_Zapysu']));
        $attendanceData[$day] = $row;
    }
}

// Назви місяців
$months = ['', 'Січень', 'Лютий', 'Березень', 'Квітень', 'Травень', 'Червень',
           'Липень', 'Серпень', 'Вересень', 'Жовтень', 'Листопад', 'Грудень'];

// Перший день місяця та кількість днів
$firstDay = date('w', strtotime($startDate));
$firstDay = $firstDay == 0 ? 6 : $firstDay - 1; // Понеділок = 0
$daysInMonth = date('t', strtotime($startDate));

// Попередній та наступний місяць
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Календар відвідувань - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/attendance_calendar.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-calendar-alt"></i> Календар відвідувань</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></span>
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <div class="calendar-nav">
                <h3><?php echo $months[$month] . ' ' . $year; ?></h3>
                <div class="nav-buttons">
                    <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="nav-btn"><i class="fas fa-arrow-left"></i> Попередній</a>
                    <a href="?month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" class="nav-btn">Поточний місяць</a>
                    <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="nav-btn">Наступний →</a>
                </div>
            </div>

            <table class="calendar">
                <thead>
                    <tr>
                        <th>Пн</th>
                        <th>Вт</th>
                        <th>Ср</th>
                        <th>Чт</th>
                        <th>Пт</th>
                        <th>Сб</th>
                        <th>Нд</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $day = 1;
                    $currentDay = 1;
                    
                    for ($week = 0; $week < 6; $week++) {
                        echo '<tr>';
                        for ($dow = 0; $dow < 7; $dow++) {
                            if ($week == 0 && $dow < $firstDay) {
                                echo '<td class="other-month"></td>';
                            } elseif ($day > $daysInMonth) {
                                echo '<td class="other-month"></td>';
                            } else {
                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                $isWeekend = ($dow == 5 || $dow == 6);
                                $attendance = $attendanceData[$day] ?? null;
                                
                                echo '<td' . ($isWeekend ? ' style="background: #fff5f5;"' : '') . '>';
                                echo '<div class="day-number">' . $day . '</div>';
                                
                                if ($attendance) {
                                    $statusClass = $attendance['Status'] == 'present' ? 'status-present' : 'status-absent';
                                    $statusText = $attendance['Status'] == 'present' ? 'Був' : 'Не був';
                                    echo '<div class="day-status ' . $statusClass . '">' . $statusText . '</div>';
                                    if ($attendance['Prymitka']) {
                                        echo '<div style="font-size: 10px; color: #6c757d; margin-top: 3px;">' . htmlspecialchars(substr($attendance['Prymitka'], 0, 20)) . '</div>';
                                    }
                                } else {
                                    echo '<div class="day-status status-none">Немає запису</div>';
                                }
                                
                                echo '</td>';
                                $day++;
                            }
                        }
                        echo '</tr>';
                        if ($day > $daysInMonth) break;
                    }
                    ?>
                </tbody>
            </table>

            <div class="legend">
                <div class="legend-item">
                    <div class="legend-color status-present"></div>
                    <span>Був</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color status-absent"></div>
                    <span>Не був</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #fff5f5;"></div>
                    <span>Вихідний</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

