#!/bin/sh
# Sends the encrypted copies that backup.sh makes to Google Drive. Asks every hour, so what failed is sent later.
# Does nothing until drive-setup.sh has been run.
to=drive:${DRIVE_FOLDER:-site-backups}
keep=30d
send() {
    rclone copy /copies "$to" --include '*.tar.gz.enc' || return 1
    # old ones go only while new ones come, so that a broken backup does not empty the folder
    recent=$(rclone lsf "$to" --include '*.tar.gz.enc' --max-age "$keep") || return 1
    [ "$(echo "$recent" | grep -c .)" -ge 7 ] || return 0
    # not into the trash: it would keep deleted accounts for one month more
    rclone delete "$to" --include '*.tar.gz.enc' --min-age "$keep" --drive-use-trash=false
}
round() {
    [ -s /config/rclone/rclone.conf ] && [ -n "$(ls /copies/*.tar.gz.enc 2> /dev/null)" ] || return 0
    newest=$(ls -t /copies/*.tar.gz.enc | head -1)
    if send; then
        basename "$newest" > /config/rclone/last-sent
        touch -r "$newest" /config/rclone/last-sent # deploy.sh looks how old it is
    else
        echo "Sending the copy to Google Drive FAILED"
        return 1
    fi
}
[ "${1:-}" = once ] && { round; exit; }
while true; do
    round
    sleep 3600
done
