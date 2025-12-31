<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$error = '';
$success = '';
$results = null;
$columns = [];
$tableName = '';
$queryExecuted = false;

// Отримуємо список всіх таблиць
$tablesQuery = "SHOW TABLES";
$tablesResult = mysqli_query($conn, $tablesQuery);
$tables = [];
while ($row = mysqli_fetch_array($tablesResult)) {
    $tables[] = $row[0];
}

// Обробка запиту
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute_query'])) {
    $selectedTable = trim($_POST['table'] ?? '');
    $selectedColumns = $_POST['columns'] ?? [];
    $whereCondition = trim($_POST['where'] ?? '');
    $orderBy = trim($_POST['order_by'] ?? '');
    $orderDirection = $_POST['order_direction'] ?? 'ASC';
    $limitValue = intval($_POST['limit'] ?? 100);
    
    if (empty($selectedTable)) {
        $error = 'Виберіть таблицю';
    } else {
        // Перевіряємо чи таблиця існує
        if (!in_array($selectedTable, $tables)) {
            $error = 'Таблиця не існує';
        } else {
            $tableName = $selectedTable;
            
            // Отримуємо колонки таблиці
            $columnsQuery = "SHOW COLUMNS FROM `$selectedTable`";
            $columnsResult = mysqli_query($conn, $columnsQuery);
            while ($col = mysqli_fetch_assoc($columnsResult)) {
                $columns[] = $col['Field'];
            }
            
            // Формуємо запит
            if (empty($selectedColumns)) {
                $columnsStr = '*';
            } else {
                // Фільтруємо тільки існуючі колонки
                $validColumns = array_intersect($selectedColumns, $columns);
                if (empty($validColumns)) {
                    $columnsStr = '*';
                } else {
                    $columnsStr = '`' . implode('`, `', $validColumns) . '`';
                }
            }
            
            $query = "SELECT $columnsStr FROM `$selectedTable`";
            
            // Додаємо WHERE якщо є
            if (!empty($whereCondition)) {
                // Проста перевірка на небезпечні символи
                if (preg_match('/\b(DROP|DELETE|UPDATE|INSERT|ALTER|CREATE|TRUNCATE)\b/i', $whereCondition)) {
                    $error = 'Небезпечний запит! Використовуйте тільки SELECT з WHERE умовами';
                } else {
                    $query .= " WHERE " . $whereCondition;
                }
            }
            
            // Додаємо ORDER BY якщо є
            if (!empty($orderBy)) {
                if (in_array($orderBy, $columns)) {
                    $query .= " ORDER BY `$orderBy` $orderDirection";
                }
            }
            
            // Додаємо LIMIT
            if ($limitValue > 0 && $limitValue <= 1000) {
                $query .= " LIMIT $limitValue";
            } else {
                $query .= " LIMIT 100";
            }
            
            // Виконуємо запит
            if (empty($error)) {
                $result = mysqli_query($conn, $query);
                if ($result) {
                    $results = $result;
                    $queryExecuted = true;
                    $success = 'Запит виконано успішно';
                } else {
                    $error = 'Помилка виконання запиту: ' . mysqli_error($conn);
                }
            }
        }
    }
}

