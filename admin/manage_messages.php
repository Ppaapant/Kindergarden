<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Перевірка чи існує таблиця Messages
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'Messages'");
if (mysqli_num_rows($tableCheck) == 0) {
    // Створюємо таблицю якщо її немає
    $createTable = "CREATE TABLE IF NOT EXISTS Messages (
        ID_Message INT PRIMARY KEY AUTO_INCREMENT,
        ID_From_User INT NOT NULL,
        ID_To_User INT NOT NULL,
        Subject VARCHAR(255),
        Message TEXT NOT NULL,
        Is_Read BOOLEAN DEFAULT FALSE,
        Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_to_user (ID_To_User, Is_Read),
        INDEX idx_from_user (ID_From_User),
        INDEX idx_created (Created_At)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    mysqli_query($conn, $createTable);
}

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Created_At';
$sortOrder = $_GET['order'] ?? 'DESC';
$searchTerm = $_GET['search'] ?? '';
$filterFrom = $_GET['from'] ?? '';
$filterTo = $_GET['to'] ?? '';

// Валідація - використовуємо тільки поля, які точно існують
$allowedSorts = ['Created_At', 'Is_Read'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Created_At';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Видалення повідомлення
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $idMessage = intval($_POST['id_message'] ?? 0);
    if ($idMessage) {
        $stmt = $conn->prepare("DELETE FROM Messages WHERE ID_Message = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idMessage);
            if ($stmt->execute()) {
                $success = 'Повідомлення успішно видалено';
            } else {
                $error = 'Помилка видалення: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Побудова запиту
$query = "SELECT m.ID_Message, m.ID_From_User, m.ID_To_User, m.Subject, m.Message, m.Is_Read, m.Created_At,
          uf.Login as From_Login, uf.Role as From_Role,
          ut.Login as To_Login, ut.Role as To_Role
          FROM Messages m 
          LEFT JOIN Users uf ON m.ID_From_User = uf.ID_User 
          LEFT JOIN Users ut ON m.ID_To_User = ut.ID_User 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (m.Message LIKE ? OR m.Subject LIKE ? OR uf.Login LIKE ? OR ut.Login LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ssss';
}

if (!empty($filterFrom)) {
    $query .= " AND m.ID_From_User = ?";
    $params[] = intval($filterFrom);
    $types .= 'i';
}

if (!empty($filterTo)) {
    $query .= " AND m.ID_To_User = ?";
    $params[] = intval($filterTo);
    $types .= 'i';
}

// Безпечне сортування - використовуємо тільки перевірені поля
if ($sortBy === 'Created_At') {
    $query .= " ORDER BY m.Created_At $sortOrder";
} elseif ($sortBy === 'Is_Read') {
    $query .= " ORDER BY m.Is_Read $sortOrder, m.Created_At DESC";
} else {
    $query .= " ORDER BY m.Created_At DESC";
}

// Перевірка структури таблиці перед виконанням запиту
$columnsCheck = mysqli_query($conn, "SHOW COLUMNS FROM Messages LIKE 'ID_Message'");
if (mysqli_num_rows($columnsCheck) == 0) {
    // Якщо колонка ID_Message не існує, спробуємо знайти правильну назву
    $allColumns = mysqli_query($conn, "SHOW COLUMNS FROM Messages");
    $hasIdMessage = false;
    while ($col = mysqli_fetch_assoc($allColumns)) {
        if (strpos(strtolower($col['Field']), 'id_message') !== false || strpos(strtolower($col['Field']), 'id_messages') !== false) {
            $hasIdMessage = true;
            break;
        }
    }
    if (!$hasIdMessage) {
        // Якщо таблиця існує але не має правильних колонок, пересоздаємо
        mysqli_query($conn, "DROP TABLE IF EXISTS Messages");
        $createTable = "CREATE TABLE Messages (
            ID_Message INT PRIMARY KEY AUTO_INCREMENT,
            ID_From_User INT NOT NULL,
            ID_To_User INT NOT NULL,
            Subject VARCHAR(255),
            Message TEXT NOT NULL,
            Is_Read BOOLEAN DEFAULT FALSE,
            Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_to_user (ID_To_User, Is_Read),
            INDEX idx_from_user (ID_From_User),
            INDEX idx_created (Created_At)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        mysqli_query($conn, $createTable);
    }
}

// Виконання запиту - завжди використовуємо prepared statement
$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $messages = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error . '. Можливо таблиця Messages має неправильну структуру.';
    $messages = false;
}

// Отримуємо користувачів для фільтрів
$users = mysqli_query($conn, "SELECT ID_User, Login, Role FROM Users WHERE Is_Active = 1 ORDER BY Login");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterFrom, $filterTo;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterFrom)) $params['from'] = $filterFrom;
    if (!empty($filterTo)) $params['to'] = $filterTo;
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
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-envelope"></i> Повідомлення</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри та пошук -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по тексту..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="from" class="select-input">
                        <option value="">Від кого</option>
                        <?php 
                        mysqli_data_seek($users, 0);
                        while ($u = mysqli_fetch_assoc($users)): 
                            $selected = $filterFrom == $u['ID_User'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $u['ID_User']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($u['Login'] . ' (' . $u['Role'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="to" class="select-input">
                        <option value="">Кому</option>
                        <?php 
                        mysqli_data_seek($users, 0);
                        while ($u = mysqli_fetch_assoc($users)): 
                            $selected = $filterTo == $u['ID_User'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $u['ID_User']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($u['Login'] . ' (' . $u['Role'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterFrom) || !empty($filterTo)): ?>
                    <a href="manage_messages.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця повідомлень -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Від</th>
                        <th>До</th>
                        <th>Текст</th>
                        <th><a href="<?php echo getSortUrl('Created_At'); ?>" class="sort-link">Дата <?php echo getSortIcon('Created_At'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Is_Read'); ?>" class="sort-link">Статус <?php echo getSortIcon('Is_Read'); ?></a></th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($messages && mysqli_num_rows($messages) > 0): ?>
                        <?php while ($m = mysqli_fetch_assoc($messages)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($m['ID_Message'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($m['From_Login'] ?? 'ID: ' . ($m['ID_From_User'] ?? '-')); ?> 
                                <small>(<?php echo htmlspecialchars($m['From_Role'] ?? '-'); ?>)</small></td>
                            <td><?php echo htmlspecialchars($m['To_Login'] ?? 'ID: ' . ($m['ID_To_User'] ?? '-')); ?> 
                                <small>(<?php echo htmlspecialchars($m['To_Role'] ?? '-'); ?>)</small></td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                <?php 
                                $messageText = $m['Message'] ?? $m['Message_Text'] ?? '';
                                if (!empty($messageText)) {
                                    echo htmlspecialchars(mb_substr($messageText, 0, 100));
                                    if (mb_strlen($messageText) > 100) echo '...';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($m['Created_At']); ?></td>
                            <td>
                                <?php if ($m['Is_Read']): ?>
                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Прочитано</span>
                                <?php else: ?>
                                    <span style="color: #ffc107;"><i class="fas fa-clock"></i> Не прочитано</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити повідомлення?');">
                                    <input type="hidden" name="id_message" value="<?php echo $m['ID_Message']; ?>">
                                    <button type="submit" name="delete_message" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Повідомлень не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

