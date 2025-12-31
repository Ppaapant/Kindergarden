<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();

$success = '';
$error = '';

// Відправка повідомлення
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $toUserId = $_POST['to_user'] ?? '';
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if ($toUserId && $message) {
        $query = "INSERT INTO Messages (ID_From_User, ID_To_User, Subject, Message) 
                  VALUES ($userId, $toUserId, '" . mysqli_real_escape_string($conn, $subject) . "', 
                  '" . mysqli_real_escape_string($conn, $message) . "')";
        if (mysqli_query($conn, $query)) {
            $success = 'Повідомлення успішно відправлено';
        } else {
            $error = 'Помилка: ' . mysqli_error($conn);
        }
    } else {
        $error = 'Заповніть всі обов\'язкові поля';
    }
}

// Позначити як прочитане
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $msgId = (int)$_GET['mark_read'];
    mysqli_query($conn, "UPDATE Messages SET Is_Read = 1 WHERE ID_Message = $msgId AND ID_From_User = $userId");
    header("Location: messages.php");
    exit();
}

// Параметри фільтрації
$searchReceived = $_GET['search_received'] ?? '';
$searchSent = $_GET['search_sent'] ?? '';
$filterReadReceived = $_GET['read_received'] ?? '';
$filterReadSent = $_GET['read_sent'] ?? '';

// Отримуємо отримані повідомлення (від батьків)
$receivedQuery = "SELECT m.*, u.Login as From_User, u.Role as From_Role
                  FROM Messages m
                  JOIN Users u ON m.ID_From_User = u.ID_User
                  WHERE m.ID_To_User = $userId";
if (!empty($searchReceived)) {
    $searchReceivedEscaped = mysqli_real_escape_string($conn, $searchReceived);
    $receivedQuery .= " AND (m.Subject LIKE '%$searchReceivedEscaped%' OR m.Message LIKE '%$searchReceivedEscaped%' OR u.Login LIKE '%$searchReceivedEscaped%')";
}
if ($filterReadReceived !== '') {
    $receivedQuery .= " AND m.Is_Read = " . intval($filterReadReceived);
}
$receivedQuery .= " ORDER BY m.Created_At DESC";
$receivedResult = mysqli_query($conn, $receivedQuery);

// Отримуємо відправлені повідомлення
$sentQuery = "SELECT m.*, u.Login as To_User
              FROM Messages m
              JOIN Users u ON m.ID_To_User = u.ID_User
              WHERE m.ID_From_User = $userId";
if (!empty($searchSent)) {
    $searchSentEscaped = mysqli_real_escape_string($conn, $searchSent);
    $sentQuery .= " AND (m.Subject LIKE '%$searchSentEscaped%' OR m.Message LIKE '%$searchSentEscaped%' OR u.Login LIKE '%$searchSentEscaped%')";
}
if ($filterReadSent !== '') {
    $sentQuery .= " AND m.Is_Read = " . intval($filterReadSent);
}
$sentQuery .= " ORDER BY m.Created_At DESC";
$sentResult = mysqli_query($conn, $sentQuery);

// Отримуємо список батьків для відправки
$parentsQuery = "SELECT DISTINCT u.ID_User, u.Login, u.Email, d.Prizvyshche, d.Imya
                 FROM Users u
                 JOIN Dity d ON u.ID_Dytyny = d.ID_Dytyny
                 JOIN Teacher_Groups tg ON d.ID_Grupy = tg.ID_Grupy
                 WHERE u.Role = 'parent' AND tg.ID_User = $userId
                 ORDER BY d.Prizvyshche, d.Imya";
$parentsResult = mysqli_query($conn, $parentsQuery);

