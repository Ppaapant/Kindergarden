<?php
require_once '../common/config.php';
require_once '../common/auth.php';

requireRole('director');

header('Content-Type: application/json; charset=utf-8');

$conn = getDBConnection();
$searchTerm = $_GET['q'] ?? '';

if (empty($searchTerm)) {
    echo json_encode([]);
    exit;
}

// Пошук по прізвищу, імені та ID (використовуємо підготовлені запити)
$searchPattern = "%$searchTerm%";
$query = "SELECT d.*, g.Nazva_Grupy 
          FROM Dity d 
          LEFT JOIN Grupy g ON d.ID_Grupy = g.ID_Grupy 
          WHERE d.Prizvyshche LIKE ? 
             OR d.Imya LIKE ? 
             OR CAST(d.ID_Dytyny AS CHAR) LIKE ?
          ORDER BY d.Prizvyshche, d.Imya 
          LIMIT 20";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "sss", $searchPattern, $searchPattern, $searchPattern);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$children = [];

while ($row = mysqli_fetch_assoc($result)) {
    $children[] = [
        'id' => $row['ID_Dytyny'],
        'prizvyshche' => $row['Prizvyshche'],
        'imya' => $row['Imya'],
        'grupa' => $row['Nazva_Grupy'] ?? $row['ID_Grupy'],
        'batky' => $row['Imya_Batkiv'],
        'telefon' => $row['Telefon_Batkiv'],
        'data_vstupu' => $row['Data_Vstupu']
    ];
}

echo json_encode($children, JSON_UNESCAPED_UNICODE);

