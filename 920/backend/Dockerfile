# 构建阶段 - 安装依赖 (虽然是原生 PHP，但我们需要确保扩展可用)
FROM docker.m.daocloud.io/library/php:8.2-apache

# 替换 apt 源为阿里云镜像
RUN sed -i 's/deb.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list.d/debian.sources || sed -i 's/deb.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list

# 安装 SQLite PDO 扩展
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# 启用 Apache mod_rewrite
RUN a2enmod rewrite

# 设置工作目录
WORKDIR /app

# 复制项目文件
COPY . /app/

# 设置 Apache DocumentRoot 为 public 目录
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 配置 Apache 允许 .htaccess 覆盖
RUN echo '<Directory /var/www/html/public>\n\
    AllowOverride All\n\
</Directory>' > /etc/apache2/conf-available/override.conf \
    && a2enconf override

# 创建数据目录并设置权限
RUN mkdir -p /app/data && chown -R www-data:www-data /app/data

# 设置环境变量
ENV DB_PATH=/app/data/phonebook.db

# 暴露端口
EXPOSE 80

# 启动 Apache
CMD ["apache2-foreground"]
