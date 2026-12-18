FROM php:8.6-cli-alpine

RUN apk add --no-cache \
    git \
    unzip \
    libzip-dev \
    sqlite-dev \
    icu-dev \
    oniguruma-dev \
    nodejs \
    npm \
    && docker-php-ext-install pdo pdo_sqlite mbstring intl zip bcmath \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts

COPY package.json package-lock.json* ./
RUN npm ci

COPY . .

RUN php artisan package:discover --ansi

# Generate Wayfinder types (requires artisan + vendor), then build assets
RUN cp .env.example .env \
    && php artisan key:generate --force \
    && php artisan wayfinder:generate --with-form \
    && npm run build

RUN rm -f .env \
    && touch database/database.sqlite

EXPOSE 10000

CMD ["sh", "-c", "php artisan migrate --force && php artisan db:seed --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
