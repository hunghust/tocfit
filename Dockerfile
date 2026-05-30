FROM php:8.2-apache

# Cài đặt thư viện hệ thống cần thiết cho google/apiclient
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libcurl4-openssl-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Cài đặt các extension PHP cần thiết
RUN docker-php-ext-install mysqli pdo pdo_mysql zip curl

# Bật mod_rewrite cho Apache
RUN a2enmod rewrite

# Cài đặt Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Copy composer files trước để cache layer
COPY composer.json composer.lock /var/www/html/

# Cài đặt dependencies
RUN cd /var/www/html && composer install --no-dev --optimize-autoloader

# Copy toàn bộ source code
COPY . /var/www/html/

# Set quyền cho Apache
RUN chown -R www-data:www-data /var/www/html

# Mở port (Render sẽ tự gán PORT)
EXPOSE 80

# Cấu hình Apache để listen trên PORT từ env variable (Render yêu cầu)
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

CMD ["apache2-foreground"]
