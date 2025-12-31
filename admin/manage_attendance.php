<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Data_Zapysu';
$sortOrder = $_GET['order'] ?? 'DESC';
$filterDate = $_GET['date'] ?? '';
$filterChild = $_GET['child'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Валідація
$allowedSorts = ['ID_Zapysu', 'Data_Zapysu', 'Status', 'Temperature'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Data_Zapysu';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Видалення запису
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_record'])) {
    $idZapysu = $_POST['id_zapysu'] ?? '';
    if ($idZapysu) {
        $stmt = $conn->prepare("DELETE FROM Zhurnal WHERE ID_Zapysu = ?");
        if ($stmt) {
            $stmt->bind_param("s", $idZapysu);
            if ($stmt->execute()) {
                $success = 'Запис успішно видалено';
            } else {
                $error = 'Помилка видалення: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Побудова запиту
$query = "SELECT z.*, d.Prizvyshche, d.Imya, g.Nazva_Grupy, u.Login as Teacher_Login
          FROM Zhurnal z 
          JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny 
          LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
          LEFT JOIN Users u ON z.ID_Teacher = u.ID_User 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($filterDate)) {
    $query .= " AND z.Data_Zapysu = ?";
    $params[] = $filterDate;
    $types .= 's';
}

if (!empty($filterChild)) {
    $query .= " AND z.ID_Dytyny = ?";
    $params[] = intval($filterChild);
    $types .= 'i';
}

if (!empty($filterStatus)) {
    $query .= " AND z.Status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

$query .= " ORDER BY z.$sortBy $sortOrder LIMIT 500";

// Виконання запиту
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $records = $stmt->get_result();
    } else {
        $error = 'Помилка підготовки запиту: ' . $conn->error;
        $records = false;
    }
} else {
    $records = mysqli_query($conn, $query);
}

// Отримуємо список дітей для фільтра
$children = mysqli_query($conn, "SELECT ID_Dytyny, Prizvyshche, Imya FROM Dity ORDER BY Prizvyshche, Imya");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $filterDate, $filterChild, $filterStatus;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($filterDate)) $params['date'] = $filterDate;
    if (!empty($filterChild)) $params['child'] = $filterChild;
    if (!empty($filterStatus)) $params['status'] = $filterStatus;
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
    <title>Журнал відвідуваності - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-calendar-check"></i> Журнал відвідуваності</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" 
                           placeholder="Дата" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="child" class="select-input">
                        <option value="">Всі діти</option>
                        <?php 
                        mysqli_data_seek($children, 0);
                        while ($c = mysqli_fetch_assoc($children)): 
                            $selected = $filterChild == $c['ID_Dytyny'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $c['ID_Dytyny']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($c['Prizvyshche'] . ' ' . $c['Imya']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="status" class="select-input">
                        <option value="">Всі статуси</option>
                        <option value="present" <?php echo $filterStatus === 'present' ? 'selected' : ''; ?>>Був</option>
                        <option value="absent" <?php echo $filterStatus === 'absent' ? 'selected' : ''; ?>>Не був</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Фільтрувати</button>
                <?php if (!empty($filterDate) || !empty($filterChild) || !empty($filterStatus)): ?>
                    <a href="manage_attendance.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця записів -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Zapysu'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Zapysu'); ?></a></th>
                        <th>Дитина</th>
                        <th>Група</th>
                        <th><a href="<?php echo getSortUrl('Data_Zapysu'); ?>" class="sort-link">Дата <?php echo getSortIcon('Data_Zapysu'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Status'); ?>" class="sort-link">Статус <?php echo getSortIcon('Status'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Temperature'); ?>" class="sort-link">Температура <?php echo getSortIcon('Temperature'); ?></a></th>
                        <th>Причина відсутності</th>
                        <th>Примітки</th>
                        <th>Вихователь</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($records && mysqli_num_rows($records) > 0): ?>
                        <?php while ($r = mysqli_fetch_assoc($records)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['ID_Zapysu']); ?></td>
                            <td><?php echo htmlspecialchars($r['Prizvyshche'] . ' ' . $r['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($r['Nazva_Grupy'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($r['Data_Zapysu']); ?></td>
                            <td>
                                <?php if ($r['Status'] === 'present'): ?>
                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Був</span>
                                <?php else: ?>
                                    <span style="color: #dc3545;"><i class="fas fa-times-circle"></i> Не був</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo isset($r['Temperature']) && $r['Temperature'] !== null ? htmlspecialchars($r['Temperature']) . '°C' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($r['Reason_Absence'] ?? '-'); ?></td>
                            <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(mb_substr($r['Notes'] ?? $r['Prymitka'] ?? '-', 0, 50)); ?>
                                <?php if (mb_strlen($r['Notes'] ?? $r['Prymitka'] ?? '') > 50): ?>...<?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($r['Teacher_Login'] ?? '-'); ?></td>
                            <td class="actions-col">
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити запис?');">
                                    <input type="hidden" name="id_zapysu" value="<?php echo htmlspecialchars($r['ID_Zapysu']); ?>">
                                    <button type="submit" name="delete_record" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="no-data">Записів не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

