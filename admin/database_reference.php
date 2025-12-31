<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();

// Отримуємо список всіх таблиць
$tablesQuery = "SHOW TABLES";
$tablesResult = mysqli_query($conn, $tablesQuery);
$tables = [];
while ($row = mysqli_fetch_array($tablesResult)) {
    $tables[] = $row[0];
}

// Отримуємо інформацію про кожну таблицю
$tablesInfo = [];
foreach ($tables as $tableName) {
    // Отримуємо структуру таблиці
    $columnsQuery = "SHOW COLUMNS FROM `$tableName`";
    $columnsResult = mysqli_query($conn, $columnsQuery);
    $columns = [];
    while ($col = mysqli_fetch_assoc($columnsResult)) {
        $columns[] = $col;
    }
    
    // Отримуємо кількість записів
    $countQuery = "SELECT COUNT(*) as count FROM `$tableName`";
    $countResult = mysqli_query($conn, $countQuery);
    $countRow = mysqli_fetch_assoc($countResult);
    $recordCount = $countRow['count'];
    
    // Отримуємо інформацію про foreign keys
    $fkQuery = "SELECT 
        CONSTRAINT_NAME,
        COLUMN_NAME,
        REFERENCED_TABLE_NAME,
        REFERENCED_COLUMN_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = '$tableName'
    AND REFERENCED_TABLE_NAME IS NOT NULL";
    $fkResult = mysqli_query($conn, $fkQuery);
    $foreignKeys = [];
    while ($fk = mysqli_fetch_assoc($fkResult)) {
        $foreignKeys[] = $fk;
    }
    
    $tablesInfo[$tableName] = [
        'columns' => $columns,
        'record_count' => $recordCount,
        'foreign_keys' => $foreignKeys
    ];
}

