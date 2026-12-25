#!/bin/bash
# Asks for what only the owner knows, makes the passwords and writes .env. Run on the server; deploy.sh does it the first time.
set -e
cd "$(dirname "$0")"
[ -e .env ] && { echo ".env is already here, it is not touched"; exit 0; }
read -rp "Domain of the site, without https:// (example.com): " domain
[[ $domain =~ ^[A-Za-z0-9.-]+$ ]] || { echo "This is not a domain"; exit 1; }
read -rp "eBay App ID (Enter to skip): " ebay_id
read -rsp "eBay Cert ID (is not shown, Enter to skip): " ebay_secret
echo
umask 077
cat > .env.part <<ENV
SITE_ADDRESS=$domain
APP_NAME=BuildYourPC
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://$domain
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=computer_components
DB_USERNAME=computer_components
DB_PASSWORD=$(openssl rand -hex 24)
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
REGISTRATION=false
EBAY_CLIENT_ID=$ebay_id
EBAY_CLIENT_SECRET=$ebay_secret
ENV
mv .env.part .env
echo "Written .env"
