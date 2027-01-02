#!/bin/sh
# Uploads site/ to the web root. It never deletes files there.
# `./deploy.sh docs` uploads docs/ to /docs/ instead, and deletes what isn't in it any more.
# SFTP_HOST, SFTP_USER, SFTP_PASS and SFTP_DIR come from the environment, or from .env if there is one.
# known_hosts has the server's key under the name 'website', and no other key is accepted.
set -eu
cd "$(dirname "$0")"
if [ -f .env ]; then set -a; . ./.env; set +a; fi
: "${SFTP_HOST:?}" "${SFTP_USER:?}" "${SFTP_PASS:?}" "${SFTP_DIR:?}"
case "${1:-}" in
  '') what="--exclude-glob .DS_Store site $SFTP_DIR/www" ;;
  docs) [ -f docs/index.html ] && [ -d docs/api ] || { echo "docs/ isn't complete" >&2; exit 1; }
    what="--parallel=6 --delete docs $SFTP_DIR/www/docs" ;;
  *) echo "there is no '$1'" >&2; exit 1 ;;
esac
export LFTP_PASSWORD="$SFTP_PASS"
lftp --env-password -u "$SFTP_USER" "sftp://$SFTP_HOST" -e "
set sftp:connect-program 'ssh -a -x -o UserKnownHostsFile=known_hosts -o HostKeyAlias=website -o StrictHostKeyChecking=yes -o HostKeyAlgorithms=ssh-ed25519'
set net:max-retries 2; set net:timeout 20; set cmd:fail-exit yes
mirror -R --verbose --no-perms $what
bye"
