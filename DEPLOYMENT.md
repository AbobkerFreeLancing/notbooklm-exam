# notbooklm-exam — Production Build & Deployment Guide

This document outlines the production build and deployment pipeline for **notbooklm-exam** — an interactive Google NotebookLM companion built with Laravel, Livewire, and Tailwind CSS for **exam preparation, target-language exam study, and modern technical terminology**.

---

## 1. Unified Production Build & Deploy Commands

### Linux / macOS / CI (`bash` — also available in `deploy.sh`)
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Windows PowerShell 5.1 (Laragon — also available in `deploy.ps1`)
> Note: Windows PowerShell 5.1 does not support `&&`. Run each command on a separate line or use `;`:
```powershell
composer install --no-dev --optimize-autoloader
npm ci; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }; npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 2. Server Requirements
- PHP `^8.3` with extensions: `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql` or `pdo_sqlite`, `tokenizer`, `xml`
- Composer `2.x`
- Node.js `>= 20` & npm (for compiling production Vite/Tailwind assets)
- SQLite, MySQL 8+, or PostgreSQL 15+

---

## 3. Environment Configuration
1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
2. Update production values in `.env`:
   ```dotenv
   APP_NAME="notbooklm-exam"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=notbooklm_exam
   DB_USERNAME=notbooklm_user
   DB_PASSWORD=strong_password
   ```
3. Generate the application key (first deploy only):
   ```bash
   php artisan key:generate --force
   ```

---

## 4. Optional Initial Curriculum Seeding & Storage Link
Seed the sample exam curriculum (`DatabaseCourseSeeder` — 3 modules, 6 lessons, 15 terms, 30 questions):
```bash
php artisan db:seed --class=DatabaseCourseSeeder --force
php artisan storage:link
```
> **Security Note:** Change or remove the seeded `test@example.com` account password immediately after initial verification in production.

---

## 5. Verification Checklist
- Verify `public/build/manifest.json`, `public/manifest.json`, and `public/sw.js` are served over HTTPS (required for Service Worker offline caching of `/glossary` and static assets).
- Verify permissions on `storage/` and `bootstrap/cache/` are writable by the web server user (`www-data` / `nginx`).
- Run tests and formatting checks in staging/CI before deploying:
  ```bash
  php artisan test
  php vendor/bin/pint --test
  ```

---

## 6. Android Mobile Build (NativePHP)
For packaging and running **DataLingo** on Android phones or emulators via **NativePHP** (`nativephp/mobile`), including Android SDK / `adb` / Windows 7-Zip prerequisites and `native:run android` / `native:package android` instructions, see [ANDROID_NATIVEPHP.md](ANDROID_NATIVEPHP.md).

<!-- CHECKPOINT id="ckpt_mxop7dg4_b864l7" time="2026-12-15T12:49:09.844Z" note="auto" fixes=0 questions=0 highlights=0 sections="" -->

<!-- CHECKPOINT id="ckpt_mxopk8ee_fp1ma3" time="2026-12-15T12:59:09.830Z" note="auto" fixes=0 questions=0 highlights=0 sections="" -->

<!-- CHECKPOINT id="ckpt_mxopx3d8_xhsha5" time="2026-12-15T13:09:09.836Z" note="auto" fixes=0 questions=0 highlights=0 sections="" -->

<!-- CHECKPOINT id="ckpt_mxoq9yby_sywwoq" time="2026-12-15T13:19:09.838Z" note="auto" fixes=0 questions=0 highlights=0 sections="" -->

<!-- CHECKPOINT id="ckpt_mxoqmtb6_eaxv62" time="2026-12-15T13:29:09.858Z" note="auto" fixes=0 questions=0 highlights=0 sections="" -->
