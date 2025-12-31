<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$success = '';
$error = '';
$newPersonaluId = null; // Для збереження ID новоствореного працівника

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

// Перевіряємо та виправляємо тип колонки ID_Personalu якщо потрібно
$checkPersonalType = mysqli_query($conn, "SHOW COLUMNS FROM Personal WHERE Field = 'ID_Personalu'");
$checkUsersType = mysqli_query($conn, "SHOW COLUMNS FROM Users WHERE Field = 'ID_Personalu'");

if ($checkPersonalType && $checkUsersType) {
    $personalType = mysqli_fetch_assoc($checkPersonalType);
    $usersType = mysqli_fetch_assoc($checkUsersType);
    
    // Якщо в Personal тип VARCHAR, а в Users INT - потрібно змінити
    $personalIsVarchar = stripos($personalType['Type'], 'varchar') !== false || stripos($personalType['Type'], 'char') !== false;
    $usersIsInt = stripos($usersType['Type'], 'int') !== false;
    
    if ($personalIsVarchar && $usersIsInt) {
        // Спробуємо змінити тип колонки (може не спрацювати якщо є Foreign Key)
        // Якщо не спрацює, потрібно виконати SQL скрипт fix_personalu_type.sql вручну
        @mysqli_query($conn, "ALTER TABLE Users MODIFY COLUMN ID_Personalu VARCHAR(20) NULL");
    }
}

