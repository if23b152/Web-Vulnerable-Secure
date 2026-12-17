<div align="center">

# SecureMail – Web Security Projekt

**Ein bewusst abgesicherter Web-Mail-Dienst, der im Rahmen einer Web-Security-Übung von anderen Gruppen angegriffen und penetriert wird**

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-2.4-D22128?logo=apache)
![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545?logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Security](https://img.shields.io/badge/Fokus-OWASP%20Top%2010-black)
[![CI](https://github.com/if23b152/Web-Vulnerable-Secure/actions/workflows/ci.yml/badge.svg)](https://github.com/if23b152/Web-Vulnerable-Secure/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-green)](LICENSE)

</div>

---

Benutzer können sich registrieren, einloggen, E-Mails an andere Benutzer schicken, empfangen und Dateianhänge austauschen. Ziel des Projekts ist es, die Anwendung **so sicher wie möglich** zu bauen – anschließend versucht eine andere Gruppe, sie zu hacken. Die eingesetzten Schutzmaßnahmen sind unten pro Angriffsklasse dokumentiert.

## Inhalt

- [Features](#features)
- [Schnellstart](#schnellstart)
- [Architektur](#architektur)
- [Sicherheitsmaßnahmen](#sicherheitsmaßnahmen)
- [Threat Model](#threat-model)
- [Datenbank](#datenbank)
- [Hacking-Lab](#hacking-lab)
- [Tests](#tests)
- [Projektstruktur](#projektstruktur)
- [Hinweise für Tester](#hinweise-für-tester)
- [Lizenz](#lizenz)

## Features

| Bereich | Funktion |
|---|---|
| 👤 Benutzer | Registrieren, Login, Logout |
| 📬 Postfach | Eingang anzeigen, E-Mails mit Betreff und Text verfassen |
| 📎 Anhänge | bis zu 3 Dateien pro E-Mail, je max. 10 MB, nur PDF, PNG, JPEG, TXT |
| ⏱️ Sessions | serverseitige Sessions, automatischer Logout nach 1 Stunde |
| 🔒 Brute-Force-Schutz | nach 5 Fehlversuchen 2 Minuten Sperre (pro Benutzername und IP) |

## Schnellstart

**Voraussetzung:** Docker Desktop

```bash
# 1. Konfiguration anlegen und Passwörter anpassen
cp .env.example .env

# 2. Container bauen und starten (im Projekt-Root)
docker compose up -d --build
```

Danach im Browser **http://localhost:8080** öffnen (anderer Port: `WEB_PORT` in der `.env`). Am einfachsten zwei Benutzer registrieren, mit dem einen eine E-Mail an den anderen schicken und sich dann mit dem zweiten einloggen.

```bash
docker compose logs -f web    # Logs ansehen
docker compose down           # stoppen
docker compose down -v        # stoppen und Datenbank + Uploads löschen
```

## Architektur

```mermaid
flowchart LR
    B[Browser] -->|HTTP :8080<br/>nur localhost| W["web<br/>PHP 8.2 + Apache"]
    W -->|PDO, Prepared Statements| D[("db<br/>MariaDB 10.11")]
    W -->|außerhalb des Webroots| U[("uploads_data<br/>/var/uploads")]
```

| Container | Aufgabe |
|---|---|
| `web` | UI, Session-Handling, Authentifizierung, Datei-Upload und -Download |
| `db` | Tabellen `user`, `emails`, `email_attachments`, `login_attempts` – nicht nach außen veröffentlicht |
| `uploads_data` | Volume für Anhänge, nicht direkt über den Webserver erreichbar |

## Sicherheitsmaßnahmen

| Angriffsklasse | Schutz |
|---|---|
| **SQL Injection** | ausschließlich PDO Prepared Statements, DB-Fehler werden nicht an den Client ausgegeben |
| **XSS** | konsequentes `htmlspecialchars()` bei jeder Ausgabe (auch Benutzername/E-Mail), strikte **Content-Security-Policy** (`script-src 'self'`, kein Inline-JS) |
| **CSRF** | CSRF-Token auf Login, Registrierung, Logout und E-Mail-Versand – Pflicht, nicht optional; Cookies mit `SameSite=Strict` |
| **Broken Authentication** | `password_hash()` / `password_verify()`, automatisches Rehashing, Session-ID-Regeneration nach Login, Strict Session Mode, gleiche Laufzeit für bekannte und unbekannte Benutzer (Prüfung gegen einen festen Dummy-Hash, keine User-Enumeration über Timing) |
| **Brute Force** | Fehlversuche in der Datenbank pro Benutzername **und** IP gezählt (nicht in der Session umgehbar); kein öffentlicher Reset-Endpoint |
| **Broken Access Control** | Downloads nur eingeloggt und nur für Sender/Empfänger; fremde Anhänge liefern dieselbe Antwort wie nicht existierende; interne Skripte in `db_queries/` per `.htaccess` gesperrt (nur Login und Registrierung direkt erreichbar), Empfängerliste nur nach Login |
| **Unsichere Uploads** | MIME-Prüfung per `finfo` **und** Abgleich mit der Dateiendung, Größen- und Anzahl-Limit, bereinigte Dateinamen, zufällige Speichernamen, SHA-256, Speicherung außerhalb des Webroots, `.htaccess` mit `Require all denied` und PHP-Engine aus |
| **Unsichere Downloads** | sichere `Content-Disposition` (UTF-8-Dateiname), `X-Content-Type-Options: nosniff`, restriktive CSP mit Sandbox (außer für PDF-Vorschau) |
| **Clickjacking & Header** | `X-Frame-Options: DENY`, `frame-ancestors 'none'`, `Referrer-Policy`, `Permissions-Policy` |
| **Information Disclosure** | `ServerTokens Prod`, `ServerSignature Off`, `expose_php = Off`, `display_errors = Off`, kein Directory Listing, `.env`/`.git`/`.ht*` gesperrt |
| **Server-Härtung** | gefährliche PHP-Funktionen deaktiviert (`exec`, `system`, `shell_exec`, …), `allow_url_fopen/include = Off`, `TRACE` aus |
| **Secrets** | Zugangsdaten nur in `.env` (nicht im Repository), Web-Port nur auf `127.0.0.1` gebunden |

Konfiguration: [`php.ini`](php.ini) · [`Dockerfile`](Dockerfile) · [`src/cookies.php`](src/cookies.php) (Header, Session, CSRF)

## Threat Model

| Schützenswert | Bedrohung | Gegenmaßnahme |
|---|---|---|
| Zugangsdaten | Diebstahl, Brute Force, Credential Stuffing | Hashing, Rate-Limit, Session-Härtung |
| Nachrichten | Mitlesen fremder Mails, XSS-Wurm im Postfach | Zugriffsprüfung pro Benutzer, Output-Escaping, CSP |
| Anhänge | Upload von Webshells, Zugriff auf fremde Dateien | Typprüfung, Speicherung außerhalb des Webroots, Download nur über Berechtigungsprüfung |
| Datenbank | SQL Injection, direkter Zugriff | Prepared Statements, DB-Port nicht veröffentlicht |

## Datenbank

```mermaid
erDiagram
    user ||--o{ emails : sendet
    user ||--o{ emails : empfängt
    emails ||--o{ email_attachments : hat
    user ||--o{ email_attachments : besitzt

    user {
        int user_id PK
        string username UK
        string password "Hash"
        string email UK
        datetime created_at
    }
    emails {
        int email_id PK
        int sender_id FK
        int recipient_id FK
        string subject
        text body
        datetime sent_at
        enum status "sent | read"
    }
    email_attachments {
        int attachment_id PK
        int email_id FK
        int owner_id FK
        string orig_name
        string stored_name
        string mime_type
        int size_bytes
        string sha256
        datetime uploaded_at
    }
    login_attempts {
        int id PK
        string username
        string ip
        datetime attempted_at
    }
```

Schema: [`database/init.sql`](database/init.sql)

## Hacking-Lab

Neben der abgesicherten App gibt es ein Übungs-Lab mit **absichtlich verwundbaren** Leveln. Jedes Level versteckt eine Flag (`FLAG{…}`), die man nur über die Lücke bekommt. Die Level werden schwerer.

| Level | Name | Schwierigkeit |
|---|---|---|
| 1 | Das Notizbrett | leicht |
| 2 | Der Mitgliederbereich | mittel |
| 3 | Das Dokumentenarchiv | schwer |

### Im Terminal spielen: `websec`

Voraussetzung: Linux, macOS oder WSL mit **Docker** (inkl. Compose) und `curl`.

```bash
# aus dem Projektordner, ohne Installation
./websec

# oder installieren – dann geht websec von überall
./install.sh
websec
```

Fertige Pakete gibt es unter [Releases](https://github.com/if23b152/Web-Vulnerable-Secure/releases): entpacken, `./install.sh`, `websec`.

`websec` ohne Argumente öffnet ein Menü: Level-Nummer eingeben, das Lab startet im Hintergrund und das Level geht im Browser auf. Dort steht das Ziel, unten auf der Seite gibt es Tipps.

```text
WebSec Hacking-Lab 0.2.0 – absichtlich verwundbar, nur lokal

   1) Das Notizbrett           leicht   ✓ gelöst
   2) Der Mitgliederbereich    mittel
   3) Das Dokumentenarchiv     schwer

  1-3 Level öffnen   f Flag prüfen   a SecureMail-App   r neue Flags   s stoppen   q beenden
```

| Befehl | Was passiert |
|---|---|
| `websec` | Menü |
| `websec list` | alle Level mit Fortschritt |
| `websec start 2` | Lab starten und Level 2 im Browser öffnen |
| `websec check 2 'FLAG{…}'` | Flag prüfen, gelöste Level werden gemerkt |
| `websec status` | läuft das Lab / die App, wie viele Level gelöst |
| `websec reset` | Lab neu aufsetzen – neue Flags, der Fortschritt bleibt |
| `websec app` | die abgesicherte SecureMail-App starten |
| `websec stop` | alles stoppen |

Beim ersten Start legt `websec` eine `.env` mit zufälligen Datenbank-Passwörtern an. Der Fortschritt liegt in `~/.local/share/websec/solved`. `./install.sh --uninstall` entfernt Programm, Container und Daten der Demo-App, der Fortschritt bleibt. Ohne Browser (z. B. per SSH): `WEBSEC_NO_BROWSER=1 websec`.

### Ohne websec

```bash
docker compose --profile lab up -d --build lab
```

Danach **http://localhost:8088** öffnen (anderer Port: `LAB_PORT` in der `.env`). Flags lassen sich dann auf der Übersichtsseite prüfen.

### Sicherheit des Labs

- Das Lab läuft in einem eigenen Container ohne Zugriff auf Datenbank und Uploads der App und ist nur an `127.0.0.1` gebunden. **Nie öffentlich erreichbar machen.**
- Jedes Level hat eine eigene Datenbank mit zufälliger Flag. Die Flags stehen in keiner Datei, ein neuer Container erzeugt neue.
- Tipps und Lösung sind in jedem Level aufklappbar. [`tests/lab.sh`](tests/lab.sh) und [`tests/cli.sh`](tests/cli.sh) enthalten ebenfalls die Lösungen.
- Neue Level: eine Zeile in [`labs/public/levels.txt`](labs/public/levels.txt), ein Ordner `labs/public/levelN/` und die Daten in `lab_seed()` in [`labs/public/lib.php`](labs/public/lib.php). Menü und Übersichtsseite lesen beide die Liste.

## Tests

[`tests/smoke.sh`](tests/smoke.sh) prüft die Schutzmaßnahmen gegen eine laufende Instanz: Header und Cookie-Flags, gesperrte Pfade, CSRF, Escaping, Upload-Prüfung, Download-Berechtigung, Logout und Brute-Force-Sperre. Die CI startet dafür den kompletten Stack. Zusätzlich prüft [`tests/lab.sh`](tests/lab.sh), dass jedes Lab-Level lösbar ist, die gewollten Lücken also noch existieren, und [`tests/cli.sh`](tests/cli.sh) installiert `websec` in ein frisches Home-Verzeichnis und spielt das Lab einmal über das Terminal durch.

```bash
docker compose up -d --build
bash tests/smoke.sh http://127.0.0.1:8080
```

Der Test legt Benutzer mit Zufallsnamen an und löst die Login-Sperre aus. Danach ist der Login von dieser IP für 2 Minuten gesperrt.

## Projektstruktur

```text
├── Dockerfile               PHP 8.2 + Apache, gehärtete Apache-Konfiguration
├── docker-compose.yml       web + db + Volumes
├── php.ini                  gehärtete PHP-Einstellungen
├── .env.example             Vorlage für Zugangsdaten
├── database/init.sql        Datenbankschema
├── tests/smoke.sh           Sicherheits-Smoke-Test gegen den laufenden Stack
├── tests/lab.sh             prüft, dass die Lab-Level lösbar sind (enthält Lösungen)
├── tests/cli.sh             installiert websec und spielt das Lab durch (enthält Lösungen)
├── websec                   Terminal-Programm: Menü, Level starten, Flags prüfen
├── install.sh               installiert websec für den aktuellen Benutzer
├── VERSION                  Versionsnummer für websec und die Releases
├── labs/                    Hacking-Lab: absichtlich verwundbare Level (eigener Container)
│   └── public/levels.txt    Liste der Level (für Lab und websec)
├── src/
│   ├── index.php            Startseite / Posteingang
│   ├── login.php, signUp.php, logout.php
│   ├── compose.php          E-Mail verfassen
│   ├── send_email.php       Versand inkl. Upload-Prüfung
│   ├── emails.php           Posteingang mit Anhängen
│   ├── download_attachment.php  geschützter Download
│   ├── cookies.php          Security-Header, Session, CSRF
│   └── db_queries/          Datenbankzugriffe (Login, Registrierung, Abfragen)
└── Dokumentation_WebSec.pdf Projektdokumentation mit Screenshots
```

## Hinweise für Tester

- Die Anwendung startet mit leerer Datenbank – bitte selbst Benutzer registrieren.
- Die Gruppe, die das Projekt testet, darf den gesamten Quellcode verwenden (White-Box-Test).
- Gefundene Schwachstellen bitte mit Schritten zur Reproduktion dokumentieren.
- Bekannte Grenzen, bewusst in Kauf genommen:
  - Die Login-Sperre zählt pro Benutzername. Wer einen Namen kennt, kann dieses Konto mit 5 falschen Versuchen für 2 Minuten sperren.
  - Die Registrierung hat kein eigenes Rate-Limit.
  - Benutzernamen sind für eingeloggte Benutzer sichtbar (Empfängerliste beim Verfassen).
  - Ohne HTTPS-Proxy wird das Session-Cookie ohne `Secure`-Flag gesetzt.

Viel Spaß beim Hacken! 🛡️

## Lizenz

[MIT](LICENSE). Das Hacking-Lab ist **absichtlich verwundbar** – den Code der Level nicht in echten Anwendungen verwenden und das Lab nie öffentlich erreichbar machen.
