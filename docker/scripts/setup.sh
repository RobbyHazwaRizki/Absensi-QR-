#!/bin/sh
set -e

echo "==> [1/6] Installing Laravel 11..."
composer create-project laravel/laravel /app/backend --prefer-dist --no-interaction

echo "==> [2/6] Installing Laravel packages..."
cd /app/backend
composer require \
  inertiajs/inertia-laravel \
  tightenco/ziggy \
  maatwebsite/excel \
  barryvdh/laravel-dompdf \
  predis/predis \
  --no-interaction

echo "==> [3/6] Installing dev packages..."
composer require --dev \
  laravel/pint \
  pestphp/pest \
  pestphp/pest-plugin-laravel \
  --no-interaction

echo "==> [4/6] Installing Node dependencies..."
pnpm install \
  vue@3 \
  @inertiajs/vue3 \
  @vitejs/plugin-vue \
  pinia \
  @vueuse/core \
  axios \
  ziggy-js

pnpm install -D \
  typescript \
  vue-tsc \
  @types/node \
  eslint \
  @typescript-eslint/eslint-plugin \
  @typescript-eslint/parser \
  eslint-plugin-vue \
  tailwindcss \
  postcss \
  autoprefixer \
  @tailwindcss/forms \
  @tailwindcss/typography

echo "==> [5/6] Copying .env.example..."
cp .env.example .env

echo "==> [6/6] Done! Verify structure:"
ls -la /app/backend

echo ""
echo "==========================================="
echo " Setup selesai! Lanjutkan dengan:"
echo "   docker compose up -d --build"
echo "   docker compose exec app php artisan key:generate"
echo "   docker compose exec app php artisan migrate --seed"
echo "==========================================="
