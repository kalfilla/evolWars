FROM php:8.6-cli-bookworm

# Evitar preguntas interactivas durante la instalación
ENV DEBIAN_FRONTEND=noninteractive

# 0. Instalar Node.js para servir y construir la SPA en el Dev Container.
RUN curl -fsSL https://deb.nodesource.com/setup_24.x | bash - \
  && apt-get install -y --no-install-recommends nodejs \
  && node --version \
  && npm --version

# 1. Instalar dependencias del sistema (incluyendo ca-certificates y procps para Codex/VS Code)
RUN apt-get update && apt-get install -y --no-install-recommends \
  ca-certificates \
  curl \
  git \
  libicu-dev \
  libonig-dev \
  libpq-dev \
  libzip-dev \
  openssl \
  postgresql-client \
  procps \
  python3 \
  ripgrep \
  shellcheck \
  sudo \
  unzip \
  $PHPIZE_DEPS \
  && update-ca-certificates \
  # 2. Instalar extensiones PHP necesarias para Symfony + PostgreSQL
  && docker-php-ext-install -j"$(nproc)" \
  intl \
  mbstring \
  pdo_pgsql \
  pgsql \
  zip \
  # 3. Compilar e instalar Xdebug compatible con PHP 8.6
  && curl -fsSL https://github.com/xdebug/xdebug/archive/refs/tags/3.6.0alpha1.tar.gz -o /tmp/xdebug.tgz \
  && mkdir -p /tmp/xdebug && tar -xzf /tmp/xdebug.tgz -C /tmp/xdebug --strip-components=1 \
  && cd /tmp/xdebug && phpize && ./configure --enable-xdebug && make -j"$(nproc)" && make install \
  && docker-php-ext-enable xdebug \
  # 4. Limpieza para reducir el tamaño de la imagen
  && apt-get purge -y --auto-remove $PHPIZE_DEPS \
  && rm -rf /tmp/xdebug /tmp/xdebug.tgz /var/lib/apt/lists/*

# 5. Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# 6. Configurar usuario vscode y permisos del workspace
RUN useradd -m -s /bin/bash vscode \
  && echo 'vscode ALL=(ALL) NOPASSWD:ALL' > /etc/sudoers.d/vscode \
  && chmod 0440 /etc/sudoers.d/vscode \
  && mkdir -p /home/vscode/.vscode-server \
  && chown -R vscode:vscode /home/vscode/.vscode-server \
  && mkdir -p /workspaces/evolWars \
  && chown -R vscode:vscode /workspaces/evolWars

RUN mkdir -p /home/vscode/.codex \
  && chown -R vscode:vscode /home/vscode/.codex

# 7. Configuración personalizada de PHP
COPY php.ini /usr/local/etc/php/conf.d/development.ini

WORKDIR /workspaces/evolWars

# Volver a entorno interactivo por defecto
ENV DEBIAN_FRONTEND=dialog

CMD ["sleep", "infinity"]
