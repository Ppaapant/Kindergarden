<?php
require_once '../common/config.php';
require_once '../common/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $childId = trim($_POST['child_id'] ?? '');
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    
    if (empty($phone) || empty($childId) || empty($login) || empty($password)) {
        $error = 'Будь ласка, заповніть всі обов\'язкові поля';
    } else {
        $conn = getDBConnection();
        
        // Перевірка чи дитина існує і телефон співпадає
        $stmt = mysqli_prepare($conn, "SELECT ID_Dytyny FROM Dity WHERE ID_Dytyny = ? AND Telefon_Batkiv = ?");
        mysqli_stmt_bind_param($stmt, "ss", $childId, $phone);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            // Перевірка чи логін вже існує
            $checkStmt = mysqli_prepare($conn, "SELECT ID_User FROM Users WHERE Login = ?");
            mysqli_stmt_bind_param($checkStmt, "s", $login);
            mysqli_stmt_execute($checkStmt);
            $checkResult = mysqli_stmt_get_result($checkStmt);
            
            if (mysqli_num_rows($checkResult) > 0) {
                $error = 'Користувач з таким логіном вже існує';
            } else {
                // Створення користувача
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = 'parent';
                
                $insertStmt = mysqli_prepare($conn, 
                    "INSERT INTO Users (Login, Password, Role, ID_Dytyny, Email, Phone) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($insertStmt, "ssssss", $login, $hashedPassword, $role, $childId, $email, $phone);
                
                if (mysqli_stmt_execute($insertStmt)) {
                    $success = 'Реєстрація успішна! Тепер ви можете увійти в систему.';
                } else {
                    $error = 'Помилка реєстрації: ' . mysqli_error($conn);
                }
                
                mysqli_stmt_close($insertStmt);
            }
            
            mysqli_stmt_close($checkStmt);
        } else {
            $error = 'Дитину з таким ID та телефоном не знайдено. Перевірте дані.';
        }
        
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Реєстрація для батьків - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/register_parent.css">
</head>
<body>
    <div class="container">
        <h2>Реєстрація для батьків</h2>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <div class="links">
                <a href="../common/login.php">Перейти до входу</a>
            </div>
        <?php else: ?>
            <div class="info">
                Для реєстрації потрібні: ID дитини та телефон батьків (як в базі даних).
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label>ID Дитини *</label>
                    <input type="text" name="child_id" required>
                </div>

                <div class="form-group">
                    <label>Телефон батьків *</label>
                    <input type="text" name="phone" required placeholder="Як в базі даних">
                </div>

                <div class="form-group">
                    <label>Логін *</label>
                    <input type="text" name="login" required>
                </div>

                <div class="form-group">
                    <label>Пароль *</label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>Email (необов'язково)</label>
                    <input type="email" name="email">
                </div>

                <button type="submit" class="btn-submit">Зареєструватися</button>
            </form>

            <div class="links">
                <a href="../common/login.php">Вже маєте акаунт? Увійти</a> |
                <a href="../index.php">На головну</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

