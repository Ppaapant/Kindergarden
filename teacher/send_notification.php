<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();
$success = '';
$error = '';

// Отримуємо групи викладача
$teacherGroups = [];
$query = "SELECT tg.ID_Grupy, g.Nazva_Grupy 
          FROM Teacher_Groups tg 
          JOIN Grupy g ON tg.ID_Grupy = g.ID_Grupy 
          WHERE tg.ID_User = $userId";
$result = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($result)) {
    $teacherGroups[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $groupId = $_POST['group_id'] ?? '';
    $notificationType = $_POST['type'] ?? 'info';
    
    if (empty($title) || empty($message)) {
        $error = 'Заповніть всі поля';
    } else {
        // Отримуємо батьків з вибраної групи
        $parents = [];
        if ($groupId) {
            $query = "SELECT u.ID_User FROM Users u 
                      JOIN Dity d ON u.ID_Dytyny = d.ID_Dytyny 
                      WHERE d.ID_Grupy = '$groupId' AND u.Role = 'parent' AND u.Is_Active = 1";
            $result = mysqli_query($conn, $query);
            while ($row = mysqli_fetch_assoc($result)) {
                $parents[] = $row['ID_User'];
            }
        }
        
        // Створюємо сповіщення для кожного батька
        $stmt = mysqli_prepare($conn, 
            "INSERT INTO Notifications (ID_User, Title, Message, Type) VALUES (?, ?, ?, ?)");
        
        $count = 0;
        foreach ($parents as $parentId) {
            mysqli_stmt_bind_param($stmt, "isss", $parentId, $title, $message, $notificationType);
            if (mysqli_stmt_execute($stmt)) {
                $count++;
            }
        }
        
        mysqli_stmt_close($stmt);
        
        if ($count > 0) {
            $success = "Сповіщення відправлено $count батькам";
        } else {
            $error = 'Не вдалося відправити сповіщення';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Відправити сповіщення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/send_notification.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-bell"></i> Відправити сповіщення</h1>
    </div>

    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Група:</label>
                <select name="group_id" required>
                    <option value="">Виберіть групу</option>
                    <?php foreach ($teacherGroups as $group): ?>
                        <option value="<?php echo $group['ID_Grupy']; ?>">
                            <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Тип сповіщення:</label>
                <select name="type" required>
                    <option value="info">Інформація</option>
                    <option value="warning">Попередження</option>
                    <option value="success">Успіх</option>
                    <option value="error">Помилка</option>
                </select>
            </div>

            <div class="form-group">
                <label>Тема:</label>
                <input type="text" name="title" required>
            </div>

            <div class="form-group">
                <label>Повідомлення:</label>
                <textarea name="message" required></textarea>
            </div>

            <button type="submit" class="btn-submit">Відправити сповіщення</button>
        </form>

        <a href="dashboard_teacher.php" class="back-link"><i class="fas fa-arrow-left"></i> Повернутися до кабінету</a>
    </div>
</body>
</html>

