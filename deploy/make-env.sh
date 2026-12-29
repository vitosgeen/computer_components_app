#!/bin/bash
# Asks for what only the owner knows, makes the passwords and writes .env. Run on the server; deploy.sh does it the first time.
set -e
cd "$(dirname "$0")"
[ -e .env ] && { echo ".env is already here, it is not touched"; exit 0; }
read -rp "Domain of the site, without https:// (example.com): " domain
[[ $domain =~ ^[A-Za-z0-9.-]+$ ]] || { echo "This is not a domain"; exit 1; }
read -rp "Show the site in Google? (y/N): " google
robots=noindex
[[ $google == [yY]* ]] && robots=all
read -rp "eBay App ID (Enter to skip): " ebay_id
read -rsp "eBay Cert ID (is not shown, Enter to skip): " ebay_secret
echo
address=$domain
files=compose.yml
if docker network inspect edge > /dev/null 2>&1; then
    echo "This server has a common Caddy (the network \"edge\"): the site will stand behind it"
    address=:80
    files=compose.yml:compose.edge.yml
fi
umask 077
cat > .env.part <<ENV
COMPOSE_FILE=$files
SITE_ADDRESS=$address
ROBOTS=$robots
APP_NAME=BuildYourPC
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_URL=https://$domain
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=computer_components
DB_USERNAME=computer_components
DB_PASSWORD=$(head -c 24 /dev/urandom | od -An -tx1 | tr -d " \n")
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
REGISTRATION=false
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_ANALYTICS_ID=
CONTACT_EMAIL=
EBAY_CLIENT_ID=$ebay_id
EBAY_CLIENT_SECRET=$ebay_secret
ENV
mv .env.part .env
echo "Written .env"
