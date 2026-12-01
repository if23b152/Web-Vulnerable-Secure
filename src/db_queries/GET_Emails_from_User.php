<?php
// Liefert die Inbox des eingeloggten Benutzers in $emails (wird von emails.php eingebunden).
// Die Mails werden nicht mehr in der Session zwischengespeichert: dort blieben sie
// nach dem Logout eines anderen Kontos oder bei neuen Nachrichten veraltet liegen.
require_once __DIR__ . '/../cookies.php';
require_once __DIR__ . '/db.php';

$emails = [];

if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
    $stmt = $conn->prepare('
        SELECT e.email_id,
               u.username AS sender_name,
               e.subject,
               e.body,
               e.sent_at
        FROM emails e
        JOIN `user` u ON e.sender_id = u.user_id
        WHERE e.recipient_id = :uid
        ORDER BY e.sent_at DESC
    ');
    $stmt->execute([':uid' => (int)$_SESSION['user_id']]);
    $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
