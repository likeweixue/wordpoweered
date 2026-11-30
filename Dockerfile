FROM php:8.2-apache

# 安装所需 PHP 扩展
RUN docker-php-ext-install pdo_mysql mysqli

# 启用 Apache rewrite 模块（前台伪静态需要）
RUN a2enmod rewrite

# DocumentRoot 保持指向项目根目录 /var/www/html（前台在 public/，后台在 admin/）

# 允许 .htaccess 覆盖（伪静态规则）
RUN sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
