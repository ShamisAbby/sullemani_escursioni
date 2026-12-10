#!/bin/bash
# =============================================================================
#  Put your latest changes live – uploads ONLY the files that changed.
#
#    bash /Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni/deploy/update.sh
#    … update.sh --preview    show what would be uploaded, change nothing
#    … update.sh --rollback   go back to the code from before the last update
#
#  Never uploads or touches: .env, storage (uploads, logs), vendor, tests, info/.
#  Live bookings, messages, admins and photos are never changed.
# =============================================================================
set -euo pipefail

# Server login (kept out of Git): deploy/.deploy.env holds SSH_USER_HOST and SSH_PORT
CONF="$(cd "$(dirname "$0")" && pwd)/.deploy.env"
[ -f "$CONF" ] || { echo "Missing $CONF – create it with: SSH_USER_HOST=\"user@server-ip\" and SSH_PORT=\"65002\""; exit 1; }
# shellcheck disable=SC1090
. "$CONF"
REMOTE_APP="sullemani_app"     # relative to the server home folder

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
[ -f artisan ] || { echo "Run this from the Laravel project."; exit 1; }
[ -f public/build/manifest.json ] || { echo "public/build is missing."; exit 1; }

MODE="${1:-}"
CTL="$(mktemp -u /tmp/sullemani-ssh.XXXXXX)"
trap 'ssh -p "$SSH_PORT" -o ControlPath="$CTL" -O exit "$SSH_USER_HOST" >/dev/null 2>&1 || true' EXIT
SSH="ssh -p $SSH_PORT -o ControlPath=$CTL"

echo "==> Connecting (enter your SSH password if asked)..."
ssh -p "$SSH_PORT" -o ControlMaster=yes -o ControlPath="$CTL" -o ControlPersist=600 -o StrictHostKeyChecking=accept-new -fN "$SSH_USER_HOST"

$SSH "$SSH_USER_HOST" "mkdir -p ~/sullemani_upload && test -f ~/$REMOTE_APP/.env && command -v rsync >/dev/null" \
    || { echo "The server has no installed site or no rsync. Use: bash deploy/deploy.sh --update"; exit 1; }

# Helper scripts first (small)
rsync -rt -e "$SSH" deploy/server-update.sh deploy/server-publish.sh "$SSH_USER_HOST:sullemani_upload/"

if [ "$MODE" = "--rollback" ]; then
    $SSH -t "$SSH_USER_HOST" "bash ~/sullemani_upload/server-update.sh rollback"
    exit 0
fi

RSYNC_OPTS=(-rltz --delete --exclude-from="$ROOT/deploy/rsync-exclude.txt" -e "$SSH")

if [ "$MODE" = "--preview" ]; then
    echo "==> Files that would be uploaded / removed (nothing is changed):"
    rsync "${RSYNC_OPTS[@]}" -n -v "$ROOT/" "$SSH_USER_HOST:$REMOTE_APP/" | grep -vE '^(sending|sent |total size|building|created directory|\./$|$)' || true
    exit 0
fi

echo "==> Saving a rollback copy on the server..."
$SSH "$SSH_USER_HOST" "bash ~/sullemani_upload/server-update.sh before" >/dev/null

echo "==> Uploading changed files..."
rsync "${RSYNC_OPTS[@]}" -v "$ROOT/" "$SSH_USER_HOST:$REMOTE_APP/" | grep -vE '^(sending|building|created directory|\./$|$)' || true

$SSH -t "$SSH_USER_HOST" "bash ~/sullemani_upload/server-update.sh after"
echo
echo "==> Live. (If something looks wrong: bash deploy/update.sh --rollback)"
