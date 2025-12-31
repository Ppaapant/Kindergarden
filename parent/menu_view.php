<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'];

// Отримуємо дані дитини
$child = null;
if ($idDytyny) {
    $query = "SELECT d.*, g.Nazva_Grupy 
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE d.ID_Dytyny = '$idDytyny'";
    $result = mysqli_query($conn, $query);
    $child = mysqli_fetch_assoc($result);
}

if (!$child) {
    ?>
    <!DOCTYPE html>
    <html lang="uk">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Помилка - ІС "Дитячий Садочок"</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
        <style>
            body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f5; }
            .error-container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
            .error-icon { font-size: 64px; color: #dc3545; margin-bottom: 20px; }
            .error-title { font-size: 24px; color: #333; margin-bottom: 15px; }
            .error-message { color: #666; margin-bottom: 30px; line-height: 1.6; }
            .btn-back { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: background 0.3s; margin: 5px; }
            .btn-back:hover { background: #5568d3; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <h1 class="error-title">Дані про дитину не знайдено</h1>
            <p class="error-message">На жаль, не вдалося знайти дані про дитину. Будь ласка, зверніться до адміністратора.</p>
            <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
            <a href="../common/logout.php" class="btn-back"><i class="fas fa-sign-out-alt"></i> Вийти з системи</a>
            <a href="../common/login.php" class="btn-back" style="background: #6c757d;"><i class="fas fa-home"></i> На головну</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Отримуємо місяць з параметрів
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$searchTerm = $_GET['search'] ?? '';
$filterMealType = $_GET['meal_type'] ?? '';

// Отримуємо меню за місяць
$startDate = "$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

$query = "SELECT * FROM Menu 
          WHERE Date >= '$startDate' 
          AND Date <= '$endDate'";
          
if (!empty($searchTerm)) {
    $searchEscaped = mysqli_real_escape_string($conn, $searchTerm);
    $query .= " AND (Dish_Name LIKE '%$searchEscaped%' OR Description LIKE '%$searchEscaped%')";
}

if (!empty($filterMealType)) {
    $typeEscaped = mysqli_real_escape_string($conn, $filterMealType);
    $query .= " AND Meal_Type = '$typeEscaped'";
}

$query .= " ORDER BY Date, 
          CASE Meal_Type 
            WHEN 'breakfast' THEN 1
            WHEN 'lunch' THEN 2
            WHEN 'snack' THEN 3
            WHEN 'dinner' THEN 4
          END";
$result = mysqli_query($conn, $query);

// Групуємо по датах
$menuByDate = [];
while ($row = mysqli_fetch_assoc($result)) {
    $date = $row['Date'];
    if (!isset($menuByDate[$date])) {
        $menuByDate[$date] = [];
    }
    $menuByDate[$date][] = $row;
}

$mealTypes = [
    'breakfast' => 'Сніданок',
    'lunch' => 'Обід',
    'snack' => 'Полуденок',
    'dinner' => 'Вечеря'
];

// Попередній та наступний місяць
$prevMonth = date('Y-m', strtotime($startDate . ' -1 month'));
$nextMonth = date('Y-m', strtotime($startDate . ' +1 month'));
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Меню харчування - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/menu_view.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-utensils"></i> Меню харчування</h1>
            <div class="user-info">
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <div class="menu-nav">
                <h2>Меню на <?php 
                    $months = ['', 'Січень', 'Лютий', 'Березень', 'Квітень', 'Травень', 'Червень',
                               'Липень', 'Серпень', 'Вересень', 'Жовтень', 'Листопад', 'Грудень'];
                    $monthNum = (int)date('n', strtotime($startDate));
                    echo $months[$monthNum] . ' ' . date('Y', strtotime($startDate));
                ?></h2>
                <div class="nav-buttons">
                    <a href="?month=<?php echo $prevMonth; ?>" class="nav-btn"><i class="fas fa-arrow-left"></i> Попередній</a>
                    <a href="?month=<?php echo date('Y-m'); ?>" class="nav-btn">Поточний місяць</a>
                    <a href="?month=<?php echo $nextMonth; ?>" class="nav-btn">Наступний →</a>
                </div>
            </div>
            
            <!-- Фільтри -->
            <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                <input type="hidden" name="month" value="<?php echo htmlspecialchars($month); ?>">
                <input type="text" name="search" placeholder="Пошук по назві страви..." 
                       value="<?php echo htmlspecialchars($searchTerm); ?>" 
                       style="flex: 1; min-width: 200px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <select name="meal_type" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">Всі типи</option>
                    <?php foreach ($mealTypes as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filterMealType === $key ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchTerm) || !empty($filterMealType)): ?>
                    <a href="menu_view.php?month=<?php echo urlencode($month); ?>" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>

            <?php if (!empty($menuByDate)): ?>
                <?php foreach ($menuByDate as $date => $meals): ?>
                <div class="menu-date">
                    <div class="menu-date-header">
                        <?php 
                            $days = ['Неділя', 'Понеділок', 'Вівторок', 'Середа', 'Четвер', 'П\'ятниця', 'Субота'];
                            $dayOfWeek = (int)date('w', strtotime($date));
                            echo date('d.m.Y', strtotime($date)) . ' (' . $days[$dayOfWeek] . ')';
                        ?>
                    </div>
                    <div class="menu-meals">
                        <?php foreach ($meals as $meal): ?>
                        <div class="meal-item">
                            <div class="meal-type"><?php echo $mealTypes[$meal['Meal_Type']] ?? $meal['Meal_Type']; ?></div>
                            <div class="dish-name"><?php echo htmlspecialchars($meal['Dish_Name']); ?></div>
                            <?php if ($meal['Description']): ?>
                            <div class="dish-description"><?php echo nl2br(htmlspecialchars($meal['Description'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-utensils"></i></div>
                    <h3>Меню не знайдено</h3>
                    <p>Меню харчування для цього місяця ще не додано</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

