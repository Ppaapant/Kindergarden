<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування
$sortBy = $_GET['sort'] ?? 'ID_Posady';
$sortOrder = $_GET['order'] ?? 'ASC';
$allowedSorts = ['ID_Posady', 'Nazva_Posady'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'ID_Posady';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Додавання посади
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_position'])) {
    $idPosady = trim($_POST['id_posady'] ?? '');
    $nazva = trim($_POST['nazva_posady'] ?? '');
    
    if (empty($idPosady)) {
        $error = 'Введіть ID посади';
    } elseif (empty($nazva)) {
        $error = 'Введіть назву посади';
    } else {
        // Перевіряємо чи такий ID вже існує
        $checkId = $conn->prepare("SELECT ID_Posady FROM Posady WHERE ID_Posady = ?");
        if ($checkId) {
            $checkId->bind_param("s", $idPosady);
            $checkId->execute();
            $idExists = $checkId->get_result()->num_rows > 0;
            $checkId->close();
            
            if ($idExists) {
                $error = 'Посада з таким ID вже існує. Виберіть інший ID.';
            } else {
                // ID_Posady - VARCHAR, тому використовуємо 's' (string)
                $stmt = $conn->prepare("INSERT INTO Posady (ID_Posady, Nazva_Posady) VALUES (?, ?)");
                if ($stmt) {
                    $stmt->bind_param("ss", $idPosady, $nazva);
                    if ($stmt->execute()) {
                        $success = 'Посаду успішно додано. ID: ' . htmlspecialchars($idPosady);
                    } else {
                        $error = 'Помилка: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = 'Помилка підготовки запиту: ' . $conn->error;
                }
            }
        } else {
            $error = 'Помилка перевірки ID: ' . $conn->error;
        }
    }
}

// Редагування посади
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_position'])) {
    $idPosady = trim($_POST['id_posady'] ?? ''); // ID_Posady - VARCHAR, не intval
    $nazva = trim($_POST['nazva_posady'] ?? '');
    
    if (empty($idPosady) || empty($nazva)) {
        $error = 'Заповніть всі поля';
    } else {
        // ID_Posady - VARCHAR, тому використовуємо 's' (string)
        $stmt = $conn->prepare("UPDATE Posady SET Nazva_Posady = ? WHERE ID_Posady = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $nazva, $idPosady);
            if ($stmt->execute()) {
                $success = 'Посаду успішно оновлено';
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Помилка підготовки запиту: ' . $conn->error;
        }
    }
}

// Видалення посади
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_position'])) {
    $idPosady = trim($_POST['id_posady'] ?? ''); // ID_Posady - VARCHAR, не intval
    if (!empty($idPosady)) {
        // Перевірка чи є персонал з цією посадою
        $checkPersonal = $conn->prepare("SELECT COUNT(*) as count FROM Personal WHERE ID_Posady = ?");
        $checkPersonal->bind_param("s", $idPosady); // 's' для VARCHAR
        $checkPersonal->execute();
        $result = $checkPersonal->get_result();
        $row = $result->fetch_assoc();
        $checkPersonal->close();
        
        if ($row['count'] > 0) {
            $error = 'Неможливо видалити посаду, оскільки є персонал з цією посадою';
        } else {
            $stmt = $conn->prepare("DELETE FROM Posady WHERE ID_Posady = ?");
            if ($stmt) {
                $stmt->bind_param("s", $idPosady); // 's' для VARCHAR
                if ($stmt->execute()) {
                    $success = 'Посаду успішно видалено';
                } else {
                    $error = 'Помилка видалення: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// Параметри фільтрації
$searchTerm = $_GET['search'] ?? '';

// Побудова запиту з фільтрами
$query = "SELECT p.*, COUNT(per.ID_Personalu) as personnel_count 
          FROM Posady p 
          LEFT JOIN Personal per ON p.ID_Posady = per.ID_Posady 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (p.Nazva_Posady LIKE ? OR p.ID_Posady LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'ss';
}

$query .= " GROUP BY p.ID_Posady ORDER BY p.$sortBy $sortOrder";

// Виконання запиту
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $positions = $stmt->get_result();
    } else {
        $error = 'Помилка підготовки запиту: ' . $conn->error;
        $positions = false;
    }
} else {
    $positions = mysqli_query($conn, $query);
}

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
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
    <title>Управління посадами - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 3% auto;
            padding: 0;
            border-radius: 12px;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: slideDown 0.3s;
            overflow: hidden;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
        }
        
        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
            line-height: 1;
        }
        
        .close:hover {
            transform: scale(1.2);
            opacity: 0.8;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-body .form-group {
            margin-bottom: 20px;
            display: block !important;
            width: 100% !important;
        }
        
        .modal-body .form-group label {
            display: block !important;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .modal-body .form-group input {
            width: 100% !important;
            padding: 10px !important;
            border: 2px solid #e9ecef !important;
            border-radius: 8px !important;
            font-size: 14px !important;
            box-sizing: border-box !important;
            display: block !important;
        }
        
        .modal-body .form-group input:focus {
            outline: none;
            border-color: #667eea !important;
        }
        
        .modal-footer {
            padding: 20px 30px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-briefcase"></i> Управління посадами</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="control-panel">
            <div class="actions">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Додати посаду
                </button>
            </div>
            
            <!-- Фільтри -->
            <form method="GET" class="filters" style="margin-top: 15px;">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по назві посади або ID..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm)): ?>
                    <a href="manage_positions.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Posady'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Posady'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Posady'); ?>" class="sort-link">Назва посади <?php echo getSortIcon('Nazva_Posady'); ?></a></th>
                        <th>Кількість персоналу</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($positions) > 0): ?>
                        <?php while ($pos = mysqli_fetch_assoc($positions)): ?>
                        <tr>
                            <td><?php echo $pos['ID_Posady']; ?></td>
                            <td><?php echo htmlspecialchars($pos['Nazva_Posady']); ?></td>
                            <td><?php echo $pos['personnel_count']; ?></td>
                            <td class="actions-col">
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($pos)); ?>)" 
                                        class="btn-action btn-edit" title="Редагувати">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($pos['personnel_count'] == 0): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити посаду <?php echo htmlspecialchars($pos['Nazva_Posady']); ?>?');">
                                    <input type="hidden" name="id_posady" value="<?php echo $pos['ID_Posady']; ?>">
                                    <button type="submit" name="delete_position" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Посад не знайдено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Модальне вікно додавання -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Додати посаду</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>ID посади: <span class="required">*</span></label>
                        <input type="text" name="id_posady" placeholder="Наприклад: P001" required class="search-input">
                        <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">Введіть унікальний ID посади</small>
                    </div>
                    <div class="form-group">
                        <label>Назва посади: <span class="required">*</span></label>
                        <input type="text" name="nazva_posady" required class="search-input">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('addModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="add_position" class="btn btn-primary">Додати</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальне вікно редагування -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Редагувати посаду</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="id_posady" id="edit_id_posady">
                    <div class="form-group">
                        <label>Назва посади: <span class="required">*</span></label>
                        <input type="text" name="nazva_posady" id="edit_nazva_posady" required class="search-input">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_position" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function openEditModal(position) {
            document.getElementById('edit_id_posady').value = position.ID_Posady;
            document.getElementById('edit_nazva_posady').value = position.Nazva_Posady;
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

