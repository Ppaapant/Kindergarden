<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Перевіряємо чи існує таблиця Menu, якщо ні - створюємо
$checkTable = mysqli_query($conn, "SHOW TABLES LIKE 'Menu'");
if (mysqli_num_rows($checkTable) == 0) {
    $createTable = "CREATE TABLE Menu (
        ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
        Date DATE NOT NULL,
        Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
        Dish_Name VARCHAR(255) NOT NULL,
        Description TEXT,
        INDEX idx_date (Date),
        INDEX idx_meal_type (Meal_Type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    mysqli_query($conn, $createTable);
}

// Перевіряємо чи існує таблиця Menu, якщо ні - створюємо
$checkTable = mysqli_query($conn, "SHOW TABLES LIKE 'Menu'");
if (mysqli_num_rows($checkTable) == 0) {
    $createTable = "CREATE TABLE Menu (
        ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
        Date DATE NOT NULL,
        Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
        Dish_Name VARCHAR(255) NOT NULL,
        Description TEXT,
        INDEX idx_date (Date),
        INDEX idx_meal_type (Meal_Type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    mysqli_query($conn, $createTable);
}

// Додавання страви
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dish'])) {
    $date = $_POST['date'] ?? '';
    $mealType = $_POST['meal_type'] ?? '';
    $dishName = trim($_POST['dish_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if ($date && $mealType && $dishName) {
        $stmt = $conn->prepare("INSERT INTO Menu (Date, Meal_Type, Dish_Name, Description) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $description = $description ?: null;
            $stmt->bind_param("ssss", $date, $mealType, $dishName, $description);
            if ($stmt->execute()) {
                $success = 'Страву успішно додано';
                header("Location: manage_menu.php?date=" . urlencode($date) . "&success=1");
                exit();
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Помилка підготовки запиту: ' . $conn->error;
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Редагування страви
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_dish'])) {
    $idMenu = intval($_POST['id_menu'] ?? 0);
    $date = $_POST['date'] ?? '';
    $mealType = $_POST['meal_type'] ?? '';
    $dishName = trim($_POST['dish_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if ($idMenu && $date && $mealType && $dishName) {
        $stmt = $conn->prepare("UPDATE Menu SET Date = ?, Meal_Type = ?, Dish_Name = ?, Description = ? WHERE ID_Menu = ?");
        if ($stmt) {
            $description = $description ?: null;
            $stmt->bind_param("ssssi", $date, $mealType, $dishName, $description, $idMenu);
            if ($stmt->execute()) {
                $success = 'Страву успішно оновлено';
                header("Location: manage_menu.php?date=" . urlencode($date) . "&success=1");
                exit();
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Помилка підготовки запиту: ' . $conn->error;
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Видалення страви
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_dish'])) {
    $idMenu = intval($_POST['id_menu'] ?? 0);
    
    if ($idMenu) {
        // Спочатку отримуємо дату для редиректу
        $getDateStmt = $conn->prepare("SELECT Date FROM Menu WHERE ID_Menu = ?");
        $getDateStmt->bind_param("i", $idMenu);
        $getDateStmt->execute();
        $dateResult = $getDateStmt->get_result();
        $dishDate = $dateResult->fetch_assoc()['Date'] ?? date('Y-m-d');
        $getDateStmt->close();
        
        $stmt = $conn->prepare("DELETE FROM Menu WHERE ID_Menu = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idMenu);
            if ($stmt->execute()) {
                $success = 'Страву успішно видалено';
                header("Location: manage_menu.php?date=" . urlencode($dishDate) . "&success=1");
                exit();
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Помилка підготовки запиту: ' . $conn->error;
        }
    } else {
        $error = 'ID страви не вказано';
    }
}

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Meal_Type';
$sortOrder = $_GET['order'] ?? 'ASC';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$searchTerm = $_GET['search'] ?? '';
$filterMealType = $_GET['meal_type'] ?? '';

$allowedSorts = ['ID_Menu', 'Date', 'Meal_Type', 'Dish_Name'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Meal_Type';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Побудова запиту з фільтрами
$safeSortBy = in_array($sortBy, ['ID_Menu', 'Date', 'Meal_Type', 'Dish_Name']) ? $sortBy : 'Meal_Type';
$safeSortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

$menuQuery = "SELECT * FROM Menu WHERE Date = ?";
$params = [$selectedDate];
$types = 's';

if (!empty($searchTerm)) {
    $menuQuery .= " AND (Dish_Name LIKE ? OR Description LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ss';
}

if (!empty($filterMealType)) {
    $menuQuery .= " AND Meal_Type = ?";
    $params[] = $filterMealType;
    $types .= 's';
}

$menuQuery .= " ORDER BY $safeSortBy $safeSortOrder";

$stmt = $conn->prepare($menuQuery);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $menu = $stmt->get_result();
    $stmt->close();
} else {
    $menu = false;
    $error = 'Помилка підготовки запиту: ' . $conn->error;
}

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
        ? '<i class="fas fa-sort-up" style="color: #667eea;"></i>'
        : '<i class="fas fa-sort-down" style="color: #667eea;"></i>';
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Меню харчування - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-utensils"></i> Меню харчування</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="control-panel">
            <h3>Додати страву</h3>
            <form method="POST" class="filters">
                <div class="filter-group">
                    <label>Дата:</label>
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required class="search-input">
                </div>
                <div class="filter-group">
                    <label>Тип прийому їжі:</label>
                    <select name="meal_type" required class="select-input">
                        <option value="breakfast">Сніданок</option>
                        <option value="lunch">Обід</option>
                        <option value="snack">Полуденок</option>
                        <option value="dinner">Вечеря</option>
                    </select>
                </div>
                <div class="filter-group" style="flex: 2;">
                    <label>Назва страви:</label>
                    <input type="text" name="dish_name" required class="search-input">
                </div>
                <div class="filter-group" style="flex: 2;">
                    <label>Опис:</label>
                    <input type="text" name="description" class="search-input">
                </div>
                <button type="submit" name="add_dish" class="btn btn-primary"><i class="fas fa-plus"></i> Додати</button>
            </form>
        </div>

        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Дата меню:</label>
                    <input type="date" name="date" value="<?php echo $selectedDate; ?>" 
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
                    <a href="manage_menu.php?date=<?php echo urlencode($selectedDate); ?>" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-calendar"></i> Меню на <?php echo date('d.m.Y', strtotime($selectedDate)); ?></h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Meal_Type'); ?>" style="color: inherit; text-decoration: none;">
                            Тип <?php echo getSortIcon('Meal_Type'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Dish_Name'); ?>" style="color: inherit; text-decoration: none;">
                            Страва <?php echo getSortIcon('Dish_Name'); ?>
                        </a></th>
                        <th>Опис</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($menu, 0);
                    $mealTypes = ['breakfast' => 'Сніданок', 'lunch' => 'Обід', 'snack' => 'Полуденок', 'dinner' => 'Вечеря'];
                    while ($dish = mysqli_fetch_assoc($menu)): 
                    ?>
                    <tr>
                        <td class="meal-type"><?php echo $mealTypes[$dish['Meal_Type']] ?? $dish['Meal_Type']; ?></td>
                        <td><?php echo htmlspecialchars($dish['Dish_Name']); ?></td>
                        <td><?php echo htmlspecialchars($dish['Description'] ?? '-'); ?></td>
                        <td class="actions-col">
                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($dish)); ?>)" 
                                    class="btn-action btn-edit" title="Редагувати">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display: inline;" 
                                  onsubmit="return confirm('Видалити страву <?php echo htmlspecialchars($dish['Dish_Name']); ?>?');">
                                <input type="hidden" name="id_menu" value="<?php echo $dish['ID_Menu']; ?>">
                                <button type="submit" name="delete_dish" class="btn-action btn-delete" title="Видалити">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php 
                    mysqli_data_seek($menu, 0);
                    if (mysqli_num_rows($menu) == 0): 
                    ?>
                    <tr>
                        <td colspan="4" class="no-data">Меню на цю дату не додано</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Модальне вікно редагування -->
    <div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(2px);">
        <div class="modal-content" style="background: white; margin: 3% auto; padding: 0; border-radius: 12px; max-width: 600px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center;">
                <h2 style="margin: 0; font-size: 20px; font-weight: 600;"><i class="fas fa-edit"></i> Редагувати страву</h2>
                <span class="close" onclick="closeModal('editModal')" style="color: white; font-size: 28px; font-weight: bold; cursor: pointer; transition: transform 0.2s; line-height: 1;">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body" style="padding: 30px;">
                    <input type="hidden" name="id_menu" id="edit_id_menu">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Дата: <span class="required">*</span>
                        </label>
                        <input type="date" name="date" id="edit_date" required class="search-input" style="width: 100%;">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Тип прийому їжі: <span class="required">*</span>
                            </label>
                            <select name="meal_type" id="edit_meal_type" required class="select-input" style="width: 100%;">
                                <option value="breakfast">Сніданок</option>
                                <option value="lunch">Обід</option>
                                <option value="snack">Полуденок</option>
                                <option value="dinner">Вечеря</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Назва страви: <span class="required">*</span>
                            </label>
                            <input type="text" name="dish_name" id="edit_dish_name" required class="search-input" style="width: 100%;">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Опис:
                        </label>
                        <input type="text" name="description" id="edit_description" class="search-input" style="width: 100%;">
                    </div>
                </div>
                <div class="modal-footer" style="padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_dish" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(dish) {
            document.getElementById('edit_id_menu').value = dish.ID_Menu;
            document.getElementById('edit_date').value = dish.Date;
            document.getElementById('edit_meal_type').value = dish.Meal_Type;
            document.getElementById('edit_dish_name').value = dish.Dish_Name;
            document.getElementById('edit_description').value = dish.Description || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>

