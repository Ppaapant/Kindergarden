<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';

// Перевіряємо структуру таблиці Personal
$checkPersonalStructure = mysqli_query($conn, "SHOW COLUMNS FROM Personal WHERE Field = 'ID_Personalu'");
$personalIdType = 'int';
$hasAutoIncrement = false;
if ($checkPersonalStructure && $col = mysqli_fetch_assoc($checkPersonalStructure)) {
    $personalIdType = $col['Type'];
    $hasAutoIncrement = stripos($col['Extra'], 'auto_increment') !== false;
    // Якщо це INT без AUTO_INCREMENT, спробуємо додати AUTO_INCREMENT
    if (!$hasAutoIncrement && stripos($col['Type'], 'int') !== false) {
        @mysqli_query($conn, "ALTER TABLE Personal MODIFY COLUMN ID_Personalu INT AUTO_INCREMENT");
        $hasAutoIncrement = true; // Оновлюємо після спроби виправлення
    }
}

// Параметри сортування та фільтрації
$sortBy = $_GET['sort'] ?? 'ID_Personalu';
$sortOrder = $_GET['order'] ?? 'ASC';
$searchTerm = $_GET['search'] ?? '';
$filterPosition = $_GET['position'] ?? '';

// Валідація
$allowedSorts = ['ID_Personalu', 'Prizvyshche', 'Imya', 'Telefon', 'Nazva_Posady'];
$sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'ID_Personalu';
$sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';

