FROM dunglas/frankenphp:1.14.3-php8.5-alpine

WORKDIR /app

# ---------------------------------------------------------
# System dependencies
# ---------------------------------------------------------

RUN apk add --no-cache \
    git \
    unzip \
    curl \
    bash \
    zsh

# ---------------------------------------------------------
# PHP extensions
# ---------------------------------------------------------

RUN install-php-extensions \
    pdo_mysql \
    intl \
    zip \
    bcmath \
    pcntl \
    mbstring \
    opcache \
    redis

# ---------------------------------------------------------
# Bun
# ---------------------------------------------------------

COPY --from=oven/bun:alpine \
    /usr/local/bin/bun /usr/local/bin/bun

# ---------------------------------------------------------
# Composer
# ---------------------------------------------------------

COPY --from=composer:2 \
    /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# ---------------------------------------------------------
# Bun dependencies
# ---------------------------------------------------------

COPY package.json ./

RUN bun install --frozen-lockfile

# ---------------------------------------------------------
# Application
# ---------------------------------------------------------

COPY . .

RUN mkdir -p storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && composer dump-autoload --optimize

# ---------------------------------------------------------
# FrankenPHP
# ---------------------------------------------------------

COPY docker/php/Caddyfile /etc/caddy/Caddyfile

EXPOSE 80 443 443/udp 5173

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
