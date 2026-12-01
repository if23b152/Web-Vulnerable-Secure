<?php
// LEVEL 1 – absichtlich verwundbar. Nicht als Vorlage verwenden!
require __DIR__ . '/../lib.php';

$db    = lab_db(1);
$error = null;

if (isset($_POST['logout'])) {
    unset($_SESSION['l1_user']);
}

if (isset($_POST['username'], $_POST['password'])) {
    $u = (string)$_POST['username'];
    $p = (string)$_POST['password'];

    // LÜCKE: Eingaben werden direkt in den SQL-String eingesetzt.
    $sql = "SELECT id, username FROM users WHERE username = '$u' AND password = '$p'";
    try {
        $row = $db->query($sql)->fetch();
        if ($row) {
            $_SESSION['l1_user'] = ['id' => (int)$row['id'], 'name' => $row['username']];
        } else {
            $error = 'Benutzername oder Passwort falsch.';
        }
    } catch (PDOException $e) {
        // LÜCKE (Hilfe für Level 1): die Datenbank-Fehlermeldung wird angezeigt.
        $error = 'Datenbankfehler: ' . $e->getMessage();
    }
}

$user  = $_SESSION['l1_user'] ?? null;
$notes = [];
if ($user) {
    $st = $db->prepare('SELECT text FROM notes WHERE user_id = ? ORDER BY id');
    $st->execute([$user['id']]);
    $notes = $st->fetchAll();
}

lab_header('Level 1');
?>
<h1>Level 1: Das Notizbrett</h1>
<p class="muted">Schwierigkeit: leicht · Ziel: Lies die privaten Notizen des Benutzers <code>admin</code>.</p>

<?php if ($user): ?>
  <p>Eingeloggt als <strong><?= h($user['name']) ?></strong></p>
  <h2>Deine Notizen</h2>
  <ul class="notes">
    <?php foreach ($notes as $n): ?><li><?= h($n['text']) ?></li><?php endforeach; ?>
  </ul>
  <form method="post"><button name="logout" value="1">Logout</button></form>
<?php else: ?>
  <p>Zum Ausprobieren gibt es ein Gastkonto: <code>gast</code> / <code>gast</code>.</p>
  <?php if ($error): ?><p class="msg bad"><?= h($error) ?></p><?php endif; ?>
  <form method="post" class="login">
    <label>Benutzername <input type="text" name="username" autocomplete="off"></label>
    <label>Passwort <input type="password" name="password"></label>
    <button type="submit">Login</button>
  </form>
<?php endif; ?>

<h2>Tipps</h2>
<details><summary>Tipp 1</summary>
  <p>Das Passwort von <code>admin</code> ist zufällig und nicht zu erraten. Du musst den Login also anders überlisten.</p>
</details>
<details><summary>Tipp 2</summary>
  <p>Gib im Benutzernamen ein einzelnes <code>'</code> ein und lies die Fehlermeldung genau. Was verrät sie über die Abfrage?</p>
</details>
<details><summary>Tipp 3</summary>
  <p>Die Abfrage sieht so aus: <code>… WHERE username = '<em>EINGABE</em>' AND password = '…'</code>.
     In SQLite beginnt mit <code>--</code> ein Kommentar, der Rest der Zeile wird ignoriert.</p>
</details>
<details><summary>Lösung</summary>
  <p>Benutzername <code>admin'--</code>, beliebiges Passwort. Die Abfrage wird zu
     <code>WHERE username = 'admin'--' AND password = '…'</code>, die Passwortprüfung ist auskommentiert.</p>
  <p><strong>Abwehr:</strong> Prepared Statements (<code>WHERE username = ? AND …</code>), Passwörter nur als Hash speichern
     und Datenbankfehler nie an den Browser ausgeben. So macht es die SecureMail-App in <code>src/db_queries/loginUser.php</code>.</p>
</details>
<?php lab_footer();
