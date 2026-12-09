FROM php:8.2-apache

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get upgrade -y \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_mysql
