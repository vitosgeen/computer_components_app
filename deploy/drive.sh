#!/bin/sh
# Sends the encrypted copies that backup.sh makes to Google Drive: a new one within seconds, what failed an hour later.
# Does nothing until drive-setup.sh has been run. Tells the page /admin/backups how it went through the folder /asks.
to=drive:${DRIVE_FOLDER:-site-backups}
keep=30d
newest() {
    ls -t /copies/*.tar.gz.enc 2> /dev/null | head -1
}
send() {
    rclone copy /copies "$to" --include '*.tar.gz.enc' || return 1
    # old ones go only while new ones come, so that a broken backup does not empty the folder
    recent=$(rclone lsf "$to" --include '*.tar.gz.enc' --max-age "$keep") || return 1
    [ "$(echo "$recent" | grep -c .)" -ge 7 ] || return 0
    # not into the trash: it would keep deleted accounts for one month more
    rclone delete "$to" --include '*.tar.gz.enc' --min-age "$keep" --drive-use-trash=false
}
round() {
    [ -s /config/rclone/rclone.conf ] || { rm -f /asks/connected; return; }
    touch /asks/connected
    tried=$(newest)
    [ -n "$tried" ] || return
    if send; then
        basename "$tried" > /asks/sent.part
        touch -r "$tried" /asks/sent.part # deploy.sh looks how old it is
        mv /asks/sent.part /asks/sent
        rm -f /asks/not-sent
    else
        echo "The copy could not be sent to Google Drive." > /asks/not-sent
        echo "Sending the copy to Google Drive FAILED"
    fi
}
while true; do
    round
    for _ in $(seq 360); do
        sleep 10
        if [ -s /config/rclone/rclone.conf ]; then
            [ -e /asks/connected ] && [ "$(newest)" = "$tried" ] || round
        fi
    done
done
