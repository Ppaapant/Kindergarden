<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();
$groupId = $_GET['id'] ?? '';

if (empty($groupId)) {
    header('Location: manage_groups.php');
    exit();
}

// Отримуємо інформацію про групу
$groupQuery = "SELECT * FROM Grupy WHERE ID_Grupy = ?";
$stmt = $conn->prepare($groupQuery);
$stmt->bind_param("s", $groupId);
$stmt->execute();
$groupResult = $stmt->get_result();
$group = $groupResult->fetch_assoc();
$stmt->close();

if (!$group) {
    header('Location: manage_groups.php');
    exit();
}

// Отримуємо дітей в групі
$childrenQuery = "SELECT d.*, 
     COUNT(z.ID_Zapysu) as attendance_count,
     SUM(CASE WHEN z.Status = 'present' THEN 1 ELSE 0 END) as present_count
     FROM Dity d 
     LEFT JOIN Zhurnal z ON d.ID_Dytyny = z.ID_Dytyny 
     WHERE d.ID_Grupy = ? 
     GROUP BY d.ID_Dytyny 
     ORDER BY d.Prizvyshche, d.Imya";
$stmt = $conn->prepare($childrenQuery);
$stmt->bind_param("s", $groupId);
$stmt->execute();
$children = $stmt->get_result();
$stmt->close();

// Отримуємо вихователів групи
$teachersQuery = "SELECT u.*, p.Prizvyshche, p.Imya, tg.Is_Main_Teacher
     FROM Teacher_Groups tg
     JOIN Users u ON tg.ID_User = u.ID_User
     JOIN Personal p ON u.ID_Personalu = p.ID_Personalu
     WHERE tg.ID_Grupy = ? AND u.Role = 'teacher' AND u.Is_Active = 1
     ORDER BY tg.Is_Main_Teacher DESC, p.Prizvyshche";
$stmt = $conn->prepare($teachersQuery);
$stmt->bind_param("s", $groupId);
$stmt->execute();
$teachers = $stmt->get_result();
$stmt->close();

// Статистика відвідуваності
$statsQuery = "SELECT 
     COUNT(DISTINCT z.ID_Dytyny) as children_with_records,
     COUNT(z.ID_Zapysu) as total_records,
     SUM(CASE WHEN z.Status = 'present' THEN 1 ELSE 0 END) as total_present,
     SUM(CASE WHEN z.Status = 'absent' THEN 1 ELSE 0 END) as total_absent
     FROM Zhurnal z
     JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny
     WHERE d.ID_Grupy = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("s", $groupId);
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
    <title>Деталі групи - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-layer-group"></i> Група: <?php echo htmlspecialchars($group['Nazva_Grupy']); ?></h1>
        <a href="manage_groups.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Інформація про групу -->
        <div class="control-panel" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
            <div>
                <strong>ID групи:</strong><br>
                <?php echo htmlspecialchars($group['ID_Grupy']); ?>
            </div>
            <div>
                <strong>Вікова категорія:</strong><br>
                <?php echo htmlspecialchars($group['Vikova_Kategoriya'] ?? '-'); ?>
            </div>
            <div>
                <strong>Місткість:</strong><br>
                <?php echo $group['Mistkist']; ?> місць
            </div>
            <div>
                <strong>Дітей зараз:</strong><br>
                <?php echo $group['Kilkist_Ditey']; ?>
            </div>
            <div>
                <strong>Вільних місць:</strong><br>
                <span style="color: <?php echo ($group['Mistkist'] - $group['Kilkist_Ditey']) > 0 ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                    <?php echo $group['Mistkist'] - $group['Kilkist_Ditey']; ?>
                </span>
            </div>
        </div>

        <!-- Вихователі -->
        <div class="table-wrapper" style="margin-top: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-chalkboard-teacher"></i> Вихователі</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ПІБ</th>
                        <th>Логін</th>
                        <th>Email</th>
                        <th>Роль</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($teachers) > 0): ?>
                        <?php while ($t = mysqli_fetch_assoc($teachers)): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($t['Prizvyshche'] . ' ' . $t['Imya']); ?>
                                <?php if ($t['Is_Main_Teacher']): ?>
                                    <span style="color: #ffc107; margin-left: 5px;"><i class="fas fa-star"></i> Головний</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($t['Login']); ?></td>
                            <td><?php echo htmlspecialchars($t['Email'] ?? '-'); ?></td>
                            <td><span class="badge badge-teacher">Вихователь</span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Вихователів не призначено</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Статистика відвідуваності -->
        <?php if ($attendanceStats['total_records'] > 0): ?>
        <div class="control-panel" style="margin-top: 25px;">
            <h3 style="margin-bottom: 15px;"><i class="fas fa-chart-line"></i> Статистика відвідуваності</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #e7f3ff; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #0066cc;">
                        <?php echo $attendanceStats['total_records']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Всього записів</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #28a745;">
                        <?php echo $attendanceStats['total_present']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Були присутні</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #dc3545;">
                        <?php echo $attendanceStats['total_absent']; ?>
                    </div>
                    <div style="color: #666; font-size: 14px;">Були відсутні</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold; color: #856404;">
                        <?php echo $attendanceStats['total_records'] > 0 ? round(($attendanceStats['total_present'] / $attendanceStats['total_records']) * 100, 1) : 0; ?>%
                    </div>
                    <div style="color: #666; font-size: 14px;">Відсоток присутності</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Діти в групі -->
        <div class="table-wrapper" style="margin-top: 25px;">
            <div style="padding: 20px; background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                <h2 style="margin: 0; color: #333;"><i class="fas fa-child"></i> Діти в групі (<?php echo mysqli_num_rows($children); ?>)</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ПІБ</th>
                        <th>Дата народження</th>
                        <th>Стать</th>
                        <th>Дата вступу</th>
                        <th>Батьки</th>
                        <th>Телефон</th>
                        <th>Відвідуваність</th>
                        <th class="actions-col">Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($children) > 0): ?>
                        <?php while ($child = mysqli_fetch_assoc($children)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($child['ID_Dytyny']); ?></td>
                            <td><?php echo htmlspecialchars($child['Prizvyshche'] . ' ' . $child['Imya']); ?></td>
                            <td><?php echo htmlspecialchars($child['Data_Narodzhennya'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($child['Stat'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($child['Data_Vstupu'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($child['Imya_Batkiv'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($child['Telefon_Batkiv'] ?? '-'); ?></td>
                            <td>
                                <?php if ($child['attendance_count'] > 0): ?>
                                    <span style="color: #28a745;">
                                        <?php echo $child['present_count']; ?>/<?php echo $child['attendance_count']; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d;">Немає записів</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-col">
                                <a href="script_edit_step2.php?id=<?php echo $child['ID_Dytyny']; ?>" 
                                   class="btn-action btn-edit" title="Редагувати">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="no-data">Дітей в групі немає</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

