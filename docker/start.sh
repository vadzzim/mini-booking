#!/bin/sh
# Container startup: prepare the SQLite database in the volume and start Laravel.
set -e

# Create an empty database file on the first start.
if [ ! -f /data/database.sqlite ]; then
    touch /data/database.sqlite
fi

# The key is created on the first start and kept in the volume next to the
# database: each installation gets its own key, and it survives re-creation.
if [ ! -s /data/app.key ]; then
    php artisan key:generate --show --no-ansi > /data/app.key
fi
sed -i "s|^APP_KEY=.*|APP_KEY=$(cat /data/app.key)|" .env

# Both commands are safe to repeat: migrate applies only new migrations,
# the seeder adds only missing slots and keeps bookings.
php artisan migrate --force
php artisan db:seed --force

exec php artisan serve --host=0.0.0.0 --port=8000
