<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат видалення</title>
    <link rel="stylesheet" href="css/script_delete_child.css">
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

        // Вмикаємо режим виключень для mysqli, щоб ловити помилки (як в Lab 4)
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $conn = mysqli_connect($hostname, $username, $password, $dbName);
            mysqli_set_charset($conn, 'utf8');

            // Перевіряємо GET та POST параметри
            $id = $_GET['id'] ?? $_POST['id_to_delete'] ?? '';
            
            if (empty($id)) {
                throw new Exception('ID дитини не вказано');
            }
            
            // ВИМИКАЄМО ПЕРЕВІРКУ FOREIGN KEY - БЕЗ ПЕРЕВІРОК!
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
            
            // Видаляємо всі пов'язані записи (ігноруємо помилки якщо таблиці не існують)
            @mysqli_query($conn, "DELETE FROM Zhurnal WHERE ID_Dytyny = " . intval($id));
            @mysqli_query($conn, "DELETE FROM Medical_Records WHERE ID_Dytyny = " . intval($id));
            
            // Перевіряємо чи існує таблиця Payments перед видаленням
            $paymentsCheck = @mysqli_query($conn, "SHOW TABLES LIKE 'Payments'");
            if ($paymentsCheck && mysqli_num_rows($paymentsCheck) > 0) {
                @mysqli_query($conn, "DELETE FROM Payments WHERE ID_Dytyny = " . intval($id));
            }
            
            // ВИДАЛЯЄМО ДИТИНУ БЕЗ ПЕРЕВІРОК
            $stmt = $conn->prepare("DELETE FROM $usertable WHERE ID_Dytyny = ?");
            if (!$stmt) {
                mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
                throw new Exception('Помилка підготовки запиту: ' . $conn->error);
            }
            
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            // Вмикаємо перевірку foreign key назад
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");

            if ($affectedRows > 0) {
                echo "<div class='icon'>✓</div>";
                echo "<div class='success'>Запис про дитину (ID: " . htmlspecialchars($id) . ") успішно видалено!</div>";
                if (isset($deletedZhurnalRows) && $deletedZhurnalRows > 0) {
                    echo "<div class='message' style='margin-top: 10px; color: #666;'>Також видалено " . $deletedZhurnalRows . " записів з журналу відвідуваності.</div>";
                }
            } else {
                echo "<div class='icon'>?</div>";
                echo "<div class='not-found'>Запис з ID " . htmlspecialchars($id) . " не знайдено.</div>";
            }

        } catch (mysqli_sql_exception $e) {
            // Обробка помилки зовнішнього ключа (якщо у дитини є записи в журналі)
            echo "<div class='icon'>⚠</div>";
            echo "<div class='warning'>ЗАБОРОНЕНО ВИДАЛЯТИ ЦЮ ДИТИНУ!</div>";
            echo "<div class='message'>Неможливо видалити запис (ID: " . htmlspecialchars($id) . "), оскільки є пов'язані дані в Журналі або спрацював Тригер захисту.<br>";
            echo "Технічна помилка: " . htmlspecialchars($e->getMessage()) . "</div>";
        } catch (Exception $e) {
            echo "<div class='icon'>⚠</div>";
            echo "<div class='warning'>Помилка!</div>";
            echo "<div class='message'>" . htmlspecialchars($e->getMessage()) . "</div>";
        }

        if (isset($conn)) mysqli_close($conn);
        ?>
        <div style="margin-top: 20px;">
            <a href='manage_children.php' class='btn-back' style="margin-right: 10px;">← До списку дітей</a>
            <a href='dashboard_director.php' class='btn-back'>На головну</a>
        </div>
    </div>
</body>
</html>