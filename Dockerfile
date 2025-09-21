FROM php:8.2-apache

# 1. PostgreSQLの開発用ライブラリ(libpq-dev)を先にOSにインストール
RUN apt-get update && apt-get install -y libpq-dev && rm -rf /var/lib/apt/lists/*

# 2. PostgreSQLドライバをインストール
RUN docker-php-ext-install pdo pdo_pgsql

# 3. アプリのファイルをサーバーにコピー
COPY . /var/www/html/