<?php
// Empfängerliste für compose.php – nur für eingeloggte Benutzer
require_once __DIR__ . '/../cookies.php';
require_login();
require __DIR__ . '/db.php';

$stmt = $conn->prepare('SELECT username FROM `user` ORDER BY username');
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($rows) {
    foreach ($rows as $row) {
        echo 'username: ' . e($row['username']) . '<br>';
    }
} else {
    echo '0 results';
}
