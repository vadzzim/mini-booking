#!/bin/sh
# Container startup: prepare the SQLite database in the volume and start Laravel.
set -e

# Create an empty database file on the first start.
if [ ! -f /data/database.sqlite ]; then
    touch /data/database.sqlite
fi

# Both commands are safe to repeat: migrate applies only new migrations,
# the seeder adds only missing slots and keeps bookings.
php artisan migrate --force
php artisan db:seed --force

exec php artisan serve --host=0.0.0.0 --port=8000
