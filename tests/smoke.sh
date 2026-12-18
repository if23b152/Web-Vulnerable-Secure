#!/usr/bin/env bash
# Prüft die wichtigsten Schutzmaßnahmen gegen einen laufenden Stack.
# Aufruf: tests/smoke.sh [BASE_URL]   (Standard: http://127.0.0.1:8080)
# Legt Testbenutzer mit Zufallsnamen an, ist also mehrfach ausführbar.
set -u

BASE="${1:-http://127.0.0.1:8080}"
WORK="$(mktemp -d)"
# Git Bash unter Windows: native curl braucht Windows-Pfade für Datei-Uploads
command -v cygpath >/dev/null && WORK="$(cygpath -m "$WORK")"
trap 'rm -rf "$WORK"' EXIT
RUN="t$(date +%s)$RANDOM"
PASS='Smoke12345a'
fails=0

ok()   { echo "  ok   $1"; }
bad()  { echo "  FAIL $1"; fails=$((fails + 1)); }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (erwartet $3, war $2)"; fi; }

status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
# CSRF-Token einer Seite holen (Cookie-Jar $1, Pfad $2)
token() { curl -s -b "$1" -c "$1" "$BASE/$2" | grep -o 'name="csrf" value="[^"]*' | head -1 | cut -d'"' -f4; }

signup() { # jar user
    local t; t=$(token "$1" signUp.php)
    status -b "$1" -c "$1" --data-urlencode "csrf=$t" -d "username=$2" -d "password=$PASS" \
        -d "password_confirm=$PASS" -d "email=$2@example.com" "$BASE/db_queries/signUpUser.php"
}
login() { # jar user password
    local t; t=$(token "$1" login.php)
    curl -s -o /dev/null -w '%{redirect_url}' -b "$1" -c "$1" --data-urlencode "csrf=$t" \
        -d "username=$2" --data-urlencode "password=$3" "$BASE/db_queries/loginUser.php"
}

echo "Smoke-Test gegen $BASE"

# Auf Apache warten (Container läuft evtl. schon, nimmt aber noch keine Requests an)
for _ in $(seq 1 30); do
    [ "$(status "$BASE/login.php")" = 200 ] && break
    sleep 1
done

echo "Header"
headers=$(curl -s -D - -o /dev/null "$BASE/login.php")
for h in 'Content-Security-Policy: default-src' 'X-Frame-Options: DENY' 'X-Content-Type-Options: nosniff'; do
    if grep -qi "^$h" <<<"$headers"; then ok "$h"; else bad "Header fehlt: $h"; fi
done
if grep -qi '^X-Powered-By' <<<"$headers"; then bad "X-Powered-By wird gesendet"; else ok "kein X-Powered-By"; fi
if grep -qi 'samesite=strict' <<<"$headers" && grep -qi 'httponly' <<<"$headers"; then
    ok "Session-Cookie HttpOnly + SameSite=Strict"; else bad "Session-Cookie-Flags"; fi

echo "Gesperrte Pfade"
for p in db_queries/allUsers.php db_queries/db.php db_queries/GET_Emails_from_User.php \
         uploads/.htaccess db_queries/.htaccess; do
    check "$p" "$(status "$BASE/$p")" 403
done
check "compose.php ohne Login leitet um" "$(status "$BASE/compose.php")" 302
check "Download ohne Login" "$(status "$BASE/download_attachment.php?att=1")" 401

echo "Registrierung und Login"
A="$WORK/a"; B="$WORK/b"; C="$WORK/c"
check "Registrierung Sender" "$(signup "$A" "${RUN}a")" 302
check "Registrierung Empfänger" "$(signup "$B" "${RUN}b")" 302
check "Registrierung Dritter" "$(signup "$C" "${RUN}c")" 302
check "Registrierung ohne CSRF-Token" "$(curl -s -d "username=${RUN}x" -d "password=$PASS" \
    -d "password_confirm=$PASS" -d "email=${RUN}x@example.com" "$BASE/db_queries/signUpUser.php" \
    | grep -c 'CSRF')" 1

echo "E-Mail mit Anhang und XSS-Payload"
printf 'Hallo aus dem Smoke-Test\n' > "$WORK/note.txt"
printf '<?php echo 1;' > "$WORK/shell.php"
t=$(token "$A" compose.php)
loc=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$A" -c "$A" --form-string "csrf=$t" --form-string "to=${RUN}b" \
    --form-string 'subject=<script>alert(1)</script>' --form-string 'body=<img src=x onerror=alert(1)> Smoke-Test' \
    -F "files[]=@$WORK/note.txt;type=text/plain" "$BASE/send_email.php")
