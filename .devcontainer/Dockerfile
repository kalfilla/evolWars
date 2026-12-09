FROM php:8.3-cli-bookworm
RUN apt update && apt install -y --no-install-recommends \
    git curl unzip libpq-dev postgresql-client sudo ripgrep shellcheck openssl libicu-dev python3 \
    && docker-php-ext-install pdo_pgsql pgsql intl \
    && pecl install xdebug-3.3.2 && docker-php-ext-enable xdebug \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN useradd -m -s /bin/bash vscode \
    && echo 'vscode ALL=(ALL) NOPASSWD:ALL' > /etc/sudoers.d/vscode
COPY php.ini /usr/local/etc/php/conf.d/development.ini
WORKDIR /workspaces/evolWars
CMD ["sleep", "infinity"]
