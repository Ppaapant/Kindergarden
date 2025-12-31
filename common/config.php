<?php
define('DB_HOST', 'localhost');      
define('DB_USER', 'root');            
define('DB_PASS', '');                
define('DB_NAME', 'kindergarten_db');
define('SESSION_LIFETIME', 3600); 

function getDBConnection() {
    static $conn = null;
       if ($conn === null) {
           mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
           $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
           
           if ($conn->connect_error) {
               die("Помилка підключення до БД: " . $conn->connect_error);
           }
           $conn->set_charset("utf8mb4");
       }
    return $conn;
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Europe/Kiev');
function dbQuery($conn, $sql, $types = "", ...$params) {
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("SQL Prepare Error: " . $conn->error);
            return false;
        }
        
        if ($types && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            error_log("SQL Execute Error: " . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    } catch (Exception $e) {
        error_log("Database Query Error: " . $e->getMessage());
        return false;
    }
}

function dbExecute($conn, $sql, $types = "", ...$params) {
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $prepareError = $conn->error ?: 'Невідома помилка підготовки запиту';
            error_log("SQL Prepare Error: " . $prepareError);
            error_log("SQL Query: " . $sql);
            if (!isset($_SESSION)) {
                session_start();
            }
            $_SESSION['_last_db_error'] = $prepareError;
            return false;
        }
        if ($types && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $success = $stmt->execute();
        if (!$success) {
            $errorMsg = $stmt->error ?: 'Невідома помилка виконання запиту';
            error_log("SQL Execute Error: " . $errorMsg);
            error_log("SQL Query: " . $sql);
            error_log("SQL Types: " . $types);
            error_log("SQL Params count: " . count($params));
            if (!empty($params)) {
                error_log("SQL Params: " . print_r($params, true));
            }
            $stmt->close();
            if (!isset($_SESSION)) {
                session_start();
            }
            $_SESSION['_last_db_error'] = $errorMsg;
            return false;
        }
        
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        
        if (!isset($_SESSION)) {
            session_start();
        }
        $_SESSION['_last_affected_rows'] = $affectedRows;
        
        return true;
    } catch (Exception $e) {
        error_log("Database Execute Error: " . $e->getMessage());
        error_log("SQL Query: " . $sql);
        if (!isset($_SESSION)) {
            session_start();
        }
        $_SESSION['_last_db_error'] = $e->getMessage();
        return false;
    }
}


function validateId($id) {
    $id = filter_var($id, FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? $id : false;
}
function validateDate($date) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
function validateStatus($status) {
    $allowed = ['present', 'absent'];
    return in_array($status, $allowed) ? $status : 'present';
}
function sanitizeText($text, $maxLength = 1000) {
    $text = trim($text);
    $text = substr($text, 0, $maxLength);
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>