check "Versand leitet zur Startseite" "${loc##*/}" "index.php"

t=$(token "$A" compose.php)
loc=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$A" -c "$A" --form-string "csrf=$t" --form-string "to=${RUN}b" \
    --form-string 'subject=shell' --form-string 'body=shell' -F "files[]=@$WORK/shell.php;type=image/png" "$BASE/send_email.php")
check "PHP-Datei wird abgelehnt" "${loc##*/}" "compose.php"

loc=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$A" -c "$A" -F 'to=x' -F 'subject=x' -F 'body=x' "$BASE/send_email.php")
check "Versand ohne CSRF-Token wird abgelehnt" "${loc##*/}" "compose.php"

inbox=$(curl -s -b "$B" "$BASE/index.php")
if grep -q '&lt;script&gt;alert(1)&lt;/script&gt;' <<<"$inbox" && ! grep -q '<script>alert' <<<"$inbox"; then
    ok "Betreff wird escaped"; else bad "Betreff nicht escaped"; fi
if grep -q '&lt;img src=x' <<<"$inbox"; then ok "Text wird escaped"; else bad "Text nicht escaped"; fi
att=$(grep -o 'download_attachment.php?att=[0-9]*' <<<"$inbox" | head -1 | cut -d= -f2)
if [ -n "$att" ]; then
    check "Empfänger lädt Anhang" "$(status -b "$B" "$BASE/download_attachment.php?att=$att")" 200
    check "Sender lädt Anhang" "$(status -b "$A" "$BASE/download_attachment.php?att=$att")" 200
    check "Dritter bekommt 404 (IDOR)" "$(status -b "$C" "$BASE/download_attachment.php?att=$att")" 404
    dl=$(curl -s -D - -o /dev/null -b "$B" "$BASE/download_attachment.php?att=$att&disp=inline")
    if grep -qi '^Content-Disposition: attachment' <<<"$dl"; then ok "TXT wird nie inline ausgeliefert"
    else bad "TXT inline ausgeliefert"; fi
else
    bad "Anhang nicht in der Inbox"
fi
if grep -q 'Smoke-Test' <<<"$(curl -s -b "$C" "$BASE/index.php")"; then
    bad "Dritter sieht fremde Mail"; else ok "Dritter sieht fremde Mail nicht"; fi

echo "Logout"
t=$(token "$A" index.php)
check "GET-Logout wird ignoriert" "$(status -b "$A" "$BASE/logout.php")" 302
check "noch eingeloggt nach GET-Logout" "$(status -b "$A" "$BASE/compose.php")" 200
curl -s -o /dev/null -b "$A" -c "$A" --data-urlencode "csrf=$t" "$BASE/logout.php"
check "nach Logout kein Zugriff" "$(status -b "$A" "$BASE/compose.php")" 302
if grep -q 'Du wurdest abgemeldet' <<<"$(curl -s "$BASE/login.php?loggedout=1")"; then
    ok "Login-Seite meldet den Logout"; else bad "kein Hinweis nach Logout"; fi
if grep -q 'Sitzung ist abgelaufen' <<<"$(curl -s "$BASE/login.php?session=expired")"; then
    ok "Login-Seite meldet abgelaufene Session"; else bad "kein Hinweis bei abgelaufener Session"; fi

echo "Brute-Force-Schutz"
J="$WORK/bf"
for _ in 1 2 3 4 5; do login "$J" "${RUN}c" 'falschesPasswort1' > /dev/null; done
loc=$(login "$J" "${RUN}c" "$PASS")
if [ "${loc##*/}" = "login.php" ]; then ok "nach 5 Fehlversuchen gesperrt, auch mit richtigem Passwort"
else bad "Login trotz Sperre möglich"; fi
rm -f "$J"
loc=$(login "$J" "${RUN}c" "$PASS")
if [ "${loc##*/}" = "login.php" ]; then ok "Sperre gilt auch mit neuer Session"
else bad "Sperre mit neuer Session umgangen"; fi

echo
if [ "$fails" -eq 0 ]; then echo "Alle Prüfungen bestanden."; else echo "$fails Prüfung(en) fehlgeschlagen."; fi
exit "$fails"
