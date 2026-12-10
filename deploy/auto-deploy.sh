#!/bin/bash
# =============================================================================
#  Automatic deployment from GitHub – runs ON THE SERVER every minute (Hostinger cron job).
#
#  Cron command (hPanel → Advanced → Cron Jobs, every minute):
#    [ -d ~/sullemani_git ] || git clone -q https://github.com/ShamisAbby/sullemani_escursioni.git ~/sullemani_git; bash ~/sullemani_git/deploy/auto-deploy.sh
#
#  When the "main" branch on GitHub has a new commit it:
#    1. updates the clean Git copy in ~/sullemani_git
#    2. keeps a rollback copy of the live code (server-update.sh before)
#    3. copies the changed files into the live app (~/sullemani_app) – never .env, uploads,
#       logs, vendor or anything listed in deploy/rsync-exclude.txt
#    4. installs PHP packages if composer.lock changed, runs migrations, refreshes
#       public_html and the caches (server-update.sh after)
#  Nothing happens when there is no new commit. A failed commit is not retried until the next push.
#  Log: ~/sullemani_deploy.log      Roll back: bash ~/sullemani_upload/server-update.sh rollback
# =============================================================================

main() {
    set -uo pipefail
    umask 022
    export PATH="$HOME/bin:$HOME/.local/bin:/usr/local/bin:/usr/bin:/bin:${PATH:-}"

    local REPO="$HOME/sullemani_git"
    local BRANCH="${DEPLOY_BRANCH:-main}"
    local LOG="$HOME/sullemani_deploy.log"
    local DONE_FILE="$HOME/.sullemani_deployed"
    local FAILED_FILE="$HOME/.sullemani_deploy_failed"

    # One deployment at a time
    local LOCKDIR="$HOME/.sullemani_deploy.lock"
    if ! mkdir "$LOCKDIR" 2>/dev/null; then
        # A lock older than 30 minutes belongs to a run that died: take it over
        if [ -n "$(find "$LOCKDIR" -maxdepth 0 -mmin +30 2>/dev/null)" ]; then
            rm -rf "$LOCKDIR"; mkdir "$LOCKDIR" 2>/dev/null || return 0
        else
            return 0
        fi
    fi
    trap "rm -rf '$LOCKDIR'" EXIT

    cd "$REPO" || { echo "$(date '+%F %T') ! $REPO not found" >> "$LOG"; return 1; }
    git fetch -q origin "$BRANCH" 2>>"$LOG" || { echo "$(date '+%F %T') ! git fetch failed" >> "$LOG"; return 1; }

    local NEW; NEW="$(git rev-parse "origin/$BRANCH")"
    [ "$NEW" = "$(cat "$DONE_FILE" 2>/dev/null)" ] && return 0
    [ "$NEW" = "$(cat "$FAILED_FILE" 2>/dev/null)" ] && return 0

    local APP=""
    for c in "$HOME/sullemani_app" "$HOME"/domains/*/sullemani_app; do
        [ -f "$c/artisan" ] && [ -f "$c/.env" ] && { APP="$c"; break; }
    done

    {
        echo
        echo "=== $(date '+%F %T') deploying $(git log -1 --format='%h %s' "origin/$BRANCH")"
        if [ -z "$APP" ]; then
            echo "! The site is not installed yet (no ~/sullemani_app with .env) – run deploy/deploy.sh once first."
            echo "$NEW" > "$FAILED_FILE"
            return 1
        fi

        git reset -q --hard "origin/$BRANCH" || { echo "! git reset failed"; echo "$NEW" > "$FAILED_FILE"; return 1; }

        mkdir -p "$HOME/sullemani_upload" && chmod 700 "$HOME/sullemani_upload"
        cp deploy/server-update.sh deploy/server-publish.sh "$HOME/sullemani_upload/"

        bash "$HOME/sullemani_upload/server-update.sh" before >/dev/null \
            && rsync -rlt --delete --exclude-from="$REPO/deploy/rsync-exclude.txt" "$REPO/" "$APP/" \
            && bash "$HOME/sullemani_upload/server-update.sh" after
        local status=$?

        if [ $status -eq 0 ]; then
            echo "$NEW" > "$DONE_FILE"
            rm -f "$FAILED_FILE"
            echo "=== $(date '+%F %T') done"
        else
            echo "$NEW" > "$FAILED_FILE"
            echo "=== $(date '+%F %T') FAILED (exit $status) – the previous code can be restored with: bash ~/sullemani_upload/server-update.sh rollback"
        fi
    } >> "$LOG" 2>&1

    # Keep the log short
    if [ "$(wc -l < "$LOG")" -gt 3000 ]; then tail -n 2000 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"; fi
}

# Everything is inside main(), so the file can be replaced by "git reset" while it runs.
main "$@"
exit $?
