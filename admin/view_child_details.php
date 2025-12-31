<?php
require_once '../common/config.php';
require_once '../common/auth.php';
requireRole('director');

$conn = getDBConnection();
$childId = intval($_GET['id'] ?? 0);

if (!$childId) {
    header('Location: manage_children.php');
    exit();
}
$childQuery = "SELECT d.*, g.Nazva_Grupy 
               FROM Dity d 
               LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
               WHERE d.ID_Dytyny = ?";
$stmt = $conn->prepare($childQuery);
$stmt->bind_param("i", $childId);
$stmt->execute();
$childResult = $stmt->get_result();
$child = $childResult->fetch_assoc();
$stmt->close();

if (!$child) {
    header('Location: manage_children.php');
    exit();
}
$attendanceQuery = "SELECT z.*, u.Login as Teacher_Login
     FROM Zhurnal z 
     LEFT JOIN Users u ON z.ID_Teacher = u.ID_User 
     WHERE z.ID_Dytyny = ? 
     ORDER BY z.Data_Zapysu DESC, z.ID_Zapysu DESC 
     LIMIT 30";
$stmt = $conn->prepare($attendanceQuery);
$stmt->bind_param("i", $childId);
$stmt->execute();
$attendance = $stmt->get_result();
$stmt->close();
$medicalQuery = "SELECT * FROM Medical_Records 
     WHERE ID_Dytyny = ? 
     ORDER BY Date DESC 
     LIMIT 20";
$stmt = $conn->prepare($medicalQuery);
$stmt->bind_param("i", $childId);
$stmt->execute();
$medical = $stmt->get_result();
$stmt->close();
$statsQuery = "SELECT 
     COUNT(*) as total_records,
     SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present_count,
     SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent_count,
     MIN(Data_Zapysu) as first_record,
     MAX(Data_Zapysu) as last_record
     FROM Zhurnal 
     WHERE ID_Dytyny = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $childId);
$stmt->execute();
$statsResult = $stmt->get_result();
$attendanceStats = $statsResult->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Деталі дитини - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-child"></i> <?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></h1>
        <a href="manage_children.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <div class="control-panel">
            <h3 style="margin-bottom: 20px; color: #333;"><i class="fas fa-info-circle"></i> Основна інформація</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <div>
                    <strong>ID:</strong><br>
                    <?php echo htmlspecialchars($child['ID_Dytyny']); ?>
                </div>
                <div>
                    <strong>Група:</strong><br>
                    <?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy'] ?? '-'); ?>
                </div>
                <div>
                    <strong>Дата народження:</strong><br>
                    <?php echo htmlspecialchars($child['Data_Narodzhennya'] ?? '-'); ?>
                </div>
                <div>
                    <strong>Стать:</strong><br>
                    <?php echo htmlspecialchars($child['Stat'] ?? '-'); ?>
                </div>
                <div>
                    <strong>Дата вступу:</strong><br>
                    <?php echo htmlspecialchars($child['Data_Vstupu'] ?? '-'); ?>
                </div>
                <div>
                    <strong>Батьки:</strong><br>
                    <?php echo htmlspecialchars($child['Imya_Batkiv'] ?? '-'); ?>
                </div>
                <div>
                    <strong>Телефон батьків:</strong><br>
                    <?php echo htmlspecialchars($child['Telefon_Batkiv'] ?? '-'); ?>
                </div>
            </div>
        </div>

        <?php if ($attendanceStats['total_records'] > 0): ?>
        <div class="control-panel" style="margin-top: 25px;">
            <h3 style="margin-bottom: 15px;"><i class="fas fa-chart-pie"></i> Статистика відвідуваності</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #0066cc;">
                        <?php echo $attendanceStats['total_records']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Всього записів</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #28a745;">
                        <?php echo $attendanceStats['present_count']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Був присутній</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #dc3545;">
                        <?php echo $attendanceStats['absent_count']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Був відсутній</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #856404;">
                        <?php echo round(($attendanceStats['present_count'] / $attendanceStats['total_records']) * 100, 1); ?>%
                    </div>
                    <div style="color: #666; font-size: 14px;">Відсоток присутності</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-wrapper" style="margin-top: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-calendar-check"></i> Останні записи відвідуваності</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Температура</th>
                        <th>Причина відсутності</th>
                        <th>Примітки</th>
                        <th>Вихователь</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($attendance) > 0): ?>
                        <?php while ($a = mysqli_fetch_assoc($attendance)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($a['Data_Zapysu']); ?></td>
                            <td>
                                <?php if ($a['Status'] === 'present'): ?>
                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Був</span>
                                <?php else: ?>
                                    <span style="color: #dc3545;"><i class="fas fa-times-circle"></i> Не був</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo isset($a['Temperature']) && $a['Temperature'] !== null ? htmlspecialchars($a['Temperature']) . '°C' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($a['Reason_Absence'] ?? '-'); ?></td>
                            <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(mb_substr($a['Notes'] ?? $a['Prymitka'] ?? '-', 0, 50)); ?>
                            </td>
                            <td><?php echo htmlspecialchars($a['Teacher_Login'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">Записів відвідуваності немає</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (mysqli_num_rows($medical) > 0): ?>
        <div class="table-wrapper" style="margin-top: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-heartbeat"></i> Медичні записи</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Тип</th>
                        <th>Опис</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $recordTypes = [
                        'vaccination' => 'Вакцинація',
                        'allergy' => 'Алергія',
                        'chronic' => 'Хронічне захворювання',
                        'note' => 'Примітка'
                    ];
                    while ($m = mysqli_fetch_assoc($medical)): 
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($m['Date']); ?></td>
                        <td><?php echo $recordTypes[$m['Record_Type']] ?? $m['Record_Type']; ?></td>
                        <td><?php echo htmlspecialchars($m['Description']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

