<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Параметри сортування
$sortBy = $_GET['sort'] ?? 'ID_Grupy';
$sortOrder = $_GET['order'] ?? 'ASC';
$allowedSorts = ['ID_Grupy', 'Nazva_Grupy', 'Vikova_Kategoriya', 'Mistkist', 'current_children'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'ID_Grupy';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Додавання групи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_group'])) {
    $idGrupy = trim($_POST['id_grupy'] ?? '');
    $nazva = trim($_POST['nazva_grupy'] ?? '');
    $vikova = trim($_POST['vikova_kategoriya'] ?? '');
    $mistkist = intval($_POST['mistkist'] ?? 0);
    
    if ($idGrupy && $nazva && $mistkist > 0) {
        $stmt = $conn->prepare("INSERT INTO Grupy (ID_Grupy, Nazva_Grupy, Vikova_Kategoriya, Mistkist, Kilkist_Ditey) VALUES (?, ?, ?, ?, 0)");
        if ($stmt) {
            $stmt->bind_param("sssi", $idGrupy, $nazva, $vikova, $mistkist);
            if ($stmt->execute()) {
                $success = 'Групу успішно додано';
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Редагування групи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_group'])) {
    $idGrupy = trim($_POST['id_grupy'] ?? '');
    $nazva = trim($_POST['nazva_grupy'] ?? '');
    $vikova = trim($_POST['vikova_kategoriya'] ?? '');
    $mistkist = intval($_POST['mistkist'] ?? 0);
    
    if ($idGrupy && $nazva && $mistkist > 0) {
        $stmt = $conn->prepare("UPDATE Grupy SET Nazva_Grupy = ?, Vikova_Kategoriya = ?, Mistkist = ? WHERE ID_Grupy = ?");
        if ($stmt) {
            $stmt->bind_param("ssis", $nazva, $vikova, $mistkist, $idGrupy);
            if ($stmt->execute()) {
                $success = 'Групу успішно оновлено';
            } else {
                $error = 'Помилка: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Видалення групи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_group'])) {
    $idGrupy = trim($_POST['id_grupy'] ?? '');
    if ($idGrupy) {
        // Перевірка чи є діти в групі
        $checkChildren = $conn->prepare("SELECT COUNT(*) as count FROM Dity WHERE ID_Grupy = ?");
        $checkChildren->bind_param("s", $idGrupy);
        $checkChildren->execute();
        $result = $checkChildren->get_result();
        $row = $result->fetch_assoc();
        $checkChildren->close();
        
        if ($row['count'] > 0) {
            $error = 'Неможливо видалити групу, оскільки в ній є діти';
        } else {
            $stmt = $conn->prepare("DELETE FROM Grupy WHERE ID_Grupy = ?");
            if ($stmt) {
                $stmt->bind_param("s", $idGrupy);
                if ($stmt->execute()) {
                    $success = 'Групу успішно видалено';
                } else {
                    $error = 'Помилка видалення: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// Отримуємо групи з сортуванням
$query = "SELECT g.*, COUNT(d.ID_Dytyny) as current_children 
          FROM Grupy g 
          LEFT JOIN Dity d ON g.ID_Grupy = d.ID_Grupy 
          GROUP BY g.ID_Grupy 
          ORDER BY $sortBy $sortOrder";
$groups = mysqli_query($conn, $query);

function getSortUrl($field) {
    global $sortBy, $sortOrder;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    return '?sort=' . $field . '&order=' . $newOrder;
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
    <title>Управління групами - ІС "Дитячий Садочок"</title>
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
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(2px);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            margin: 3% auto;
            padding: 0;
            border-radius: 12px;
            max-width: 600px;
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
        <h1><i class="fas fa-layer-group"></i> Управління групами</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="control-panel">
            <div class="actions">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Додати групу
                </button>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Grupy'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Grupy'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Grupy'); ?>" class="sort-link">Назва <?php echo getSortIcon('Nazva_Grupy'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Vikova_Kategoriya'); ?>" class="sort-link">Вікова категорія <?php echo getSortIcon('Vikova_Kategoriya'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Mistkist'); ?>" class="sort-link">Місткість <?php echo getSortIcon('Mistkist'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('current_children'); ?>" class="sort-link">Дітей зараз <?php echo getSortIcon('current_children'); ?></a></th>
                        <th>Вільних місць</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($groups) > 0): ?>
                        <?php while ($group = mysqli_fetch_assoc($groups)): 
                            $free = $group['Mistkist'] - $group['current_children'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($group['ID_Grupy']); ?></td>
                            <td><?php echo htmlspecialchars($group['Nazva_Grupy']); ?></td>
                            <td><?php echo htmlspecialchars($group['Vikova_Kategoriya'] ?? '-'); ?></td>
                            <td><?php echo $group['Mistkist']; ?></td>
                            <td><?php echo $group['current_children']; ?></td>
                            <td style="color: <?php echo $free > 0 ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                                <?php echo $free; ?>
                            </td>
                            <td class="actions-col">
                                <a href="view_group_details.php?id=<?php echo htmlspecialchars($group['ID_Grupy']); ?>" 
                                   class="btn-action btn-edit" title="Деталі">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($group)); ?>)" 
                                        class="btn-action btn-edit" title="Редагувати">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($group['current_children'] == 0): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити групу <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>?');">
                                    <input type="hidden" name="id_grupy" value="<?php echo htmlspecialchars($group['ID_Grupy']); ?>">
                                    <button type="submit" name="delete_group" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Груп не знайдено</td>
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
                <h2><i class="fas fa-plus-circle"></i> Додати групу</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>ID групи: <span class="required">*</span></label>
                        <input type="text" name="id_grupy" required class="search-input" placeholder="G001">
                    </div>
                    <div class="form-group">
                        <label>Назва групи: <span class="required">*</span></label>
                        <input type="text" name="nazva_grupy" required class="search-input" placeholder="Молодша група">
                    </div>
                    <div class="form-group">
                        <label>Вікова категорія:</label>
                        <input type="text" name="vikova_kategoriya" class="search-input" placeholder="3-4 роки">
                    </div>
                    <div class="form-group">
                        <label>Місткість: <span class="required">*</span></label>
                        <input type="number" name="mistkist" required class="search-input" min="1" value="20">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('addModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="add_group" class="btn btn-primary">Додати</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальне вікно редагування -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Редагувати групу</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="id_grupy" id="edit_id_grupy">
                    <div class="form-group">
                        <label>Назва групи: <span class="required">*</span></label>
                        <input type="text" name="nazva_grupy" id="edit_nazva_grupy" required class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Вікова категорія:</label>
                        <input type="text" name="vikova_kategoriya" id="edit_vikova_kategoriya" class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Місткість: <span class="required">*</span></label>
                        <input type="number" name="mistkist" id="edit_mistkist" required class="search-input" min="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_group" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function openEditModal(group) {
            document.getElementById('edit_id_grupy').value = group.ID_Grupy;
            document.getElementById('edit_nazva_grupy').value = group.Nazva_Grupy;
            document.getElementById('edit_vikova_kategoriya').value = group.Vikova_Kategoriya || '';
            document.getElementById('edit_mistkist').value = group.Mistkist;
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
