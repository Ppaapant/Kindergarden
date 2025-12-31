<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();

// Статистика відвідуваності
$today = date('Y-m-d');
$attendanceToday = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM Zhurnal WHERE Data_Zapysu = '$today' AND Status = 'present'"))['count'];

$attendanceThisMonth = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM Zhurnal 
     WHERE DATE_FORMAT(Data_Zapysu, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m') 
     AND Status = 'present'"))['count'];

// Статистика по групах
$groupStats = mysqli_query($conn, 
    "SELECT g.ID_Grupy, g.Nazva_Grupy, COUNT(d.ID_Dytyny) as children_count
     FROM Grupy g
     LEFT JOIN Dity d ON g.ID_Grupy = d.ID_Grupy
     GROUP BY g.ID_Grupy, g.Nazva_Grupy");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="css/statistics.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-bar"></i> Статистика</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $attendanceToday; ?></div>
                <div class="stat-label">Відвідувань сьогодні</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $attendanceThisMonth; ?></div>
                <div class="stat-label">Відвідувань за місяць</div>
            </div>
        </div>

        <div class="section">
            <h2>Статистика по групах</h2>
            <table>
                <thead>
                    <tr>
                        <th>Група</th>
                        <th>Кількість дітей</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($group = mysqli_fetch_assoc($groupStats)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($group['Nazva_Grupy']); ?></td>
                        <td><?php echo $group['children_count']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

