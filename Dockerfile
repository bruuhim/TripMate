# Base image: PHP 8.3 with the Apache web server
FROM php:8.3-apache

# Install the driver that lets PHP connect to PostgreSQL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
