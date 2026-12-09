#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
config_dir="$HOME/.config/evolwars"
(umask 077; mkdir -p "$config_dir")
chmod 700 "$config_dir"
if [[ ! -f "$config_dir/v3.env" && ! -f .env ]]; then
    (umask 077
     sed -e "s/^APP_SECRET=$/APP_SECRET=$(openssl rand -hex 32)/" \
         -e "s|%kernel.project_dir%/config/jwt|$config_dir|g" .env.example > "$config_dir/v3.env")
fi

umask 077
composer install --no-interaction --prefer-dist
php bin/console cache:clear --no-interaction
php bin/console doctrine:database:create --if-not-exists --no-interaction
php bin/console lexik:jwt:generate-keypair --skip-if-exists --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction
