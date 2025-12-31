<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();

// Фільтри
$selectedGroup = $_GET['group'] ?? '';
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Отримуємо групи
$groups = mysqli_query($conn, "SELECT * FROM Grupy");

// Отримуємо відвідуваність
$attendanceQuery = "SELECT d.ID_Dytyny, d.Prizvyshche, d.Imya, d.ID_Grupy, 
                    g.Nazva_Grupy,
                    z.Status, z.Temperature, z.Reason_Absence, z.Notes, z.Data_Zapysu
                    FROM Dity d
                    LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy
                    LEFT JOIN Zhurnal z ON d.ID_Dytyny = z.ID_Dytyny AND z.Data_Zapysu = ?";

$params = [$selectedDate];
$types = "s";

if ($selectedGroup) {
    $attendanceQuery .= " WHERE d.ID_Grupy = ?";
    $params[] = $selectedGroup;
    $types .= "s";
}

$attendanceQuery .= " ORDER BY g.Nazva_Grupy, d.Prizvyshche, d.Imya";

// Використовуємо prepared statement для безпеки
$stmt = $conn->prepare($attendanceQuery);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $attendance = $stmt->get_result();
} else {
    $attendance = false;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Відвідуваність - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/attendance_report.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-calendar-check"></i> Відвідуваність</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <div class="section">
            <h2 style="margin-bottom: 20px; color: #212529;">Фільтри</h2>
            <form method="GET" class="filters" style="display: flex; gap: 20px; margin-bottom: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px; align-items: end;">
                <div class="filter-group" style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Група:</label>
                    <select name="group" onchange="this.form.submit()" style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                        <option value="">Всі групи</option>
                        <?php mysqli_data_seek($groups, 0); ?>
                        <?php while ($g = mysqli_fetch_assoc($groups)): ?>
                            <option value="<?php echo htmlspecialchars($g['ID_Grupy']); ?>" <?php echo $selectedGroup === $g['ID_Grupy'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['Nazva_Grupy']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group" style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #495057;">Дата:</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()" style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px;">
                </div>
            </form>

            <h2 style="margin-bottom: 20px; color: #212529;">Відвідуваність на <?php echo date('d.m.Y', strtotime($selectedDate)); ?></h2>
            <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <thead>
                    <tr style="background: #007bff; color: white;">
                        <th style="padding: 12px; text-align: left; font-weight: 600;">ПІБ</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Група</th>
                        <th style="padding: 12px; text-align: center; font-weight: 600;">Статус</th>
                        <th style="padding: 12px; text-align: center; font-weight: 600;">Температура</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Причина відсутності</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Примітки</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($attendance && mysqli_num_rows($attendance) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($attendance)): ?>
                        <tr style="border-bottom: 1px solid #e9ecef; background: white;">
                            <td style="padding: 12px; color: #212529; font-size: 14px;"><?php echo htmlspecialchars($row['Prizvyshche'] . ' ' . $row['Imya']); ?></td>
                            <td style="padding: 12px; color: #212529; font-size: 14px;"><?php echo htmlspecialchars($row['Nazva_Grupy'] ?? $row['ID_Grupy'] ?? '-'); ?></td>
                            <td style="padding: 12px; text-align: center;">
                                <?php if ($row['Status']): ?>
                                    <span class="badge <?php echo $row['Status'] === 'present' ? 'badge-present' : 'badge-absent'; ?>" style="padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; display: inline-block; <?php echo $row['Status'] === 'present' ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;'; ?>">
                                        <?php echo $row['Status'] === 'present' ? 'Був' : 'Не був'; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-size: 14px;">Не відмічено</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px; text-align: center; color: #212529; font-size: 14px;"><?php echo isset($row['Temperature']) && $row['Temperature'] !== null ? htmlspecialchars($row['Temperature']) . '°C' : '-'; ?></td>
                            <td style="padding: 12px; color: #212529; font-size: 14px;"><?php echo htmlspecialchars($row['Reason_Absence'] ?? '-'); ?></td>
                            <td style="padding: 12px; color: #212529; font-size: 14px;"><?php echo htmlspecialchars($row['Notes'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #6c757d;">
                                Дітей не знайдено для вибраних фільтрів
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</body>
</html>

