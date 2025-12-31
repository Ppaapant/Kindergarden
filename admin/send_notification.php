<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$userId = getUserId();
$success = '';
$error = '';

// Отримуємо всі групи (адмін має доступ до всіх)
$groups = mysqli_query($conn, "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy");
$allGroups = [];
while ($row = mysqli_fetch_assoc($groups)) {
    $allGroups[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $groupId = $_POST['group_id'] ?? '';
    $notificationType = $_POST['type'] ?? 'info';
    
    if (empty($title) || empty($message)) {
        $error = 'Заповніть всі поля';
    } else {
        // Отримуємо батьків з вибраної групи (або всіх якщо група не вибрана)
        $parents = [];
        if ($groupId) {
            $query = "SELECT u.ID_User FROM Users u 
                      JOIN Dity d ON u.ID_Dytyny = d.ID_Dytyny 
                      WHERE d.ID_Grupy = ? AND u.Role = 'parent' AND u.Is_Active = 1";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $groupId);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $parents[] = $row['ID_User'];
            }
            $stmt->close();
        } else {
            // Якщо група не вибрана, відправляємо всім батькам
            $query = "SELECT ID_User FROM Users WHERE Role = 'parent' AND Is_Active = 1";
            $result = mysqli_query($conn, $query);
            while ($row = mysqli_fetch_assoc($result)) {
                $parents[] = $row['ID_User'];
            }
        }
        
        // Створюємо сповіщення для кожного батька
        $stmt = $conn->prepare("INSERT INTO Notifications (ID_User, Title, Message, Type) VALUES (?, ?, ?, ?)");
        $count = 0;
        foreach ($parents as $parentId) {
            $stmt->bind_param("isss", $parentId, $title, $message, $notificationType);
            if ($stmt->execute()) {
                $count++;
            }
        }
        $stmt->close();
        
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
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-bell"></i> Відправити сповіщення</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-paper-plane"></i> Новий сповіщення
            </h2>
            <form method="POST">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Група:
                    </label>
                    <select name="group_id" class="select-input" style="width: 100%;">
                        <option value="">Всі групи</option>
                        <?php foreach ($allGroups as $group): ?>
                            <option value="<?php echo $group['ID_Grupy']; ?>">
                                <?php echo htmlspecialchars($group['Nazva_Grupy']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Тип сповіщення:
                    </label>
                    <select name="type" class="select-input" style="width: 100%;">
                        <option value="info">Інформація</option>
                        <option value="warning">Попередження</option>
                        <option value="success">Успіх</option>
                        <option value="error">Помилка</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Тема: <span class="required">*</span>
                    </label>
                    <input type="text" name="title" required class="search-input" style="width: 100%;" 
                           placeholder="Введіть тему сповіщення">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Повідомлення: <span class="required">*</span>
                    </label>
                    <textarea name="message" required rows="6" class="search-input" style="width: 100%; resize: vertical;" 
                              placeholder="Введіть текст сповіщення"></textarea>
                </div>

                <div style="text-align: right;">
                    <button type="submit" name="send_notification" class="btn btn-primary" style="padding: 12px 30px;">
                        <i class="fas fa-paper-plane"></i> Відправити сповіщення
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

