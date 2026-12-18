<?php
// Empfängerliste für compose.php – nur für eingeloggte Benutzer
require_once __DIR__ . '/../cookies.php';
require_login();
require __DIR__ . '/db.php';

$stmt = $conn->prepare('SELECT username FROM `user` ORDER BY username');
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($rows) {
    echo '<ul>';
    foreach ($rows as $row) {
        echo '<li>' . e($row['username']) . '</li>';
    }
    echo '</ul>';
} else {
    echo '<p>Noch keine Benutzer.</p>';
}
