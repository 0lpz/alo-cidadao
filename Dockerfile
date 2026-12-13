# Hospedagem na internet (Render): PHP 8.2 + Apache, o mesmo "par" do XAMPP.
FROM php:8.2-apache

# Extensões do PHP para falar com PostgreSQL (Supabase) e MySQL
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql pdo_mysql \
 && rm -rf /var/lib/apt/lists/*

# Aceita fotos maiores e deixa o Apache ler os arquivos .htaccess
RUN printf "post_max_size=12M\nupload_max_filesize=12M\nexpose_php=Off\n" > /usr/local/etc/php/conf.d/alo-cidadao.ini \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

COPY . /var/www/html/

# O Render diz em qual porta o site deve rodar (variável PORT)
CMD sed -i "s/Listen 80/Listen ${PORT:-80}/" /etc/apache2/ports.conf \
 && sed -i "s/:80>/:${PORT:-80}>/" /etc/apache2/sites-enabled/000-default.conf \
 && apache2-foreground
