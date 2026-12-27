#!/bin/bash
# Saves the database every day, or at once: backup.sh once. A copy that failed is not kept, and the older ones are
# deleted only after a good one. Once a day, or by backup.sh pack, also packs the database with all that the site
# needs into one encrypted file, which drive.sh sends to Google Drive.
set -o pipefail
umask 077 # there are e-mails and password hashes in it
save() {
    file=/backups/$(date +%F-%H%M%S).sql.gz
    if MYSQL_PWD=$MARIADB_PASSWORD mariadb-dump -h db -u "$MARIADB_USER" --single-transaction --no-tablespaces \
        --ignore-table-data="$MARIADB_DATABASE.cache" --ignore-table-data="$MARIADB_DATABASE.sessions" "$MARIADB_DATABASE" | gzip > "$file.part"; then
        mv "$file.part" "$file"
        ls -t /backups/*.sql.gz | tail -n +8 | xargs -r rm --
        echo "Saved $file"
    else
        rm -f "$file.part"
        echo "The copy of the database FAILED"
        return 1
    fi
}
pack() {
    [ -s /site/backup-password ] || return 0 # drive-setup.sh has not been run
    save || return 1
    file=/backups/drive/$(date +%F-%H%M%S).tar.gz.enc
    mkdir -p /backups/drive
    latest=$(ls -t /backups/*.sql.gz | head -1)
    # .env has the keys of the site, source.tar.gz its code
    if tar -cz -C /backups "$(basename "$latest")" -C /site .env thumbs $(cd /site && ls source.tar.gz 2> /dev/null) \
        | openssl enc -aes-256-cbc -pbkdf2 -iter 600000 -salt -pass file:/site/backup-password -out "$file.part"; then
        mv "$file.part" "$file"
        ls -t /backups/drive/*.tar.gz.enc | tail -n +3 | xargs -r rm --
        echo "Packed $file"
    else
        rm -f "$file.part"
        echo "Packing the copy for Google Drive FAILED"
        return 1
    fi
}
case "${1:-}" in
    once) save; exit ;;
    pack) pack; exit ;;
esac
# asks every hour, so that a failed copy is made again soon and a restart does not make one more
while true; do
    if [ -s /site/backup-password ]; then
        [ -n "$(find /backups/drive -name '*.tar.gz.enc' -mmin -1410 2> /dev/null)" ] || pack
    else
        [ -n "$(find /backups -maxdepth 1 -name '*.sql.gz' -mmin -1410)" ] || save
    fi
    sleep 3600
done
