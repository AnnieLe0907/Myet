
FROM php:8.3-apache

# Install PostgreSQL dependencies and PHP PDO driver
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
    libpq-dev \
    postgresql-client \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/* \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

# Copy backend files outside the public web directory
COPY app/ /var/www/app/

# Copy frontend and public PHP files
COPY public/ /var/www/html/

# Copy database initialization scripts
COPY schema.sql /app/schema.sql
COPY seed.sql /app/seed.sql

# Copy entrypoint
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Render port
ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