// Функція для форматування типу даних
function formatDataType($type) {
    $type = strtolower($type);
    if (strpos($type, 'int') !== false) return '<span style="color: #667eea;">INT</span>';
    if (strpos($type, 'varchar') !== false || strpos($type, 'char') !== false) return '<span style="color: #48bb78;">VARCHAR</span>';
    if (strpos($type, 'text') !== false) return '<span style="color: #48bb78;">TEXT</span>';
    if (strpos($type, 'date') !== false) return '<span style="color: #ed8936;">DATE</span>';
    if (strpos($type, 'datetime') !== false || strpos($type, 'timestamp') !== false) return '<span style="color: #ed8936;">DATETIME</span>';
    if (strpos($type, 'decimal') !== false || strpos($type, 'float') !== false || strpos($type, 'double') !== false) return '<span style="color: #9f7aea;">DECIMAL</span>';
    if (strpos($type, 'enum') !== false) return '<span style="color: #f56565;">ENUM</span>';
    return '<span style="color: #718096;">' . htmlspecialchars($type) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Довідник бази даних - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
    <style>
        .reference-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .table-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h2 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
        }
        
        .table-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .table-body {
            padding: 30px;
        }
        
        .columns-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .columns-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .columns-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }
        
        .columns-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .columns-table tr:hover {
            background: #f8f9fa;
        }
        
        .column-name {
            font-weight: 600;
            color: #333;
        }
        
        .column-key {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 5px;
        }
        
        .key-primary {
            background: #667eea;
            color: white;
        }
        
        .key-foreign {
            background: #48bb78;
            color: white;
        }
        
        .key-index {
            background: #ed8936;
            color: white;
        }
        
        .nullable {
            color: #718096;
            font-style: italic;
        }
        
        .not-null {
            color: #e53e3e;
            font-weight: 600;
        }
        
        .foreign-keys-section {
            margin-top: 30px;
        }
        
        .fk-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 4px solid #48bb78;
        }
        
        .fk-item strong {
            color: #333;
        }
        
        .fk-link {
            color: #667eea;
            text-decoration: none;
        }
        
        .fk-link:hover {
            text-decoration: underline;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .search-box {
            margin-bottom: 30px;
        }
        
        .search-box input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-database"></i> Довідник бази даних</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="reference-container">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Пошук таблиць або колонок..." onkeyup="filterTables()">
        </div>

        <?php foreach ($tablesInfo as $tableName => $info): ?>
        <div class="table-card" data-table="<?php echo strtolower($tableName); ?>">
            <div class="table-header">
                <h2>
                    <i class="fas fa-table"></i> <?php echo htmlspecialchars($tableName); ?>
                </h2>
                <div class="table-badge">
                    <?php echo $info['record_count']; ?> записів
                </div>
            </div>
            
            <div class="table-body">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($info['columns']); ?></div>
                        <div class="stat-label">Колонок</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $info['record_count']; ?></div>
                        <div class="stat-label">Записів</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($info['foreign_keys']); ?></div>
                        <div class="stat-label">Зв'язків</div>
                    </div>
                </div>

                <div class="columns-section">
                    <h3 class="section-title">
                        <i class="fas fa-columns"></i> Структура таблиці
                    </h3>
                    <table class="columns-table">
                        <thead>
                            <tr>
                                <th>Колонка</th>
                                <th>Тип даних</th>
                                <th>NULL</th>
                                <th>Ключ</th>
                                <th>За замовчуванням</th>
                                <th>Додатково</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($info['columns'] as $col): ?>
                            <tr>
                                <td class="column-name"><?php echo htmlspecialchars($col['Field']); ?></td>
                                <td><?php echo formatDataType($col['Type']); ?></td>
                                <td>
                                    <?php if ($col['Null'] === 'YES'): ?>
                                        <span class="nullable">NULL</span>
                                    <?php else: ?>
                                        <span class="not-null">NOT NULL</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $keys = [];
                                    if ($col['Key'] === 'PRI') $keys[] = '<span class="column-key key-primary">PRIMARY</span>';
                                    if ($col['Key'] === 'MUL') $keys[] = '<span class="column-key key-index">INDEX</span>';
                                    if ($col['Key'] === 'UNI') $keys[] = '<span class="column-key key-index">UNIQUE</span>';
                                    
                                    // Перевіряємо foreign keys
                                    foreach ($info['foreign_keys'] as $fk) {
                                        if ($fk['COLUMN_NAME'] === $col['Field']) {
                                            $keys[] = '<span class="column-key key-foreign">FK</span>';
                                        }
                                    }
                                    
                                    echo implode(' ', $keys);
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($col['Default'] !== null) {
                                        echo '<code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px;">' . htmlspecialchars($col['Default']) . '</code>';
                                    } else {
                                        echo '<span class="nullable">-</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($col['Extra'])) {
                                        echo '<code style="background: #fff3cd; padding: 2px 6px; border-radius: 4px; color: #856404;">' . htmlspecialchars($col['Extra']) . '</code>';
                                    } else {
                                        echo '<span class="nullable">-</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($info['foreign_keys'])): ?>
                <div class="foreign-keys-section">
                    <h3 class="section-title">
                        <i class="fas fa-link"></i> Зовнішні ключі (Foreign Keys)
                    </h3>
                    <?php foreach ($info['foreign_keys'] as $fk): ?>
                    <div class="fk-item">
                        <strong><?php echo htmlspecialchars($fk['COLUMN_NAME']); ?></strong> 
                        → 
                        <a href="#<?php echo strtolower($fk['REFERENCED_TABLE_NAME']); ?>" class="fk-link">
                            <?php echo htmlspecialchars($fk['REFERENCED_TABLE_NAME']); ?>
                        </a>
                        .<?php echo htmlspecialchars($fk['REFERENCED_COLUMN_NAME']); ?>
                        <br>
                        <small style="color: #718096;">Constraint: <?php echo htmlspecialchars($fk['CONSTRAINT_NAME']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <script>
        function filterTables() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const cards = document.querySelectorAll('.table-card');
            
            cards.forEach(card => {
                const tableName = card.getAttribute('data-table');
                const text = card.textContent.toLowerCase();
                
                if (text.includes(filter) || tableName.includes(filter)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        // Плавна прокрутка до таблиці при кліку на foreign key
        document.querySelectorAll('.fk-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetCard = document.querySelector(`[data-table="${targetId}"]`);
                if (targetCard) {
                    targetCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    targetCard.style.animation = 'highlight 2s';
                }
            });
        });
        
        // Додаємо CSS анімацію для підсвітки
        const style = document.createElement('style');
        style.textContent = `
            @keyframes highlight {
                0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7); }
                50% { box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); }
                100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>

