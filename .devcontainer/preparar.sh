#!/usr/bin/env bash
# Prepara a demonstração com dados fictícios (GitHub Codespaces ou Dev Containers).
set -e
git config --global --add safe.directory "$PWD"
[ -f .env ] || cp .env.example .env
composer install --no-interaction --no-progress
touch database/database.sqlite
php artisan key:generate --force
php artisan migrate --seed --force
npm ci --no-audit --no-fund
npm run build
