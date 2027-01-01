#!/bin/sh
# Uploads site/ to the web root. It never deletes files there.
# SFTP_HOST, SFTP_USER, SFTP_PASS and SFTP_DIR come from the environment, or from .env if there is one.
# known_hosts has the server's key under the name 'website', and no other key is accepted.
set -eu
cd "$(dirname "$0")"
if [ -f .env ]; then set -a; . ./.env; set +a; fi
: "${SFTP_HOST:?}" "${SFTP_USER:?}" "${SFTP_PASS:?}" "${SFTP_DIR:?}"
export LFTP_PASSWORD="$SFTP_PASS"
lftp --env-password -u "$SFTP_USER" "sftp://$SFTP_HOST" -e "
set sftp:connect-program 'ssh -a -x -o UserKnownHostsFile=known_hosts -o HostKeyAlias=website -o StrictHostKeyChecking=yes -o HostKeyAlgorithms=ssh-ed25519'
set net:max-retries 2; set net:timeout 20; set cmd:fail-exit yes
mirror -R --verbose --no-perms --exclude-glob .DS_Store site $SFTP_DIR/www
bye"
