FROM php:8.2-apache

# 1. 開発用ライブラリをインストール
RUN apt-get update && apt-get install -y libpq-dev && rm -rf /var/lib/apt/lists/*

# 2. ドライバをインストール
RUN docker-php-ext-install pdo pdo_pgsql

# 3. ドライバを有効化
RUN docker-php-ext-enable pdo_pgsql

# 4. ★★★ この1行を追加します ★★★
# OSの設定を変更し、IPv4 (::ffff:0:0/96) を IPv6 よりも優先する
RUN echo "precedence ::ffff:0:0/96  100" >> /etc/gai.conf

# 5. アプリのファイルをサーバーにコピー
COPY . /var/www/html/
