#!/bin/bash
# =============================================================================
#  Runs ON THE SERVER, started by update.sh.
#    server-update.sh before  → keeps a quick copy of the current code (for rollback)
#    server-update.sh after   → installs packages if needed, migrates, publishes, checks
#    server-update.sh rollback→ puts the copy made by "before" back
# =============================================================================
set -euo pipefail
umask 022
UP="$HOME/sullemani_upload"
say() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m    ! %s\033[0m\n' "$*"; }

APP=""
for c in "$HOME/sullemani_app" "$HOME"/domains/*/sullemani_app; do [ -f "$c/artisan" ] && [ -f "$c/.env" ] && { APP="$c"; break; }; done
[ -n "$APP" ] || { echo "The site is not installed yet – run deploy.sh once first."; exit 1; }
PREV="$(dirname "$APP")/sullemani_app_previous"

PHP=""
for c in php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /usr/bin/php8.4 /usr/bin/php8.3 /usr/bin/php8.2; do
    if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' 2>/dev/null; then PHP="$(command -v "$c")"; break; fi
done
[ -n "$PHP" ] || { echo "PHP 8.2+ not found."; exit 1; }

case "${1:-}" in
before)
    # Hard-linked copy: takes almost no space, and keeps the old version of every file the update replaces
    rm -rf "$PREV"
    rsync -a --link-dest="$APP" --exclude /vendor/ --exclude /storage/ --exclude /node_modules/ "$APP/" "$PREV/"
    echo "ready"
    ;;

after)
    cd "$APP"
    say "Applying the update"
    # PHP packages only when composer.lock changed
    STAMPFILE="storage/app/.composer-lock.sha1"
    NOW="$(sha1sum composer.lock | cut -d' ' -f1)"
    if [ ! -d vendor ] || [ "$(cat "$STAMPFILE" 2>/dev/null)" != "$NOW" ]; then
        COMPOSER="$(command -v composer || command -v composer2 || true)"
        if [ -n "$COMPOSER" ]; then
            echo "    composer.lock changed – installing PHP packages"
            "$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | tail -2
            echo "$NOW" > "$STAMPFILE"
        else
            warn "composer.lock changed but composer is not available – run deploy.sh --update for a full upload."
        fi
    fi

    "$PHP" artisan migrate --force
    "$PHP" artisan geoip:update >/dev/null 2>&1 || true
    ln -sfn "$APP/storage/app/public" "$APP/public/storage"
    chmod -R u+rwX,go+rX storage bootstrap/cache 2>/dev/null || true
    chmod 600 .env

    bash "$UP/server-publish.sh" "$APP"
    ;;

rollback)
    [ -d "$PREV" ] || { echo "No previous copy to go back to."; exit 1; }
    say "Restoring the code from before the last update"
    rsync -a --delete --exclude /vendor/ --exclude /storage/ --exclude /node_modules/ --exclude /.env "$PREV/" "$APP/"
    bash "$UP/server-publish.sh" "$APP"
    warn "Code restored. Database changes made by the last update (if any) were NOT undone."
    ;;

*)
    echo "usage: server-update.sh before|after|rollback"; exit 1 ;;
esac
