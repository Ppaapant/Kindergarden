<?php
require_once 'config.php';
require_once 'auth.php';

// Якщо вже авторизований - перенаправити на відповідний кабінет
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'director') {
        header("Location: ../admin/dashboard_director.php");
    } elseif ($role === 'teacher') {
        header("Location: ../teacher/dashboard_teacher.php");
    } elseif ($role === 'parent') {
        header("Location: ../parent/dashboard_parent.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($login) || empty($password)) {
        $error = 'Будь ласка, заповніть всі поля';
    } else {
        $result = login($login, $password);
        
        if ($result['success']) {
            $role = $result['role'];
            if ($role === 'director') {
                header("Location: ../admin/dashboard_director.php");
            } elseif ($role === 'teacher') {
                header("Location: ../teacher/dashboard_teacher.php");
            } elseif ($role === 'parent') {
                header("Location: ../parent/dashboard_parent.php");
            }
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вхід в систему - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1><i class="fas fa-seedling"></i> Дитячий Садочок</h1>
            <p>Інформаційна система</p>
        </div>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="demo-info">
            <strong>Демо-доступ:</strong>
            Логін: <strong>admin</strong><br>
            Пароль: <strong>admin123</strong>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label>Логін:</label>
                <input type="text" name="login" required autofocus>
            </div>

            <div class="form-group">
                <label>Пароль:</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" class="btn-submit">Увійти</button>
        </form>

        <div class="links">
            <a href="../parent/register_parent.php">Реєстрація для батьків</a> |
            <a href="../index.php">Головна</a>
        </div>
    </div>
</body>
</html>

