<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат додавання</title>
    <link rel="stylesheet" href="css/script_add_child.css">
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

        if (!$conn) {
            die("Не можу під'єднатися до БД. Помилка: " . mysqli_connect_error());
        }
        mysqli_set_charset($conn, 'utf8');

        // Отримуємо дані з форми
        $id = $_POST['ID_Dytyny'];
        $prizv = $_POST['Prizvyshche'];
        $imya = $_POST['Imya'];
        $data_nar = $_POST['Data_Narodzhennya'];
        $stat = $_POST['Stat'];
        $data_vst = $_POST['Data_Vstupu'];
        $batky = $_POST['Imya_Batkiv'];
        $tel = $_POST['Telefon_Batkiv'];
        $grupa = $_POST['ID_Grupy'];

        // SQL запит
        $query = "INSERT INTO $usertable (ID_Dytyny, Prizvyshche, Imya, Data_Narodzhennya, Stat, Data_Vstupu, Imya_Batkiv, Telefon_Batkiv, ID_Grupy) 
                  VALUES ('$id', '$prizv', '$imya', '$data_nar', '$stat', '$data_vst', '$batky', '$tel', '$grupa')";

        $result = mysqli_query($conn, $query);

        if ($result) {
            echo "<div class='icon'>✓</div>";
            echo "<div class='success'>Дитина успішно додана в базу!</div>";
        } else {
            echo "<div class='icon'>✗</div>";
            echo "<div class='error'>Помилка при додаванні: " . mysqli_error($conn) . "</div>";
        }

        mysqli_close($conn);
        ?>
        <a href='dashboard_director.php' class='btn-back'>На головну</a>
    </div>
</body>
</html>