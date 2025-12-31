<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Деактивація/активація користувача
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    $userId = $_POST['user_id'] ?? '';
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    if ($userId) {
        $query = "UPDATE Users SET Is_Active = $isActive WHERE ID_User = $userId";
        if (mysqli_query($conn, $query)) {
            $success = 'Статус користувача оновлено';
        } else {
            $error = 'Помилка: ' . mysqli_error($conn);
        }
    }
}

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Created_At';
$sortOrder = $_GET['order'] ?? 'DESC';
$searchTerm = $_GET['search'] ?? '';
$filterRole = $_GET['role'] ?? '';
$filterActive = $_GET['active'] ?? '';

$allowedSorts = ['ID_User', 'Login', 'Role', 'Created_At', 'Last_Login'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Created_At';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Побудова запиту з фільтрами
$query = "SELECT u.*, 
     p.Prizvyshche as Personal_Prizvyshche, p.Imya as Personal_Imya,
     d.Prizvyshche as Child_Prizvyshche, d.Imya as Child_Imya
     FROM Users u
     LEFT JOIN Personal p ON u.ID_Personalu = p.ID_Personalu
     LEFT JOIN Dity d ON u.ID_Dytyny = d.ID_Dytyny
     WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (u.Login LIKE ? OR u.Email LIKE ? OR p.Prizvyshche LIKE ? OR p.Imya LIKE ? OR d.Prizvyshche LIKE ? OR d.Imya LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ssssss';
}

if (!empty($filterRole)) {
    $query .= " AND u.Role = ?";
    $params[] = $filterRole;
    $types .= 's';
}

if ($filterActive !== '') {
    $query .= " AND u.Is_Active = ?";
    $params[] = intval($filterActive);
    $types .= 'i';
}

$query .= " ORDER BY u.$sortBy $sortOrder";

// Виконання запиту
$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error;
    $users = false;
}

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterRole, $filterActive;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterRole)) $params['role'] = $filterRole;
    if ($filterActive !== '') $params['active'] = $filterActive;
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
    <title>Управління користувачами - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-cog"></i> Управління користувачами</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по логіну, email, ПІБ..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="role" class="select-input">
                        <option value="">Всі ролі</option>
                        <option value="director" <?php echo $filterRole === 'director' ? 'selected' : ''; ?>>Директор</option>
                        <option value="teacher" <?php echo $filterRole === 'teacher' ? 'selected' : ''; ?>>Вихователь</option>
                        <option value="parent" <?php echo $filterRole === 'parent' ? 'selected' : ''; ?>>Батько</option>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="active" class="select-input">
                        <option value="">Всі статуси</option>
                        <option value="1" <?php echo $filterActive === '1' ? 'selected' : ''; ?>>Активні</option>
                        <option value="0" <?php echo $filterActive === '0' ? 'selected' : ''; ?>>Неактивні</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterRole) || $filterActive !== ''): ?>
                    <a href="manage_users.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_User'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_User'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Login'); ?>" class="sort-link">Логін <?php echo getSortIcon('Login'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Role'); ?>" class="sort-link">Роль <?php echo getSortIcon('Role'); ?></a></th>
                        <th>Пов'язаний об'єкт</th>
                        <th>Email</th>
                        <th>Статус</th>
                        <th><a href="<?php echo getSortUrl('Last_Login'); ?>" class="sort-link">Останній вхід <?php echo getSortIcon('Last_Login'); ?></a></th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users)): 
                        $linkedObject = '';
                        if ($user['Role'] === 'teacher' && $user['Personal_Prizvyshche']) {
                            $linkedObject = $user['Personal_Prizvyshche'] . ' ' . $user['Personal_Imya'];
                        } elseif ($user['Role'] === 'parent' && $user['Child_Prizvyshche']) {
                            $linkedObject = $user['Child_Prizvyshche'] . ' ' . $user['Child_Imya'];
                        } else {
                            $linkedObject = '-';
                        }
                    ?>
                    <tr>
                        <td><?php echo $user['ID_User']; ?></td>
                        <td><?php echo htmlspecialchars($user['Login']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $user['Role']; ?>">
                                <?php 
                                $roles = ['director' => 'Директор', 'teacher' => 'Вихователь', 'parent' => 'Батьки'];
                                echo $roles[$user['Role']] ?? $user['Role']; 
                                ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($linkedObject); ?></td>
                        <td><?php echo htmlspecialchars($user['Email'] ?? '-'); ?></td>
                        <td>
                            <span class="badge <?php echo $user['Is_Active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                <?php echo $user['Is_Active'] ? 'Активний' : 'Неактивний'; ?>
                            </span>
                        </td>
                        <td><?php echo $user['Last_Login'] ?? 'Ніколи'; ?></td>
                        <td class="actions-col">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['ID_User']; ?>">
                                <input type="hidden" name="is_active" value="<?php echo $user['Is_Active'] ? '0' : '1'; ?>">
                                <button type="submit" name="toggle_user" 
                                        class="btn-action <?php echo $user['Is_Active'] ? 'btn-delete' : 'btn-edit'; ?>" 
                                        title="<?php echo $user['Is_Active'] ? 'Деактивувати' : 'Активувати'; ?>">
                                    <i class="fas fa-<?php echo $user['Is_Active'] ? 'ban' : 'check'; ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

