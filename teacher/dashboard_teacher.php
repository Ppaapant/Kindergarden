<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();
$idPersonalu = $_SESSION['id_personalu'];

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

// Якщо немає груп, отримуємо групу з Personal
if (empty($teacherGroups) && $idPersonalu) {
    // Спробуємо знайти групу через Personal (якщо є зв'язок)
    // Поки що просто показуємо всі групи
}

// Отримуємо дітей з груп викладача з інформацією про присутність сьогодні
$groupIds = array_column($teacherGroups, 'ID_Grupy');
$children = [];
$today = date('Y-m-d');

if (!empty($groupIds)) {
    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $types = str_repeat('s', count($groupIds));
    $query = "SELECT d.*, 
              z.Status as Today_Status
              FROM Dity d 
              LEFT JOIN Zhurnal z ON d.ID_Dytyny = z.ID_Dytyny AND z.Data_Zapysu = ?
              WHERE d.ID_Grupy IN ($placeholders) 
              ORDER BY d.Prizvyshche, d.Imya";
    $params = array_merge([$today], $groupIds);
    $types = 's' . $types;
    $result = dbQuery($conn, $query, $types, ...$params);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $children[] = $row;
        }
    }
}

// Статистика по групах
$groupStats = [];
$today = date('Y-m-d');
foreach ($teacherGroups as $group) {
    $groupId = $group['ID_Grupy'];
    
    $totalResult = dbQuery($conn, "SELECT COUNT(*) as count FROM Dity WHERE ID_Grupy = ?", "s", $groupId);
    $total = 0;
    if ($totalResult) {
        $row = mysqli_fetch_assoc($totalResult);
        $total = $row['count'] ?? 0;
    }
    
    $presentResult = dbQuery($conn, 
        "SELECT COUNT(*) as count FROM Zhurnal z 
         JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny 
         WHERE d.ID_Grupy = ? AND z.Data_Zapysu = ? AND z.Status = 'present'", 
        "ss", $groupId, $today);
    $present = 0;
    if ($presentResult) {
        $row = mysqli_fetch_assoc($presentResult);
        $present = $row['count'] ?? 0;
    }
    
    $groupStats[$groupId] = ['total' => $total, 'present' => $present];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кабінет викладача - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard_teacher.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-chalkboard-teacher"></i> Кабінет викладача</h1>
            <div class="user-info">
                <span>Вітаємо, <?php echo htmlspecialchars($_SESSION['user_login']); ?>!</span>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Статистика по групах -->
        <?php if (!empty($teacherGroups)): ?>
        <div class="stats-grid">
            <?php foreach ($teacherGroups as $group): 
                $stats = $groupStats[$group['ID_Grupy']] ?? ['total' => 0, 'present' => 0];
            ?>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['present']; ?>/<?php echo $stats['total']; ?></div>
                <div class="stat-label"><?php echo htmlspecialchars($group['Nazva_Grupy']); ?> (сьогодні)</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Меню функцій -->
        <div class="menu-grid">
            <div class="menu-card">
                <h3><i class="fas fa-clipboard-list"></i> Журнал відвідувань</h3>
                <a href="attendance_journal.php" class="menu-link"><i class="fas fa-check-circle"></i> Відмітити присутність</a>
                <a href="add_notes.php" class="menu-link"><i class="fas fa-sticky-note"></i> Додати примітки</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-child"></i> Мої діти</h3>
                <a href="view_my_children.php" class="menu-link"><i class="fas fa-list"></i> Список дітей</a>
                <a href="view_parents.php" class="menu-link"><i class="fas fa-address-book"></i> Контакти батьків</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-bell"></i> Сповіщення</h3>
                <a href="send_notification.php" class="menu-link"><i class="fas fa-paper-plane"></i> Відправити сповіщення</a>
                <a href="messages.php" class="menu-link"><i class="fas fa-envelope"></i> Повідомлення</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-calendar-alt"></i> Інформація</h3>
                <a href="view_events.php" class="menu-link"><i class="fas fa-calendar-check"></i> Календар подій</a>
                <a href="view_medical_records.php" class="menu-link"><i class="fas fa-heartbeat"></i> Медичні записи</a>
                <a href="view_menu.php" class="menu-link"><i class="fas fa-utensils"></i> Меню харчування</a>
            </div>

            <div class="menu-card">
                <h3><i class="fas fa-chart-bar"></i> Звіти</h3>
                <a href="attendance_statistics.php" class="menu-link"><i class="fas fa-chart-line"></i> Статистика відвідуваності</a>
            </div>
        </div>

        <!-- Діти в групах -->
        <?php if (!empty($children)): ?>
        <div class="section">
            <h2>Діти в моїх групах (<?php echo count($children); ?>)</h2>
            <div class="children-grid">
                <?php foreach ($children as $child): ?>
                <div class="child-card">
                    <div class="child-name">
                        <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?>
                        <?php if (isset($child['Today_Status'])): ?>
                            <?php if ($child['Today_Status'] == 'present'): ?>
                                <span class="status-badge badge-present" style="margin-left: 10px; font-size: 12px;"><i class="fas fa-check-circle"></i> Був сьогодні</span>
                            <?php elseif ($child['Today_Status'] == 'absent'): ?>
                                <span class="status-badge badge-absent" style="margin-left: 10px; font-size: 12px;"><i class="fas fa-times-circle"></i> Не був сьогодні</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="status-badge" style="margin-left: 10px; font-size: 12px; background: #6c757d; color: white;"><i class="fas fa-question-circle"></i> Не відмічено</span>
                        <?php endif; ?>
                    </div>
                    <div class="child-info"><i class="fas fa-id-card"></i> ID: <?php echo htmlspecialchars($child['ID_Dytyny']); ?></div>
                    <div class="child-info"><i class="fas fa-users"></i> Група: <?php echo htmlspecialchars($child['ID_Grupy']); ?></div>
                    <div class="child-info"><i class="fas fa-user-friends"></i> Батьки: <?php echo htmlspecialchars($child['Imya_Batkiv']); ?></div>
                    <div class="child-info"><i class="fas fa-phone"></i> Телефон: <?php echo htmlspecialchars($child['Telefon_Batkiv']); ?></div>
                    <div style="margin-top: 15px; display: flex; gap: 10px;">
                        <a href="child_details.php?id=<?php echo $child['ID_Dytyny']; ?>" class="btn-action" style="flex: 1; text-align: center;"><i class="fas fa-info-circle"></i> Деталі</a>
                        <a href="attendance_journal.php?group=<?php echo urlencode($child['ID_Grupy']); ?>&date=<?php echo date('Y-m-d'); ?>" class="btn-action" style="flex: 1; text-align: center; background: #28a745;"><i class="fas fa-check-circle"></i> Відмітити</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="section">
            <h2>У вас поки немає призначених груп</h2>
            <p>Зверніться до директора для призначення груп.</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

