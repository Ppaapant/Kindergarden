<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редагування даних</title>
    <link rel="stylesheet" href="css/script_edit_step2.css">
</head>
<body>
    <?php
    require_once '../common/config.php';
    require_once '../common/auth.php';
    
    requireRole('director');
    
    header('Content-Type: text/html; charset=utf-8');

    $conn = getDBConnection();
    $usertable = "Dity";

    // Отримуємо ID з POST або GET
    $id = '';
    if (isset($_POST['id_to_edit']) && !empty($_POST['id_to_edit'])) {
        $id = trim($_POST['id_to_edit']);
    } elseif (isset($_GET['id']) && !empty($_GET['id'])) {
        $id = trim($_GET['id']);
    }
    
    // Валідація ID
    if (empty($id) || !is_numeric($id)) {
        echo "<div class='error-container'>";
        echo "<div class='error'>Невірний ID дитини! Будь ласка, введіть коректний ID.</div>";
        echo "<a href='form_edit_child.php' class='btn-back'>Повернутися до форми</a>";
        echo "<a href='dashboard_director.php' class='btn-back'>На головну</a>";
        echo "</div>";
        exit();
    }
    
    $id = intval($id); // Безпечне перетворення в число

    // Шукаємо дитину (використовуємо prepared statement для безпеки)
    $query = "SELECT * FROM $usertable WHERE ID_Dytyny = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        die("<div class='error-container'><div class='error'>Помилка підготовки запиту: " . mysqli_error($conn) . "</div><a href='dashboard_director.php' class='btn-back'>На головну</a></div>");
    }
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result || mysqli_num_rows($result) == 0) {
        echo "<div class='error-container'>";
        echo "<div class='error'>Дитину з ID " . htmlspecialchars($id) . " не знайдено!</div>";
        echo "<a href='dashboard_director.php' class='btn-back'>На головну</a>";
        echo "</div>";
    } else {
        $row = mysqli_fetch_assoc($result);
        
        // Зберігаємо дані у змінні для зручності
        $prizv = htmlspecialchars($row['Prizvyshche']);
        $imya = htmlspecialchars($row['Imya']);
        $data_nar = htmlspecialchars($row['Data_Narodzhennya']);
        $stat = htmlspecialchars($row['Stat']);
        $data_vst = htmlspecialchars($row['Data_Vstupu']);
        $batky = htmlspecialchars($row['Imya_Batkiv']);
        $tel = htmlspecialchars($row['Telefon_Batkiv']);
        $grupa = htmlspecialchars($row['ID_Grupy']);

        // Генеруємо форму, заповнену даними
        echo "<div class='container'>";
        echo "<h3>Редагування: $prizv $imya</h3>";
        echo "<form method='post' action='script_edit_step3.php' id='editForm'>";
        
        // ID передаємо приховано, його міняти не можна
        echo "<input type='hidden' name='ID_Dytyny' value='" . htmlspecialchars($id) . "'>";
        
        echo "<div class='form-group'>";
        echo "<label>Прізвище:</label>";
        echo "<input name='Prizvyshche' type='text' value='" . htmlspecialchars($prizv, ENT_QUOTES) . "' size='30' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Ім'я:</label>";
        echo "<input name='Imya' type='text' value='" . htmlspecialchars($imya, ENT_QUOTES) . "' size='30' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Дата народження:</label>";
        echo "<input name='Data_Narodzhennya' type='date' value='" . htmlspecialchars($data_nar, ENT_QUOTES) . "' size='15' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Стать:</label>";
        echo "<select name='Stat' required>";
        echo "<option value='Ч'" . ($stat === 'Ч' ? ' selected' : '') . ">Чоловіча</option>";
        echo "<option value='Ж'" . ($stat === 'Ж' ? ' selected' : '') . ">Жіноча</option>";
        echo "</select>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Дата вступу:</label>";
        echo "<input name='Data_Vstupu' type='date' value='" . htmlspecialchars($data_vst, ENT_QUOTES) . "' size='15' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Батьки:</label>";
        echo "<input name='Imya_Batkiv' type='text' value='" . htmlspecialchars($batky, ENT_QUOTES) . "' size='40' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Телефон:</label>";
        echo "<input name='Telefon_Batkiv' type='tel' value='" . htmlspecialchars($tel, ENT_QUOTES) . "' size='20' required>";
        echo "</div>";
        
        // Отримуємо список груп для вибору
        $groupsQuery = "SELECT ID_Grupy, Nazva_Grupy FROM Grupy ORDER BY Nazva_Grupy";
        $groupsResult = mysqli_query($conn, $groupsQuery);
        
        echo "<div class='form-group'>";
        echo "<label>Група:</label>";
        echo "<select name='ID_Grupy' required>";
        if ($groupsResult) {
            while ($group = mysqli_fetch_assoc($groupsResult)) {
                $selected = ($grupa === $group['ID_Grupy']) ? ' selected' : '';
                echo "<option value='" . htmlspecialchars($group['ID_Grupy'], ENT_QUOTES) . "'$selected>";
                echo htmlspecialchars($group['Nazva_Grupy']);
                echo "</option>";
            }
        }
        echo "</select>";
        echo "</div>";
        
        echo "<button type='submit' class='btn-submit'>Зберегти зміни</button>";
        echo "</form>";
        echo "<a href='dashboard_director.php' class='btn-back'>На головну</a>";
        echo "</div>";
    
        // Додаємо JavaScript для підтвердження перед відправкою форми
        echo "<script>
                document.getElementById('editForm').addEventListener('submit', function(e) {
                    const confirmed = confirm('Ви впевнені, що хочете змінити дані дитини \"$prizv $imya\" (ID: $id)?\\n\\nПісля збереження зміни будуть застосовані до бази даних.');
                    if (!confirmed) {
                        e.preventDefault();
                        return false;
                    }
                });
              </script>";
        
        // Закриваємо prepared statement
        mysqli_stmt_close($stmt);
    }
    ?>
</body>
</html>