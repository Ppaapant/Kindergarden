<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$userId = getUserId();

$success = '';
$error = '';

// Відправка повідомлення
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $toUserId = intval($_POST['to_user'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if ($toUserId && $message) {
        $stmt = $conn->prepare("INSERT INTO Messages (ID_From_User, ID_To_User, Subject, Message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $userId, $toUserId, $subject, $message);
        if ($stmt->execute()) {
            $success = 'Повідомлення успішно відправлено';
        } else {
            $error = 'Помилка: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Отримуємо список всіх користувачів для відправки (адмін може писати всім)
$usersQuery = "SELECT u.ID_User, u.Login, u.Role, u.Email,
               CASE 
                   WHEN u.Role = 'parent' THEN CONCAT(d.Prizvyshche, ' ', d.Imya)
                   WHEN u.Role = 'teacher' THEN CONCAT(p.Prizvyshche, ' ', p.Imya)
                   ELSE u.Login
               END as Display_Name
               FROM Users u
               LEFT JOIN Dity d ON u.ID_Dytyny = d.ID_Dytyny AND u.Role = 'parent'
               LEFT JOIN Personal p ON u.ID_Personalu = p.ID_Personalu AND u.Role = 'teacher'
               WHERE u.Is_Active = 1 AND u.ID_User != ?
               ORDER BY u.Role, Display_Name";
$stmt = $conn->prepare($usersQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$usersResult = $stmt->get_result();

$selectedUser = $_GET['user'] ?? '';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Відправити повідомлення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-envelope"></i> Відправити повідомлення</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-paper-plane"></i> Нове повідомлення
            </h2>
            <form method="POST">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Отримувач: <span class="required">*</span>
                    </label>
                    <select name="to_user" required class="select-input" style="width: 100%;">
                        <option value="">Виберіть отримувача</option>
                        <?php 
                        $roleNames = ['director' => 'Директор', 'teacher' => 'Вихователь', 'parent' => 'Батько'];
                        $usersByRole = [];
                        mysqli_data_seek($usersResult, 0);
                        while ($user = $usersResult->fetch_assoc()) {
                            $usersByRole[$user['Role']][] = $user;
                        }
                        
                        foreach ($usersByRole as $role => $users):
                            echo '<optgroup label="' . htmlspecialchars($roleNames[$role] ?? $role) . '">';
                            foreach ($users as $user):
                        ?>
                            <option value="<?php echo $user['ID_User']; ?>" 
                                    <?php echo $selectedUser == $user['ID_User'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['Display_Name'] . ' (' . $user['Login'] . ')'); ?>
                            </option>
                        <?php 
                            endforeach;
                            echo '</optgroup>';
                        endforeach;
                        ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Тема (необов'язково):
                    </label>
                    <input type="text" name="subject" class="search-input" style="width: 100%;" 
                           placeholder="Введіть тему повідомлення">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555;">
                        Повідомлення: <span class="required">*</span>
                    </label>
                    <textarea name="message" required rows="6" class="search-input" style="width: 100%; resize: vertical;" 
                              placeholder="Введіть текст повідомлення"></textarea>
                </div>

                <div style="text-align: right;">
                    <button type="submit" name="send_message" class="btn btn-primary" style="padding: 12px 30px;">
                        <i class="fas fa-paper-plane"></i> Відправити повідомлення
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