// Створення нового персоналу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_personnel'])) {
    $prizvyshche = trim($_POST['prizvyshche'] ?? '');
    $imya = trim($_POST['imya'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $idPosady = $_POST['id_posady'] ?? '';
    
    if (empty($prizvyshche) || empty($imya) || empty($idPosady)) {
        $error = 'Заповніть всі обов\'язкові поля';
    } else {
        // Перевіряємо чи існує посада в таблиці Posady
        // ID_Posady може бути VARCHAR (наприклад "P001") або INT
        $checkPosada = $conn->prepare("SELECT ID_Posady FROM Posady WHERE ID_Posady = ?");
        if ($checkPosada) {
            // Використовуємо 's' для string, оскільки ID_Posady може бути "P001"
            $checkPosada->bind_param("s", $idPosady);
            $checkPosada->execute();
            $posadaResult = $checkPosada->get_result();
            
            if ($posadaResult->num_rows === 0) {
                $error = 'Обрана посада не існує в системі. Будь ласка, виберіть іншу посаду.';
                $checkPosada->close();
            } else {
                $checkPosada->close();
                
                // Перевіряємо чи телефон не порожній (якщо передано)
                $telefon = !empty($telefon) ? $telefon : null;
                
                // Генеруємо ID_Personalu якщо потрібно (якщо не AUTO_INCREMENT)
                $idPersonalu = null;
                if (!$hasAutoIncrement) {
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
                
                // ID_Posady в таблиці Posady - це VARCHAR (наприклад "P001"), тому використовуємо 's'
                // Формуємо SQL запит залежно від наявності телефону та ID_Personalu
                if ($idPersonalu !== null) {
                    // Якщо потрібно вказати ID_Personalu вручну
                    if ($telefon === null) {
                        $insertPersonal = $conn->prepare("INSERT INTO Personal (ID_Personalu, Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, NULL, ?)");
                        if (is_string($idPersonalu)) {
                            $insertPersonal->bind_param("ssss", $idPersonalu, $prizvyshche, $imya, $idPosady);
                        } else {
                            $insertPersonal->bind_param("isss", $idPersonalu, $prizvyshche, $imya, $idPosady);
                        }
                    } else {
                        $insertPersonal = $conn->prepare("INSERT INTO Personal (ID_Personalu, Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, ?, ?)");
                        if (is_string($idPersonalu)) {
                            $insertPersonal->bind_param("sssss", $idPersonalu, $prizvyshche, $imya, $telefon, $idPosady);
                        } else {
                            $insertPersonal->bind_param("issss", $idPersonalu, $prizvyshche, $imya, $telefon, $idPosady);
                        }
                    }
                } else {
                    // AUTO_INCREMENT - не вказуємо ID_Personalu
                    if ($telefon === null) {
                        $insertPersonal = $conn->prepare("INSERT INTO Personal (Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, NULL, ?)");
                        $insertPersonal->bind_param("sss", $prizvyshche, $imya, $idPosady);
                    } else {
                        $insertPersonal = $conn->prepare("INSERT INTO Personal (Prizvyshche, Imya, Telefon, ID_Posady) VALUES (?, ?, ?, ?)");
                        $insertPersonal->bind_param("ssss", $prizvyshche, $imya, $telefon, $idPosady);
                    }
                }
                
                if ($insertPersonal) {
                    if ($insertPersonal->execute()) {
                        $success = 'Персонал успішно створено';
                        // Якщо ID був згенерований вручну, використовуємо його
                        if ($idPersonalu !== null) {
                            $newPersonaluId = $idPersonalu;
                        } else {
                            $newPersonaluId = $conn->insert_id;
                        }
                        // Автоматично заповнюємо форму створення акаунту
                        $_POST['personalu_id'] = $newPersonaluId;
                    } else {
                        $errorMsg = $insertPersonal->error;
                        // Детальна обробка помилок
                        if (stripos($errorMsg, 'Duplicate entry') !== false) {
                            $error = 'Помилка: Працівник з такими даними вже існує або проблема з PRIMARY KEY. ' . htmlspecialchars($errorMsg);
                        } else {
                            $error = 'Помилка створення персоналу: ' . htmlspecialchars($errorMsg);
                        }
                    }
                    $insertPersonal->close();
                } else {
                    $error = 'Помилка підготовки запиту: ' . $conn->error;
                }
            }
        } else {
            $error = 'Помилка перевірки посади: ' . $conn->error;
        }
    }
}

// Створення акаунту для вихователя
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_account'])) {
    $personaluId = $_POST['personalu_id'] ?? '';
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    
    // Валідація
    $personaluId = trim($personaluId);
    
    if (empty($personaluId) || $personaluId === '') {
        $error = 'Виберіть персонал або створіть нового';
    } elseif (empty($login)) {
        $error = 'Логін обов\'язковий';
    } elseif (empty($password)) {
        $error = 'Пароль обов\'язковий';
    } else {
        
        // Перевірка чи логін вже існує (використовуємо prepared statement)
        $checkStmt = $conn->prepare("SELECT ID_User FROM Users WHERE Login = ?");
        if ($checkStmt) {
            $checkStmt->bind_param("s", $login);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                $error = 'Користувач з таким логіном вже існує';
            } else {
                // Перевірка чи персонал існує (ID_Personalu може бути INT або VARCHAR)
                $checkPersonal = $conn->prepare("SELECT ID_Personalu FROM Personal WHERE ID_Personalu = ?");
                if ($checkPersonal) {
                    $checkPersonal->bind_param("s", $personaluId);
                    $checkPersonal->execute();
                    $personalResult = $checkPersonal->get_result();
                    
                    if ($personalResult->num_rows === 0) {
                        $error = 'Персонал з таким ID не знайдено. ID: ' . htmlspecialchars($personaluId);
                    } else {
                        // Перевірка чи для цього персоналу вже є акаунт
                        $checkExisting = $conn->prepare("SELECT ID_User FROM Users WHERE ID_Personalu = ? AND Role = 'teacher'");
                        $checkExisting->bind_param("s", $personaluId);
                        $checkExisting->execute();
                        $existingResult = $checkExisting->get_result();
                        
                        if ($existingResult->num_rows > 0) {
                            $error = 'Для цього персоналу вже створено акаунт вихователя';
                        } else {
                            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                            $email = !empty($email) ? $email : null;
                            
                            // Використовуємо prepared statement для безпечного INSERT
                            // ID_Personalu може бути INT або VARCHAR - використовуємо 's' для обох випадків
                            $insertStmt = $conn->prepare("INSERT INTO Users (Login, Password, Role, ID_Personalu, Email) VALUES (?, ?, 'teacher', ?, ?)");
                            if ($insertStmt) {
                                $insertStmt->bind_param("ssss", $login, $hashedPassword, $personaluId, $email);
                                
                                if ($insertStmt->execute()) {
                                    $success = 'Акаунт для вихователя успішно створено';
                                } else {
                                    // Якщо помилка через тип даних, пропонуємо виправити
                                    $errorMsg = $insertStmt->error;
                                    if (stripos($errorMsg, 'Unknown column') !== false || stripos($errorMsg, 'field list') !== false) {
                                        $error = 'Помилка типів даних. Можливо потрібно змінити тип колонки ID_Personalu в таблиці Users на VARCHAR(20). Помилка: ' . htmlspecialchars($errorMsg);
                                    } else {
                                        $error = 'Помилка створення акаунту: ' . htmlspecialchars($errorMsg);
                                    }
                                }
                                $insertStmt->close();
                            } else {
                                $error = 'Помилка підготовки запиту INSERT: ' . $conn->error;
                            }
                        }
                        $checkExisting->close();
                    }
                    $checkPersonal->close();
                } else {
                    $error = 'Помилка підготовки запиту перевірки персоналу: ' . $conn->error;
                }
            }
            $checkStmt->close();
        } else {
            $error = 'Помилка підготовки запиту перевірки: ' . $conn->error;
        }
    }
}

