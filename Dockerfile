FROM php:8.2-apache

# 1. PostgreSQLの開発用ライブラリ(libpq-dev)を先にOSにインストールします
# (これにより libpq-fe.h が使えるようになります)
RUN apt-get update && apt-get install -y libpq-dev && rm -rf /var/lib/apt/lists/*

# 2. 必要なライブラリが揃ったので、PHPのPostgreSQLドライバをインストールします
RUN docker-php-ext-install pdo pdo_pgsql

# 3. アプリのファイルをサーバーにコピーします
COPY . /var/www/html/