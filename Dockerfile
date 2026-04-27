# Usar imagen base de PHP 8.0 con Apache
FROM php:8.0-apache

# Instalar extensiones necesarias
RUN docker-php-ext-install pdo pdo_mysql

# Habilitar módulo rewrite para URLs limpias
RUN a2enmod rewrite

# Crear carpeta private fuera de DocumentRoot por seguridad
RUN mkdir -p /var/www/private

# Configurar Apache para servir desde /var/www/html
ENV APACHE_DOCUMENT_ROOT /var/www/html
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Configurar .htaccess para URL rewriting
RUN echo "<Directory /var/www/html>" > /etc/apache2/conf-available/rewrite.conf && \
    echo "    Options Indexes FollowSymLinks" >> /etc/apache2/conf-available/rewrite.conf && \
    echo "    AllowOverride All" >> /etc/apache2/conf-available/rewrite.conf && \
    echo "    Require all granted" >> /etc/apache2/conf-available/rewrite.conf && \
    echo "</Directory>" >> /etc/apache2/conf-available/rewrite.conf

RUN a2enconf rewrite

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=5s --retries=3 \
    CMD curl -f http://localhost/api/eventos.php || exit 1

EXPOSE 80
