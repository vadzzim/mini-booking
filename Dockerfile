# Stage 1: build the frontend with Vite.
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: PHP with Laravel; the built frontend is copied from stage 1.
FROM php:8.3-cli-alpine

# pdo_sqlite is already in the official image; pcntl is required by laravel/pail
# (a dev dependency), unzip is used by Composer.
RUN apk add --no-cache unzip \
    && docker-php-ext-install pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
COPY --from=assets /app/public/build ./public/build

# The SQLite file lives in the volume mounted at /data. The path goes into .env,
# not ENV: `php artisan serve` does not pass container variables to the server.
# The key is generated per build: the app stores nothing encrypted with it,
# so a new key after a rebuild only resets sessions.
RUN cp .env.example .env \
    && echo "DB_DATABASE=/data/database.sqlite" >> .env \
    && composer dump-autoload --optimize \
    && php artisan key:generate \
    && mkdir -p /data

EXPOSE 8000

CMD ["sh", "docker/start.sh"]
