<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('teacher');

$conn = getDBConnection();
$userId = getUserId();
$childId = $_GET['id'] ?? '';

if (!$childId) {
    header("Location: view_my_children.php");
    exit();
}

$childId = intval($childId);

// Отримуємо дані дитини
$result = dbQuery($conn, 
    "SELECT d.*, g.Nazva_Grupy 
     FROM Dity d 
     LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
     WHERE d.ID_Dytyny = ?", 
    "i", $childId);
$child = null;
if ($result) {
    $child = mysqli_fetch_assoc($result);
}

if (!$child) {
    die("Дитину не знайдено");
}

// Останні записи відвідуваності
$attendanceResult = dbQuery($conn, 
    "SELECT z.*, u.Login as Teacher_Login
     FROM Zhurnal z
     LEFT JOIN Users u ON z.ID_Teacher = u.ID_User
     WHERE z.ID_Dytyny = ?
     ORDER BY z.Data_Zapysu DESC
     LIMIT 20", 
    "i", $childId);

// Статистика
$statsResult = dbQuery($conn, 
    "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent
     FROM Zhurnal 
     WHERE ID_Dytyny = ?", 
    "i", $childId);
$stats = ['total' => 0, 'present' => 0, 'absent' => 0];
if ($statsResult) {
    $stats = mysqli_fetch_assoc($statsResult);
}

// Статус сьогодні
$today = date('Y-m-d');
$todayResult = dbQuery($conn, 
    "SELECT Status, Temperature, Reason_Absence, Notes 
     FROM Zhurnal 
     WHERE ID_Dytyny = ? AND Data_Zapysu = ? 
     LIMIT 1", 
    "is", $childId, $today);
$todayStatus = null;
if ($todayResult && mysqli_num_rows($todayResult) > 0) {
    $todayStatus = mysqli_fetch_assoc($todayResult);
}

// Медичні записи
$medicalResult = dbQuery($conn, 
    "SELECT * FROM Medical_Records 
     WHERE ID_Dytyny = ? 
     ORDER BY Date DESC
     LIMIT 10", 
    "i", $childId);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Деталі про дитину - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/child_details.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-child"></i> Деталі про дитину</h1>
            <div class="user-info">
                <a href="view_my_children.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout">Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <div class="child-profile">
                <div class="child-avatar"><i class="fas fa-child"></i></div>
                <div class="child-info">
                    <h3><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Група:</span> <?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy']); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Дата народження:</span> <?php echo date('d.m.Y', strtotime($child['Data_Narodzhennya'])); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Стать:</span> <?php echo $child['Stat'] == 'Ч' ? 'Хлопчик' : 'Дівчинка'; ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Дата вступу:</span> <?php echo date('d.m.Y', strtotime($child['Data_Vstupu'])); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Батьки:</span> <?php echo htmlspecialchars($child['Imya_Batkiv']); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Телефон:</span> 
                            <a href="tel:<?php echo htmlspecialchars($child['Telefon_Batkiv']); ?>">
                                <?php echo htmlspecialchars($child['Telefon_Batkiv']); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($todayStatus): ?>
        <div class="section">
            <h2>Статус сьогодні (<?php echo date('d.m.Y'); ?>)</h2>
            <div class="today-status">
                <div class="status-badge <?php echo $todayStatus['Status'] == 'present' ? 'status-present' : 'status-absent'; ?>">
                    <?php echo $todayStatus['Status'] == 'present' ? '<i class="fas fa-check-circle"></i> Був' : '<i class="fas fa-times-circle"></i> Не був'; ?>
                </div>
                <?php if ($todayStatus['Temperature']): ?>
                    <div class="info-item"><span class="info-label">Температура:</span> <?php echo htmlspecialchars($todayStatus['Temperature']); ?>°C</div>
                <?php endif; ?>
                <?php if ($todayStatus['Reason_Absence']): ?>
                    <div class="info-item"><span class="info-label">Причина відсутності:</span> <?php echo htmlspecialchars($todayStatus['Reason_Absence']); ?></div>
                <?php endif; ?>
                <?php if ($todayStatus['Notes']): ?>
                    <div class="info-item"><span class="info-label">Примітки:</span> <?php echo htmlspecialchars($todayStatus['Notes']); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="section">
            <h2>Статистика відвідуваності</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Всього записів</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['present']; ?></div>
                    <div class="stat-label">Днів було</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['absent']; ?></div>
                    <div class="stat-label">Днів не було</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100) : 0; ?>%</div>
                    <div class="stat-label">Відвідуваність</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Останні записи відвідуваності</h2>
            <table>
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Температура</th>
                        <th>Причина відсутності</th>
                        <th>Примітки</th>
                        <th>Викладач</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($attendanceResult && mysqli_num_rows($attendanceResult) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($attendanceResult)): ?>
                        <tr>
                            <td><?php echo date('d.m.Y', strtotime($row['Data_Zapysu'])); ?></td>
                            <td>
                                <span class="badge <?php echo $row['Status'] == 'present' ? 'badge-present' : 'badge-absent'; ?>">
                                    <?php echo $row['Status'] == 'present' ? 'Був' : 'Не був'; ?>
                                </span>
                            </td>
                            <td><?php echo isset($row['Temperature']) && $row['Temperature'] !== null ? htmlspecialchars($row['Temperature']) . '°C' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($row['Reason_Absence'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['Notes'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['Teacher_Login'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #6c757d; padding: 40px;">
                                Записи не знайдено
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($medicalResult && mysqli_num_rows($medicalResult) > 0): ?>
        <div class="section">
            <h2>Медичні записи</h2>
            <table>
                <thead>
                    <tr>
                        <th>Тип</th>
                        <th>Дата</th>
                        <th>Опис</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $recordTypes = ['vaccination' => 'Вакцинація', 'allergy' => 'Алергія', 'chronic' => 'Хронічне', 'note' => 'Примітка'];
                    while ($record = mysqli_fetch_assoc($medicalResult)): 
                    ?>
                    <tr>
                        <td><?php echo $recordTypes[$record['Record_Type']] ?? $record['Record_Type']; ?></td>
                        <td><?php echo date('d.m.Y', strtotime($record['Date'])); ?></td>
                        <td><?php echo htmlspecialchars($record['Description']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
