#!/bin/bash
# Connects the daily copies to Google Drive. Run once from your own computer, the tunnel lets the browser there answer Google:
#   ssh -t -L 53682:localhost:53682 user@server 'bash computer-components/drive-setup.sh'
set -euo pipefail
cd "$(dirname "$0")"
umask 077
mkdir -p drive backups/drive
if [ -s drive/rclone.conf ]; then
    read -rp "Google Drive is connected already. Connect it anew? (y/N): " again
    [[ $again == [yY]* ]] || exit 0
fi
read -rp "Client ID of the type Desktop app: " id
read -rsp "Client secret (is not shown): " secret
echo
[[ $id == *.apps.googleusercontent.com && $id$secret != *[[:space:]]* && -n $secret ]] || { echo "This does not look like a client ID and its secret"; exit 1; }
# with this scope rclone sees only the files it has made itself, not the rest of the drive
new=$(mktemp -d ./drive/new.XXXXXX)
trap 'rm -rf "$new"' EXIT
printf '[drive]\ntype = drive\nscope = drive.file\nclient_id = %s\nclient_secret = %s\n' "$id" "$secret" > "$new/rclone.conf"
echo
echo "Open the address that starts with http://127.0.0.1:53682 in the browser of your computer and allow the access."
docker run --rm -it --network host -v "$PWD/$new:/config/rclone" rclone/rclone:1 config reconnect drive: --auto-confirm
docker run --rm -v "$PWD/$new:/config/rclone" rclone/rclone:1 lsd drive: > /dev/null || { echo "Google Drive did not answer, nothing is changed"; exit 1; }
mv "$new/rclone.conf" drive/rclone.conf

if [ ! -s backup-password ]; then
    head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n' > backup-password.part
    mv backup-password.part backup-password
fi
echo
echo "The copies are encrypted with this password. WITHOUT IT THEY CANNOT BE OPENED, and if the server is lost, so is this file:"
echo
echo "    $(cat backup-password)"
echo
read -rp "Save it in your password manager, then press Enter. "
clear
echo "Making the first copy and sending it, about a minute"
# the running services do it, as after the button in the admin panel
docker compose exec -T backup sh -c 'rm -f /asks/not-made /asks/not-sent /asks/sent; touch /asks/request/asked' < /dev/null
for _ in $(seq 60); do
    sleep 5
    for f in asks/not-made asks/not-sent; do [ ! -e $f ] || { cat $f; break 2; }; done
    [ ! -e asks/request/asked ] && [ -e asks/sent ] && [ "$(cat asks/sent)" = "$(cat asks/packed)" ] && { echo "Sent: $(cat asks/sent)"; exit 0; }
done
echo "The copy has not been sent. See: docker compose logs --tail 30 backup drive"
exit 1
