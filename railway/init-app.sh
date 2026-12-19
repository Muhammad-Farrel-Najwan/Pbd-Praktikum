#!/bin/bash
# Railway pre-deploy script for RedStock (Laravel).
# Run as: chmod +x ./railway/init-app.sh && sh ./railway/init-app.sh
set -e

php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
