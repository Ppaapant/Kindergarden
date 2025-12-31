<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Created_At';
$sortOrder = $_GET['order'] ?? 'DESC';
$searchTerm = $_GET['search'] ?? '';
$filterUser = $_GET['user'] ?? '';
$filterRead = $_GET['read'] ?? '';

// Валідація
$allowedSorts = ['ID_Notification', 'Created_At', 'Is_Read'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Created_At';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Видалення сповіщення
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notification'])) {
    $idNotification = intval($_POST['id_notification'] ?? 0);
    if ($idNotification) {
        $stmt = $conn->prepare("DELETE FROM Notifications WHERE ID_Notification = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idNotification);
            if ($stmt->execute()) {
                $success = 'Сповіщення успішно видалено';
            } else {
                $error = 'Помилка видалення: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Побудова запиту
$query = "SELECT n.*, u.Login, u.Role
          FROM Notifications n 
          LEFT JOIN Users u ON n.ID_User = u.ID_User 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (n.Title LIKE ? OR n.Message LIKE ? OR u.Login LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'sss';
}

if (!empty($filterUser)) {
    $query .= " AND n.ID_User = ?";
    $params[] = intval($filterUser);
    $types .= 'i';
}

if ($filterRead !== '') {
    $query .= " AND n.Is_Read = ?";
    $params[] = intval($filterRead);
    $types .= 'i';
}

$query .= " ORDER BY n.$sortBy $sortOrder";

// Виконання запиту - завжди використовуємо prepared statement
$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $notifications = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error;
    $notifications = false;
}

// Отримуємо користувачів для фільтра
$users = mysqli_query($conn, "SELECT ID_User, Login, Role FROM Users WHERE Is_Active = 1 ORDER BY Login");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterUser, $filterRead;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterUser)) $params['user'] = $filterUser;
    if ($filterRead !== '') $params['read'] = $filterRead;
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
    <title>Сповіщення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-bell"></i> Сповіщення</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри та пошук -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="user" class="select-input">
                        <option value="">Всі користувачі</option>
                        <?php 
                        mysqli_data_seek($users, 0);
                        while ($u = mysqli_fetch_assoc($users)): 
                            $selected = $filterUser == $u['ID_User'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $u['ID_User']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($u['Login'] . ' (' . $u['Role'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="read" class="select-input">
                        <option value="">Всі</option>
                        <option value="0" <?php echo $filterRead === '0' ? 'selected' : ''; ?>>Не прочитані</option>
                        <option value="1" <?php echo $filterRead === '1' ? 'selected' : ''; ?>>Прочитані</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterUser) || $filterRead !== ''): ?>
                    <a href="manage_notifications.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця сповіщень -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Notification'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Notification'); ?></a></th>
                        <th>Користувач</th>
                        <th>Заголовок</th>
                        <th>Повідомлення</th>
                        <th><a href="<?php echo getSortUrl('Created_At'); ?>" class="sort-link">Дата <?php echo getSortIcon('Created_At'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Is_Read'); ?>" class="sort-link">Статус <?php echo getSortIcon('Is_Read'); ?></a></th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($notifications && mysqli_num_rows($notifications) > 0): ?>
                        <?php while ($n = mysqli_fetch_assoc($notifications)): ?>
                        <tr>
                            <td><?php echo $n['ID_Notification']; ?></td>
                            <td><?php echo htmlspecialchars($n['Login'] ?? 'ID: ' . $n['ID_User']); ?> 
                                <small>(<?php echo htmlspecialchars($n['Role'] ?? '-'); ?>)</small></td>
                            <td><?php echo htmlspecialchars($n['Title']); ?></td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(mb_substr($n['Message'], 0, 100)); ?>
                                <?php if (mb_strlen($n['Message']) > 100): ?>...<?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($n['Created_At']); ?></td>
                            <td>
                                <?php if ($n['Is_Read']): ?>
                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Прочитано</span>
                                <?php else: ?>
                                    <span style="color: #ffc107;"><i class="fas fa-clock"></i> Не прочитано</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити сповіщення?');">
                                    <input type="hidden" name="id_notification" value="<?php echo $n['ID_Notification']; ?>">
                                    <button type="submit" name="delete_notification" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Сповіщень не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

