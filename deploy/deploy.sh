#!/bin/bash
# Puts the current version on the server: deploy/deploy.sh user@server
# The image is built here, so the server needs only Docker and little memory.
set -euo pipefail
server=${1:?Usage: deploy/deploy.sh user@server}
folder=computer-components
cd "$(dirname "$0")"

if [ -n "$(git status --porcelain ..)" ]; then
    echo "There are changes that are not committed: commit them first, so that it is known what the server runs"
    exit 1
fi

echo "1/4 Building $(git log -1 --format='%h %s')"
docker build -q -t computer-components:latest --build-context scripts=. -f Dockerfile ../app/computer_components

echo "2/4 Sending it to $server"
ssh "$server" "mkdir -p $folder/thumbs $folder/backups/drive $folder/drive $folder/asks/request && chmod 700 $folder/backups $folder/drive"
# the code goes into the copies for Google Drive
git -C .. archive --format=tar.gz HEAD | ssh "$server" "cat > $folder/source.tar.gz.part && gzip -t $folder/source.tar.gz.part && mv $folder/source.tar.gz.part $folder/source.tar.gz"
tar -c compose.yml compose.edge.yml Caddyfile backup.sh drive.sh drive-setup.sh make-env.sh | ssh "$server" "tar -x --no-same-owner -C $folder"
ssh -t "$server" "bash $folder/make-env.sh"
# the version that works now stays as "previous", see README.md
ssh "$server" 'id=$(docker ps -q --filter label=com.docker.compose.project=computer-components --filter label=com.docker.compose.service=site --filter health=healthy)
    [ -z "$id" ] || docker tag "$(docker inspect -f "{{.Image}}" "$id")" computer-components:previous'
docker save computer-components:latest | gzip | ssh "$server" "gunzip | docker load"

echo "3/4 Updating the database"
ssh "$server" "cd $folder && docker compose up -d --wait db && docker compose run --rm -T backup once && docker compose run --rm -T site php artisan migrate --force"

echo "4/4 Starting"
ssh "$server" "cd $folder && docker compose up -d --wait --remove-orphans && docker compose up -d --no-deps --force-recreate backup drive && docker image prune -f --filter label=project=computer-components > /dev/null"
ssh "$server" "cd $folder"' && [ ! -s drive/rclone.conf ] || {
    echo "Last copy in Google Drive: $(cat asks/sent 2> /dev/null || echo none)"
    [ -n "$(find asks/sent -mmin -2880 2> /dev/null)" ] || echo "WARNING: none for two days, see docker compose logs drive backup"
}'
echo "Done"
