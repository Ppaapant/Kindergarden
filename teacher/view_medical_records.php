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
$sortBy = $_GET['sort'] ?? 'Date';
$sortOrder = $_GET['order'] ?? 'DESC';
$filterChild = $_GET['child'] ?? '';
$filterType = $_GET['type'] ?? '';

$allowedSorts = ['Date', 'Record_Type', 'ID_Dytyny'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Date';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Отримуємо медичні записи дітей з груп викладача
$groupIds = array_column($teacherGroups, 'ID_Grupy');
$records = [];

if (!empty($groupIds)) {
    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $types = str_repeat('s', count($groupIds));
    
    $query = "SELECT mr.*, d.Prizvyshche, d.Imya, g.Nazva_Grupy
              FROM Medical_Records mr
              JOIN Dity d ON mr.ID_Dytyny = d.ID_Dytyny
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy
              WHERE d.ID_Grupy IN ($placeholders)";
    
    $params = $groupIds;
    
    if (!empty($filterChild)) {
        $query .= " AND mr.ID_Dytyny = ?";
        $params[] = intval($filterChild);
        $types .= 'i';
    }
    
    if (!empty($filterType)) {
        $query .= " AND mr.Record_Type = ?";
        $params[] = $filterType;
        $types .= 's';
    }
    
    $orderField = ($sortBy === 'ID_Dytyny') ? 'd.Prizvyshche' : 'mr.' . $sortBy;
    $query .= " ORDER BY $orderField $sortOrder LIMIT 200";
    
    $result = dbQuery($conn, $query, $types, ...$params);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $records[] = $row;
        }
    }
}

// Отримуємо список дітей для фільтра
$children = [];
if (!empty($groupIds)) {
    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $types = str_repeat('s', count($groupIds));
    $query = "SELECT d.ID_Dytyny, d.Prizvyshche, d.Imya FROM Dity d WHERE d.ID_Grupy IN ($placeholders) ORDER BY d.Prizvyshche, d.Imya";
    $result = dbQuery($conn, $query, $types, ...$groupIds);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $children[] = $row;
        }
    }
}

$recordTypes = [
    'vaccination' => 'Вакцинація',
    'allergy' => 'Алергія',
    'chronic' => 'Хронічне захворювання',
    'note' => 'Примітка'
];

function getSortUrl($field) {
    global $sortBy, $sortOrder, $filterChild, $filterType;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($filterChild)) $params['child'] = $filterChild;
    if (!empty($filterType)) $params['type'] = $filterType;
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
    <title>Медичні записи - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-heartbeat"></i> Медичні записи дітей</h1>
        <a href="dashboard_teacher.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <select name="child" class="select-input">
                        <option value="">Всі діти</option>
                        <?php foreach ($children as $child): ?>
                            <option value="<?php echo $child['ID_Dytyny']; ?>" 
                                    <?php echo $filterChild == $child['ID_Dytyny'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="type" class="select-input">
                        <option value="">Всі типи</option>
                        <?php foreach ($recordTypes as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $filterType === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Застосувати</button>
                <?php if (!empty($filterChild) || !empty($filterType)): ?>
                    <a href="view_medical_records.php" class="btn btn-secondary"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця записів -->
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-list"></i> Медичні записи (<?php echo count($records); ?>)
                </h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Dytyny'); ?>" class="sort-link">
                            Дитина <?php echo getSortIcon('ID_Dytyny'); ?>
                        </a></th>
                        <th>Група</th>
                        <th><a href="<?php echo getSortUrl('Record_Type'); ?>" class="sort-link">
                            Тип запису <?php echo getSortIcon('Record_Type'); ?>
                        </a></th>
                        <th>Опис</th>
                        <th><a href="<?php echo getSortUrl('Date'); ?>" class="sort-link">
                            Дата <?php echo getSortIcon('Date'); ?>
                        </a></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($records)): ?>
                        <?php foreach ($records as $record): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['Prizvyshche'] . ' ' . $record['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($record['Nazva_Grupy'] ?? '-'); ?></td>
                            <td>
                                <span class="badge" style="background: 
                                    <?php 
                                    $colors = [
                                        'vaccination' => '#28a745',
                                        'allergy' => '#dc3545',
                                        'chronic' => '#ffc107',
                                        'note' => '#17a2b8'
                                    ];
                                    echo $colors[$record['Record_Type']] ?? '#6c757d';
                                    ?>;">
                                    <?php echo $recordTypes[$record['Record_Type']] ?? $record['Record_Type']; ?>
                                </span>
                            </td>
                            <td style="max-width: 400px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(mb_substr($record['Description'], 0, 100)); ?>
                                <?php if (mb_strlen($record['Description']) > 100): ?>...<?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($record['Date']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">Медичних записів не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

