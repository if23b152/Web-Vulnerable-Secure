<?php
require_once __DIR__ . '/cookies.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
if (is_array($flash)) {
    $flash = $flash['text'] ?? '';
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>SecureMail</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1>SecureMail</h1>
  <p>Eine kleine Mail-App, abgesichert gegen die typischen Web-Angriffe. Versuch ruhig, sie zu knacken.</p>

  <?php if ($flash): ?>
    <div class="alert"><?= e($flash) ?></div>
  <?php endif; ?>

  <?php
    if(!empty($_SESSION['logged_in'])):
  ?>
  <p>Benutzername: <?= e($_SESSION['username'] ?? '') ?></p>
  <p>E-Mail: <?= e($_SESSION['email'] ?? '') ?></p>
  <form action="logout.php" method="post">
    <?= csrf_field() ?>
    <button type="submit">Abmelden</button>
  </form>

  <?php
    else:
  ?>

  <h3>Registriere dich oder melde dich an, um deine E-Mails zu sehen.</h3>
  <form action="signUp.php">
    <button type="submit">Registrieren</button>
  </form>
  <br>
  <form action="login.php">
    <button type="submit">Anmelden</button>
  </form>

  <?php
    endif;
  ?>
  <?php
    if(!empty($_SESSION['logged_in'])):
  ?>
    <p><a href="compose.php">Neue E-Mail schreiben</a></p>
  <?php endif;?>

  <?php
      include __DIR__ . '/emails.php';
  ?>


</body>
</html>
