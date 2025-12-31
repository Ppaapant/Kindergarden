<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результати пошуку</title>
    <link rel="stylesheet" href="css/script_find_child.css">
</head>
<body>
    <div class="container">
        <?php
        header('Content-Type: text/html; charset=utf-8');

        $hostname = "localhost";
        $username = "root";
        $password = "";
        $dbName = "kindergarten_db";
        $usertable = "Dity";

        $conn = mysqli_connect($hostname, $username, $password, $dbName);
        if (!$conn) die("Помилка з'єднання: " . mysqli_connect_error());
        mysqli_set_charset($conn, 'utf8');

        $search_term = $_POST['prizvyshche_search'];
        // JOIN з таблицею Grupy для отримання назви групи
        $query = "SELECT d.*, g.Nazva_Grupy 
                  FROM $usertable d 
                  LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
                  WHERE d.Prizvyshche LIKE '$search_term%'";
        $result = mysqli_query($conn, $query);
        $number = mysqli_num_rows($result);

        if ($number == 0) {
            echo "<div class='no-results'>Немає дітей з прізвищем, що починається на '$search_term'.</div>";
        } else {
            echo "<h3>Знайдені діти (Кількість: $number):</h3>";
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<div class='result-card'>";
                echo "<div><b>ID:</b> " . htmlspecialchars($row['ID_Dytyny']) . "</div>";
                echo "<div><b>ПІБ:</b> " . htmlspecialchars($row['Prizvyshche']) . " " . htmlspecialchars($row['Imya']) . "</div>";
                echo "<div><b>Батьки:</b> " . htmlspecialchars($row['Imya_Batkiv']) . " (" . htmlspecialchars($row['Telefon_Batkiv']) . ")</div>";
                echo "<div><b>Група:</b> " . htmlspecialchars($row['Nazva_Grupy'] ?? $row['ID_Grupy'] ?? '-') . "</div>";
                echo "</div>";
            }
        }
        mysqli_close($conn);
        ?>
        <a href='dashboard_director.php' class='btn-back'>На головну</a>
    </div>
</body>
</html>