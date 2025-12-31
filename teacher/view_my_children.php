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

$allowedSorts = ['Prizvyshche', 'Imya', 'Data_Narodzhennya', 'Nazva_Grupy', 'Data_Vstupu'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Prizvyshche';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Отримуємо дітей з груп викладача
$groupIds = array_column($teacherGroups, 'ID_Grupy');
$today = date('Y-m-d');

if (!empty($groupIds)) {
    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $types = str_repeat('s', count($groupIds));
    
    $query = "SELECT d.*, g.Nazva_Grupy,
              z.Status as Today_Status, z.Temperature as Today_Temperature
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              LEFT JOIN Zhurnal z ON d.ID_Dytyny = z.ID_Dytyny AND z.Data_Zapysu = ?
              WHERE d.ID_Grupy IN ($placeholders)";
    
    $params = array_merge([$today], $groupIds);
    $types = 's' . $types;
    
    if (!empty($filterGroup)) {
        $query .= " AND d.ID_Grupy = ?";
        $params[] = $filterGroup;
        $types .= 's';
    }
    
    if (!empty($searchTerm)) {
        $query .= " AND (d.Prizvyshche LIKE ? OR d.Imya LIKE ? OR d.Imya_Batkiv LIKE ?)";
        $searchPattern = "%$searchTerm%";
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $types .= 'sss';
    }
    
    // Сортування
    $orderField = ($sortBy === 'Nazva_Grupy') ? 'g.Nazva_Grupy' : 'd.' . $sortBy;
    $query .= " ORDER BY $orderField $sortOrder";
    
    $result = dbQuery($conn, $query, $types, ...$params);
    $children = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $children[] = $row;
        }
    }
} else {
    $children = [];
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
    <title>Мої діти - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
            <h1><i class="fas fa-child"></i> Мої діти</h1>
        <a href="dashboard_teacher.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри та пошук -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по імені, прізвищу..." 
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
                    <a href="view_my_children.php" class="btn btn-secondary"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця дітей -->
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-list"></i> Список дітей (<?php echo count($children); ?>)
                </h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Prizvyshche'); ?>" class="sort-link">
                            Прізвище <?php echo getSortIcon('Prizvyshche'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Imya'); ?>" class="sort-link">
                            Ім'я <?php echo getSortIcon('Imya'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Data_Narodzhennya'); ?>" class="sort-link">
                            Дата народження <?php echo getSortIcon('Data_Narodzhennya'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Grupy'); ?>" class="sort-link">
                            Група <?php echo getSortIcon('Nazva_Grupy'); ?>
                        </a></th>
                        <th>Статус сьогодні</th>
                        <th>Батьки</th>
                        <th>Телефон</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($children)): ?>
                        <?php foreach ($children as $child): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($child['Prizvyshche']); ?></td>
                            <td><?php echo htmlspecialchars($child['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($child['Data_Narodzhennya']); ?></td>
                            <td><?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy']); ?></td>
                            <td>
                                <?php if (isset($child['Today_Status'])): ?>
                                    <?php if ($child['Today_Status'] == 'present'): ?>
                                        <span class="badge badge-present">
                                            <i class="fas fa-check-circle"></i> Був
                                            <?php if ($child['Today_Temperature']): ?>
                                                (<?php echo htmlspecialchars($child['Today_Temperature']); ?>°C)
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-absent">
                                            <i class="fas fa-times-circle"></i> Не був
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge" style="background: #6c757d;">
                                        <i class="fas fa-question-circle"></i> Не відмічено
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($child['Imya_Batkiv']); ?></td>
                            <td>
                                <a href="tel:<?php echo htmlspecialchars($child['Telefon_Batkiv']); ?>">
                                    <?php echo htmlspecialchars($child['Telefon_Batkiv']); ?>
                                </a>
                            </td>
                            <td class="actions-col">
                                <a href="child_details.php?id=<?php echo $child['ID_Dytyny']; ?>" 
                                   class="btn-action btn-edit" title="Деталі">
                                    <i class="fas fa-info-circle"></i>
                                </a>
                                <a href="attendance_journal.php?group=<?php echo urlencode($child['ID_Grupy']); ?>&date=<?php echo date('Y-m-d'); ?>" 
                                   class="btn-action" style="background: #28a745;" title="Відмітити присутність">
                                    <i class="fas fa-check-circle"></i>
                                </a>
                            </td>
                        </tr>
                <?php endforeach; ?>
            <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-data">Дітей не знайдено</td>
                        </tr>
            <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
