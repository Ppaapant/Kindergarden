<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат редагування</title>
    <link rel="stylesheet" href="css/script_edit_step3.css">
</head>
<body>
    <div class="container">
        <?php
        require_once '../common/config.php';
        require_once '../common/auth.php';
        
        requireRole('director');
        
        header('Content-Type: text/html; charset=utf-8');

        $conn = getDBConnection();
        $usertable = "Dity";

        // Валідація та отримання даних
        if (!isset($_POST['ID_Dytyny']) || !is_numeric($_POST['ID_Dytyny'])) {
            die("<div class='error'>Невірний ID дитини!</div><a href='dashboard_director.php' class='btn-back'>На головну</a>");
        }
        
        $id = intval($_POST['ID_Dytyny']);
        $prizv = trim($_POST['Prizvyshche'] ?? '');
        $imya = trim($_POST['Imya'] ?? '');
        $data_nar = trim($_POST['Data_Narodzhennya'] ?? '');
        $stat = trim($_POST['Stat'] ?? '');
        $data_vst = trim($_POST['Data_Vstupu'] ?? '');
        $batky = trim($_POST['Imya_Batkiv'] ?? '');
        $tel = trim($_POST['Telefon_Batkiv'] ?? '');
        $grupa = trim($_POST['ID_Grupy'] ?? '');

        // Валідація обов'язкових полів
        if (empty($prizv) || empty($imya) || empty($data_nar) || empty($data_vst) || empty($batky) || empty($tel) || empty($grupa)) {
            die("<div class='error'>Всі поля обов'язкові для заповнення!</div><a href='dashboard_director.php' class='btn-back'>На головну</a>");
        }

        // Використовуємо prepared statement для безпеки
        $query = "UPDATE $usertable SET 
                  Prizvyshche = ?,
                  Imya = ?,
                  Data_Narodzhennya = ?,
                  Stat = ?,
                  Data_Vstupu = ?,
                  Imya_Batkiv = ?,
                  Telefon_Batkiv = ?,
                  ID_Grupy = ?
                  WHERE ID_Dytyny = ?";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            die("<div class='error'>Помилка підготовки запиту: " . $conn->error . "</div><a href='dashboard_director.php' class='btn-back'>На головну</a>");
        }

        $stmt->bind_param("ssssssssi", $prizv, $imya, $data_nar, $stat, $data_vst, $batky, $tel, $grupa, $id);
        $result = $stmt->execute();

        if ($result) {
            echo "<div class='icon'>✓</div>";
            echo "<div class='success'>Дані дитини (ID: " . htmlspecialchars($id) . ") успішно оновлено!</div>";
        } else {
            echo "<div class='icon'>✗</div>";
            echo "<div class='error'>Помилка оновлення: " . htmlspecialchars($stmt->error) . "</div>";
        }

        $stmt->close();
        ?>
        <a href='dashboard_director.php' class='btn-back'>На головну</a>
    </div>
</body>
</html>