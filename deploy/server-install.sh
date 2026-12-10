#!/bin/bash
# =============================================================================
#  Runs ON THE SERVER (started by deploy.sh). Installs or updates the site.
#
#  Layout:   ~/sullemani_app/   the Laravel application (private, not web-accessible)
#            public_html/       a real folder with the public files; its index.php
#                               loads the app from ~/sullemani_app (server-publish.sh)
#  Nothing is deleted: previous releases are kept as sullemani_app_backup_<date>
#  (the two most recent), and the live database is dumped before an import.
# =============================================================================
set -euo pipefail
umask 022

UP="$HOME/sullemani_upload"
STAMP="$(date +%Y%m%d-%H%M%S)"
say() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m    ! %s\033[0m\n' "$*"; }

[ -f "$UP/release.tar.gz" ] || { echo "release.tar.gz not found in $UP"; exit 1; }
[ -f "$UP/server-publish.sh" ] || { echo "server-publish.sh not found in $UP"; exit 1; }

# ---------------------------------------------------------------- PHP 8.2+
PHP=""
for c in php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /usr/bin/php8.4 /usr/bin/php8.3 /usr/bin/php8.2; do
    if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' 2>/dev/null; then PHP="$(command -v "$c")"; break; fi
done
[ -n "$PHP" ] || { echo "PHP 8.2 or newer is required. In hPanel → Advanced → PHP Configuration choose PHP 8.2+ and run the deploy again."; exit 1; }
say "Using $("$PHP" -r 'echo "PHP ".PHP_VERSION;') ($PHP)"
artisan() { "$PHP" artisan "$@"; }

# ---------------------------------------------------------------- application folder
APP=""
for c in "$HOME/sullemani_app" "$HOME"/domains/*/sullemani_app; do [ -f "$c/artisan" ] && { APP="$c"; break; }; done
[ -n "$APP" ] || APP="$HOME/sullemani_app"
BASE="$(dirname "$APP")"
say "Application folder: $APP"

FIRST_INSTALL="yes"; [ -f "$APP/.env" ] && FIRST_INSTALL="no"

# ---------------------------------------------------------------- extract release
say "Unpacking the new release"
NEW="$APP.new-$STAMP"
trap 'if [ -d "$NEW" ]; then rm -rf "$NEW"; echo "    Install stopped – the live site was NOT changed."; fi' EXIT
mkdir -p "$NEW"
tar --warning=no-unknown-keyword -xzf "$UP/release.tar.gz" -C "$NEW" 2>/dev/null || tar -xzf "$UP/release.tar.gz" -C "$NEW"
mkdir -p "$NEW/storage/logs" "$NEW/storage/framework/"{sessions,views,cache/data} "$NEW/storage/app/public" "$NEW/bootstrap/cache"

if [ "$FIRST_INSTALL" = "no" ]; then
    say "Updating the existing installation (live settings, uploads and logs are kept)"
    cp -p "$APP/.env" "$NEW/.env"
    cp -a "$APP/storage/app/." "$NEW/storage/app/"          # live uploads win
    cp -a "$APP/storage/logs/." "$NEW/storage/logs/" 2>/dev/null || true
fi

# ---------------------------------------------------------------- .env (first install)
if [ ! -f "$NEW/.env" ]; then
    say "Live configuration (.env)"
    echo "    Create the database first in hPanel → Databases → MySQL Databases."
    read -r -p "    Website address (e.g. https://www.example.com): " APP_URL
    APP_URL="${APP_URL%/}"
    case "$APP_URL" in http://*|https://*) ;; *) APP_URL="https://$APP_URL" ;; esac
    read -r -p "    Database name: " DB_NAME
    read -r -p "    Database user: " DB_USER
    read -r -s -p "    Database password (hidden): " DB_PASS; echo
    echo "    Email for booking confirmations (a mailbox created in hPanel → Emails). Leave empty to set up later."
    read -r -p "    Sender email address: " MAIL_USER
    MAIL_PASS=""
    if [ -n "$MAIL_USER" ]; then read -r -s -p "    Email password (hidden): " MAIL_PASS; echo; fi

    q() { printf '"%s"' "$(printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g' -e 's/\$/\\$/g')"; }
    SECURE="false"; case "$APP_URL" in https://*) SECURE="true";; esac
    {
        echo 'APP_NAME="Sullemani Escursioni Zanzibar"'
        echo 'APP_ENV=production'
        echo 'APP_KEY='
        echo 'APP_DEBUG=false'
        echo "APP_URL=$APP_URL"
        echo 'APP_TIMEZONE=Africa/Dar_es_Salaam'
        echo 'APP_LOCALE=it'
        echo 'APP_FALLBACK_LOCALE=it'
        echo 'APP_FAKER_LOCALE=it_IT'
        echo 'APP_MAINTENANCE_DRIVER=file'
        echo 'BCRYPT_ROUNDS=12'
        echo 'LOG_CHANNEL=stack'
        echo 'LOG_STACK=daily'
        echo 'LOG_DEPRECATIONS_CHANNEL=null'
        echo 'LOG_LEVEL=warning'
        echo 'DB_CONNECTION=mysql'
        echo 'DB_HOST=localhost'
        echo 'DB_PORT=3306'
        echo "DB_DATABASE=$(q "$DB_NAME")"
        echo "DB_USERNAME=$(q "$DB_USER")"
        echo "DB_PASSWORD=$(q "$DB_PASS")"
        echo 'SESSION_DRIVER=database'
        echo 'SESSION_LIFETIME=120'
        echo 'SESSION_ENCRYPT=false'
        echo 'SESSION_PATH=/'
        echo 'SESSION_DOMAIN=null'
        echo "SESSION_SECURE_COOKIE=$SECURE"
        echo 'SESSION_SAME_SITE=lax'
        echo 'BROADCAST_CONNECTION=log'
        echo 'FILESYSTEM_DISK=local'
        echo 'QUEUE_CONNECTION=sync'
        echo 'CACHE_STORE=database'
        if [ -n "$MAIL_USER" ]; then
            echo 'MAIL_MAILER=smtp'
            echo 'MAIL_SCHEME=smtps'
            echo 'MAIL_HOST=smtp.hostinger.com'
            echo 'MAIL_PORT=465'
            echo "MAIL_USERNAME=$(q "$MAIL_USER")"
            echo "MAIL_PASSWORD=$(q "$MAIL_PASS")"
            echo "MAIL_FROM_ADDRESS=$(q "$MAIL_USER")"
        else
            echo 'MAIL_MAILER=log'
            echo 'MAIL_FROM_ADDRESS="noreply@localhost"'
        fi
        echo 'MAIL_FROM_NAME="${APP_NAME}"'
        echo 'VITE_APP_NAME="${APP_NAME}"'
    } > "$NEW/.env"
    chmod 600 "$NEW/.env"
fi

cd "$NEW"

# ---------------------------------------------------------------- dependencies
say "Installing PHP packages"
COMPOSER="$(command -v composer || command -v composer2 || true)"
if [ -n "$COMPOSER" ]; then
    "$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | tail -3
else
    warn "composer not found on the server – using the packages uploaded from the Mac."
fi

[ "$FIRST_INSTALL" = "yes" ] && artisan key:generate --force

# ---------------------------------------------------------------- database
envval() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e 's/\\"/"/g' -e 's/\\\$/$/g' -e 's/\\\\/\\/g'; }
MYCNF="$(mktemp)"; chmod 600 "$MYCNF"
printf '[client]\nhost=%s\nuser=%s\npassword="%s"\ndefault-character-set=utf8mb4\n' \
    "$(envval DB_HOST)" "$(envval DB_USERNAME)" "$(envval DB_PASSWORD | sed 's/"/\\"/g')" > "$MYCNF"
DBN="$(envval DB_DATABASE)"

if [ -f "$UP/database.sql.gz" ]; then
    say "Importing the database from the Mac into '$DBN'"
    if [ "$FIRST_INSTALL" = "no" ]; then
        read -r -p "    This REPLACES all live data (bookings, messages, admins). Type REPLACE to continue, anything else to skip: " ok
        [ "$ok" = "REPLACE" ] || { warn "Database import skipped."; rm -f "$UP/database.sql.gz"; }
    fi
    if [ -f "$UP/database.sql.gz" ]; then
        BK="$BASE/sullemani_db_backup_$STAMP.sql.gz"
        if mysqldump --defaults-extra-file="$MYCNF" --single-transaction --no-tablespaces "$DBN" 2>/dev/null | gzip > "$BK" && [ "$(gzip -dc "$BK" | head -c 100 | wc -c)" -gt 0 ]; then
            echo "    previous live database saved to $BK"
        else
            rm -f "$BK"
        fi
        gunzip -c "$UP/database.sql.gz" | mysql --defaults-extra-file="$MYCNF" "$DBN"
        mysql --defaults-extra-file="$MYCNF" "$DBN" -e "DELETE FROM sessions; DELETE FROM cache; DELETE FROM cache_locks;" 2>/dev/null || true
        echo "    imported."
    fi
fi
rm -f "$MYCNF"

say "Running database migrations"
artisan migrate --force

say "Visitor-location database (DB-IP City Lite, free)"
artisan geoip:update || warn "Could not download it right now – the monthly scheduled task will retry. Visitor locations stay empty until then."

chmod -R u+rwX,go+rX storage bootstrap/cache
chmod 600 .env

# ---------------------------------------------------------------- go live (swap)
say "Switching the live site to the new release"
if [ -d "$APP" ]; then mv "$APP" "$BASE/sullemani_app_backup_$STAMP"; echo "    previous release kept in sullemani_app_backup_$STAMP"; fi
mv "$NEW" "$APP"
ln -sfn "$APP/storage/app/public" "$APP/public/storage"

rm -f "$UP/release.tar.gz" "$UP/database.sql.gz"

# Keep only the 2 most recent previous releases (each holds a full copy of the code)
ls -1d "$BASE"/sullemani_app_backup_* 2>/dev/null | sort -r | tail -n +3 | while read -r old; do rm -rf "$old"; done

# Copy the public files into the real web folder, refresh caches, check the site
bash "$UP/server-publish.sh" "$APP"

say "Done"
