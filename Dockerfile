FROM php:8.2-apache

# 1. 開発用ライブラリをインストール
RUN apt-get update && apt-get install -y libpq-dev && rm -rf /var/lib/apt/lists/*

# 2. ドライバをインストール
RUN docker-php-ext-install pdo pdo_pgsql

# 3. ★★★ この1行を追加します ★★★
# インストールしたドライバをPHP設定で有効化する
RUN docker-php-ext-enable pdo_pgsql

# 4. アプリのファイルをサーバーにコピー
COPY . /var/www/html/