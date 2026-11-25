FROM php:8.3-cli-alpine

# Install system dependencies & PostgreSQL development libraries
RUN apk add --no-cache \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    bash \
    git \
    curl

# Install and enable required PHP extensions
RUN docker-php-ext-install \
    pgsql \
    pdo_pgsql \
    intl \
    mbstring \
    zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 8080

CMD ["php", "spark", "serve", "--host", "0.0.0.0", "--port", "8080"]
