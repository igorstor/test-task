FROM php:8.4-fpm

ARG user
ARG uid

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libzip-dev \
    cron \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions + MongoDB
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb

# Get latest Composer
COPY --from=composer /usr/bin/composer /usr/bin/composer

# Create system user
RUN useradd -G www-data,root -u $uid -d /home/$user $user \
    && mkdir -p /home/$user/.composer \
    && chown -R $user:$user /home/$user

# Extra permissions for cron
RUN chmod gu+rw /var/run \
    && chmod gu+s /usr/sbin/cron

WORKDIR /var/www
USER $user