// Призначення вихователя до групи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_group'])) {
    $userId = $_POST['user_id'] ?? '';
    $groupId = trim($_POST['group_id'] ?? '');
    $isMain = isset($_POST['is_main']) ? 1 : 0;
    
    // Валідація
    if (empty($userId) || !is_numeric($userId)) {
        $error = 'Невірний ID вихователя';
    } elseif (empty($groupId)) {
        $error = 'Виберіть групу';
    } else {
        $userId = intval($userId);
        
        // Використовуємо prepared statement
        $assignStmt = $conn->prepare("INSERT INTO Teacher_Groups (ID_User, ID_Grupy, Is_Main_Teacher) 
                                     VALUES (?, ?, ?)
                                     ON DUPLICATE KEY UPDATE Is_Main_Teacher = ?");
        if ($assignStmt) {
            $assignStmt->bind_param("isii", $userId, $groupId, $isMain, $isMain);
            
            if ($assignStmt->execute()) {
                $success = 'Вихователя успішно призначено до групи';
            } else {
                $error = 'Помилка призначення: ' . $assignStmt->error;
            }
            $assignStmt->close();
        } else {
            $error = 'Помилка підготовки запиту: ' . $conn->error;
        }
    }
}

// Отримуємо список персоналу (оновлюємо після створення нового працівника)
$personnel = mysqli_query($conn, 
    "SELECT p.*, pos.Nazva_Posady, u.ID_User 
     FROM Personal p 
     LEFT JOIN Posady pos ON p.ID_Posady = pos.ID_Posady 
     LEFT JOIN Users u ON p.ID_Personalu = u.ID_Personalu AND u.Role = 'teacher'
     ORDER BY p.ID_Personalu DESC");

// Отримуємо вихователів
$teachers = mysqli_query($conn, 
    "SELECT u.*, p.Prizvyshche, p.Imya 
     FROM Users u 
     JOIN Personal p ON u.ID_Personalu = p.ID_Personalu 
     WHERE u.Role = 'teacher' AND u.Is_Active = 1");

// Отримуємо групи
$groups = mysqli_query($conn, "SELECT * FROM Grupy");

// Отримуємо посади для створення нового персоналу
$positions = mysqli_query($conn, "SELECT * FROM Posady ORDER BY Nazva_Posady");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управління вихователями - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_teachers.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chalkboard-teacher"></i> Управління вихователями</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <!-- Створення нового персоналу -->
        <div class="section">
            <h2><i class="fas fa-user-plus"></i> Створити нового працівника</h2>
            <form method="POST" id="createPersonnelForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>Прізвище: <span class="required">*</span></label>
                        <input type="text" name="prizvyshche" required>
                    </div>
                    <div class="form-group">
                        <label>Ім'я: <span class="required">*</span></label>
                        <input type="text" name="imya" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Телефон:</label>
                        <input type="tel" name="telefon" placeholder="+380501234567">
                    </div>
                    <div class="form-group">
                        <label>Посада: <span class="required">*</span></label>
                        <select name="id_posady" required>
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
                <button type="submit" name="create_personnel" class="btn btn-primary">
                    <i class="fas fa-save"></i> Створити працівника
                </button>
            </form>
        </div>

        <div class="section">
            <h2><i class="fas fa-user-cog"></i> Створити акаунт для вихователя</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Персонал: <span class="required">*</span></label>
                    <select name="personalu_id" id="personaluSelect" required>
                        <option value="">Виберіть працівника</option>
                        <?php 
                        // Отримуємо список персоналу без акаунтів (оновлюємо після створення)
                        $personnelWithoutAccount = mysqli_query($conn, 
                            "SELECT p.*, pos.Nazva_Posady 
                             FROM Personal p 
                             LEFT JOIN Posady pos ON p.ID_Posady = pos.ID_Posady 
                             LEFT JOIN Users u ON p.ID_Personalu = u.ID_Personalu AND u.Role = 'teacher'
                             WHERE u.ID_User IS NULL
                             ORDER BY p.ID_Personalu DESC");
                        
                        if ($personnelWithoutAccount) {
                            while ($p = mysqli_fetch_assoc($personnelWithoutAccount)): 
                                $selected = (isset($_POST['personalu_id']) && $_POST['personalu_id'] == $p['ID_Personalu']) ? 'selected' : '';
                                // Якщо щойно створено працівника, вибираємо його автоматично
                                if (isset($newPersonaluId) && $newPersonaluId == $p['ID_Personalu']) {
                                    $selected = 'selected';
                                }
                        ?>
                                <option value="<?php echo $p['ID_Personalu']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($p['Prizvyshche'] . ' ' . $p['Imya'] . ' - ' . ($p['Nazva_Posady'] ?? 'Без посади')); ?>
                                </option>
                            <?php endwhile; 
                        }
                        ?>
                    </select>
                    <small class="form-hint">Якщо працівника немає в списку, спочатку створіть його вище</small>
                </div>
                <div class="form-group">
                    <label>Логін:</label>
                    <input type="text" name="login" required>
                </div>
                <div class="form-group">
                    <label>Пароль:</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email">
                </div>
                <button type="submit" name="create_account" class="btn">Створити акаунт</button>
            </form>
        </div>

        <div class="section">
            <h2>Призначити вихователя до групи</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Вихователь:</label>
                    <select name="user_id" required>
                        <option value="">Виберіть вихователя</option>
                        <?php mysqli_data_seek($teachers, 0); ?>
                        <?php while ($t = mysqli_fetch_assoc($teachers)): ?>
                            <option value="<?php echo $t['ID_User']; ?>">
                                <?php echo htmlspecialchars($t['Prizvyshche'] . ' ' . $t['Imya'] . ' (' . $t['Login'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Група:</label>
                    <select name="group_id" required>
                        <option value="">Виберіть групу</option>
                        <?php mysqli_data_seek($groups, 0); ?>
                        <?php while ($g = mysqli_fetch_assoc($groups)): ?>
                            <option value="<?php echo $g['ID_Grupy']; ?>">
                                <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_main"> Головний вихователь групи</label>
                </div>
                <button type="submit" name="assign_group" class="btn">Призначити</button>
            </form>
        </div>

        <div class="section">
            <h2>Список вихователів</h2>
            <table>
                <thead>
                    <tr>
                        <th>ПІБ</th>
                        <th>Логін</th>
                        <th>Email</th>
                        <th>Групи</th>
                    </tr>
                </thead>
                <tbody>
                    <?php mysqli_data_seek($teachers, 0); ?>
                    <?php while ($t = mysqli_fetch_assoc($teachers)): 
                        $teacherGroups = mysqli_query($conn, 
                            "SELECT g.Nazva_Grupy FROM Teacher_Groups tg 
                             JOIN Grupy g ON tg.ID_Grupy = g.ID_Grupy 
                             WHERE tg.ID_User = {$t['ID_User']}");
                        $groupsList = [];
                        while ($tg = mysqli_fetch_assoc($teacherGroups)) {
                            $groupsList[] = $tg['Nazva_Grupy'];
                        }
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($t['Prizvyshche'] . ' ' . $t['Imya']); ?></td>
                        <td><?php echo htmlspecialchars($t['Login']); ?></td>
                        <td><?php echo htmlspecialchars($t['Email'] ?? '-'); ?></td>
                        <td><?php echo !empty($groupsList) ? implode(', ', $groupsList) : 'Не призначено'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Після успішного створення персоналу оновлюємо сторінку
        <?php if ($success && isset($_POST['create_personnel'])): ?>
            setTimeout(function() {
                window.location.href = 'manage_teachers.php';
            }, 1500);
        <?php endif; ?>
        
        // Після успішного створення акаунту оновлюємо сторінку
        <?php if ($success && isset($_POST['create_account'])): ?>
            setTimeout(function() {
                window.location.href = 'manage_teachers.php';
            }, 1500);
        <?php endif; ?>
        
        // Автоматично вибираємо новоствореного працівника в dropdown після створення
        <?php if (isset($newPersonaluId)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var select = document.getElementById('personaluSelect');
                if (select && select.value === '') {
                    select.value = '<?php echo $newPersonaluId; ?>';
                }
            });
        <?php endif; ?>
    </script>
</body>
</html>

