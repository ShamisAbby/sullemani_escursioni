#!/bin/bash
# Re-publishes the already installed site (no new upload). Run from the Mac:
#   bash /Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni/deploy/repair.sh
set -euo pipefail
# Server login (kept out of Git): deploy/.deploy.env holds SSH_USER_HOST and SSH_PORT
CONF="$(cd "$(dirname "$0")" && pwd)/.deploy.env"
[ -f "$CONF" ] || { echo "Missing $CONF – create it with: SSH_USER_HOST=\"user@server-ip\" and SSH_PORT=\"65002\""; exit 1; }
# shellcheck disable=SC1090
. "$CONF"
DIR="$(cd "$(dirname "$0")" && pwd)"
CTL="$(mktemp -u /tmp/sullemani-ssh.XXXXXX)"
trap 'ssh -p "$SSH_PORT" -o ControlPath="$CTL" -O exit "$SSH_USER_HOST" >/dev/null 2>&1 || true' EXIT
echo "Connecting (enter your SSH password)..."
ssh -p "$SSH_PORT" -o ControlMaster=yes -o ControlPath="$CTL" -o ControlPersist=300 -fN "$SSH_USER_HOST"
ssh -p "$SSH_PORT" -o ControlPath="$CTL" "$SSH_USER_HOST" 'mkdir -p ~/sullemani_upload'
scp -q -P "$SSH_PORT" -o ControlPath="$CTL" "$DIR/server-publish.sh" "$DIR/server-install.sh" "$SSH_USER_HOST:sullemani_upload/"
ssh -t -p "$SSH_PORT" -o ControlPath="$CTL" "$SSH_USER_HOST" 'bash ~/sullemani_upload/server-publish.sh'