// Якщо вибрана таблиця, отримуємо її колонки
$selectedTable = $_POST['table'] ?? $_GET['table'] ?? '';
if (!empty($selectedTable) && in_array($selectedTable, $tables)) {
    $columnsQuery = "SHOW COLUMNS FROM `$selectedTable`";
    $columnsResult = mysqli_query($conn, $columnsQuery);
    while ($col = mysqli_fetch_assoc($columnsResult)) {
        $columns[] = $col['Field'];
    }
} elseif (isset($_POST['load_columns']) && !empty($_POST['table'])) {
    // Якщо завантажуємо колонки без виконання запиту
    $selectedTable = $_POST['table'];
    if (in_array($selectedTable, $tables)) {
        $columnsQuery = "SHOW COLUMNS FROM `$selectedTable`";
        $columnsResult = mysqli_query($conn, $columnsQuery);
        while ($col = mysqli_fetch_assoc($columnsResult)) {
            $columns[] = $col['Field'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вибірка по таблицям - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
    <style>
        .query-builder {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .query-section {
            margin-bottom: 25px;
        }
        
        .query-section h3 {
            margin-bottom: 15px;
            color: #333;
            font-size: 18px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 8px;
        }
        
        .columns-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            max-height: 200px;
            overflow-y: auto;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .column-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .query-input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
        }
        
        .query-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .query-preview {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #495057;
            border-left: 4px solid #667eea;
        }
        
        .results-info {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #004085;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-database"></i> Вибірка по таблицям</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="query-builder">
            <h2 style="margin-bottom: 25px; color: #333;">
                <i class="fas fa-code"></i> Конструктор запитів
            </h2>
            
            <form method="POST" id="queryForm">
                <!-- Вибір таблиці -->
                <div class="query-section">
                    <h3>1. Виберіть таблицю</h3>
                    <select name="table" id="tableSelect" required class="select-input" style="width: 100%; padding: 10px;" onchange="loadTableColumns()">
                        <option value="">-- Виберіть таблицю --</option>
                        <?php foreach ($tables as $table): ?>
                            <option value="<?php echo htmlspecialchars($table); ?>" 
                                    <?php echo $selectedTable === $table ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($table); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Вибір колонок -->
                <?php if (!empty($columns)): ?>
                <div class="query-section">
                    <h3>2. Виберіть колонки (залиште порожнім для всіх)</h3>
                    <div class="columns-grid">
                        <?php foreach ($columns as $col): ?>
                        <div class="column-checkbox">
                            <input type="checkbox" name="columns[]" value="<?php echo htmlspecialchars($col); ?>" 
                                   id="col_<?php echo htmlspecialchars($col); ?>"
                                   <?php echo (isset($_POST['columns']) && in_array($col, $_POST['columns'])) ? 'checked' : ''; ?>>
                            <label for="col_<?php echo htmlspecialchars($col); ?>" style="cursor: pointer;">
                                <?php echo htmlspecialchars($col); ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="selectAllColumns()" class="btn btn-secondary" style="margin-top: 10px;">
                        <i class="fas fa-check-square"></i> Вибрати всі
                    </button>
                    <button type="button" onclick="deselectAllColumns()" class="btn btn-secondary" style="margin-top: 10px;">
                        <i class="fas fa-square"></i> Зняти всі
                    </button>
                </div>
                <?php endif; ?>

                <!-- Умова WHERE -->
                <div class="query-section">
                    <h3>3. Умова WHERE (необов'язково)</h3>
                    <input type="text" name="where" placeholder="Наприклад: Status = 'present' AND Date >= '2024-01-01'" 
                           value="<?php echo htmlspecialchars($_POST['where'] ?? ''); ?>" 
                           class="query-input">
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Приклад: ID_Dytyny = 1, Status = 'present', Date >= '2024-01-01'
                    </small>
                </div>

                <!-- Сортування -->
                <div class="query-section">
                    <h3>4. Сортування</h3>
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px;">
                        <div>
                            <label>Колонка для сортування:</label>
                            <select name="order_by" class="select-input" style="width: 100%;">
                                <option value="">Без сортування</option>
                                <?php if (!empty($columns)): ?>
                                    <?php foreach ($columns as $col): ?>
                                        <option value="<?php echo htmlspecialchars($col); ?>" 
                                                <?php echo (isset($_POST['order_by']) && $_POST['order_by'] === $col) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($col); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label>Напрямок:</label>
                            <select name="order_direction" class="select-input" style="width: 100%;">
                                <option value="ASC" <?php echo (isset($_POST['order_direction']) && $_POST['order_direction'] === 'ASC') ? 'selected' : ''; ?>>ASC</option>
                                <option value="DESC" <?php echo (isset($_POST['order_direction']) && $_POST['order_direction'] === 'DESC') ? 'selected' : ''; ?>>DESC</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Ліміт -->
                <div class="query-section">
                    <h3>5. Ліміт записів</h3>
                    <input type="number" name="limit" min="1" max="1000" value="<?php echo htmlspecialchars($_POST['limit'] ?? 100); ?>" 
                           class="query-input" style="width: 200px;">
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Максимум 1000 записів
                    </small>
                </div>

                <div style="text-align: right; margin-top: 30px;">
                    <button type="submit" name="execute_query" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">
                        <i class="fas fa-play"></i> Виконати запит
                    </button>
                </div>
            </form>
        </div>

        <!-- Результати -->
        <?php if ($queryExecuted && $results): ?>
        <div class="results-info">
            <strong><i class="fas fa-info-circle"></i> Результати вибірки з таблиці "<?php echo htmlspecialchars($tableName); ?>"</strong>
            <br>
            Знайдено записів: <?php echo mysqli_num_rows($results); ?>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php 
                        // Отримуємо назви колонок з результату
                        $fieldInfo = mysqli_fetch_fields($results);
                        foreach ($fieldInfo as $field): 
                        ?>
                            <th><?php echo htmlspecialchars($field->name); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($results) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($results)): ?>
                        <tr>
                            <?php foreach ($row as $value): ?>
                                <td>
                                    <?php 
                                    if ($value === null) {
                                        echo '<span style="color: #999; font-style: italic;">NULL</span>';
                                    } else {
                                        echo htmlspecialchars($value);
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo count($fieldInfo); ?>" class="no-data">
                                Записів не знайдено
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function loadTableColumns() {
            const tableSelect = document.getElementById('tableSelect');
            const selectedTable = tableSelect.value;
            if (selectedTable) {
                // Перезавантажуємо форму для завантаження колонок через GET
                window.location.href = 'data_query.php?table=' + encodeURIComponent(selectedTable);
            }
        }
        
        function selectAllColumns() {
            const checkboxes = document.querySelectorAll('input[name="columns[]"]');
            checkboxes.forEach(cb => cb.checked = true);
        }
        
        function deselectAllColumns() {
            const checkboxes = document.querySelectorAll('input[name="columns[]"]');
            checkboxes.forEach(cb => cb.checked = false);
        }
    </script>
</body>
</html>

