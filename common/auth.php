<?php
require_once 'config.php';
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}
function hasRole($requiredRole) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = getUserRole();
    
    if ($userRole === 'director') {
        return true;
    }
    
    return $userRole === $requiredRole;
}
function requireRole($requiredRole) {
    if (!isLoggedIn()) {
        header('Location: ../common/login.php');
        exit();
    }
    
    if (!hasRole($requiredRole)) {
        header('Location: ../common/access_denied.php');
        exit();
    }
}
function login($login, $password) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Помилка підключення до бази даних'];
    }
    $stmt = mysqli_prepare($conn, "SELECT ID_User, Login, `Password`, Role, ID_Personalu, ID_Dytyny, Email, Is_Active FROM Users WHERE Login = ? AND Is_Active = 1");
    
    if (!$stmt) {
        return ['success' => false, 'message' => 'Помилка підготовки запиту: ' . mysqli_error($conn)];
    }
    
    mysqli_stmt_bind_param($stmt, "s", $login);
    
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return ['success' => false, 'message' => 'Помилка виконання запиту: ' . mysqli_error($conn)];
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $storedPassword = $row['Password'];
        
        if (empty($storedPassword)) {
            mysqli_stmt_close($stmt);
            return ['success' => false, 'message' => 'Пароль не встановлено для цього користувача'];
        }
        
        if (password_verify($password, $storedPassword)) {
            $_SESSION['user_id'] = $row['ID_User'];
            $_SESSION['user_role'] = $row['Role'];
            $_SESSION['user_login'] = $row['Login'];
            $_SESSION['user_email'] = $row['Email'];
            $_SESSION['id_personalu'] = $row['ID_Personalu'];
            $_SESSION['id_dytyny'] = $row['ID_Dytyny'];
            
            $updateStmt = mysqli_prepare($conn, "UPDATE Users SET Last_Login = NOW() WHERE ID_User = ?");
            mysqli_stmt_bind_param($updateStmt, "i", $row['ID_User']);
            mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);
            
            mysqli_stmt_close($stmt);
            return ['success' => true, 'role' => $row['Role']];
        } else {
            mysqli_stmt_close($stmt);
            return ['success' => false, 'message' => 'Невірний пароль. Перевірте правильність введення.'];
        }
    } else {
        mysqli_stmt_close($stmt);
        return ['success' => false, 'message' => 'Користувача не знайдено або акаунт неактивний'];
    }
}
function logout() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    $conn = getDBConnection();
    $userId = getUserId();
    $stmt = mysqli_prepare($conn, "SELECT * FROM Users WHERE ID_User = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $user;
}
?>

