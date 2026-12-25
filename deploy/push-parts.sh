#!/bin/bash
# Copies the parts and their small photos from this computer to the server: deploy/push-parts.sh user@server
# Accounts and saved builds of the server stay as they are. The site shows "back soon" for a minute or two.
set -euo pipefail
server=${1:?Usage: deploy/push-parts.sh user@server}
folder=computer-components
cd "$(dirname "$0")"
tables="manufacturers motherboard_categories motherboards motherboard_overviews motherboard_techspecs motherboard_supports
    cpus memories storage_devices coolers graphics_cards power_supplies pc_cases cpu_motherboard memory_motherboard motherboard_storage_device"
dump=$(mktemp)
trap 'rm -f "$dump"' EXIT

[ -n "$(ls -A ../app/computer_components/public/thumbs 2> /dev/null)" ] || { echo "No photos in public/thumbs: run this from the main folder of the project"; exit 1; }

echo "1/3 Reading the parts"
docker exec computer_components.app-db-container sh -c 'MYSQL_PWD=$MYSQL_PASSWORD exec mariadb-dump -u "$MYSQL_USER" --single-transaction --no-tablespaces "$MYSQL_DATABASE" '"$(echo $tables)" | gzip > "$dump"

echo "2/3 Sending the photos"
tar -c -C ../app/computer_components/public/thumbs . | ssh "$server" "tar -x --no-same-owner -C $folder/thumbs"

echo "3/3 Replacing the parts on the server"
scp -q "$dump" "$server:$folder/parts.sql.gz"
ssh "$server" "bash -s" <<REMOTE
# without < /dev/null docker would read the rest of these commands as its input
set -eEuo pipefail
cd $folder
docker compose run --rm -T backup once < /dev/null
trap 'echo "FAILED: the site stays closed. Run push-parts.sh again, or restore the last copy, see README.md"' ERR
docker compose exec -T site php artisan down --retry=60 < /dev/null
gunzip -c parts.sql.gz | docker compose exec -T db sh -c 'MYSQL_PWD=\$MARIADB_PASSWORD exec mariadb -u "\$MARIADB_USER" "\$MARIADB_DATABASE"'
docker compose exec -T site php artisan up < /dev/null
REMOTE
echo "Done"
