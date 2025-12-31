<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$searchTerm = $_GET['search'] ?? '';
$filterGroup = $_GET['group'] ?? '';
$results = null;

if (!empty($searchTerm) || !empty($filterGroup)) {
    $query = "SELECT d.*, g.Nazva_Grupy 
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if (!empty($searchTerm)) {
        $query .= " AND (d.Prizvyshche LIKE ? OR d.Imya LIKE ? OR CAST(d.ID_Dytyny AS CHAR) LIKE ?)";
        $searchPattern = "%$searchTerm%";
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $types .= 'sss';
    }
    
    if (!empty($filterGroup)) {
        $query .= " AND d.ID_Grupy = ?";
        $params[] = $filterGroup;
        $types .= 's';
    }
    
    $query .= " ORDER BY d.Prizvyshche, d.Imya";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $results = $stmt->get_result();
        }
    } else {
        $results = mysqli_query($conn, $query);
    }
}

// Отримуємо список груп для фільтра
$groups = mysqli_query($conn, "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пошук дитини - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-search"></i> Пошук дитини</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Форма пошуку -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" 
                           name="search" 
                           placeholder="Пошук по ПІБ або ID..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>"
                           class="search-input">
                </div>
                <div class="filter-group">
                    <select name="group" class="select-input">
                        <option value="">Всі групи</option>
                        <?php 
                        mysqli_data_seek($groups, 0);
                        while ($g = mysqli_fetch_assoc($groups)): 
                            $selected = $filterGroup === $g['ID_Grupy'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo htmlspecialchars($g['ID_Grupy']); ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-search">
                    <i class="fas fa-search"></i> Шукати
                </button>
                <?php if (!empty($searchTerm) || !empty($filterGroup)): ?>
                    <a href="search_children.php" class="btn btn-clear">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Результати пошуку -->
        <?php if ($results !== null): ?>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Прізвище</th>
                            <th>Ім'я</th>
                            <th>Дата народження</th>
                            <th>Група</th>
                            <th>Дата вступу</th>
                            <th>Стать</th>
                            <th>Батьки</th>
                            <th>Телефон</th>
                            <th class="actions-col">Дії</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($results) > 0): ?>
                            <?php while ($child = mysqli_fetch_assoc($results)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($child['ID_Dytyny']); ?></td>
                                <td><?php echo htmlspecialchars($child['Prizvyshche']); ?></td>
                                <td><?php echo htmlspecialchars($child['Imya']); ?></td>
                                <td><?php echo htmlspecialchars($child['Data_Narodzhennya'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($child['Data_Vstupu'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($child['Stat'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($child['Imya_Batkiv'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($child['Telefon_Batkiv'] ?? '-'); ?></td>
                                <td class="actions-col">
                                    <a href="script_edit_step2.php?id=<?php echo $child['ID_Dytyny']; ?>" 
                                       class="btn-action btn-edit" 
                                       title="Редагувати">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="script_delete_child.php?id=<?php echo $child['ID_Dytyny']; ?>" 
                                       class="btn-action btn-delete" 
                                       title="Видалити"
                                       onclick="return confirm('Ви впевнені, що хочете видалити дитину <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?>?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="no-data">
                                    <i class="fas fa-info-circle"></i> Дітей не знайдено
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (mysqli_num_rows($results) > 0): ?>
                <div class="stats">
                    <span>Знайдено: <strong><?php echo mysqli_num_rows($results); ?></strong> дітей</span>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="stats" style="text-align: center; padding: 40px;">
                <i class="fas fa-search" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <p style="color: #6c757d;">Введіть критерії пошуку та натисніть "Шукати"</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

