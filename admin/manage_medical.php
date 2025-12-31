<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'Date';
$sortOrder = $_GET['order'] ?? 'DESC';
$searchTerm = $_GET['search'] ?? '';
$filterChild = $_GET['child'] ?? '';
$filterType = $_GET['type'] ?? '';

// Валідація
$allowedSorts = ['ID_Record', 'ID_Dytyny', 'Record_Type', 'Date'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'Date';
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Додавання запису
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_record'])) {
    $idDytyny = intval($_POST['id_dytyny'] ?? 0);
    $recordType = $_POST['record_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    
    if ($idDytyny && $recordType && $description) {
        $stmt = $conn->prepare("INSERT INTO Medical_Records (ID_Dytyny, Record_Type, Description, Date) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isss", $idDytyny, $recordType, $description, $date);
            if ($stmt->execute()) {
                $success = 'Медичний запис успішно додано';
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Редагування запису
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_record'])) {
    $idRecord = intval($_POST['id_record'] ?? 0);
    $idDytyny = intval($_POST['id_dytyny'] ?? 0);
    $recordType = $_POST['record_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    
    if ($idRecord && $idDytyny && $recordType && $description) {
        $stmt = $conn->prepare("UPDATE Medical_Records SET ID_Dytyny = ?, Record_Type = ?, Description = ?, Date = ? WHERE ID_Record = ?");
        if ($stmt) {
            $stmt->bind_param("isssi", $idDytyny, $recordType, $description, $date, $idRecord);
            if ($stmt->execute()) {
                $success = 'Медичний запис успішно оновлено';
                header("Location: manage_medical.php?success=1");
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

// Видалення запису
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_record'])) {
    $idRecord = intval($_POST['id_record'] ?? 0);
    if ($idRecord) {
        $stmt = $conn->prepare("DELETE FROM Medical_Records WHERE ID_Record = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idRecord);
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
$query = "SELECT mr.*, d.Prizvyshche, d.Imya 
          FROM Medical_Records mr 
          JOIN Dity d ON mr.ID_Dytyny = d.ID_Dytyny 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (mr.Description LIKE ? OR d.Prizvyshche LIKE ? OR d.Imya LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'sss';
}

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

$query .= " ORDER BY mr.$sortBy $sortOrder";

// Виконання запиту - завжди використовуємо prepared statement
$stmt = $conn->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $records = $stmt->get_result();
} else {
    $error = 'Помилка підготовки запиту: ' . $conn->error;
    $records = false;
}

// Отримуємо список дітей для фільтра
$children = mysqli_query($conn, "SELECT ID_Dytyny, Prizvyshche, Imya FROM Dity ORDER BY Prizvyshche, Imya");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterChild, $filterType;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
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
        ? '<i class="fas fa-sort-up" style="color: #667eea;"></i>'
        : '<i class="fas fa-sort-down" style="color: #667eea;"></i>';
}

$recordTypes = [
    'vaccination' => 'Вакцинація',
    'allergy' => 'Алергія',
    'chronic' => 'Хронічне захворювання',
    'note' => 'Примітка'
];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Медичні записи - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-heartbeat"></i> Медичні записи</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Форма додавання -->
        <div class="control-panel">
            <h3>Додати медичний запис</h3>
            <form method="POST" class="filters">
                <div class="filter-group">
                    <select name="id_dytyny" required>
                        <option value="">Виберіть дитину *</option>
                        <?php 
                        mysqli_data_seek($children, 0);
                        while ($c = mysqli_fetch_assoc($children)): 
                        ?>
                            <option value="<?php echo $c['ID_Dytyny']; ?>">
                                <?php echo htmlspecialchars($c['Prizvyshche'] . ' ' . $c['Imya']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select name="record_type" required>
                        <option value="">Тип запису *</option>
                        <?php foreach ($recordTypes as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="filter-group" style="flex: 2;">
                    <input type="text" name="description" placeholder="Опис запису *" required>
                </div>
                <button type="submit" name="add_record" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Додати
                </button>
            </form>
        </div>

        <!-- Фільтри та пошук -->
        <div class="control-panel">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                </div>
                <div class="filter-group">
                    <select name="child">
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
                    <select name="type">
                        <option value="">Всі типи</option>
                        <?php foreach ($recordTypes as $key => $label): 
                            $selected = $filterType === $key ? 'selected' : '';
                        ?>
                            <option value="<?php echo $key; ?>" <?php echo $selected; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterChild) || !empty($filterType)): ?>
                    <a href="manage_medical.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця записів -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Record'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Record'); ?></a></th>
                        <th>Дитина</th>
                        <th><a href="<?php echo getSortUrl('Record_Type'); ?>" class="sort-link">Тип <?php echo getSortIcon('Record_Type'); ?></a></th>
                        <th>Опис</th>
                        <th><a href="<?php echo getSortUrl('Date'); ?>" class="sort-link">Дата <?php echo getSortIcon('Date'); ?></a></th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($records && mysqli_num_rows($records) > 0): ?>
                        <?php while ($r = mysqli_fetch_assoc($records)): ?>
                        <tr>
                            <td><?php echo $r['ID_Record']; ?></td>
                            <td><?php echo htmlspecialchars($r['Prizvyshche'] . ' ' . $r['Imya']); ?></td>
                            <td><?php echo $recordTypes[$r['Record_Type']] ?? $r['Record_Type']; ?></td>
                            <td><?php echo htmlspecialchars($r['Description']); ?></td>
                            <td><?php echo htmlspecialchars($r['Date']); ?></td>
                            <td class="actions-col">
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($r)); ?>)" 
                                        class="btn-action btn-edit" title="Редагувати">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити медичний запис?');">
                                    <input type="hidden" name="id_record" value="<?php echo $r['ID_Record']; ?>">
                                    <button type="submit" name="delete_record" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">Записів не знайдено</td>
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
                <h2 style="margin: 0; font-size: 20px; font-weight: 600;"><i class="fas fa-edit"></i> Редагувати медичний запис</h2>
                <span class="close" onclick="closeModal('editModal')" style="color: white; font-size: 28px; font-weight: bold; cursor: pointer; transition: transform 0.2s; line-height: 1;">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body" style="padding: 30px;">
                    <input type="hidden" name="id_record" id="edit_id_record">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Дитина: <span class="required">*</span>
                        </label>
                        <select name="id_dytyny" id="edit_id_dytyny" required class="select-input" style="width: 100%;">
                            <option value="">Виберіть дитину</option>
                            <?php 
                            mysqli_data_seek($children, 0);
                            while ($c = mysqli_fetch_assoc($children)): 
                            ?>
                                <option value="<?php echo $c['ID_Dytyny']; ?>">
                                    <?php echo htmlspecialchars($c['Prizvyshche'] . ' ' . $c['Imya']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Тип запису: <span class="required">*</span>
                            </label>
                            <select name="record_type" id="edit_record_type" required class="select-input" style="width: 100%;">
                                <?php foreach ($recordTypes as $key => $label): ?>
                                    <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                                Дата: <span class="required">*</span>
                            </label>
                            <input type="date" name="date" id="edit_date" required class="search-input" style="width: 100%;">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                            Опис: <span class="required">*</span>
                        </label>
                        <textarea name="description" id="edit_description" rows="4" required class="search-input" style="width: 100%; resize: vertical;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_record" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(record) {
            document.getElementById('edit_id_record').value = record.ID_Record;
            document.getElementById('edit_id_dytyny').value = record.ID_Dytyny;
            document.getElementById('edit_record_type').value = record.Record_Type;
            document.getElementById('edit_date').value = record.Date;
            document.getElementById('edit_description').value = record.Description;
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

