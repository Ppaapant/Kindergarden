<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$userId = getUserId();

// Статистика
$stats = [
    'total_children' => 0,
    'total_teachers' => 0,
    'total_groups' => 0,
    'total_parents' => 0,
    'attendance_today' => 0
];

// Загальна кількість дітей
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM Dity");
$stats['total_children'] = mysqli_fetch_assoc($result)['count'];

// Кількість вихователів
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM Users WHERE Role = 'teacher' AND Is_Active = 1");
$stats['total_teachers'] = mysqli_fetch_assoc($result)['count'];

// Кількість груп
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM Grupy");
$stats['total_groups'] = mysqli_fetch_assoc($result)['count'];

// Кількість батьків
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM Users WHERE Role = 'parent' AND Is_Active = 1");
$stats['total_parents'] = mysqli_fetch_assoc($result)['count'];

// Відвідуваність сьогодні
$today = date('Y-m-d');
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM Zhurnal WHERE Data_Zapysu = '$today' AND Status = 'present'");
$stats['attendance_today'] = mysqli_fetch_assoc($result)['count'];

// Останні дії (з назвою групи)
$recent_children = mysqli_query($conn, 
    "SELECT d.*, g.Nazva_Grupy 
     FROM Dity d 
     LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
     ORDER BY d.Data_Vstupu DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кабінет директора - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard_director.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-user-tie"></i> Кабінет директора</h1>
            <div class="user-info">
                <span>Вітаємо, <?php echo htmlspecialchars($_SESSION['user_login']); ?>!</span>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Статистика -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_children']; ?></div>
                <div class="stat-label">Всього дітей</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_teachers']; ?></div>
                <div class="stat-label">Вихователів</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_groups']; ?></div>
                <div class="stat-label">Груп</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_parents']; ?></div>
                <div class="stat-label">Батьків</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['attendance_today']; ?></div>
                <div class="stat-label">Відвідувань сьогодні</div>
            </div>
        </div>

        <!-- Меню функцій -->
        <div class="menu-grid">
            <div class="menu-card">
                <h3><i class="fas fa-child"></i> Управління дітьми</h3>
                <a href="manage_children.php" class="menu-link"><i class="fas fa-list"></i> Перегляд дітей</a>
                <a href="search_children.php" class="menu-link"><i class="fas fa-search"></i> Знайти дитину</a>
                <a href="form_add_child.html" class="menu-link"><i class="fas fa-plus-circle"></i> Додати дитину</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-users"></i> Управління персоналом</h3>
                <a href="manage_personnel.php" class="menu-link"><i class="fas fa-users"></i> Персонал</a>
                <a href="manage_teachers.php" class="menu-link"><i class="fas fa-chalkboard-teacher"></i> Вихователі</a>
                <a href="manage_users.php" class="menu-link"><i class="fas fa-user-cog"></i> Користувачі</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-chart-bar"></i> Звіти та статистика</h3>
                <a href="view_statistics.php" class="menu-link"><i class="fas fa-chart-line"></i> Детальна статистика</a>
                <a href="statistics.php" class="menu-link"><i class="fas fa-chart-pie"></i> Статистика</a>
                <a href="attendance_report.php" class="menu-link"><i class="fas fa-calendar-check"></i> Відвідуваність</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-cog"></i> Налаштування</h3>
                <a href="manage_groups.php" class="menu-link"><i class="fas fa-layer-group"></i> Управління групами</a>
                <a href="manage_positions.php" class="menu-link"><i class="fas fa-briefcase"></i> Посади</a>
                <a href="manage_events.php" class="menu-link"><i class="fas fa-calendar-alt"></i> Календар подій</a>
                <a href="manage_menu.php" class="menu-link"><i class="fas fa-utensils"></i> Меню харчування</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-database"></i> Довідник</h3>
                <a href="database_reference.php" class="menu-link"><i class="fas fa-book"></i> Довідник бази даних</a>
                <a href="data_query.php" class="menu-link"><i class="fas fa-search"></i> Вибірка по таблицям</a>
                <a href="view_statistics.php" class="menu-link"><i class="fas fa-chart-bar"></i> Статистика</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-clipboard-list"></i> Журнал відвідувань</h3>
                <a href="attendance_journal.php" class="menu-link"><i class="fas fa-check-circle"></i> Відмітити присутність</a>
                <a href="add_notes.php" class="menu-link"><i class="fas fa-sticky-note"></i> Додати примітки</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-bell"></i> Сповіщення та повідомлення</h3>
                <a href="send_notification.php" class="menu-link"><i class="fas fa-paper-plane"></i> Відправити сповіщення</a>
                <a href="send_message.php" class="menu-link"><i class="fas fa-envelope"></i> Відправити повідомлення</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-database"></i> Додаткові дані</h3>
                <a href="manage_attendance.php" class="menu-link"><i class="fas fa-calendar-check"></i> Журнал відвідуваності</a>
                <a href="manage_medical.php" class="menu-link"><i class="fas fa-heartbeat"></i> Медичні записи</a>
                <a href="manage_messages.php" class="menu-link"><i class="fas fa-envelope"></i> Повідомлення</a>
                <a href="manage_notifications.php" class="menu-link"><i class="fas fa-bell"></i> Сповіщення</a>
                <a href="manage_sessions.php" class="menu-link"><i class="fas fa-key"></i> Сесії</a>
            </div>
        </div>

        <!-- Останні додані діти -->
        <div class="section">
            <h2>Останні додані діти</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ПІБ</th>
                        <th>Група</th>
                        <th>Дата вступу</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($child = mysqli_fetch_assoc($recent_children)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($child['ID_Dytyny']); ?></td>
                        <td><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></td>
                        <td><?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($child['Data_Vstupu']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

