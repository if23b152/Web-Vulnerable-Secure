<?php
// LEVEL 2 – absichtlich verwundbar. Nicht als Vorlage verwenden!
require __DIR__ . '/../lib.php';

const COOKIE = 'l2_member';

$db    = lab_db(2);
$error = null;

function l2_set_member(?array $member): void {
    // LÜCKE: wer eingeloggt ist und ob er Admin ist, steht im Cookie –
    // nur Base64-kodiert, nicht signiert. Der Browser kann ihn beliebig ändern.
    $value = $member === null ? '' : base64_encode(json_encode($member));
    // roh setzen, damit der Wert im Browser genau so aussieht wie Base64 (mit = am Ende)
    setrawcookie(COOKIE, $value, [
        'expires'  => $member === null ? time() - 3600 : 0,
        'path'     => '/level2/',
        'samesite' => 'Lax',
    ]);
    $_COOKIE[COOKIE] = $value;
}

if (isset($_POST['logout'])) {
    l2_set_member(null);
}

if (isset($_POST['username'], $_POST['password'])) {
    // Der Login selbst ist sicher (Prepared Statement) – die Lücke liegt woanders.
    $st = $db->prepare('SELECT username, password, is_admin FROM users WHERE username = ?');
    $st->execute([(string)$_POST['username']]);
    $row = $st->fetch();
    if ($row && hash_equals($row['password'], (string)$_POST['password'])) {
        l2_set_member(['user' => $row['username'], 'admin' => (bool)$row['is_admin']]);
    } else {
        $error = 'Benutzername oder Passwort falsch.';
    }
}

$member = null;
if (!empty($_COOKIE[COOKIE])) {
    // PHP dekodiert Cookies wie URLs: ein + aus Base64 kommt als Leerzeichen an
    $raw     = str_replace(' ', '+', (string)$_COOKIE[COOKIE]);
    $decoded = json_decode((string)base64_decode($raw, true), true);
    if (is_array($decoded) && isset($decoded['user']) && is_string($decoded['user'])) {
        $member = $decoded;
    }
}
$isAdmin = $member && ($member['admin'] ?? false) === true;
$page    = ($_GET['page'] ?? '') === 'admin' ? 'admin' : 'home';

lab_header('Level 2');
?>
<h1>Level 2: Der Mitgliederbereich</h1>
<p class="muted">Schwierigkeit: mittel · Ziel: Komm in den Admin-Bereich, ohne das Admin-Passwort zu kennen.</p>

<?php if ($member): ?>
  <p>Eingeloggt als <strong><?= h($member['user']) ?></strong>
     · <a href="/level2/">Start</a> · <a href="/level2/?page=admin">Admin-Bereich</a></p>
  <?php if ($page === 'admin'): ?>
    <h2>Admin-Bereich</h2>
    <?php if ($isAdmin): ?>
      <p class="msg ok">Willkommen im Admin-Bereich. Der Tresor-Code lautet: <code><?= h(lab_flag(2)) ?></code></p>
    <?php else: ?>
      <p class="msg bad">Zugriff verweigert – nur für Admins.</p>
    <?php endif; ?>
  <?php else: ?>
    <h2>Mitglieder-News</h2>
    <ul class="notes">
      <li>Der Admin-Bereich ist ab sofort nur noch für Admins sichtbar.</li>
      <li>Wir merken uns deinen Login jetzt im Browser – kein lästiges Neu-Einloggen mehr!</li>
    </ul>
  <?php endif; ?>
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
  <p>Der Login ist diesmal sicher. Logge dich als Gast ein und überlege: Woher weiß die Seite beim nächsten Klick, wer du bist?</p>
</details>
<details><summary>Tipp 2</summary>
  <p>Öffne die Entwicklertools (<code>F12</code>) → <em>Application</em> bzw. <em>Speicher</em> → <em>Cookies</em>.
     Der Wert sieht verschlüsselt aus, ist aber nur <strong>Base64</strong>. Dekodiere ihn, z. B. mit <code>echo 'WERT' | base64 -d</code>.</p>
</details>
<details><summary>Tipp 3</summary>
  <p>Der Server prüft nicht, ob der Cookie von ihm stammt. Ändere den Inhalt, kodiere ihn wieder mit Base64
     und setze ihn im Browser. Achte auf <code>true</code> ohne Anführungszeichen.</p>
</details>
<details><summary>Lösung</summary>
  <p>Als <code>gast</code> einloggen. Der Cookie <code>l2_member</code> enthält Base64 von
     <code>{"user":"gast","admin":false}</code>. Ersetze ihn durch Base64 von <code>{"user":"gast","admin":true}</code>
     (<code>eyJ1c2VyIjoiZ2FzdCIsImFkbWluIjp0cnVlfQ==</code>) und öffne den Admin-Bereich.</p>
  <p><strong>Abwehr:</strong> Wer eingeloggt ist und welche Rechte er hat, gehört auf den Server: in die Session
     (<code>$_SESSION</code>), im Browser liegt nur eine zufällige Session-ID. Muss etwas im Client liegen, dann signiert
     (HMAC) und auf dem Server geprüft. So macht es die SecureMail-App in <code>src/cookies.php</code>.</p>
</details>
<?php lab_footer();
