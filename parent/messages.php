<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Created_At';
$sortOrder = $_GET['order'] ?? 'DESC';
$filterRead = $_GET['read'] ?? '';
$searchTerm = $_GET['search'] ?? '';

$allowedSorts = ['Created_At', 'From_User', 'Subject'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Created_At';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Позначити як прочитане
if (isset($_GET['mark_read'])) {
    $msgId = intval($_GET['mark_read']);
    if ($msgId > 0) {
        $stmt = $conn->prepare("UPDATE Messages SET Is_Read = 1 WHERE ID_Message = ? AND ID_To_User = ?");
        $stmt->bind_param("ii", $msgId, $userId);
        $stmt->execute();
        $stmt->close();
        header("Location: messages.php");
        exit();
    }
}

// Формуємо запит
$query = "SELECT m.*, u_from.Login as From_User, u_from.Role as From_Role
          FROM Messages m
          JOIN Users u_from ON m.ID_From_User = u_from.ID_User
          WHERE m.ID_To_User = ?";
$params = [$userId];
$types = 'i';

if ($filterRead !== '') {
    $query .= " AND m.Is_Read = ?";
    $params[] = intval($filterRead);
    $types .= 'i';
}

if (!empty($searchTerm)) {
    $query .= " AND (m.Subject LIKE ? OR m.Message LIKE ? OR u_from.Login LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'sss';
}

// Сортування
$orderField = ($sortBy === 'From_User') ? 'u_from.Login' : 'm.' . $sortBy;
$query .= " ORDER BY $orderField $sortOrder";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Підрахунок непрочитаних
$unreadStmt = $conn->prepare("SELECT COUNT(*) as count FROM Messages WHERE ID_To_User = ? AND (Is_Read = 0 OR Is_Read IS NULL)");
$unreadStmt->bind_param("i", $userId);
$unreadStmt->execute();
$unreadResult = $unreadStmt->get_result();
$unreadCount = $unreadResult->fetch_assoc()['count'] ?? 0;
$unreadStmt->close();

function getSortUrl($field) {
    global $sortBy, $sortOrder, $filterRead, $searchTerm;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if ($filterRead !== '') $params['read'] = $filterRead;
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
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
    <title>Повідомлення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1>
            <i class="fas fa-envelope"></i> Повідомлення 
            <?php if ($unreadCount > 0): ?>
                <span style="background: #dc3545; color: white; padding: 4px 10px; border-radius: 12px; font-size: 14px; margin-left: 10px;">
                    <?php echo $unreadCount; ?> непрочитаних
                </span>
            <?php endif; ?>
        </h1>
        <a href="dashboard_parent.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по темі, тексту..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="read" class="select-input">
                        <option value="">Всі повідомлення</option>
                        <option value="0" <?php echo $filterRead === '0' ? 'selected' : ''; ?>>Непрочитані</option>
                        <option value="1" <?php echo $filterRead === '1' ? 'selected' : ''; ?>>Прочитані</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || $filterRead !== ''): ?>
                    <a href="messages.php" class="btn btn-secondary"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця повідомлень -->
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-list"></i> Всі повідомлення
                </h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Created_At'); ?>" class="sort-link">
                            Дата <?php echo getSortIcon('Created_At'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('From_User'); ?>" class="sort-link">
                            Від кого <?php echo getSortIcon('From_User'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Subject'); ?>" class="sort-link">
                            Тема <?php echo getSortIcon('Subject'); ?>
                        </a></th>
                        <th>Повідомлення</th>
                        <th>Статус</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($msg = $result->fetch_assoc()): 
                            $isRead = isset($msg['Is_Read']) && $msg['Is_Read'] == 1;
                            $roleNames = ['director' => 'Директор', 'teacher' => 'Вихователь', 'parent' => 'Батько'];
                        ?>
                        <tr style="<?php echo !$isRead ? 'background: #fff3cd; font-weight: 600;' : ''; ?>">
                            <td><?php echo date('d.m.Y H:i', strtotime($msg['Created_At'])); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($msg['From_User'] ?? 'Невідомо'); ?></div>
                                <small style="color: #6c757d;">
                                    <?php echo $roleNames[$msg['From_Role'] ?? ''] ?? 'Невідомо'; ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($msg['Subject'] ?? '-'); ?></td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                <?php 
                                $messageText = $msg['Message'] ?? '';
                                echo htmlspecialchars(mb_substr($messageText, 0, 80));
                                if (mb_strlen($messageText) > 80) echo '...';
                                ?>
                            </td>
                            <td>
                                <?php if ($isRead): ?>
                                    <span class="badge" style="background: #28a745;">Прочитано</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #dc3545;">Непрочитано</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <?php if (!$isRead): ?>
                                    <a href="?mark_read=<?php echo intval($msg['ID_Message']); ?>" 
                                       class="btn-action btn-edit" title="Позначити як прочитане">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">Повідомлень не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
