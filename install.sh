#!/bin/sh
# Installiert websec für den aktuellen Benutzer (ohne root):
#   Programm und Lab-Dateien nach ~/.local/lib/websec, den Befehl websec nach ~/.local/bin.
#
#   ./install.sh               installieren oder aktualisieren (die .env bleibt erhalten)
#   ./install.sh --uninstall   Container, Daten und Programm entfernen (der Fortschritt bleibt)
set -eu

APP=websec
LIB_DIR=$HOME/.local/lib/$APP
BIN_DIR=$HOME/.local/bin
BIN=$BIN_DIR/$APP
HERE=$(cd "$(dirname "$0")" && pwd)
FILES="websec VERSION LICENSE docker-compose.yml Dockerfile php.ini .env.example README.md src database labs"

say() { printf '%s\n' "$*"; }

if [ "${1:-}" = "--uninstall" ]; then
    if [ -f "$LIB_DIR/docker-compose.yml" ] && command -v docker >/dev/null 2>&1 && docker info >/dev/null 2>&1; then
        # mit -v: die Datenbank der Demo-App gehört zu den Passwörtern in der .env, die hier gelöscht wird
        (cd "$LIB_DIR" && docker compose --profile lab down -v --rmi local) >/dev/null 2>&1 || true
    fi
    rm -rf "$LIB_DIR"
    rm -f "$BIN"
    say "Entfernt. Dein Fortschritt liegt noch in ${XDG_DATA_HOME:-$HOME/.local/share}/$APP."
    exit 0
fi

for tool in docker curl; do
    command -v "$tool" >/dev/null 2>&1 || say "Hinweis: $tool fehlt – websec braucht Docker (mit Compose) und curl."
done

mkdir -p "$LIB_DIR" "$BIN_DIR"
for f in $FILES; do
    rm -rf "${LIB_DIR:?}/$f"
    cp -R "$HERE/$f" "$LIB_DIR/$f"
done
chmod 755 "$LIB_DIR/websec"

cat > "$BIN" <<EOF
#!/bin/sh
WEBSEC_HOME="$LIB_DIR" exec "$LIB_DIR/websec" "\$@"
EOF
chmod 755 "$BIN"

say "Installiert: $BIN ($(cat "$HERE/VERSION"))"
say ""
say "Starten mit:  websec"
case ":$PATH:" in
    *":$BIN_DIR:"*) ;;
    *) say "Hinweis: $BIN_DIR ist nicht im PATH – $BIN aufrufen oder PATH ergänzen (neu einloggen hilft oft)." ;;
esac
