<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('parent');

$conn = getDBConnection();
$userId = getUserId();
$idDytyny = $_SESSION['id_dytyny'] ?? null;

// Отримуємо ID дитини з Users якщо немає в сесії
if (!$idDytyny) {
    $userQuery = "SELECT ID_Dytyny FROM Users WHERE ID_User = $userId AND Role = 'parent'";
    $userResult = mysqli_query($conn, $userQuery);
    if ($userRow = mysqli_fetch_assoc($userResult)) {
        $idDytyny = $userRow['ID_Dytyny'];
        $_SESSION['id_dytyny'] = $idDytyny;
    }
}

// Отримуємо дані дитини та групу
$child = null;
$groupId = null;
if ($idDytyny) {
    $query = "SELECT d.*, g.Nazva_Grupy, d.ID_Grupy 
              FROM Dity d 
              LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
              WHERE d.ID_Dytyny = " . intval($idDytyny);
    $result = mysqli_query($conn, $query);
    $child = mysqli_fetch_assoc($result);
    $groupId = $child['ID_Grupy'] ?? null;
}

// Отримуємо події: для всіх груп або для групи дитини
$eventsQuery = "SELECT e.*, g.Nazva_Grupy 
                FROM Events e 
                LEFT JOIN Grupy g ON e.ID_Grupy = g.ID_Grupy 
                WHERE (e.ID_Grupy IS NULL OR e.ID_Grupy = '" . mysqli_real_escape_string($conn, $groupId) . "')
                AND e.Event_Date >= CURDATE()
                ORDER BY e.Event_Date ASC";
$eventsResult = mysqli_query($conn, $eventsQuery);

$events = [];
if ($eventsResult) {
    while ($row = mysqli_fetch_assoc($eventsResult)) {
        $events[] = $row;
    }
}

// Типи подій українською
$eventTypes = [
    'holiday' => 'Свято',
    'meeting' => 'Збори',
    'excursion' => 'Екскурсія',
    'medical' => 'Медичний огляд',
    'other' => 'Інше'
];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Календар подій - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard_parent.css">
    <style>
        .events-container {
            display: grid;
            gap: 20px;
            margin-top: 20px;
        }
        .event-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .event-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .event-card.holiday { border-left-color: #ffc107; }
        .event-card.meeting { border-left-color: #17a2b8; }
        .event-card.excursion { border-left-color: #28a745; }
        .event-card.medical { border-left-color: #dc3545; }
        .event-card.other { border-left-color: #6c757d; }
        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        .event-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin: 0;
        }
        .event-type {
            background: #f0f0f0;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .event-date {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .event-date i {
            margin-right: 5px;
            color: #007bff;
        }
        .event-group {
            color: #888;
            font-size: 13px;
            margin-bottom: 10px;
        }
        .event-description {
            color: #555;
            line-height: 1.6;
            margin-top: 10px;
        }
        .no-events {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .no-events i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-calendar-alt"></i> Календар подій</h1>
            <div class="user-info">
                <a href="dashboard_parent.php" class="btn-back"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="../common/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Вийти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($child): ?>
        <div class="section" style="background: #e7f3ff; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <p style="margin: 0; color: #004085;">
                <i class="fas fa-info-circle"></i> 
                Показано події для групи <strong><?php echo htmlspecialchars($child['Nazva_Grupy'] ?? $child['ID_Grupy']); ?></strong> 
                та загальні події для всіх груп
            </p>
        </div>
        <?php endif; ?>
        
        <!-- Фільтри -->
        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="search" placeholder="Пошук по назві, опису..." 
                       value="<?php echo htmlspecialchars($searchTerm); ?>" 
                       style="flex: 1; min-width: 200px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <select name="type" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">Всі типи</option>
                    <?php foreach ($eventTypes as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filterType === $key ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date_from" placeholder="Дата від" 
                       value="<?php echo htmlspecialchars($filterDateFrom); ?>" 
                       style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <button type="submit" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-search"></i> Пошук
                </button>
                <?php if (!empty($searchTerm) || !empty($filterType) || !empty($filterDateFrom)): ?>
                    <a href="view_events.php" 
                       style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">
                        <i class="fas fa-times"></i> Очистити
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="section">
            <h2>Майбутні події</h2>
            
            <?php if (!empty($events)): ?>
            <div class="events-container">
                <?php foreach ($events as $event): 
                    $eventDate = new DateTime($event['Event_Date']);
                    $eventTypeClass = $event['Event_Type'];
                ?>
                <div class="event-card <?php echo htmlspecialchars($eventTypeClass); ?>">
                    <div class="event-header">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['Title']); ?></h3>
                        <span class="event-type"><?php echo htmlspecialchars($eventTypes[$event['Event_Type']] ?? $event['Event_Type']); ?></span>
                    </div>
                    <div class="event-date">
                        <i class="fas fa-calendar"></i>
                        <strong><?php echo $eventDate->format('d.m.Y'); ?></strong>
                        <i class="fas fa-clock" style="margin-left: 15px;"></i>
                        <?php echo $eventDate->format('H:i'); ?>
                    </div>
                    <?php if ($event['Nazva_Grupy']): ?>
                    <div class="event-group">
                        <i class="fas fa-users"></i> Група: <?php echo htmlspecialchars($event['Nazva_Grupy']); ?>
                    </div>
                    <?php else: ?>
                    <div class="event-group">
                        <i class="fas fa-globe"></i> Для всіх груп
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($event['Description'])): ?>
                    <div class="event-description">
                        <?php echo nl2br(htmlspecialchars($event['Description'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-events">
                <i class="fas fa-calendar-times"></i>
                <h3>Немає майбутніх подій</h3>
                <p>На даний момент немає запланованих подій для вашої групи.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

