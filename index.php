<?php
// Головна сторінка
require_once 'common/config.php';
require_once 'common/auth.php';

// Якщо авторизований - перенаправити на відповідний кабінет
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'director') {
        header("Location: admin/dashboard_director.php");
    } elseif ($role === 'teacher') {
        header("Location: teacher/dashboard_teacher.php");
    } elseif ($role === 'parent') {
        header("Location: parent/dashboard_parent.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Головна - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="common/css/index.css">
</head>
<body>
    <div class="container">
        <h2>ІС "Дитячий Садочок"</h2>
        <p>Варіант 24</p>
        
        <nav class="menu">
            <div class="menu-item">
                <a href="common/login.php" class="menu-link"><i class="fas fa-sign-in-alt"></i> Увійти</a>
            </div>
            <div class="menu-item">
                <a href="parent/register_parent.php" class="menu-link"><i class="fas fa-user-plus"></i> Реєстрація для батьків</a>
            </div>
            <div class="menu-item">
                <a href="admin/view_tables.php" class="menu-link"><i class="fas fa-table"></i> Перегляд довідників (публічний доступ)</a>
            </div>
        </nav>
        
        <div class="counter-section">
            <div class="counter-label">Число відвідувань</div>
            <div class="counter-value">
                <?php
                $filename = "common/counter.dat";
                if (!file_exists($filename)) {
                    $fp = fopen($filename, "w");
                    fwrite($fp, "0");
                    fclose($fp);
                }
                $fp = fopen($filename, "r");
                if ($fp) {
                    $counter = fgets($fp, 10);
                    fclose($fp);
                } else {
                    $counter = 0;
                }
                $counter++;
                print $counter;
                $fp = fopen($filename, "w");
                if ($fp) {
                    fputs($fp, $counter);
                    fclose($fp);
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>

