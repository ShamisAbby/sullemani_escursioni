#!/bin/bash
# =============================================================================
#  Runs ON THE SERVER. Publishes the installed app into the website folder.
#    - public_html stays a REAL folder (Hostinger refuses a symlinked web root)
#    - the public files are copied into it, and its index.php loads the app
#      from the private sullemani_app folder
#  Usage:  bash server-publish.sh [/path/to/sullemani_app]
# =============================================================================
set -euo pipefail
umask 022
STAMP="$(date +%Y%m%d-%H%M%S)"
say() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m    ! %s\033[0m\n' "$*"; }

APP="${1:-}"
if [ -z "$APP" ]; then
    for c in "$HOME/sullemani_app" "$HOME"/domains/*/sullemani_app; do [ -f "$c/artisan" ] && { APP="$c"; break; }; done
fi
[ -n "$APP" ] && [ -f "$APP/artisan" ] && [ -f "$APP/.env" ] || { echo "Installed application not found (sullemani_app)."; exit 1; }
APP="$(cd "$APP" && pwd -P)"

PHP=""
for c in php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /usr/bin/php8.4 /usr/bin/php8.3 /usr/bin/php8.2; do
    if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' 2>/dev/null; then PHP="$(command -v "$c")"; break; fi
done
[ -n "$PHP" ] || { echo "PHP 8.2+ not found."; exit 1; }
cd "$APP"

# ---------------------------------------------------------------- APP_URL must include https://
URL="$(grep -E '^APP_URL=' .env | head -1 | cut -d= -f2- | tr -d '"' | sed 's:/*$::')"
case "$URL" in http://*|https://*) ;; *) URL="https://$URL" ;; esac
sed -i "s|^APP_URL=.*|APP_URL=$URL|" .env
case "$URL" in https://*) sed -i 's|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|' .env ;; esac
HOST="$(printf '%s' "$URL" | sed -E 's#^https?://##; s#/.*$##')"
BARE="${HOST#www.}"
say "Website address: $URL"

# ---------------------------------------------------------------- find the web root of this domain
PUB=""
for c in "$HOME/domains/$BARE/public_html" "$HOME/domains/www.$BARE/public_html" "$HOME/domains/$HOST/public_html"; do
    if [ -e "$c" ] || [ -L "$c" ]; then PUB="$c"; break; fi
done
[ -n "$PUB" ] || PUB="$HOME/public_html"

# Undo the earlier symlink approach (it caused "403 Forbidden")
for link in "$HOME/public_html" "$PUB"; do
    if [ -L "$link" ] && [ "$(readlink "$link")" = "$APP/public" ]; then
        rm "$link"
        LAST="$(ls -1d "${link}"_backup_* 2>/dev/null | sort | tail -1 || true)"
        if [ "$link" != "$PUB" ] && [ -n "$LAST" ]; then
            mv "$LAST" "$link"; echo "    restored $(basename "$link") from $(basename "$LAST")"
        else
            mkdir -p "$link"
        fi
    fi
done
mkdir -p "$PUB"
say "Web folder: $PUB"

# Anything in the web folder that we did not put there is moved aside, never deleted
if [ ! -f "$PUB/.sullemani-site" ] && [ -n "$(ls -A "$PUB" 2>/dev/null)" ]; then
    mkdir -p "${PUB}_backup_$STAMP"
    (shopt -s dotglob; mv "$PUB"/* "${PUB}_backup_$STAMP"/)
    echo "    previous contents moved to $(basename "$PUB")_backup_$STAMP"
fi

# ---------------------------------------------------------------- copy public files
say "Copying the public files"
if command -v rsync >/dev/null 2>&1; then
    rsync -a --delete --exclude '/storage' --exclude '/index.php' --exclude '/.sullemani-site' --exclude '/.well-known' "$APP/public/" "$PUB/"
else
    rm -rf "$PUB/build"
    (cd "$APP/public" && tar --exclude ./storage --exclude ./index.php -cf - .) | (cd "$PUB" && tar -xf -)
fi

cat > "$PUB/index.php" <<PHPEOF
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The application lives outside the web folder.
\$base = '$APP';

if (file_exists(\$maintenance = \$base.'/storage/framework/maintenance.php')) {
    require \$maintenance;
}

require \$base.'/vendor/autoload.php';

/** @var Application \$app */
\$app = require_once \$base.'/bootstrap/app.php';
\$app->usePublicPath(__DIR__);

\$app->handleRequest(Request::capture());
PHPEOF

# Uploaded photos: public_html/storage → the app's storage
rm -rf "$PUB/storage" 2>/dev/null || true
ln -s "$APP/storage/app/public" "$PUB/storage"
touch "$PUB/.sullemani-site"

find "$PUB" -path "$PUB/storage" -prune -o -type d -exec chmod 755 {} +
find "$PUB" -path "$PUB/storage" -prune -o -type f -exec chmod 644 {} +
chmod 755 "$PUB"
chmod -R u+rwX,go+rX "$APP/storage/app/public"
chmod 755 "$APP" "$APP/storage" "$APP/storage/app"

# ---------------------------------------------------------------- caches
say "Refreshing caches"
"$PHP" artisan optimize:clear >/dev/null 2>&1 || warn "could not clear the cache table (continuing)"
"$PHP" artisan config:cache >/dev/null
"$PHP" artisan route:cache >/dev/null
"$PHP" artisan view:cache >/dev/null
echo "    ok"

# ---------------------------------------------------------------- check
if command -v curl >/dev/null 2>&1; then
    say "Checking the live site"
    for p in / /admin/login; do
        code="$(curl -s -o /dev/null -w '%{http_code}' -L --max-time 20 "$URL$p" || true)"
        echo "    $URL$p → HTTP $code"
    done
fi

cat <<MSG

    Website: $URL
    Admin:   $URL/admin

    ONE-TIME step in hPanel → Advanced → Cron Jobs (every minute, "Custom"):
        $PHP $APP/artisan schedule:run >/dev/null 2>&1
MSG
