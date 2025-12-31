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
$filterUser = $_GET['user'] ?? '';

// Валідація
$allowedSorts = ['ID_Session', 'Created_At', 'Expires_At'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Created_At';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Видалення сесії
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_session'])) {
    $idSession = intval($_POST['id_session'] ?? 0);
    if ($idSession) {
        $stmt = $conn->prepare("DELETE FROM Sessions WHERE ID_Session = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idSession);
            if ($stmt->execute()) {
                $success = 'Сесію успішно видалено';
            } else {
                $error = 'Помилка видалення: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Очищення прострочених сесій
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cleanup_expired'])) {
    $stmt = $conn->prepare("DELETE FROM Sessions WHERE Expires_At < NOW()");
    if ($stmt) {
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
        $success = "Видалено $deleted прострочених сесій";
    }
}

// Побудова запиту
$query = "SELECT s.*, u.Login, u.Role 
          FROM Sessions s 
          LEFT JOIN Users u ON s.ID_User = u.ID_User 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($filterUser)) {
    $query .= " AND s.ID_User = ?";
    $params[] = intval($filterUser);
    $types .= 'i';
}

$query .= " ORDER BY s.$sortBy $sortOrder LIMIT 500";

// Виконання запиту - завжди використовуємо prepared statement
// Безпечне сортування
$safeSortBy = in_array($sortBy, ['ID_Session', 'Created_At', 'Expires_At']) ? $sortBy : 'Created_At';
$safeSortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
$query = str_replace("ORDER BY s.$sortBy $sortOrder", "ORDER BY s.$safeSortBy $safeSortOrder", $query);

$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $sessions = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error;
    $sessions = false;
}

// Отримуємо користувачів для фільтра
$users = mysqli_query($conn, "SELECT ID_User, Login, Role FROM Users WHERE Is_Active = 1 ORDER BY Login");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $filterUser;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($filterUser)) $params['user'] = $filterUser;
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
    <title>Сесії користувачів - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-key"></i> Сесії користувачів</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри та дії -->
        <div class="control-panel">
            <form method="GET" class="filters">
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
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Фільтрувати</button>
                <?php if (!empty($filterUser)): ?>
                    <a href="manage_sessions.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
            <form method="POST" style="display: inline; margin-left: 10px;">
                <button type="submit" name="cleanup_expired" class="btn btn-secondary" 
                        onclick="return confirm('Видалити всі прострочені сесії?');">
                    <i class="fas fa-broom"></i> Очистити прострочені
                </button>
            </form>
        </div>

        <!-- Таблиця сесій -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Session'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Session'); ?></a></th>
                        <th>Користувач</th>
                        <th>Токен</th>
                        <th><a href="<?php echo getSortUrl('Created_At'); ?>" class="sort-link">Створено <?php echo getSortIcon('Created_At'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Expires_At'); ?>" class="sort-link">Закінчується <?php echo getSortIcon('Expires_At'); ?></a></th>
                        <th>Статус</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sessions && mysqli_num_rows($sessions) > 0): ?>
                        <?php while ($s = mysqli_fetch_assoc($sessions)): 
                            $isExpired = strtotime($s['Expires_At']) < time();
                        ?>
                        <tr>
                            <td><?php echo $s['ID_Session']; ?></td>
                            <td><?php echo htmlspecialchars($s['Login'] ?? 'ID: ' . $s['ID_User']); ?> 
                                <small>(<?php echo htmlspecialchars($s['Role'] ?? '-'); ?>)</small></td>
                            <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; font-family: monospace; font-size: 12px;">
                                <?php echo htmlspecialchars(mb_substr($s['Token'], 0, 30)); ?>...
                            </td>
                            <td><?php echo htmlspecialchars($s['Created_At']); ?></td>
                            <td><?php echo htmlspecialchars($s['Expires_At']); ?></td>
                            <td>
                                <?php if ($isExpired): ?>
                                    <span style="color: #dc3545;"><i class="fas fa-clock"></i> Прострочена</span>
                                <?php else: ?>
                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Активна</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити сесію?');">
                                    <input type="hidden" name="id_session" value="<?php echo $s['ID_Session']; ?>">
                                    <button type="submit" name="delete_session" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Сесій не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

