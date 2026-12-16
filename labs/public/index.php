<?php
require __DIR__ . '/lib.php';

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $level = (int)($_POST['level'] ?? 0);
    $ok = lab_check_flag($level, (string)($_POST['flag'] ?? ''));
    $message = $ok ? ['ok', "Level {$level} gelöst!"] : ['bad', 'Diese Flag stimmt nicht.'];
}

lab_header('Übersicht');
?>
<h1>Hacking-Lab</h1>
<p>Jedes Level enthält eine absichtliche Sicherheitslücke. Nutze sie aus, finde die Flag
   (<code>FLAG{…}</code>) und trage sie hier ein. Die Level werden schwerer.</p>

<?php if ($message): ?>
  <p class="msg <?= $message[0] ?>"><?= h($message[1]) ?></p>
<?php endif; ?>

<?php foreach (LEVELS as $n => $lvl): ?>
  <section class="level <?= lab_solved($n) ? 'solved' : '' ?>">
    <h2>Level <?= $n ?>: <?= h($lvl['title']) ?>
      <small><?= h($lvl['difficulty']) ?></small>
      <?php if (lab_solved($n)): ?><span class="badge">gelöst</span><?php endif; ?>
    </h2>
    <p><strong>Ziel:</strong> <?= h($lvl['goal']) ?></p>
    <p><a class="btn" href="<?= h($lvl['path']) ?>">Level starten</a></p>
    <form method="post" class="flag">
      <input type="hidden" name="level" value="<?= $n ?>">
      <input type="text" name="flag" placeholder="FLAG{...}" required>
      <button type="submit">Flag prüfen</button>
    </form>
  </section>
<?php endforeach; ?>

<p class="muted">Tipps stehen in jedem Level unten auf der Seite. Im Terminal geht alles auch mit <code>websec</code>.</p>
<?php lab_footer();
