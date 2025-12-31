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
            body {
                font-family: Arial, sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                background: #f5f5f5;
            }
            .error-container {
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                text-align: center;
                max-width: 500px;
            }
            .error-icon {
                font-size: 64px;
                color: #dc3545;
                margin-bottom: 20px;
            }
            .error-title {
                font-size: 24px;
                color: #333;
                margin-bottom: 15px;
            }
            .error-message {
                color: #666;
                margin-bottom: 30px;
                line-height: 1.6;
            }
            .btn-back {
                display: inline-block;
                padding: 12px 30px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 8px;
                font-weight: 500;
                transition: background 0.3s;
            }
            .btn-back:hover {
                background: #5568d3;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h1 class="error-title">Дані про дитину не знайдено</h1>
            <p class="error-message">
                На жаль, не вдалося знайти дані про дитину, пов'язану з вашим обліковим записом.<br>
                Будь ласка, зверніться до адміністратора для вирішення цієї проблеми.
            </p>
            <a href="../common/logout.php" class="btn-back">
                <i class="fas fa-sign-out-alt"></i> Вийти з системи
            </a>
            <a href="../common/login.php" class="btn-back" style="background: #6c757d;">
                <i class="fas fa-home"></i> На головну
            </a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Статистика відвідуваності за місяць
$currentMonth = date('Y-m');
$attendanceStats = [
    'total_days' => 0,
    'present_days' => 0,
    'absent_days' => 0,
    'percentage' => 0
];

$query = "SELECT COUNT(*) as count FROM Zhurnal 
          WHERE ID_Dytyny = " . intval($idDytyny) . " 
          AND DATE_FORMAT(Data_Zapysu, '%Y-%m') = '$currentMonth'";
$result = mysqli_query($conn, $query);
$attendanceStats['total_days'] = mysqli_fetch_assoc($result)['count'];

$query = "SELECT COUNT(*) as count FROM Zhurnal 
          WHERE ID_Dytyny = " . intval($idDytyny) . " 
          AND DATE_FORMAT(Data_Zapysu, '%Y-%m') = '$currentMonth'
          AND Status = 'present'";
$result = mysqli_query($conn, $query);
$attendanceStats['present_days'] = mysqli_fetch_assoc($result)['count'];

$attendanceStats['absent_days'] = $attendanceStats['total_days'] - $attendanceStats['present_days'];
$attendanceStats['percentage'] = $attendanceStats['total_days'] > 0 
    ? round(($attendanceStats['present_days'] / $attendanceStats['total_days']) * 100) 
    : 0;

// Статус сьогодні
$today = date('Y-m-d');
$todayResult = dbQuery($conn, 
    "SELECT Status, Temperature, Reason_Absence, Notes 
     FROM Zhurnal 
     WHERE ID_Dytyny = ? AND Data_Zapysu = ? 
     LIMIT 1", 
    "is", intval($idDytyny), $today);
$todayStatus = null;
if ($todayResult && mysqli_num_rows($todayResult) > 0) {
    $todayStatus = mysqli_fetch_assoc($todayResult);
}

// Останні записи в журналі
$recentJournal = mysqli_query($conn, 
    "SELECT * FROM Zhurnal 
     WHERE ID_Dytyny = " . intval($idDytyny) . " 
     ORDER BY Data_Zapysu DESC 
     LIMIT 10");

// Останні сповіщення
$recentNotifications = mysqli_query($conn, 
    "SELECT * FROM Notifications 
     WHERE ID_User = $userId 
     ORDER BY Created_At DESC 
     LIMIT 5");

// Останні повідомлення
$recentMessages = mysqli_query($conn, 
    "SELECT m.*, u.Login as From_User 
     FROM Messages m 
     JOIN Users u ON m.ID_From_User = u.ID_User 
     WHERE m.ID_To_User = $userId 
     ORDER BY m.Created_At DESC 
     LIMIT 5");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кабінет батьків - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard_parent.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-users"></i> Кабінет батьків</h1>
            <div class="user-info">
                <span>Вітаємо, <?php echo htmlspecialchars($_SESSION['user_login']); ?>!</span>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Профіль дитини -->
        <div class="child-profile">
            <div class="child-avatar"><i class="fas fa-child"></i></div>
            <div class="child-info">
                <h2><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></h2>
                <div class="child-details">
                    <div class="detail-item">
                        <span class="detail-label">Група:</span> <?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy']); ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Дата народження:</span> <?php echo htmlspecialchars($child['Data_Narodzhennya']); ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Дата вступу:</span> <?php echo htmlspecialchars($child['Data_Vstupu']); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Статус сьогодні -->
        <?php if ($todayStatus): ?>
        <div class="section">
            <h2>Статус сьогодні (<?php echo date('d.m.Y'); ?>)</h2>
            <div class="today-status-card" style="background: <?php echo $todayStatus['Status'] == 'present' ? '#d4edda' : '#f8d7da'; ?>; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                    <?php if ($todayStatus['Status'] == 'present'): ?>
                        <i class="fas fa-check-circle" style="font-size: 32px; color: #28a745;"></i>
                        <span style="font-size: 20px; font-weight: bold; color: #28a745;">Дитина була присутня</span>
                    <?php else: ?>
                        <i class="fas fa-times-circle" style="font-size: 32px; color: #dc3545;"></i>
                        <span style="font-size: 20px; font-weight: bold; color: #dc3545;">Дитина була відсутня</span>
                    <?php endif; ?>
                </div>
                <?php if ($todayStatus['Temperature']): ?>
                    <div style="margin-top: 10px;"><strong>Температура:</strong> <?php echo htmlspecialchars($todayStatus['Temperature']); ?>°C</div>
                <?php endif; ?>
                <?php if ($todayStatus['Reason_Absence']): ?>
                    <div style="margin-top: 10px;"><strong>Причина відсутності:</strong> <?php echo htmlspecialchars($todayStatus['Reason_Absence']); ?></div>
                <?php endif; ?>
                <?php if ($todayStatus['Notes']): ?>
                    <div style="margin-top: 10px;"><strong>Примітки:</strong> <?php echo htmlspecialchars($todayStatus['Notes']); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Статистика -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $attendanceStats['percentage']; ?>%</div>
                <div class="stat-label">Відвідуваність за місяць</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $attendanceStats['present_days']; ?></div>
                <div class="stat-label">Днів було</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $attendanceStats['absent_days']; ?></div>
                <div class="stat-label">Днів не було</div>
            </div>
        </div>

        <!-- Меню функцій -->
        <div class="menu-grid">
            <div class="menu-card">
                <h3><i class="fas fa-calendar-alt"></i> Відвідуваність</h3>
                <a href="attendance_calendar.php" class="menu-link"><i class="fas fa-calendar"></i> Календар відвідувань</a>
                <a href="attendance_history.php" class="menu-link"><i class="fas fa-history"></i> Історія відвідувань</a>
                <a href="view_statistics.php" class="menu-link"><i class="fas fa-chart-line"></i> Детальна статистика</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-bell"></i> Сповіщення</h3>
                <a href="notifications.php" class="menu-link"><i class="fas fa-bell"></i> Мої сповіщення</a>
                <a href="messages.php" class="menu-link"><i class="fas fa-envelope"></i> Повідомлення</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-info-circle"></i> Інформація</h3>
                <a href="view_events.php" class="menu-link"><i class="fas fa-calendar-alt"></i> Календар подій</a>
                <a href="child_notes.php" class="menu-link"><i class="fas fa-sticky-note"></i> Примітки викладача</a>
                <a href="medical_records.php" class="menu-link"><i class="fas fa-heartbeat"></i> Медичні записи</a>
                <a href="menu_view.php" class="menu-link"><i class="fas fa-utensils"></i> Меню харчування</a>
            </div>
        </div>

        <!-- Останні записи в журналі -->
        <div class="section">
            <h2>Останні записи в журналі</h2>
            <table>
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Примітка</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($record = mysqli_fetch_assoc($recentJournal)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($record['Data_Zapysu']); ?></td>
                        <td>
                            <span class="badge <?php echo $record['Status'] === 'present' ? 'badge-present' : 'badge-absent'; ?>">
                                <?php echo $record['Status'] === 'present' ? 'Був' : 'Не був'; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($record['Prymitka'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Останні сповіщення -->
        <?php if (mysqli_num_rows($recentNotifications) > 0): ?>
        <div class="section">
            <h2>Останні сповіщення</h2>
            <table>
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Тема</th>
                        <th>Повідомлення</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($notif = mysqli_fetch_assoc($recentNotifications)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($notif['Created_At']); ?></td>
                        <td><?php echo htmlspecialchars($notif['Title']); ?></td>
                        <td><?php echo htmlspecialchars($notif['Message']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

