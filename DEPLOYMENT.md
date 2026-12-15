# DataLingo — Production Deployment Guide

This document outlines the production deployment steps for the **DataLingo** interactive DBMS learning application (Laravel + Livewire + Tailwind CSS).

---

## 1. Server Requirements
- PHP `^8.3` with extensions: `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql` or `pdo_sqlite`, `tokenizer`, `xml`
- Composer `2.x`
- Node.js `>= 20` & npm (for compiling production Vite/Tailwind assets)
- SQLite, MySQL 8+, or PostgreSQL 15+

---

## 2. Environment Configuration
1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
2. Update production values in `.env`:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=datalingo
   DB_USERNAME=datalingo_user
   DB_PASSWORD=strong_password
   ```
3. Generate the application key (first deploy only):
   ```bash
   php artisan key:generate --force
   ```

---

## 3. Install Dependencies & Build Frontend Assets
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

---

## 4. Database Migrations & Initial Course Seeding
Run migrations safely in production:
```bash
php artisan migrate --force
```

Optionally seed the default DBMS curriculum (`DatabaseCourseSeeder` — 3 modules, 6 lessons, 15 terms, 30 questions):
```bash
php artisan db:seed --class=DatabaseCourseSeeder --force
```
> **Security Note:** Change or remove the seeded `test@example.com` account password immediately after initial verification in production.

---

## 5. Production Caching & Optimization
Run Laravel optimization caches after every deployment:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan storage:link
```

---

## 6. Verification Checklist
- Verify `public/build/manifest.json`, `public/manifest.json`, and `public/sw.js` are served over HTTPS (required for Service Worker offline caching of `/glossary` and static assets).
- Verify permissions on `storage/` and `bootstrap/cache/` are writable by the web server user (`www-data` / `nginx`).
- Run tests in staging/CI before deploying:
  ```bash
  php artisan test
  php vendor/bin/pint --test
  ```
