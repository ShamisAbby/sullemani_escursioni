#!/bin/bash
# =============================================================================
#  Sullemani Escursioni – deploy from this Mac to the Hostinger server.
#
#  Run from Terminal:
#     bash /Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni/deploy/deploy.sh
#
#  What it does:
#    1. exports the local XAMPP database (first install only, or if you choose to)
#    2. packages the website code + uploaded photos (no .env, no logs, no originals in info/)
#    3. uploads everything with one SSH login (you type the server password once)
#    4. runs deploy/server-install.sh on the server, which installs it next to
#       public_html and points public_html at the site's public/ folder.
# =============================================================================
set -euo pipefail

# Server login (kept out of Git): deploy/.deploy.env holds SSH_USER_HOST and SSH_PORT
CONF="$(cd "$(dirname "$0")" && pwd)/.deploy.env"
[ -f "$CONF" ] || { echo "Missing $CONF – create it with: SSH_USER_HOST=\"user@server-ip\" and SSH_PORT=\"65002\""; exit 1; }
# shellcheck disable=SC1090
. "$CONF"
MYSQLDUMP="/Applications/XAMPP/xamppfiles/bin/mysqldump"

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
[ -f artisan ] || { echo "Run this script from inside the Laravel project."; exit 1; }

WORK="$(mktemp -d /tmp/sullemani-deploy.XXXXXX)"
CTL="$WORK/ssh-ctl"
cleanup() { ssh -p "$SSH_PORT" -o ControlPath="$CTL" -O exit "$SSH_USER_HOST" >/dev/null 2>&1 || true; rm -rf "$WORK"; }
trap cleanup EXIT

envval() { grep -E "^$1=" .env 2>/dev/null | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

echo
echo "==> Sullemani Escursioni deploy"
echo "    Project: $ROOT"
echo

# ---------------------------------------------------------------- database
INCLUDE_DB="no"
read -r -p "Copy your LOCAL database to the live site? Only say yes on the first install – it REPLACES the live data (bookings, admins...). [y/N] " ans
case "$ans" in y|Y|yes|YES) INCLUDE_DB="yes";; esac

if [ "$INCLUDE_DB" = "yes" ]; then
    [ -x "$MYSQLDUMP" ] || { echo "mysqldump not found at $MYSQLDUMP – is XAMPP installed?"; exit 1; }
    DB_NAME="$(envval DB_DATABASE)"; DB_USER="$(envval DB_USERNAME)"; DB_PASS="$(envval DB_PASSWORD)"
    echo "==> 1/4 Exporting local database '$DB_NAME' (XAMPP MySQL must be running)..."
    if [ -n "$DB_PASS" ]; then PASSARG="-p$DB_PASS"; else PASSARG=""; fi
    "$MYSQLDUMP" --single-transaction --skip-lock-tables --default-character-set=utf8mb4 --no-tablespaces \
        -h 127.0.0.1 -u "$DB_USER" $PASSARG "$DB_NAME" \
      | sed -e '/enable the sandbox mode/d' -e 's/utf8mb4_uca1400_ai_ci/utf8mb4_unicode_ci/g' \
      | gzip > "$WORK/database.sql.gz"
    echo "    database export: $(du -h "$WORK/database.sql.gz" | cut -f1)"
else
    echo "==> 1/4 Skipping database (live data is kept)."
fi

# ---------------------------------------------------------------- package
echo "==> 2/4 Packaging the website..."
[ -f public/build/manifest.json ] || { echo "public/build is missing – the compiled CSS/JS must be present."; exit 1; }
COPYFILE_DISABLE=1 tar --no-mac-metadata -czf "$WORK/release.tar.gz" \
    --exclude './.env' --exclude './.env.backup' --exclude '*.DS_Store' --exclude './.git' \
    --exclude './.claude-tmp' --exclude './_to_delete' --exclude './info' --exclude './docs' \
    --exclude './tests' --exclude './node_modules' --exclude './deploy' --exclude './build-*.tar.gz' \
    --exclude './public/storage' --exclude './public/hot' \
    --exclude './storage/logs/*' --exclude './storage/framework/sessions/*' \
    --exclude './storage/framework/views/*' --exclude './storage/framework/cache/data/*' \
    --exclude './storage/framework/maintenance.php' --exclude './storage/framework/down' \
    --exclude './bootstrap/cache/*.php' \
    -C "$ROOT" .
echo "    package: $(du -h "$WORK/release.tar.gz" | cut -f1)"

# ---------------------------------------------------------------- upload
echo "==> 3/4 Connecting to the server (enter your SSH password when asked)..."
ssh -p "$SSH_PORT" -o ControlMaster=yes -o ControlPath="$CTL" -o ControlPersist=900 \
    -o StrictHostKeyChecking=accept-new -fN "$SSH_USER_HOST"
ssh -p "$SSH_PORT" -o ControlPath="$CTL" "$SSH_USER_HOST" 'mkdir -p ~/sullemani_upload && chmod 700 ~/sullemani_upload'
echo "    uploading (this can take a few minutes)..."
FILES=("$WORK/release.tar.gz" "$ROOT/deploy/server-install.sh" "$ROOT/deploy/server-publish.sh")
[ "$INCLUDE_DB" = "yes" ] && FILES+=("$WORK/database.sql.gz")
scp -P "$SSH_PORT" -o ControlPath="$CTL" "${FILES[@]}" "$SSH_USER_HOST:sullemani_upload/"

# ---------------------------------------------------------------- install
echo "==> 4/4 Installing on the server..."
ssh -t -p "$SSH_PORT" -o ControlPath="$CTL" "$SSH_USER_HOST" "bash ~/sullemani_upload/server-install.sh"
echo
echo "==> Finished."
