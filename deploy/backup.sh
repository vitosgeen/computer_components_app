#!/bin/bash
# Saves the database every day, or at once: backup.sh once. A copy that failed is not kept, and the older ones are
# deleted only after a good one. Once a day, or by backup.sh pack, also packs the database with all that the site
# needs into one encrypted file, which drive.sh sends to Google Drive. The page /admin/backups asks for one more by the
# file "asked" in /asks/request, the only folder where the site may write, and reads in /asks how it went.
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
tell() { # tell FILE TEXT: the site runs as another user and must be able to read it
    echo "$2" > "/asks/$1.part" && chmod 644 "/asks/$1.part" && mv "/asks/$1.part" "/asks/$1"
}
pack() {
    [ -s /site/backup-password ] || return 0 # drive-setup.sh has not been run
    if save && seal; then
        tell packed "$(basename "$file")"
        rm -f /asks/not-made /asks/not-sent
        echo "Packed $file"
    else
        tell not-made "The copy could not be made."
        echo "Packing the copy for Google Drive FAILED"
        return 1
    fi
}
seal() {
    file=/backups/drive/$(date +%F-%H%M%S).tar.gz.enc
    mkdir -p /backups/drive
    # .env has the keys of the site, source.tar.gz its code
    if tar -cz -C /backups "$(cd /backups && ls -t ./*.sql.gz | head -1)" -C /site .env thumbs $(cd /site && ls source.tar.gz 2> /dev/null) \
        | openssl enc -aes-256-cbc -pbkdf2 -iter 600000 -salt -pass file:/site/backup-password -out "$file.part"; then
        mv "$file.part" "$file"
        ls -t /backups/drive/*.tar.gz.enc | tail -n +3 | xargs -r rm --
    else
        rm -f "$file.part"
        return 1
    fi
}
case "${1:-}" in
    once) save; exit ;;
esac
chmod 755 /asks /asks/request && chown 33:33 /asks/request # www-data of the site
while true; do
    # once an hour, so that a failed copy is made again soon and a restart does not make one more
    if [ -s /site/backup-password ]; then
        [ ! -e /asks/not-made ] && [ -n "$(find /backups/drive -name '*.tar.gz.enc' -mmin -1410 2> /dev/null)" ] || pack
    else
        [ -n "$(find /backups -maxdepth 1 -name '*.sql.gz' -mmin -1410)" ] || save
    fi
    for _ in $(seq 360); do
        if [ -f /asks/request/asked ]; then
            pack
            rm -f /asks/request/asked
        fi
        sleep 10
    done
done
