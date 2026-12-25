#!/bin/bash
# Saves the database every day, or at once: backup.sh once. A copy that failed is not kept, and the older ones are
# deleted only after a good one.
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
[ "${1:-}" = once ] && { save; exit; }
while true; do
    save
    sleep 86400
done
