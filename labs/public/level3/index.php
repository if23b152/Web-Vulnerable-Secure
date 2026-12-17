<?php
// LEVEL 3 – absichtlich verwundbar. Nicht als Vorlage verwenden!
require __DIR__ . '/../lib.php';

lab_db(3); // legt beim ersten Aufruf Flag und Dateien an

const ARCHIVE = LAB_DIR . '/level3/oeffentlich/';

$name    = isset($_GET['datei']) ? (string)$_GET['datei'] : null;
$content = null;
$error   = null;

if ($name !== null) {
    // "Schutz" gegen Pfade: absolute Pfade verboten, ../ wird entfernt.
    // LÜCKE: str_replace läuft nur einmal. Aus ....// wird nach dem Entfernen wieder ../
    $clean = str_replace('../', '', $name);
    if ($clean === '' || $clean[0] === '/' || str_contains($clean, "\0")) {
        $error = 'Ungültiger Dateiname.';
    } else {
        $path = ARCHIVE . $clean;
        $real = realpath($path);
        // Schutz des Labs selbst (nicht Teil der Übung): nichts außerhalb von Level 3 lesen,
        // damit die Flags der anderen Level geheim bleiben.
        $insideLevel = $real !== false && str_starts_with($real, LAB_DIR . '/level3/');
        $otherLab    = $real !== false && str_starts_with($real, LAB_DIR . '/') && !$insideLevel;
        if ($real === false || !is_file($real) || $otherLab) {
            // LÜCKE (Hilfe): die Meldung zeigt, welcher Pfad nach dem Filter geöffnet wurde.
            $error = 'Datei nicht gefunden: oeffentlich/' . $clean;
        } else {
            $content = (string)file_get_contents($real);
        }
    }
}

$files = array_values(array_filter(scandir(ARCHIVE), fn($f) => $f[0] !== '.'));

lab_header('Level 3');
?>
<h1>Level 3: Das Dokumentenarchiv</h1>
<p class="muted">Schwierigkeit: schwer · Ziel: Lies die Datei mit den Zugangsdaten aus dem internen Ordner.</p>

<h2>Öffentliche Dokumente</h2>
<ul class="files">
  <?php foreach ($files as $f): ?>
    <li><a href="/level3/?datei=<?= h(rawurlencode($f)) ?>"><?= h($f) ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if ($error): ?><p class="msg bad"><?= h($error) ?></p><?php endif; ?>
<?php if ($content !== null): ?>
  <h2><?= h($name) ?></h2>
  <pre class="file"><?= h($content) ?></pre>
<?php endif; ?>

<h2>Tipps</h2>
<details><summary>Tipp 1</summary>
  <p>Lies zuerst alle öffentlichen Dokumente. Schau dir dabei die Adresszeile an: Woher weiß die Seite, welche Datei sie zeigen soll?</p>
</details>
<details><summary>Tipp 2</summary>
  <p>Mit <code>../</code> kommt man in einem Pfad einen Ordner nach oben. Probier es im Parameter <code>datei</code> aus
     und lies die Fehlermeldung genau: Welcher Pfad kommt beim Server an?</p>
</details>
<details><summary>Tipp 3</summary>
  <p>Der Server entfernt <code>../</code> aus der Eingabe, aber nur <strong>ein einziges Mal</strong>. Was bleibt übrig, wenn
     um ein entferntes <code>../</code> herum wieder Teile von <code>../</code> stehen?</p>
</details>
<details><summary>Lösung</summary>
  <p><code>/level3/?datei=....//intern/zugangsdaten.txt</code>. Der Filter entfernt das mittlere <code>../</code> aus
     <code>....//</code>, übrig bleibt <code>../intern/zugangsdaten.txt</code>, also eine Ebene über dem öffentlichen Ordner.</p>
  <p><strong>Abwehr:</strong> Dateinamen nie direkt aus der Anfrage in einen Pfad übernehmen. Besser eine ID, zu der
     der Server den gespeicherten Namen selbst nachschlägt, oder eine feste Liste erlaubter Dateien. Wer doch Pfade
     zusammensetzt, prüft nach <code>realpath()</code>, ob das Ergebnis noch im erlaubten Ordner liegt – Filter, die
     Zeichen entfernen, lassen sich fast immer umgehen. Die SecureMail-App liefert Anhänge in
     <code>src/download_attachment.php</code> nur über ihre ID aus der Datenbank aus.</p>
</details>
<?php lab_footer();