$selectedParent = $_GET['parent'] ?? '';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Повідомлення - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/messages.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-comments"></i> Повідомлення</h1>
            <div class="user-info">
                <a href="dashboard_teacher.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="section">
            <h2>Відправити повідомлення</h2>
            <form method="POST">
                <input type="hidden" name="send_message" value="1">
                
                <div class="form-group">
                    <label>Батько (дитина)</label>
                    <select name="to_user" required>
                        <option value="">Виберіть батька</option>
                        <?php while ($parent = mysqli_fetch_assoc($parentsResult)): ?>
                        <option value="<?php echo $parent['ID_User']; ?>" <?php echo $selectedParent == $parent['Login'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($parent['Prizvyshche'] . ' ' . $parent['Imya'] . ' (' . $parent['Login'] . ')'); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Тема (необов'язково)</label>
                    <input type="text" name="subject" placeholder="Тема повідомлення">
                </div>

                <div class="form-group">
                    <label>Повідомлення *</label>
                    <textarea name="message" placeholder="Введіть повідомлення..." required></textarea>
                </div>

                <button type="submit" class="btn-submit">Відправити</button>
            </form>
        </div>

        <div class="section">
            <h2>Отримані повідомлення</h2>
            
            <!-- Фільтри для отриманих -->
            <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="search_received" placeholder="Пошук..." 
                       value="<?php echo htmlspecialchars($searchReceived); ?>" style="flex: 1; min-width: 200px; padding: 8px;">
                <select name="read_received" style="padding: 8px;">
                    <option value="">Всі</option>
                    <option value="0" <?php echo $filterReadReceived === '0' ? 'selected' : ''; ?>>Непрочитані</option>
                    <option value="1" <?php echo $filterReadReceived === '1' ? 'selected' : ''; ?>>Прочитані</option>
                </select>
                <input type="hidden" name="search_sent" value="<?php echo htmlspecialchars($searchSent); ?>">
                <input type="hidden" name="read_sent" value="<?php echo htmlspecialchars($filterReadSent); ?>">
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchReceived) || $filterReadReceived !== ''): ?>
                    <a href="messages.php?search_sent=<?php echo urlencode($searchSent); ?>&read_sent=<?php echo urlencode($filterReadSent); ?>" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>
            
            <?php if (mysqli_num_rows($receivedResult) > 0): ?>
                <?php while ($msg = mysqli_fetch_assoc($receivedResult)): ?>
                <div class="message-item">
                    <div class="message-header">
                        <div class="message-from">Від: <?php echo htmlspecialchars($msg['From_User']); ?></div>
                        <div class="message-date"><?php echo date('d.m.Y H:i', strtotime($msg['Created_At'])); ?></div>
                    </div>
                    <?php if ($msg['Subject']): ?>
                    <div class="message-subject"><?php echo htmlspecialchars($msg['Subject']); ?></div>
                    <?php endif; ?>
                    <div class="message-text"><?php echo nl2br(htmlspecialchars($msg['Message'])); ?></div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d; padding: 40px;">Немає отриманих повідомлень</p>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>Відправлені повідомлення</h2>
            
            <!-- Фільтри для відправлених -->
            <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="search_sent" placeholder="Пошук..." 
                       value="<?php echo htmlspecialchars($searchSent); ?>" style="flex: 1; min-width: 200px; padding: 8px;">
                <select name="read_sent" style="padding: 8px;">
                    <option value="">Всі</option>
                    <option value="0" <?php echo $filterReadSent === '0' ? 'selected' : ''; ?>>Непрочитані</option>
                    <option value="1" <?php echo $filterReadSent === '1' ? 'selected' : ''; ?>>Прочитані</option>
                </select>
                <input type="hidden" name="search_received" value="<?php echo htmlspecialchars($searchReceived); ?>">
                <input type="hidden" name="read_received" value="<?php echo htmlspecialchars($filterReadReceived); ?>">
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchSent) || $filterReadSent !== ''): ?>
                    <a href="messages.php?search_received=<?php echo urlencode($searchReceived); ?>&read_received=<?php echo urlencode($filterReadReceived); ?>" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>
            
            <?php if (mysqli_num_rows($sentResult) > 0): ?>
                <?php while ($msg = mysqli_fetch_assoc($sentResult)): ?>
                <div class="message-item">
                    <div class="message-header">
                        <div class="message-from">Кому: <?php echo htmlspecialchars($msg['To_User']); ?></div>
                        <div class="message-date"><?php echo date('d.m.Y H:i', strtotime($msg['Created_At'])); ?></div>
                    </div>
                    <?php if ($msg['Subject']): ?>
                    <div class="message-subject"><?php echo htmlspecialchars($msg['Subject']); ?></div>
                    <?php endif; ?>
                    <div class="message-text"><?php echo nl2br(htmlspecialchars($msg['Message'])); ?></div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d; padding: 40px;">Немає відправлених повідомлень</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

