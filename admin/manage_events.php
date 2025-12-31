<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Перевіряємо чи існує таблиця Events, якщо ні - створюємо
$checkTable = mysqli_query($conn, "SHOW TABLES LIKE 'Events'");
if (mysqli_num_rows($checkTable) == 0) {
    $createTable = "CREATE TABLE Events (
        ID_Event INT PRIMARY KEY AUTO_INCREMENT,
        Title VARCHAR(255) NOT NULL,
        Description TEXT,
        Event_Date DATETIME NOT NULL,
        Event_Type ENUM('holiday', 'meeting', 'excursion', 'medical', 'other') DEFAULT 'other',
        ID_Grupy VARCHAR(10) NULL,
        Created_By INT NOT NULL,
        INDEX idx_date (Event_Date),
        INDEX idx_type (Event_Type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    mysqli_query($conn, $createTable);
}

// Додавання події
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $eventType = $_POST['event_type'] ?? 'other';
    $groupId = $_POST['group_id'] ?? '';
    $userId = getUserId();
    
    if ($title && $eventDate) {
        $stmt = $conn->prepare("INSERT INTO Events (Title, Description, Event_Date, Event_Type, ID_Grupy, Created_By) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $groupId = $groupId ?: null;
            $stmt->bind_param("sssssi", $title, $description, $eventDate, $eventType, $groupId, $userId);
            if ($stmt->execute()) {
                $success = 'Подію успішно додано';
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

// Редагування події
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_event'])) {
    $idEvent = intval($_POST['id_event'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $eventType = $_POST['event_type'] ?? 'other';
    $groupId = $_POST['group_id'] ?? '';
    
    if ($idEvent && $title && $eventDate) {
        $stmt = $conn->prepare("UPDATE Events SET Title = ?, Description = ?, Event_Date = ?, Event_Type = ?, ID_Grupy = ? WHERE ID_Event = ?");
        if ($stmt) {
            $groupId = $groupId ?: null;
            $stmt->bind_param("sssssi", $title, $description, $eventDate, $eventType, $groupId, $idEvent);
            if ($stmt->execute()) {
                $success = 'Подію успішно оновлено';
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Видалення події
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    $idEvent = intval($_POST['id_event'] ?? 0);
    if ($idEvent) {
        $stmt = $conn->prepare("DELETE FROM Events WHERE ID_Event = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idEvent);
            if ($stmt->execute()) {
                $success = 'Подію успішно видалено';
            } else {
                $error = 'Помилка видалення: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Отримуємо групи
$groups = mysqli_query($conn, "SELECT * FROM Grupy");

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Event_Date';
$sortOrder = $_GET['order'] ?? 'DESC';
$searchTerm = $_GET['search'] ?? '';
$filterType = $_GET['type'] ?? '';
$filterGroup = $_GET['group'] ?? '';
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

$allowedSorts = ['ID_Event', 'Title', 'Event_Date', 'Event_Type', 'Nazva_Grupy'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Event_Date';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Побудова запиту з фільтрами
$query = "SELECT e.*, g.Nazva_Grupy 
     FROM Events e 
     LEFT JOIN Grupy g ON e.ID_Grupy = g.ID_Grupy 
     WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (e.Title LIKE ? OR e.Description LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ss';
}

if (!empty($filterType)) {
    $query .= " AND e.Event_Type = ?";
    $params[] = $filterType;
    $types .= 's';
}

if (!empty($filterGroup)) {
    $query .= " AND e.ID_Grupy = ?";
    $params[] = $filterGroup;
    $types .= 's';
}

if (!empty($filterDateFrom)) {
    $query .= " AND DATE(e.Event_Date) >= ?";
    $params[] = $filterDateFrom;
    $types .= 's';
}

if (!empty($filterDateTo)) {
    $query .= " AND DATE(e.Event_Date) <= ?";
    $params[] = $filterDateTo;
    $types .= 's';
}

$orderField = ($sortBy === 'Nazva_Grupy') ? 'g.Nazva_Grupy' : 'e.' . $sortBy;
$query .= " ORDER BY $orderField $sortOrder LIMIT 200";

// Виконання запиту
$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $events = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error;
    $events = false;
}

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterType, $filterGroup, $filterDateFrom, $filterDateTo;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterType)) $params['type'] = $filterType;
    if (!empty($filterGroup)) $params['group'] = $filterGroup;
    if (!empty($filterDateFrom)) $params['date_from'] = $filterDateFrom;
    if (!empty($filterDateTo)) $params['date_to'] = $filterDateTo;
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
    <title>Календар подій - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-calendar-alt"></i> Календар подій</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Фільтри -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по назві, опису..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="type" class="select-input">
                        <option value="">Всі типи</option>
                        <option value="holiday" <?php echo $filterType === 'holiday' ? 'selected' : ''; ?>>Свято</option>
                        <option value="meeting" <?php echo $filterType === 'meeting' ? 'selected' : ''; ?>>Збори</option>
                        <option value="excursion" <?php echo $filterType === 'excursion' ? 'selected' : ''; ?>>Екскурсія</option>
                        <option value="medical" <?php echo $filterType === 'medical' ? 'selected' : ''; ?>>Медичний огляд</option>
                        <option value="other" <?php echo $filterType === 'other' ? 'selected' : ''; ?>>Інше</option>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="group" class="select-input">
                        <option value="">Всі групи</option>
                        <?php 
                        mysqli_data_seek($groups, 0);
                        while ($g = mysqli_fetch_assoc($groups)): 
                        ?>
                            <option value="<?php echo $g['ID_Grupy']; ?>" <?php echo $filterGroup == $g['ID_Grupy'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <input type="date" name="date_from" placeholder="Дата від" 
                           value="<?php echo htmlspecialchars($filterDateFrom); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <input type="date" name="date_to" placeholder="Дата до" 
                           value="<?php echo htmlspecialchars($filterDateTo); ?>" class="search-input">
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterType) || !empty($filterGroup) || !empty($filterDateFrom) || !empty($filterDateTo)): ?>
                    <a href="manage_events.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Форма додавання події -->
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 25px; color: #333; font-size: 20px; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-plus-circle"></i> Додати подію
            </h3>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Назва події: <span class="required">*</span>
                        </label>
                        <input type="text" name="title" required class="search-input" 
                               placeholder="Введіть назву події" style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Дата та час: <span class="required">*</span>
                        </label>
                        <input type="datetime-local" name="event_date" required class="search-input" 
                               style="width: 100%;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Тип події:
                        </label>
                        <select name="event_type" class="select-input" style="width: 100%;">
                            <option value="holiday">Свято</option>
                            <option value="meeting">Збори</option>
                            <option value="excursion">Екскурсія</option>
                            <option value="medical">Медичний огляд</option>
                            <option value="other">Інше</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Група:
                        </label>
                        <select name="group_id" class="select-input" style="width: 100%;">
                            <option value="">Всі групи</option>
                            <?php mysqli_data_seek($groups, 0); ?>
                            <?php while ($g = mysqli_fetch_assoc($groups)): ?>
                                <option value="<?php echo $g['ID_Grupy']; ?>">
                                    <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Опис:
                    </label>
                    <textarea name="description" rows="4" class="search-input" 
                              placeholder="Введіть опис події (необов'язково)" 
                              style="width: 100%; resize: vertical;"></textarea>
                </div>
                <div style="text-align: right;">
                    <button type="submit" name="add_event" class="btn btn-primary" 
                            style="padding: 12px 30px; font-size: 16px;">
                        <i class="fas fa-plus"></i> Додати подію
                    </button>
                </div>
            </form>
        </div>

        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-list"></i> Останні події</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('Event_Date'); ?>" style="color: inherit; text-decoration: none;">
                            Дата <?php echo getSortIcon('Event_Date'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Title'); ?>" style="color: inherit; text-decoration: none;">
                            Назва <?php echo getSortIcon('Title'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Event_Type'); ?>" style="color: inherit; text-decoration: none;">
                            Тип <?php echo getSortIcon('Event_Type'); ?>
                        </a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Grupy'); ?>" style="color: inherit; text-decoration: none;">
                            Група <?php echo getSortIcon('Nazva_Grupy'); ?>
                        </a></th>
                        <th>Опис</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($events, 0);
                    $hasEvents = false;
                    while ($event = mysqli_fetch_assoc($events)): 
                        $hasEvents = true;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($event['Event_Date']); ?></td>
                        <td><?php echo htmlspecialchars($event['Title']); ?></td>
                        <td><?php 
                            $types = ['holiday' => 'Свято', 'meeting' => 'Збори', 'excursion' => 'Екскурсія', 'medical' => 'Медичний огляд', 'other' => 'Інше'];
                            echo $types[$event['Event_Type']] ?? $event['Event_Type'];
                        ?></td>
                        <td><?php echo htmlspecialchars($event['Nazva_Grupy'] ?? 'Всі групи'); ?></td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo htmlspecialchars(mb_substr($event['Description'] ?? '-', 0, 50)); ?>
                            <?php if (mb_strlen($event['Description'] ?? '') > 50): ?>...<?php endif; ?>
                        </td>
                        <td class="actions-col">
                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($event)); ?>)" 
                                    class="btn-action btn-edit" title="Редагувати">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display: inline;" 
                                  onsubmit="return confirm('Видалити подію <?php echo htmlspecialchars($event['Title']); ?>?');">
                                <input type="hidden" name="id_event" value="<?php echo $event['ID_Event']; ?>">
                                <button type="submit" name="delete_event" class="btn-action btn-delete" title="Видалити">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$hasEvents): ?>
                    <tr>
                        <td colspan="6" class="no-data">Подій не знайдено</td>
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
                <h2 style="margin: 0; font-size: 20px; font-weight: 600;"><i class="fas fa-edit"></i> Редагувати подію</h2>
                <span class="close" onclick="closeModal('editModal')" style="color: white; font-size: 28px; font-weight: bold; cursor: pointer; transition: transform 0.2s; line-height: 1;">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body" style="padding: 30px;">
                    <input type="hidden" name="id_event" id="edit_id_event">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Назва події: <span class="required">*</span>
                        </label>
                        <input type="text" name="title" id="edit_title" required class="search-input" style="width: 100%;">
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Дата та час: <span class="required">*</span>
                        </label>
                        <input type="datetime-local" name="event_date" id="edit_event_date" required class="search-input" style="width: 100%;">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Тип події:
                            </label>
                            <select name="event_type" id="edit_event_type" class="select-input" style="width: 100%;">
                                <option value="holiday">Свято</option>
                                <option value="meeting">Збори</option>
                                <option value="excursion">Екскурсія</option>
                                <option value="medical">Медичний огляд</option>
                                <option value="other">Інше</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Група:
                            </label>
                            <select name="group_id" id="edit_group_id" class="select-input" style="width: 100%;">
                                <option value="">Всі групи</option>
                                <?php mysqli_data_seek($groups, 0); ?>
                                <?php while ($g = mysqli_fetch_assoc($groups)): ?>
                                    <option value="<?php echo $g['ID_Grupy']; ?>">
                                        <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Опис:
                        </label>
                        <textarea name="description" id="edit_description" rows="4" class="search-input" style="width: 100%; resize: vertical;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_event" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(event) {
            document.getElementById('edit_id_event').value = event.ID_Event;
            document.getElementById('edit_title').value = event.Title;
            document.getElementById('edit_event_date').value = event.Event_Date.replace(' ', 'T').substring(0, 16);
            document.getElementById('edit_event_type').value = event.Event_Type;
            document.getElementById('edit_group_id').value = event.ID_Grupy || '';
            document.getElementById('edit_description').value = event.Description || '';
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

