<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Date';
$sortOrder = $_GET['order'] ?? 'DESC';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$searchTerm = $_GET['search'] ?? '';
$filterMealType = $_GET['meal_type'] ?? '';

$allowedSorts = ['Date', 'Meal_Type', 'Dish_Name'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Date';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Побудова запиту з фільтрами
$query = "SELECT * FROM Menu WHERE Date = ?";
$params = [$selectedDate];
$types = 's';

if (!empty($searchTerm)) {
    $query .= " AND (Dish_Name LIKE ? OR Description LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ss';
}

if (!empty($filterMealType)) {
    $query .= " AND Meal_Type = ?";
    $params[] = $filterMealType;
    $types .= 's';
}

$query .= " ORDER BY $sortBy $sortOrder";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$menu = $stmt->get_result();
$stmt->close();

$mealTypes = [
    'breakfast' => 'Сніданок',
    'lunch' => 'Обід',
    'snack' => 'Полуденок',
    'dinner' => 'Вечеря'
];

function getSortUrl($field) {
    global $sortBy, $sortOrder, $selectedDate, $searchTerm, $filterMealType;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['date' => $selectedDate, 'sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterMealType)) $params['meal_type'] = $filterMealType;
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
    <title>Меню харчування - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-utensils"></i> Меню харчування</h1>
        <a href="dashboard_teacher.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Дата меню:</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" 
                           onchange="this.form.submit()" class="search-input">
                </div>
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по назві страви..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="meal_type" class="select-input">
                        <option value="">Всі типи</option>
                        <option value="breakfast" <?php echo $filterMealType === 'breakfast' ? 'selected' : ''; ?>>Сніданок</option>
                        <option value="lunch" <?php echo $filterMealType === 'lunch' ? 'selected' : ''; ?>>Обід</option>
                        <option value="snack" <?php echo $filterMealType === 'snack' ? 'selected' : ''; ?>>Полуденок</option>
                        <option value="dinner" <?php echo $filterMealType === 'dinner' ? 'selected' : ''; ?>>Вечеря</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterMealType)): ?>
                    <a href="view_menu.php?date=<?php echo urlencode($selectedDate); ?>" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця меню -->
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;">
                    <i class="fas fa-calendar"></i> Меню на <?php echo date('d.m.Y', strtotime($selectedDate)); ?>
                </h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Meal_Type'); ?>" class="sort-link">
                            Тип прийому їжі <?php echo getSortIcon('Meal_Type'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Dish_Name'); ?>" class="sort-link">
                            Страва <?php echo getSortIcon('Dish_Name'); ?>
                        </a></th>
                        <th>Опис</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($menu && mysqli_num_rows($menu) > 0): ?>
                        <?php while ($dish = $menu->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge" style="background: 
                                    <?php 
                                    $colors = [
                                        'breakfast' => '#ffc107',
                                        'lunch' => '#28a745',
                                        'snack' => '#17a2b8',
                                        'dinner' => '#6c757d'
                                    ];
                                    echo $colors[$dish['Meal_Type']] ?? '#6c757d';
                                    ?>;">
                                    <?php echo $mealTypes[$dish['Meal_Type']] ?? $dish['Meal_Type']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($dish['Dish_Name']); ?></td>
                            <td><?php echo htmlspecialchars($dish['Description'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="no-data">Меню на цю дату не додано</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

