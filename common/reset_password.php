<?php
// Скрипт для скидання пароля адміністратора
require_once 'config.php';

$conn = getDBConnection();

// Генеруємо правильний хеш для пароля 'admin123'
$password = 'admin123';
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Скидання пароля адміністратора</h2>";
echo "<p>Новий хеш пароля: <code>$hashedPassword</code></p>";

// Оновлюємо пароль в базі
$query = "UPDATE Users SET Password = ? WHERE Login = 'admin'";
$stmt = mysqli_prepare($conn, $query);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $hashedPassword);
    
    if (mysqli_stmt_execute($stmt)) {
        echo "<p style='color: green;'><i class='fas fa-check-circle'></i> Пароль успішно оновлено!</p>";
        echo "<p><strong>Логін:</strong> admin</p>";
        echo "<p><strong>Пароль:</strong> admin123</p>";
        echo "<p><a href='login.php'>Перейти до входу</a></p>";
    } else {
        echo "<p style='color: red;'><i class='fas fa-times-circle'></i> Помилка: " . mysqli_error($conn) . "</p>";
    }
    
    mysqli_stmt_close($stmt);
} else {
        echo "<p style='color: red;'><i class='fas fa-times-circle'></i> Помилка підготовки запиту: " . mysqli_error($conn) . "</p>";
}

// Показуємо SQL запит для ручного виконання
echo "<hr>";
echo "<h3>Або виконайте вручну в phpMyAdmin:</h3>";
echo "<textarea style='width: 100%; height: 100px;'>";
echo "USE kindergarten_db;\n";
echo "UPDATE Users SET Password = '$hashedPassword' WHERE Login = 'admin';";
echo "</textarea>";

mysqli_close($conn);
?>

