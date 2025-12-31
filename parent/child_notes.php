<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'] ?? null;

// Якщо id_dytyny немає в сесії, отримуємо з таблиці Users
if (!$idDytyny) {
    $userQuery = "SELECT ID_Dytyny FROM Users WHERE ID_User = $userId AND Role = 'parent'";
    $userResult = mysqli_query($conn, $userQuery);
    if ($userRow = mysqli_fetch_assoc($userResult)) {
        $idDytyny = $userRow['ID_Dytyny'];
        $_SESSION['id_dytyny'] = $idDytyny; // Зберігаємо в сесію
    }
}

// Отримуємо дані дитини
$child = null;
if ($idDytyny) {
    $query = "SELECT d.*, g.Nazva_Grupy 
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE d.ID_Dytyny = " . intval($idDytyny);
    $result = mysqli_query($conn, $query);
    $child = mysqli_fetch_assoc($result);
}

if (!$child) {
    ?>
    <!DOCTYPE html>
    <html lang="uk">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Помилка - ІС "Дитячий Садочок"</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
        <style>
            body {
                font-family: Arial, sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                background: #f5f5f5;
            }
            .error-container {
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                text-align: center;
                max-width: 500px;
            }
            .error-icon {
                font-size: 64px;
                color: #dc3545;
                margin-bottom: 20px;
            }
            .error-title {
                font-size: 24px;
                color: #333;
                margin-bottom: 15px;
            }
            .error-message {
                color: #666;
                margin-bottom: 30px;
                line-height: 1.6;
            }
            .btn-back {
                display: inline-block;
                padding: 12px 30px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 8px;
                font-weight: 500;
                transition: background 0.3s;
                margin: 5px;
            }
            .btn-back:hover {
                background: #5568d3;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h1 class="error-title">Дані про дитину не знайдено</h1>
            <p class="error-message">
                На жаль, не вдалося знайти дані про дитину, пов'язану з вашим обліковим записом.<br>
                Будь ласка, зверніться до адміністратора для вирішення цієї проблеми.
            </p>
            <a href="dashboard_parent.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Назад
            </a>
            <a href="../common/logout.php" class="btn-back">
                <i class="fas fa-sign-out-alt"></i> Вийти з системи
            </a>
            <a href="../common/login.php" class="btn-back" style="background: #6c757d;">
                <i class="fas fa-home"></i> На головну
            </a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Отримуємо примітки з журналу (де є поле Notes)
$query = "SELECT z.*, u.Login as Teacher_Login
          FROM Zhurnal z
          LEFT JOIN Users u ON z.ID_Teacher = u.ID_User
          WHERE z.ID_Dytyny = " . intval($idDytyny) . " 
          AND z.Notes IS NOT NULL 
          AND z.Notes != ''
          ORDER BY z.Data_Zapysu DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Примітки викладача - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/child_notes.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-sticky-note"></i> Примітки викладача</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></span>
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <h2>Примітки про дитину</h2>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($note = mysqli_fetch_assoc($result)): ?>
                <div class="note-item">
                    <div class="note-header">
                        <div>
                            <div class="note-date"><?php echo date('d.m.Y', strtotime($note['Data_Zapysu'])); ?></div>
                            <div class="note-teacher">Викладач: <?php echo htmlspecialchars($note['Teacher_Login'] ?? 'Невідомо'); ?></div>
                        </div>
                        <span class="note-status <?php echo $note['Status'] == 'present' ? 'status-present' : 'status-absent'; ?>">
                            <?php echo $note['Status'] == 'present' ? 'Був' : 'Не був'; ?>
                        </span>
                    </div>
                    <div class="note-content">
                        <?php echo nl2br(htmlspecialchars($note['Notes'])); ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-sticky-note"></i></div>
                    <h3>Немає приміток</h3>
                    <p>Викладач ще не залишив приміток про вашу дитину</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

