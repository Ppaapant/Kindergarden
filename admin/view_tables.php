<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

$conn = getDBConnection();

// Параметри фільтрації
$searchGrupy = $_GET['search_grupy'] ?? '';
$searchPersonal = $_GET['search_personal'] ?? '';
$searchPosady = $_GET['search_posady'] ?? '';
$searchZhurnal = $_GET['search_zhurnal'] ?? '';
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

// Зберігаємо значення для передачі між формами
$preserveParams = '';
if (!empty($searchGrupy)) $preserveParams .= '&search_grupy=' . urlencode($searchGrupy);
if (!empty($searchPersonal)) $preserveParams .= '&search_personal=' . urlencode($searchPersonal);
if (!empty($searchPosady)) $preserveParams .= '&search_posady=' . urlencode($searchPosady);
if (!empty($searchZhurnal)) $preserveParams .= '&search_zhurnal=' . urlencode($searchZhurnal);
if (!empty($filterDateFrom)) $preserveParams .= '&date_from=' . urlencode($filterDateFrom);
if (!empty($filterDateTo)) $preserveParams .= '&date_to=' . urlencode($filterDateTo);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Перегляд довідників - ІС "Дитячий Садочок"</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/manage_children.css">
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-table"></i> Перегляд довідників</h1>
        <a href="dashboard_director.php" style="color: white;"><i class="fas fa-arrow-left"></i> Назад</a>
    </div>

    <div class="container">
        <!-- Фільтри для груп -->
        <div class="control-panel" style="margin-bottom: 20px;">
            <form method="GET" class="filters">
                <div class="filter-group">
                    <input type="text" name="search_grupy" placeholder="Пошук по назві групи..." 
                           value="<?php echo htmlspecialchars($searchGrupy); ?>" class="search-input">
                </div>
                <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> Пошук</button>
                <?php if (!empty($searchGrupy)): ?>
                    <a href="view_tables.php" class="btn btn-clear"><i class="fas fa-times"></i> Очистити</a>
                <?php endif; ?>
            </form>
        </div>

        <?php
        // 1. Виводимо ГРУПИ
        echo "<div class='section' style='background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
        echo "<h2 style='margin-bottom: 20px; color: #333;'><i class='fas fa-layer-group'></i> Список Груп (Grupy)</h2>";
        
        $query = "SELECT * FROM Grupy WHERE 1=1";
        if (!empty($searchGrupy)) {
            $query .= " AND (Nazva_Grupy LIKE '%" . mysqli_real_escape_string($conn, $searchGrupy) . "%' OR Vikova_Kategoriya LIKE '%" . mysqli_real_escape_string($conn, $searchGrupy) . "%')";
        }
        $query .= " ORDER BY Nazva_Grupy";
        $result = mysqli_query($conn, $query);

        echo "<div class='table-wrapper'>";
        echo "<table class='data-table'>";
        echo "<thead><tr><th>ID</th><th>Назва</th><th>Вікова категорія</th><th>Місткість</th><th>Дітей</th></tr></thead>";
        echo "<tbody>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['ID_Grupy']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Nazva_Grupy']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Vikova_Kategoriya']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Mistkist']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Kilkist_Ditey']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
        echo "</div>";

        // 2. Виводимо ПЕРСОНАЛ
        echo "<div class='section' style='background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
        echo "<h2 style='margin-bottom: 20px; color: #333;'><i class='fas fa-users'></i> Список Персоналу (Personal)</h2>";
        
        // Фільтр для персоналу
        echo "<div class='control-panel' style='margin-bottom: 20px;'>";
        echo "<form method='GET' class='filters'>";
        echo "<input type='hidden' name='search_grupy' value='" . htmlspecialchars($searchGrupy) . "'>";
        echo "<input type='hidden' name='search_posady' value='" . htmlspecialchars($searchPosady) . "'>";
        echo "<input type='hidden' name='search_zhurnal' value='" . htmlspecialchars($searchZhurnal) . "'>";
        echo "<div class='filter-group'>";
        echo "<input type='text' name='search_personal' placeholder='Пошук по ПІБ, телефону...' value='" . htmlspecialchars($searchPersonal) . "' class='search-input'>";
        echo "</div>";
        echo "<button type='submit' class='btn btn-search'><i class='fas fa-search'></i> Пошук</button>";
        if (!empty($searchPersonal)) {
            echo "<a href='view_tables.php?search_grupy=" . urlencode($searchGrupy) . "&search_posady=" . urlencode($searchPosady) . "&search_zhurnal=" . urlencode($searchZhurnal) . "' class='btn btn-clear'><i class='fas fa-times'></i> Очистити</a>";
        }
        echo "</form>";
        echo "</div>";
        
        $query2 = "SELECT Personal.*, Posady.Nazva_Posady 
                   FROM Personal 
                   LEFT JOIN Posady ON Personal.ID_Posady = Posady.ID_Posady
                   WHERE 1=1";
        if (!empty($searchPersonal)) {
            $query2 .= " AND (Personal.Prizvyshche LIKE '%" . mysqli_real_escape_string($conn, $searchPersonal) . "%' OR Personal.Imya LIKE '%" . mysqli_real_escape_string($conn, $searchPersonal) . "%' OR Personal.Telefon LIKE '%" . mysqli_real_escape_string($conn, $searchPersonal) . "%' OR Posady.Nazva_Posady LIKE '%" . mysqli_real_escape_string($conn, $searchPersonal) . "%')";
        }
        $query2 .= " ORDER BY Personal.Prizvyshche, Personal.Imya";
        $result2 = mysqli_query($conn, $query2);

        echo "<div class='table-wrapper'>";
        echo "<table class='data-table'>";
        echo "<thead><tr><th>ID</th><th>Прізвище</th><th>Ім'я</th><th>Телефон</th><th>Посада</th></tr></thead>";
        echo "<tbody>";
        while ($row = mysqli_fetch_assoc($result2)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['ID_Personalu']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Prizvyshche']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Imya']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Telefon'] ?? '-') . "</td>";
            echo "<td>" . htmlspecialchars($row['Nazva_Posady'] ?? '-') . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
        echo "</div>";

        // 3. Виводимо ПОСАДИ
        echo "<div class='section' style='background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
        echo "<h2 style='margin-bottom: 20px; color: #333;'><i class='fas fa-briefcase'></i> Посади (Posady)</h2>";
        
        // Фільтр для посад
        echo "<div class='control-panel' style='margin-bottom: 20px;'>";
        echo "<form method='GET' class='filters'>";
        echo "<input type='hidden' name='search_grupy' value='" . htmlspecialchars($searchGrupy) . "'>";
        echo "<input type='hidden' name='search_personal' value='" . htmlspecialchars($searchPersonal) . "'>";
        echo "<input type='hidden' name='search_zhurnal' value='" . htmlspecialchars($searchZhurnal) . "'>";
        echo "<div class='filter-group'>";
        echo "<input type='text' name='search_posady' placeholder='Пошук по назві посади...' value='" . htmlspecialchars($searchPosady) . "' class='search-input'>";
        echo "</div>";
        echo "<button type='submit' class='btn btn-search'><i class='fas fa-search'></i> Пошук</button>";
        if (!empty($searchPosady)) {
            echo "<a href='view_tables.php?search_grupy=" . urlencode($searchGrupy) . "&search_personal=" . urlencode($searchPersonal) . "&search_zhurnal=" . urlencode($searchZhurnal) . "' class='btn btn-clear'><i class='fas fa-times'></i> Очистити</a>";
        }
        echo "</form>";
        echo "</div>";
        
        $queryPosady = "SELECT * FROM Posady WHERE 1=1";
        if (!empty($searchPosady)) {
            $queryPosady .= " AND Nazva_Posady LIKE '%" . mysqli_real_escape_string($conn, $searchPosady) . "%'";
        }
        $queryPosady .= " ORDER BY Nazva_Posady";
        $resultPosady = mysqli_query($conn, $queryPosady);

        echo "<div class='table-wrapper'>";
        echo "<table class='data-table'>";
        echo "<thead><tr><th>ID</th><th>Назва посади</th></tr></thead>";
        echo "<tbody>";
        while ($row = mysqli_fetch_assoc($resultPosady)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['ID_Posady']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Nazva_Posady']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
        echo "</div>";

        // 4. Виводимо ЖУРНАЛ (останні 50 записів)
        echo "<div class='section' style='background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
        echo "<h2 style='margin-bottom: 20px; color: #333;'><i class='fas fa-calendar-check'></i> Останні записи журналу (Zhurnal)</h2>";
        
        // Фільтр для журналу
        echo "<div class='control-panel' style='margin-bottom: 20px;'>";
        echo "<form method='GET' class='filters'>";
        echo "<input type='hidden' name='search_grupy' value='" . htmlspecialchars($searchGrupy) . "'>";
        echo "<input type='hidden' name='search_personal' value='" . htmlspecialchars($searchPersonal) . "'>";
        echo "<input type='hidden' name='search_posady' value='" . htmlspecialchars($searchPosady) . "'>";
        echo "<div class='filter-group'>";
        echo "<input type='text' name='search_zhurnal' placeholder='Пошук по дитині...' value='" . htmlspecialchars($searchZhurnal) . "' class='search-input'>";
        echo "</div>";
        echo "<div class='filter-group'>";
        echo "<input type='date' name='date_from' placeholder='Дата від' value='" . htmlspecialchars($filterDateFrom) . "' class='search-input'>";
        echo "</div>";
        echo "<div class='filter-group'>";
        echo "<input type='date' name='date_to' placeholder='Дата до' value='" . htmlspecialchars($filterDateTo) . "' class='search-input'>";
        echo "</div>";
        echo "<button type='submit' class='btn btn-search'><i class='fas fa-search'></i> Пошук</button>";
        if (!empty($searchZhurnal) || !empty($filterDateFrom) || !empty($filterDateTo)) {
            echo "<a href='view_tables.php?search_grupy=" . urlencode($searchGrupy) . "&search_personal=" . urlencode($searchPersonal) . "&search_posady=" . urlencode($searchPosady) . "' class='btn btn-clear'><i class='fas fa-times'></i> Очистити</a>";
        }
        echo "</form>";
        echo "</div>";
        
        $query3 = "SELECT z.*, d.Prizvyshche, d.Imya 
                   FROM Zhurnal z 
                   LEFT JOIN Dity d ON z.ID_Dytyny = d.ID_Dytyny 
                   WHERE 1=1";
        if (!empty($searchZhurnal)) {
            $query3 .= " AND (d.Prizvyshche LIKE '%" . mysqli_real_escape_string($conn, $searchZhurnal) . "%' OR d.Imya LIKE '%" . mysqli_real_escape_string($conn, $searchZhurnal) . "%')";
        }
        if (!empty($filterDateFrom)) {
            $query3 .= " AND z.Data_Zapysu >= '" . mysqli_real_escape_string($conn, $filterDateFrom) . "'";
        }
        if (!empty($filterDateTo)) {
            $query3 .= " AND z.Data_Zapysu <= '" . mysqli_real_escape_string($conn, $filterDateTo) . "'";
        }
        $query3 .= " ORDER BY z.Data_Zapysu DESC, z.ID_Zapysu DESC LIMIT 100";
        $result3 = mysqli_query($conn, $query3);

        echo "<div class='table-wrapper'>";
        echo "<table class='data-table'>";
        echo "<thead><tr><th>ID</th><th>Дата</th><th>Дитина</th><th>Статус</th><th>Температура</th><th>Примітка</th></tr></thead>";
        echo "<tbody>";
        while ($row = mysqli_fetch_assoc($result3)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['ID_Zapysu']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Data_Zapysu']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Prizvyshche'] . ' ' . $row['Imya']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Status'] ?? '-') . "</td>";
            echo "<td>" . (isset($row['Temperature']) && $row['Temperature'] !== null ? htmlspecialchars($row['Temperature']) . '°C' : '-') . "</td>";
            echo "<td style='max-width: 200px; overflow: hidden; text-overflow: ellipsis;'>" . htmlspecialchars(mb_substr($row['Prymitka'] ?? $row['Notes'] ?? '-', 0, 50)) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
        echo "</div>";
        ?>
    </div>
</body>
</html>