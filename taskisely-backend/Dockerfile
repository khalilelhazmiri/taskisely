# Étape 1 : Utiliser l'image PHP 8.2 avec FPM
FROM php:8.2-fpm-alpine

# Étape 2 : Installer les dépendances système
RUN apk update && apk add --no-cache \
    bash \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    git \
    curl \
    zip \
    unzip \
    openssl

# Étape 3 : Installer les extensions PHP requises
RUN docker-php-ext-install \
    intl \
    mbstring \
    opcache \
    pdo_mysql \
    zip

# Étape 4 : Installer Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# **Nouvelle Étape** : Autoriser l'exécution des plugins en tant que root
ENV COMPOSER_ALLOW_SUPERUSER=1

# Étape 5 : Configurer le dossier de travail
WORKDIR /var/www/html

# Étape 6 : Copier les fichiers du projet
COPY . .

# Étape 7 : Installer les dépendances PHP
RUN composer install --no-interaction --optimize-autoloader

# Étape 8 : Ajuster les permissions
RUN chown -R www-data:www-data /var/www/html

# Étape 9 : Exposer le port (facultatif)
EXPOSE 9000

# Étape 10 : Démarrer PHP-FPM
CMD ["php-fpm"]
