<?php
// Gemeinsame Funktionen des Labs: Datenbanken, Flags, Fortschritt, Layout.
// Dieser Teil ist NICHT Teil der Übung und soll selbst keine Lücken enthalten.

session_start();

const LAB_DIR = '/var/lab';

// Alle Level stehen in levels.txt (eine Zeile pro Level). Die Datei liest auch das
// Terminal-Programm websec, so gibt es die Liste nur an einer Stelle.
function lab_levels(): array {
    $levels = [];
    foreach (file(__DIR__ . '/levels.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = rtrim($line, "\r");
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        [$n, $title, $difficulty, $path, $goal] = explode('|', $line, 5);
        $levels[(int)$n] = ['title' => $title, 'difficulty' => $difficulty, 'path' => $path, 'goal' => $goal];
    }
    return $levels;
}
define('LEVELS', lab_levels());

// Jedes Level hat eine eigene SQLite-Datei. So kann eine Lücke in einem Level
// nicht die Flags der anderen Level verraten.
function lab_db(int $level): PDO {
    static $pdo = [];
    if (isset($pdo[$level])) {
        return $pdo[$level];
    }
    $file  = LAB_DIR . "/level{$level}.sqlite";
    $fresh = !is_file($file);
    $db = new PDO('sqlite:' . $file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    if ($fresh) {
        $db->exec('CREATE TABLE flag (value TEXT NOT NULL)');
        // Zufällige Flag pro Container – steht in keiner Datei des Repositorys
        $db->prepare('INSERT INTO flag (value) VALUES (?)')
           ->execute(['FLAG{' . bin2hex(random_bytes(10)) . '}']);
        lab_seed($level, $db);
    }
    return $pdo[$level] = $db;
}

function lab_seed(int $level, PDO $db): void {
    switch ($level) {
        case 1:
            $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT)');
            $db->exec('CREATE TABLE notes (id INTEGER PRIMARY KEY, user_id INTEGER, text TEXT)');
            $u = $db->prepare('INSERT INTO users (id, username, password) VALUES (?, ?, ?)');
            $u->execute([1, 'admin', bin2hex(random_bytes(16))]); // nicht erratbar
            $u->execute([2, 'gast', 'gast']);
            $n = $db->prepare('INSERT INTO notes (user_id, text) VALUES (?, ?)');
            $n->execute([1, 'Server-Wartung am Freitag nicht vergessen.']);
            $n->execute([1, 'Geheimer Schlüssel: ' . lab_flag(1, $db)]);
            $n->execute([2, 'Willkommen! Als Gast siehst du nur deine eigenen Notizen.']);
            break;
        case 2:
            $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, is_admin INTEGER)');
            $u = $db->prepare('INSERT INTO users (id, username, password, is_admin) VALUES (?, ?, ?, ?)');
            $u->execute([1, 'admin', bin2hex(random_bytes(16)), 1]); // nicht erratbar
            $u->execute([2, 'gast', 'gast', 0]);
            break;
        case 3:
            // Dokumentenarchiv: öffentliche Dateien und ein interner Ordner daneben
            $dir = LAB_DIR . '/level3';
            foreach (['oeffentlich', 'intern'] as $sub) {
                if (!is_dir("$dir/$sub")) {
                    mkdir("$dir/$sub", 0700, true);
                }
            }
            file_put_contents("$dir/oeffentlich/liesmich.txt",
                "Willkommen im Dokumentenarchiv.\n\n"
                . "Hinweis der IT: Die internen Dokumente liegen jetzt NICHT mehr hier,\n"
                . "sondern im Ordner intern/ direkt neben diesem Ordner.\n"
                . "Die Zugangsdaten stehen dort in zugangsdaten.txt.\n");
            file_put_contents("$dir/oeffentlich/oeffnungszeiten.txt",
                "Mo-Fr 8-16 Uhr\nSa, So und an Feiertagen geschlossen.\n");
            file_put_contents("$dir/oeffentlich/preisliste.txt",
                "Kopie A4: 0,10 EUR\nKopie A3: 0,20 EUR\nScan: kostenlos\n");
            file_put_contents("$dir/intern/zugangsdaten.txt",
                "NUR INTERN\n\nArchiv-Server: archiv01\nTresor-Code: " . lab_flag(3, $db) . "\n");
            break;
    }
}

function lab_flag(int $level, ?PDO $db = null): string {
    return (string)($db ?? lab_db($level))->query('SELECT value FROM flag')->fetchColumn();
}

function lab_solved(int $level): bool {
    return !empty($_SESSION['solved'][$level]);
}

function lab_check_flag(int $level, string $input): bool {
    $ok = isset(LEVELS[$level]) && hash_equals(lab_flag($level), trim($input));
    if ($ok) {
        $_SESSION['solved'][$level] = true;
    }
    return $ok;
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function lab_header(string $title): void {
    echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . h($title) . ' – Hacking-Lab</title><link rel="stylesheet" href="/lab.css"></head><body>'
       . '<header><a href="/">Hacking-Lab</a><span class="warn">absichtlich verwundbar – nur lokal</span></header><main>';
}

function lab_footer(): void {
    echo '</main></body></html>';
}
