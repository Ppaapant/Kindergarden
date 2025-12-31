<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();

// Статистика по дітях
$childrenStats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT 
     COUNT(*) as total,
     COUNT(CASE WHEN Stat = 'чоловіча' THEN 1 END) as boys,
     COUNT(CASE WHEN Stat = 'жіноча' THEN 1 END) as girls,
     COUNT(CASE WHEN YEAR(CURDATE()) - YEAR(Data_Narodzhennya) BETWEEN 2 AND 3 THEN 1 END) as age_2_3,
     COUNT(CASE WHEN YEAR(CURDATE()) - YEAR(Data_Narodzhennya) BETWEEN 4 AND 5 THEN 1 END) as age_4_5,
     COUNT(CASE WHEN YEAR(CURDATE()) - YEAR(Data_Narodzhennya) >= 6 THEN 1 END) as age_6_plus
     FROM Dity"));

// Статистика відвідуваності
$attendanceStats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT 
     COUNT(*) as total_records,
     SUM(CASE WHEN Status = 'present' THEN 1 ELSE 0 END) as present,
     SUM(CASE WHEN Status = 'absent' THEN 1 ELSE 0 END) as absent,
     COUNT(DISTINCT ID_Dytyny) as children_with_records,
     COUNT(DISTINCT DATE(Data_Zapysu)) as days_recorded
     FROM Zhurnal"));

// Статистика по групах
$groupStats = mysqli_query($conn, 
    "SELECT g.Nazva_Grupy, COUNT(d.ID_Dytyny) as children_count, g.Mistkist,
     (g.Mistkist - COUNT(d.ID_Dytyny)) as free_spots
     FROM Grupy g
     LEFT JOIN Dity d ON g.ID_Grupy = d.ID_Grupy
     GROUP BY g.ID_Grupy, g.Nazva_Grupy, g.Mistkist
     ORDER BY g.Nazva_Grupy");

// Статистика персоналу
$personnelStats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT 
     COUNT(*) as total,
     COUNT(CASE WHEN p.ID_Posady = (SELECT ID_Posady FROM Posady WHERE Nazva_Posady LIKE '%вихователь%' LIMIT 1) THEN 1 END) as teachers
     FROM Personal p"));

// Статистика активності
$activityStats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT 
     COUNT(*) as total_messages,
     COUNT(CASE WHEN Is_Read = 0 THEN 1 END) as unread_messages,
     COUNT(*) as total_notifications,
     COUNT(CASE WHEN Is_Read = 0 THEN 1 END) as unread_notifications
     FROM (SELECT Is_Read FROM Messages UNION ALL SELECT Is_Read FROM Notifications) as combined"));

// Останні події
$recentEvents = mysqli_query($conn, 
    "SELECT e.*, g.Nazva_Grupy 
     FROM Events e 
     LEFT JOIN Grupy g ON e.ID_Grupy = g.ID_Grupy 
     ORDER BY e.Event_Date DESC 
     LIMIT 5");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-bar"></i> Статистика та аналітика</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Статистика по дітях -->
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-child"></i> Статистика по дітях
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; color: white;">
                    <div style="font-size: 36px; font-weight: bold; margin-bottom: 10px;">
                        <?php echo $childrenStats['total']; ?>
                    </div>
                    <div style="font-size: 14px; opacity: 0.9;">Всього дітей</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #0066cc; margin-bottom: 10px;">
                        <?php echo $childrenStats['boys']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Хлопчиків</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #ffe7f0; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #cc0066; margin-bottom: 10px;">
                        <?php echo $childrenStats['girls']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Дівчаток</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #856404; margin-bottom: 10px;">
                        <?php echo $childrenStats['age_2_3']; ?> / <?php echo $childrenStats['age_4_5']; ?> / <?php echo $childrenStats['age_6_plus']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Вік: 2-3 / 4-5 / 6+</div>
                </div>
            </div>
        </div>

        <!-- Статистика відвідуваності -->
        <?php if ($attendanceStats['total_records'] > 0): ?>
        <div class="control-panel" style="background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                <i class="fas fa-calendar-check"></i> Статистика відвідуваності
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #0066cc; margin-bottom: 10px;">
                        <?php echo $attendanceStats['total_records']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Всього записів</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #28a745; margin-bottom: 10px;">
                        <?php echo $attendanceStats['present']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Були присутні</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #dc3545; margin-bottom: 10px;">
                        <?php echo $attendanceStats['absent']; ?>
                    </div>
                    <div style="font-size: 14px; color: #666;">Були відсутні</div>
                </div>
                <div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 36px; font-weight: bold; color: #856404; margin-bottom: 10px;">
                        <?php echo $attendanceStats['total_records'] > 0 ? round(($attendanceStats['present'] / $attendanceStats['total_records']) * 100, 1) : 0; ?>%
                    </div>
                    <div style="font-size: 14px; color: #666;">Відсоток присутності</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Статистика по групах -->
        <div class="table-wrapper" style="margin-bottom: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-layer-group"></i> Статистика по групах</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Група</th>
                        <th>Дітей</th>
                        <th>Місткість</th>
                        <th>Вільних місць</th>
                        <th>Заповненість</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($g = mysqli_fetch_assoc($groupStats)): 
                        $fillPercent = $g['Mistkist'] > 0 ? round(($g['children_count'] / $g['Mistkist']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g['Nazva_Grupy']); ?></td>
                        <td><?php echo $g['children_count']; ?></td>
                        <td><?php echo $g['Mistkist']; ?></td>
                        <td style="color: <?php echo $g['free_spots'] > 0 ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                            <?php echo $g['free_spots']; ?>
                        </td>
                        <td>
                            <div style="background: #e9ecef; border-radius: 10px; height: 20px; overflow: hidden;">
                                <div style="background: <?php echo $fillPercent >= 90 ? '#dc3545' : ($fillPercent >= 70 ? '#ffc107' : '#28a745'); ?>; 
                                            height: 100%; width: <?php echo $fillPercent; ?>%; 
                                            display: flex; align-items: center; justify-content: center; 
                                            color: white; font-size: 12px; font-weight: 600;">
                                    <?php echo $fillPercent; ?>%
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Останні події -->
        <?php if (mysqli_num_rows($recentEvents) > 0): ?>
        <div class="table-wrapper">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-calendar-alt"></i> Найближчі події</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Назва</th>
                        <th>Тип</th>
                        <th>Група</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($e = mysqli_fetch_assoc($recentEvents)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($e['Event_Date']); ?></td>
                        <td><?php echo htmlspecialchars($e['Title']); ?></td>
                        <td>
                            <?php 
                            $types = ['holiday' => 'Свято', 'meeting' => 'Збори', 'excursion' => 'Екскурсія', 'medical' => 'Медичний огляд', 'other' => 'Інше'];
                            echo $types[$e['Event_Type']] ?? $e['Event_Type'];
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($e['Nazva_Grupy'] ?? 'Всі групи'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

