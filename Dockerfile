# 1. PHP aur Apache ka official server download karo
FROM php:8.2-apache

# 2. Zaroori tools aur extensions install karo (zip, pdo_mysql)
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-install pdo_mysql zip
    
# 3. Apache URL Rewriting ko ON karo (Taake Laravel ke routes chal sakein)
RUN a2enmod rewrite

# 4. Apache ko batao ke website 'public' folder ke andar hai (Laravel ka asool)
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 5. Apne computer se poora code server par copy karo
COPY . /var/www/html/

# 6. Composer Install karo aur Laravel ke packages download karo
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install --no-dev --optimize-autoloader

# 7. Laravel ke folders ko write (save) karne ki permission do
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# 8. Server ko port 8000 par chalao (Koyeb ke liye)
RUN echo "Listen 8000" >> /etc/apache2/ports.conf
RUN sed -i 's/:80/:8000/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 8000