# syntax=docker/dockerfile:1

########## 1) PHP dependencies ##########
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# ext-pcntl (needed by horizon) lives in the runtime image, not in the
# composer build image — skip the platform check for it here.
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist --ignore-platform-req=ext-pcntl
COPY . .
RUN composer dump-autoload --optimize --no-dev

########## 2) Front-end build ##########
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# app.ts imports ziggy from vendor/, so the composer output must be present.
COPY --from=vendor /app/vendor ./vendor
# Vite inlines these at build time; keep them in sync with the reverb service.
ARG VITE_REVERB_APP_KEY=taskwork-key
ARG VITE_REVERB_HOST=
ARG VITE_REVERB_PORT=8081
ARG VITE_REVERB_SCHEME=http
ENV VITE_REVERB_APP_KEY=$VITE_REVERB_APP_KEY \
    VITE_REVERB_HOST=$VITE_REVERB_HOST \
    VITE_REVERB_PORT=$VITE_REVERB_PORT \
    VITE_REVERB_SCHEME=$VITE_REVERB_SCHEME
RUN npm run build

########## 3) Application runtime (php-fpm) ##########
FROM php:8.4-fpm-alpine AS app
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
# Only PHP-bundled extensions — no pecl downloads, so the build succeeds
# from networks where pecl.php.net is unreachable (redis goes through the
# pure-PHP predis client instead).
RUN install-php-extensions pdo_mysql bcmath pcntl zip opcache \
    && apk add --no-cache bash mysql-client

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/taskwork.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

########## 4) Web server ##########
FROM nginx:1.27-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
