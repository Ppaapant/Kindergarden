<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'];

// Позначити як прочитане
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notifId = (int)$_GET['mark_read'];
    mysqli_query($conn, "UPDATE Notifications SET Is_Read = 1 WHERE ID_Notification = $notifId AND ID_User = $userId");
    header("Location: notifications.php");
    exit();
}

// Позначити всі як прочитані
if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE Notifications SET Is_Read = 1 WHERE ID_User = $userId");
    header("Location: notifications.php");
    exit();
}

// Параметри фільтрації
$searchTerm = $_GET['search'] ?? '';
$filterRead = $_GET['read'] ?? '';
$filterType = $_GET['type'] ?? '';

// Отримуємо всі сповіщення
$query = "SELECT * FROM Notifications 
          WHERE ID_User = $userId";
          
if (!empty($searchTerm)) {
    $searchEscaped = mysqli_real_escape_string($conn, $searchTerm);
    $query .= " AND (Title LIKE '%$searchEscaped%' OR Message LIKE '%$searchEscaped%')";
}

if ($filterRead !== '') {
    $query .= " AND Is_Read = " . intval($filterRead);
}

if (!empty($filterType)) {
    $typeEscaped = mysqli_real_escape_string($conn, $filterType);
    $query .= " AND Type = '$typeEscaped'";
}

$query .= " ORDER BY Created_At DESC";
$result = mysqli_query($conn, $query);

// Підрахунок непрочитаних
$unreadQuery = "SELECT COUNT(*) as count FROM Notifications WHERE ID_User = $userId AND Is_Read = 0";
$unreadResult = mysqli_query($conn, $unreadQuery);
$unreadCount = mysqli_fetch_assoc($unreadResult)['count'];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сповіщення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/notifications.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-bell"></i> Мої сповіщення <?php if ($unreadCount > 0): ?><span class="badge-unread"><?php echo $unreadCount; ?></span><?php endif; ?></h1>
            <div class="user-info">
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <div class="section-header">
                <h2>Всі сповіщення</h2>
                <?php if ($unreadCount > 0): ?>
                <a href="?mark_all_read=1" class="btn-mark-all">Позначити всі як прочитані</a>
                <?php endif; ?>
            </div>
            
            <!-- Фільтри -->
            <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                <input type="text" name="search" placeholder="Пошук по назві, тексту..." 
                       value="<?php echo htmlspecialchars($searchTerm); ?>" 
                       style="flex: 1; min-width: 200px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <select name="read" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">Всі</option>
                    <option value="0" <?php echo $filterRead === '0' ? 'selected' : ''; ?>>Непрочитані</option>
                    <option value="1" <?php echo $filterRead === '1' ? 'selected' : ''; ?>>Прочитані</option>
                </select>
                <select name="type" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">Всі типи</option>
                    <option value="info" <?php echo $filterType === 'info' ? 'selected' : ''; ?>>Інформація</option>
                    <option value="warning" <?php echo $filterType === 'warning' ? 'selected' : ''; ?>>Попередження</option>
                    <option value="success" <?php echo $filterType === 'success' ? 'selected' : ''; ?>>Успіх</option>
                    <option value="error" <?php echo $filterType === 'error' ? 'selected' : ''; ?>>Помилка</option>
                </select>
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchTerm) || $filterRead !== '' || !empty($filterType)): ?>
                    <a href="notifications.php" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($notif = mysqli_fetch_assoc($result)): ?>
                <div class="notification-item <?php echo $notif['Is_Read'] ? '' : 'unread'; ?>">
                    <div class="notification-header">
                        <div>
                            <div class="notification-title"><?php echo htmlspecialchars($notif['Title']); ?></div>
                            <div class="notification-date"><?php echo date('d.m.Y H:i', strtotime($notif['Created_At'])); ?></div>
                        </div>
                    </div>
                    <div class="notification-message">
                        <?php echo nl2br(htmlspecialchars($notif['Message'])); ?>
                    </div>
                    <?php if (!$notif['Is_Read']): ?>
                    <div class="notification-actions">
                        <a href="?mark_read=<?php echo $notif['ID_Notification']; ?>" class="btn-mark-read">Позначити як прочитане</a>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-bell-slash"></i></div>
                    <h3>Немає сповіщень</h3>
                    <p>Ви ще не отримали жодних сповіщень</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

