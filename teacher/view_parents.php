<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();

// Отримуємо групи викладача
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

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Prizvyshche';
$sortOrder = $_GET['order'] ?? 'ASC';
$filterGroup = $_GET['group'] ?? '';
$searchTerm = $_GET['search'] ?? '';

$allowedSorts = ['Prizvyshche', 'Imya', 'Nazva_Grupy', 'Imya_Batkiv'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Prizvyshche';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Отримуємо контакти батьків
$groupIds = array_column($teacherGroups, 'ID_Grupy');
$parents = [];

if (!empty($groupIds)) {
    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $types = str_repeat('s', count($groupIds));
    
    $query = "SELECT DISTINCT d.ID_Dytyny, d.Prizvyshche, d.Imya, d.Imya_Batkiv, d.Telefon_Batkiv, 
                     g.Nazva_Grupy, u.Email, u.Login, u.ID_User as Parent_User_ID
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              LEFT JOIN Users u ON d.ID_Dytyny = u.ID_Dytyny AND u.Role = 'parent'
              WHERE d.ID_Grupy IN ($placeholders)";
    
    $params = $groupIds;
    
    if (!empty($filterGroup)) {
        $query .= " AND d.ID_Grupy = ?";
        $params[] = $filterGroup;
        $types .= 's';
    }
    
    if (!empty($searchTerm)) {
        $query .= " AND (d.Prizvyshche LIKE ? OR d.Imya LIKE ? OR d.Imya_Batkiv LIKE ? OR d.Telefon_Batkiv LIKE ?)";
        $searchPattern = "%$searchTerm%";
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $types .= 'ssss';
    }
    
    // Сортування
    $orderField = ($sortBy === 'Nazva_Grupy') ? 'g.Nazva_Grupy' : 'd.' . $sortBy;
    $query .= " ORDER BY $orderField $sortOrder";
    
    $result = dbQuery($conn, $query, $types, ...$params);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $parents[] = $row;
        }
    }
}

function getSortUrl($field) {
    global $sortBy, $sortOrder, $filterGroup, $searchTerm;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($filterGroup)) $params['group'] = $filterGroup;
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    return '?' . http_build_query($params);
}

function getSortIcon($field) {
    global $sortBy, $sortOrder;
    if ($sortBy !== $field) {
        return '<i class="fas fa-sort" style="color: #ccc;"></i>';
    }
    return $sortOrder === 'ASC' 
        ? '<i class="fas fa-sort-up" style="color: #28a745;"></i>'
        : '<i class="fas fa-sort-down" style="color: #28a745;"></i>';
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакти батьків - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-users"></i> Контакти батьків</h1>
        <a href="dashboard_teacher.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри та пошук -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по дитині, батьках, телефону..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="group" class="select-input">
                        <option value="">Всі групи</option>
                        <?php foreach ($teacherGroups as $group): ?>
                            <option value="<?php echo $group['ID_Grupy']; ?>" 
                                    <?php echo $filterGroup === $group['ID_Grupy'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterGroup)): ?>
                    <a href="view_parents.php" class="btn btn-secondary"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця контактів -->
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-list"></i> Контакти батьків (<?php echo count($parents); ?>)
                </h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Prizvyshche'); ?>" class="sort-link">
                            Дитина (Прізвище) <?php echo getSortIcon('Prizvyshche'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Imya'); ?>" class="sort-link">
                            Ім'я <?php echo getSortIcon('Imya'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Grupy'); ?>" class="sort-link">
                            Група <?php echo getSortIcon('Nazva_Grupy'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Imya_Batkiv'); ?>" class="sort-link">
                            Батьки <?php echo getSortIcon('Imya_Batkiv'); ?>
                        </a></th>
                        <th>Телефон</th>
                        <th>Email</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($parents)): ?>
                        <?php foreach ($parents as $parent): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($parent['Prizvyshche']); ?></td>
                            <td><?php echo htmlspecialchars($parent['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($parent['Nazva_Grupy'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($parent['Imya_Batkiv']); ?></td>
                            <td>
                                <?php if ($parent['Telefon_Batkiv']): ?>
                                    <a href="tel:<?php echo htmlspecialchars($parent['Telefon_Batkiv']); ?>">
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($parent['Telefon_Batkiv']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($parent['Email']): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($parent['Email']); ?>">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($parent['Email']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <?php if ($parent['Login']): ?>
                                    <a href="messages.php?parent=<?php echo urlencode($parent['Login']); ?>" 
                                       class="btn-action btn-edit" title="Написати повідомлення">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($parent['Telefon_Batkiv']): ?>
                                    <a href="tel:<?php echo htmlspecialchars($parent['Telefon_Batkiv']); ?>" 
                                       class="btn-action" style="background: #28a745;" title="Подзвонити">
                                        <i class="fas fa-phone"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Контактів не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
