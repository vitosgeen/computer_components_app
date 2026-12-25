#!/bin/sh
# Starts the site, or the command given instead of it. The settings are known only now, so they are cached here.
set -e
su www-data -s /bin/sh -c 'php artisan optimize' > /dev/null
exec "${@:-apache2-foreground}"