// Додавання персоналу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_personnel'])) {
    $prizvyshche = trim($_POST['prizvyshche'] ?? '');
    $imya = trim($_POST['imya'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $idPosady = trim($_POST['id_posady'] ?? ''); // ID_Posady - VARCHAR (наприклад "P001")
    $idPersonaluManual = trim($_POST['id_personalu_manual'] ?? ''); // ID_Personalu вручну (опціонально)
    
    if (empty($prizvyshche) || empty($imya) || empty($idPosady)) {
        $error = 'Заповніть всі обов\'язкові поля';
    } else {
        // Перевіряємо чи існує посада в таблиці Posady
        $checkPosada = $conn->prepare("SELECT ID_Posady FROM Posady WHERE ID_Posady = ?");
        if ($checkPosada) {
            $checkPosada->bind_param("s", $idPosady);
            $checkPosada->execute();
            $posadaResult = $checkPosada->get_result();
            
            if ($posadaResult->num_rows === 0) {
                $error = 'Обрана посада не існує в системі. Будь ласка, виберіть іншу посаду.';
                $checkPosada->close();
            } else {
                $checkPosada->close();
                
                $telefon = !empty($telefon) ? $telefon : null;
                
                // Якщо ID введено вручну, використовуємо його
                $idPersonalu = null;
                if (!empty($idPersonaluManual)) {
                    // Перевіряємо чи такий ID вже існує
                    $checkId = $conn->prepare("SELECT ID_Personalu FROM Personal WHERE ID_Personalu = ?");
                    $checkId->bind_param("s", $idPersonaluManual);
                    $checkId->execute();
                    $idExists = $checkId->get_result()->num_rows > 0;
                    $checkId->close();
                    if ($idExists) {
                        $error = 'Персонал з таким ID вже існує. Виберіть інший ID.';
                    } else {
                        $idPersonalu = $idPersonaluManual;
                    }
                } elseif (!$hasAutoIncrement) {
                    // Генеруємо ID_Personalu якщо потрібно (якщо не AUTO_INCREMENT і не введено вручну)
                    // Якщо ID_Personalu - VARCHAR, генеруємо унікальний ID
                    if (stripos($personalIdType, 'varchar') !== false || stripos($personalIdType, 'char') !== false) {
                        // Генеруємо ID типу "P001", "P002" тощо
                        $maxIdResult = mysqli_query($conn, "SELECT MAX(CAST(SUBSTRING(ID_Personalu, 2) AS UNSIGNED)) as max_id FROM Personal WHERE ID_Personalu LIKE 'P%'");
                        $maxId = 0;
                        if ($maxIdResult && $row = mysqli_fetch_assoc($maxIdResult)) {
                            $maxId = intval($row['max_id'] ?? 0);
                        }
                        $idPersonalu = 'P' . str_pad($maxId + 1, 3, '0', STR_PAD_LEFT);
                    } else {
                        // Якщо INT без AUTO_INCREMENT, генеруємо наступний ID
                        $maxIdResult = mysqli_query($conn, "SELECT MAX(ID_Personalu) as max_id FROM Personal");
                        $maxId = 0;
                        if ($maxIdResult && $row = mysqli_fetch_assoc($maxIdResult)) {
                            $maxId = intval($row['max_id'] ?? 0);
                        }
                        $idPersonalu = $maxId + 1;
                    }
                }
                
                // ID_Posady - VARCHAR, тому використовуємо 's' (string)
                if ($idPersonalu !== null) {
                    // Якщо потрібно вказати ID_Personalu вручну
                    if ($telefon === null) {
                        $stmt = $conn->prepare("INSERT INTO Personal (ID_Personalu, Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, NULL, ?)");
                        if (is_string($idPersonalu)) {
                            $stmt->bind_param("ssss", $idPersonalu, $prizvyshche, $imya, $idPosady);
                        } else {
                            $stmt->bind_param("isss", $idPersonalu, $prizvyshche, $imya, $idPosady);
                        }
                    } else {
                        $stmt = $conn->prepare("INSERT INTO Personal (ID_Personalu, Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, ?, ?)");
                        if (is_string($idPersonalu)) {
                            $stmt->bind_param("sssss", $idPersonalu, $prizvyshche, $imya, $telefon, $idPosady);
                        } else {
                            $stmt->bind_param("issss", $idPersonalu, $prizvyshche, $imya, $telefon, $idPosady);
                        }
                    }
                } else {
                    // AUTO_INCREMENT - не вказуємо ID_Personalu
                    if ($telefon === null) {
                        $stmt = $conn->prepare("INSERT INTO Personal (Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, NULL, ?)");
                        $stmt->bind_param("sss", $prizvyshche, $imya, $idPosady);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO Personal (Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("ssss", $prizvyshche, $imya, $telefon, $idPosady);
                    }
                }
                
                // Виконуємо запит тільки якщо немає помилок
                if ($stmt && empty($error)) {
                    if ($stmt->execute()) {
                        // Якщо ID був згенерований вручну, зберігаємо його
                        if ($idPersonalu !== null) {
                            $newPersonaluId = $idPersonalu;
                        } else {
                            $newPersonaluId = $conn->insert_id;
                        }
                        // Перевіряємо чи ID отримано
                        if (empty($newPersonaluId)) {
                            // Якщо insert_id порожній, спробуємо отримати ID з останнього запису
                            $lastIdQuery = mysqli_query($conn, "SELECT ID_Personalu FROM Personal ORDER BY ID_Personalu DESC LIMIT 1");
                            if ($lastIdQuery && $lastRow = mysqli_fetch_assoc($lastIdQuery)) {
                                $newPersonaluId = $lastRow['ID_Personalu'];
                            }
                        }
                        $success = 'Персонал успішно додано' . (!empty($newPersonaluId) ? '. ID: ' . htmlspecialchars($newPersonaluId) : '');
                    } else {
                        $errorMsg = $stmt->error;
                        // Детальна обробка помилок
                        if (stripos($errorMsg, 'Duplicate entry') !== false) {
                            $error = 'Помилка: Працівник з такими даними вже існує або проблема з PRIMARY KEY. ' . htmlspecialchars($errorMsg);
                        } else {
                            $error = 'Помилка створення персоналу: ' . htmlspecialchars($errorMsg);
                        }
                    }
                    $stmt->close();
                } else {
                    $error = 'Помилка підготовки запиту: ' . $conn->error;
                }
            }
        } else {
            $error = 'Помилка перевірки посади: ' . $conn->error;
        }
    }
}

// Редагування персоналу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_personnel'])) {
    $idPersonaluRaw = $_POST['id_personalu'] ?? '';
    $prizvyshche = trim($_POST['prizvyshche'] ?? '');
    $imya = trim($_POST['imya'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $idPosady = trim($_POST['id_posady'] ?? ''); // ID_Posady - VARCHAR (наприклад "P001")
    
    // ID_Personalu може бути INT або VARCHAR, тому не використовуємо intval
    $idPersonalu = trim($idPersonaluRaw);
    
    if (!empty($idPersonalu) && $prizvyshche && $imya && $idPosady) {
        // Перевіряємо чи існує посада
        $checkPosada = $conn->prepare("SELECT ID_Posady FROM Posady WHERE ID_Posady = ?");
        if ($checkPosada) {
            $checkPosada->bind_param("s", $idPosady);
            $checkPosada->execute();
            $posadaResult = $checkPosada->get_result();
            
            if ($posadaResult->num_rows === 0) {
                $error = 'Обрана посада не існує в системі. Будь ласка, виберіть іншу посаду.';
                $checkPosada->close();
            } else {
                $checkPosada->close();
                
                $telefon = !empty($telefon) ? $telefon : null;
                
                // ID_Posady - VARCHAR, ID_Personalu може бути INT або VARCHAR - використовуємо 's' для обох
                if ($telefon === null) {
                    $stmt = $conn->prepare("UPDATE Personal SET Prizvyshche = ?, Imya = ?, Telefon = NULL, ID_Posady = ? WHERE ID_Personalu = ?");
                    $stmt->bind_param("ssss", $prizvyshche, $imya, $idPosady, $idPersonalu);
                } else {
                    $stmt = $conn->prepare("UPDATE Personal SET Prizvyshche = ?, Imya = ?, Telefon = ?, ID_Posady = ? WHERE ID_Personalu = ?");
                    $stmt->bind_param("sssss", $prizvyshche, $imya, $telefon, $idPosady, $idPersonalu);
                }
                
                if ($stmt) {
                    if ($stmt->execute()) {
                        $success = 'Дані персоналу оновлено';
                    } else {
                        $error = 'Помилка: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = 'Помилка підготовки запиту: ' . $conn->error;
                }
            }
        } else {
            $error = 'Помилка перевірки посади: ' . $conn->error;
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Видалення персоналу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_personnel'])) {
    $idPersonaluRaw = $_POST['id_personalu'] ?? '';
    $idPersonalu = trim($idPersonaluRaw); // ID_Personalu може бути INT або VARCHAR
    if (!empty($idPersonalu)) {
        // Перевірка чи є акаунт для цього персоналу
        $checkUser = $conn->prepare("SELECT ID_User FROM Users WHERE ID_Personalu = ?");
        $checkUser->bind_param("s", $idPersonalu);
        $checkUser->execute();
        $userResult = $checkUser->get_result();
        
        if ($userResult->num_rows > 0) {
            $error = 'Неможливо видалити персонал, для якого створено акаунт. Спочатку видаліть акаунт.';
        } else {
            $stmt = $conn->prepare("DELETE FROM Personal WHERE ID_Personalu = ?");
            if ($stmt) {
                $stmt->bind_param("s", $idPersonalu);
                if ($stmt->execute()) {
                    $success = 'Персонал успішно видалено';
                } else {
                    $error = 'Помилка видалення: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        $checkUser->close();
    }
}

// Побудова запиту (виконується ПІСЛЯ всіх POST операцій, щоб показати оновлені дані)
$query = "SELECT p.*, pos.Nazva_Posady, u.ID_User, u.Login, u.Role
          FROM Personal p 
          LEFT JOIN Posady pos ON p.ID_Posady = pos.ID_Posady 
          LEFT JOIN Users u ON p.ID_Personalu = u.ID_Personalu 
          WHERE 1=1";

$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (p.Prizvyshche LIKE ? OR p.Imya LIKE ? OR CAST(p.ID_Personalu AS CHAR) LIKE ?)";
    $searchPattern = "%$searchTerm%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= 'sss';
}

if (!empty($filterPosition)) {
    $query .= " AND p.ID_Posady = ?";
    $params[] = $filterPosition; // ID_Posady - VARCHAR, не intval
    $types .= 's';
}

// Сортування з урахуванням JOIN
if ($sortBy === 'Nazva_Posady') {
    $query .= " ORDER BY pos.Nazva_Posady $sortOrder";
} else {
    $query .= " ORDER BY p.$sortBy $sortOrder";
}

// Виконання запиту
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $personnel = $stmt->get_result();
    } else {
        $error = 'Помилка підготовки запиту: ' . $conn->error;
        $personnel = false;
    }
} else {
    $personnel = mysqli_query($conn, $query);
}

// Отримуємо посади
$positions = mysqli_query($conn, "SELECT * FROM Posady ORDER BY Nazva_Posady");

function getSortUrl($field) {
    global $sortBy, $sortOrder, $searchTerm, $filterPosition;
    $newOrder = ($sortBy === $field && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
    $params = ['sort' => $field, 'order' => $newOrder];
    if (!empty($searchTerm)) $params['search'] = $searchTerm;
    if (!empty($filterPosition)) $params['position'] = $filterPosition;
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
    <title>Управління персоналом - ІС "Дитячий Садочок"</title>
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
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .modal-body .form-group {
            margin-bottom: 20px;
            display: block !important;
            width: 100% !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        
        .modal-body .form-group label {
            display: block !important;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            visibility: visible !important;
        }
        
        .modal-body .form-group input,
        .modal-body .form-group select {
            width: 100% !important;
            padding: 10px !important;
            border: 2px solid #e9ecef !important;
            border-radius: 8px !important;
            font-size: 14px !important;
            box-sizing: border-box !important;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            margin-bottom: 5px;
        }
        
        .modal-body .form-group input:focus,
        .modal-body .form-group select:focus {
            outline: none;
            border-color: #667eea !important;
        }
        
        .modal-body .form-group small {
            display: block !important;
            margin-top: 5px;
            color: #666;
            font-size: 12px;
            visibility: visible !important;
        }
        
        .modal-body .search-input {
            width: 100% !important;
            display: block !important;
            visibility: visible !important;
        }
        
        .modal-body .select-input {
            width: 100% !important;
            display: block !important;
            visibility: visible !important;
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
        <h1><i class="fas fa-users"></i> Управління персоналом</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Панель управління -->
        <div class="control-panel">
            <div class="actions">
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Додати персонал
                </button>
            </div>

            <!-- Пошук та фільтри -->
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Пошук по ПІБ або ID..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" class="search-input">
                </div>
                <div class="filter-group">
                    <select name="position" class="select-input">
                        <option value="">Всі посади</option>
                        <?php 
                        mysqli_data_seek($positions, 0);
                        while ($pos = mysqli_fetch_assoc($positions)): 
                            $selected = $filterPosition == $pos['ID_Posady'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $pos['ID_Posady']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($pos['Nazva_Posady']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchTerm) || !empty($filterPosition)): ?>
                    <a href="manage_personnel.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Таблиця персоналу -->
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?php echo getSortUrl('ID_Personalu'); ?>" class="sort-link">ID <?php echo getSortIcon('ID_Personalu'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Prizvyshche'); ?>" class="sort-link">Прізвище <?php echo getSortIcon('Prizvyshche'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Imya'); ?>" class="sort-link">Ім'я <?php echo getSortIcon('Imya'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Telefon'); ?>" class="sort-link">Телефон <?php echo getSortIcon('Telefon'); ?></a></th>
                        <th><a href="<?php echo getSortUrl('Nazva_Posady'); ?>" class="sort-link">Посада <?php echo getSortIcon('Nazva_Posady'); ?></a></th>
                        <th>Акаунт</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($personnel && mysqli_num_rows($personnel) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($personnel)): ?>
                        <tr>
                            <td><?php 
                                $displayId = $p['ID_Personalu'] ?? '';
                                if (empty($displayId)) {
                                    echo '<span style="color: #999; font-style: italic;">-</span>';
                                } else {
                                    echo htmlspecialchars($displayId);
                                }
                            ?></td>
                            <td><?php echo htmlspecialchars($p['Prizvyshche']); ?></td>
                            <td><?php echo htmlspecialchars($p['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($p['Telefon'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($p['Nazva_Posady'] ?? '-'); ?></td>
                            <td>
                                <?php if ($p['ID_User']): ?>
                                    <span style="color: #28a745;">
                                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($p['Login']); ?> (<?php echo htmlspecialchars($p['Role']); ?>)
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d;"><i class="fas fa-times-circle"></i> Немає</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($p)); ?>)" 
                                        class="btn-action btn-edit" title="Редагувати">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if (!$p['ID_User']): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Видалити персонал <?php echo htmlspecialchars($p['Prizvyshche'] . ' ' . $p['Imya']); ?>?');">
                                    <input type="hidden" name="id_personalu" value="<?php echo $p['ID_Personalu']; ?>">
                                    <button type="submit" name="delete_personnel" class="btn-action btn-delete" title="Видалити">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">Персоналу не знайдено</td>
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
                <h2><i class="fas fa-user-plus"></i> Додати персонал</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>ID персоналу (опціонально):</label>
                        <input type="text" name="id_personalu_manual" placeholder="Наприклад: P001 або 1" class="search-input">
                        <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">Залиште порожнім для автоматичної генерації</small>
                    </div>
                    <div class="form-group">
                        <label>Прізвище: <span class="required">*</span></label>
                        <input type="text" name="prizvyshche" required class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Ім'я: <span class="required">*</span></label>
                        <input type="text" name="imya" required class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Телефон:</label>
                        <input type="tel" name="telefon" placeholder="+380501234567" class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Посада: <span class="required">*</span></label>
                        <select name="id_posady" required class="select-input">
                            <option value="">Виберіть посаду</option>
                            <?php 
                            mysqli_data_seek($positions, 0);
                            while ($pos = mysqli_fetch_assoc($positions)): 
                            ?>
                                <option value="<?php echo $pos['ID_Posady']; ?>">
                                    <?php echo htmlspecialchars($pos['Nazva_Posady']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('addModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="add_personnel" class="btn btn-primary">Додати</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальне вікно редагування -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Редагувати персонал</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="id_personalu" id="edit_id_personalu">
                    <div class="form-group">
                        <label>Прізвище: <span class="required">*</span></label>
                        <input type="text" name="prizvyshche" id="edit_prizvyshche" required class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Ім'я: <span class="required">*</span></label>
                        <input type="text" name="imya" id="edit_imya" required class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Телефон:</label>
                        <input type="tel" name="telefon" id="edit_telefon" placeholder="+380501234567" class="search-input">
                    </div>
                    <div class="form-group">
                        <label>Посада: <span class="required">*</span></label>
                        <select name="id_posady" id="edit_id_posady" required class="select-input">
                            <option value="">Виберіть посаду</option>
                            <?php 
                            mysqli_data_seek($positions, 0);
                            while ($pos = mysqli_fetch_assoc($positions)): 
                            ?>
                                <option value="<?php echo $pos['ID_Posady']; ?>">
                                    <?php echo htmlspecialchars($pos['Nazva_Posady']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-secondary">Скасувати</button>
                    <button type="submit" name="edit_personnel" class="btn btn-primary">Зберегти</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function openEditModal(personnel) {
            document.getElementById('edit_id_personalu').value = personnel.ID_Personalu;
            document.getElementById('edit_prizvyshche').value = personnel.Prizvyshche;
            document.getElementById('edit_imya').value = personnel.Imya;
            document.getElementById('edit_telefon').value = personnel.Telefon || '';
            document.getElementById('edit_id_posady').value = personnel.ID_Posady || '';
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
        
        // Автоматичне оновлення сторінки після успішного створення персоналу
        <?php if ($success && isset($_POST['add_personnel'])): ?>
            // Показуємо повідомлення з ID перед перезавантаженням
            console.log('Персонал створено. ID: <?php echo isset($newPersonaluId) ? htmlspecialchars($newPersonaluId, ENT_QUOTES, 'UTF-8') : 'невідомо'; ?>');
            setTimeout(function() {
                window.location.href = 'manage_personnel.php';
            }, 2000);
        <?php endif; ?>
        
        // Автоматичне оновлення сторінки після успішного редагування або видалення
        <?php if ($success && (isset($_POST['edit_personnel']) || isset($_POST['delete_personnel']))): ?>
            setTimeout(function() {
                window.location.href = 'manage_personnel.php';
            }, 1500);
        <?php endif; ?>
    </script>
</body>
</html>

