<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування
$sortBy = $_GET['sort'] ?? 'ID_Dytyny';
$sortOrder = $_GET['order'] ?? 'ASC';

// Валідація параметрів сортування
$allowedSorts = ['ID_Dytyny', 'Prizvyshche', 'Imya', 'Data_Narodzhennya', 'Data_Vstupu', 'Nazva_Grupy'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'ID_Dytyny';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Побудова запиту з JOIN для отримання назви групи - показуємо ВСІХ дітей
$query = "SELECT d.*, g.Nazva_Grupy 
          FROM Dity d 
          LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
          ORDER BY $sortBy $sortOrder";

$children = mysqli_query($conn, $query);

// Функція для генерації URL сортування
function getSortUrl($field) {
    global $sortBy, $sortOrder;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    return '?sort=' . $field . '&order=' . $newOrder;
}

// Функція для відображення іконки сортування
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
    <title>Перегляд дітей - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-child"></i> Перегляд дітей</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Панель управління -->
        <div class="control-panel">
            <div class="actions">
                <a href="form_add_child.html" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Додати дитину
                </a>
                <a href="search_children.php" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Знайти дитину
                </a>
                <a href="manage_children.php" class="btn btn-secondary">
                    <i class="fas fa-sync"></i> Оновити
                </a>
            </div>
        </div>

        <!-- Таблиця дітей -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>
                            <a href="<?php echo getSortUrl('ID_Dytyny'); ?>" class="sort-link">
                                ID <?php echo getSortIcon('ID_Dytyny'); ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?php echo getSortUrl('Prizvyshche'); ?>" class="sort-link">
                                Прізвище <?php echo getSortIcon('Prizvyshche'); ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?php echo getSortUrl('Imya'); ?>" class="sort-link">
                                Ім'я <?php echo getSortIcon('Imya'); ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?php echo getSortUrl('Data_Narodzhennya'); ?>" class="sort-link">
                                Дата народження <?php echo getSortIcon('Data_Narodzhennya'); ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?php echo getSortUrl('Nazva_Grupy'); ?>" class="sort-link">
                                Група <?php echo getSortIcon('Nazva_Grupy'); ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?php echo getSortUrl('Data_Vstupu'); ?>" class="sort-link">
                                Дата вступу <?php echo getSortIcon('Data_Vstupu'); ?>
                            </a>
                        </th>
                        <th>Стать</th>
                        <th>Батьки</th>
                        <th>Телефон</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($children && mysqli_num_rows($children) > 0): ?>
                        <?php while ($child = mysqli_fetch_assoc($children)): ?>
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
                                <a href="view_child_details.php?id=<?php echo $child['ID_Dytyny']; ?>" 
                                   class="btn-action btn-edit" 
                                   title="Деталі" style="background: #17a2b8;">
                                    <i class="fas fa-eye"></i>
                                </a>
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

        <!-- Статистика -->
        <?php if ($children && mysqli_num_rows($children) > 0): ?>
            <?php 
            mysqli_data_seek($children, 0);
            $total = mysqli_num_rows($children);
            ?>
            <div class="stats">
                <span>Всього дітей: <strong><?php echo $total; ?></strong></span>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

