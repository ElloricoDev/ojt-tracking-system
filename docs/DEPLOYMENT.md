# Deployment Guide (Production)

This guide deploys:

- `frontend/` as static Vue files through Nginx.
- `backend/` as Laravel API through Nginx + PHP-FPM.
- MySQL database.
- Laravel queue worker and scheduler through `systemd`.

## 1) Server Requirements

- Ubuntu 22.04+ (or equivalent Linux distro)
- PHP 8.2+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- Composer 2+
- Node.js 20+ and npm
- Nginx
- MySQL 8+

## 2) Suggested Domain Layout

- Frontend: `https://app.your-domain.com`
- API: `https://api.your-domain.com`

## 3) Backend Deployment

Clone project on server (example path):

```bash
sudo mkdir -p /var/www/ojt-tracking-system
sudo chown -R $USER:$USER /var/www/ojt-tracking-system
cd /var/www/ojt-tracking-system
git clone <your-repo-url> .
```

Set backend env:

```bash
cd backend
cp .env.example .env
```

Set required values in `backend/.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.your-domain.com
FRONTEND_APP_URL=https://app.your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ojt_tracking_system
DB_USERNAME=ojt_user
DB_PASSWORD=strong_password_here

FRONTEND_URLS=https://app.your-domain.com
SANCTUM_STATEFUL_DOMAINS=app.your-domain.com
SESSION_DOMAIN=.your-domain.com
```

Run backend install/deploy:

```bash
cd /var/www/ojt-tracking-system/backend
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Permissions:

```bash
sudo chown -R www-data:www-data /var/www/ojt-tracking-system/backend/storage /var/www/ojt-tracking-system/backend/bootstrap/cache
sudo chmod -R 775 /var/www/ojt-tracking-system/backend/storage /var/www/ojt-tracking-system/backend/bootstrap/cache
```

## 4) Frontend Deployment

Set frontend env:

```bash
cd /var/www/ojt-tracking-system/frontend
cp .env.example .env.production
```

Use API URL:

```env
VITE_API_URL=https://api.your-domain.com/api
```

Build frontend:

```bash
npm ci
npm run build
```

## 5) Nginx Setup

Use the templates in:

- `deploy/nginx/ojt-app.conf`
- `deploy/nginx/ojt-api.conf`

Install them:

```bash
sudo cp /var/www/ojt-tracking-system/deploy/nginx/ojt-app.conf /etc/nginx/sites-available/ojt-app.conf
sudo cp /var/www/ojt-tracking-system/deploy/nginx/ojt-api.conf /etc/nginx/sites-available/ojt-api.conf
sudo ln -s /etc/nginx/sites-available/ojt-app.conf /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/ojt-api.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

Then issue SSL certificates (recommended with Certbot).

## 6) Queue Worker + Scheduler

Use service templates in:

- `deploy/systemd/ojt-queue.service`
- `deploy/systemd/ojt-scheduler.service`

Install:

```bash
sudo cp /var/www/ojt-tracking-system/deploy/systemd/ojt-queue.service /etc/systemd/system/
sudo cp /var/www/ojt-tracking-system/deploy/systemd/ojt-scheduler.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now ojt-queue
sudo systemctl enable --now ojt-scheduler
sudo systemctl status ojt-queue
sudo systemctl status ojt-scheduler
```

## 7) One-Command Deploy Scripts

Use:

- `scripts/deploy-backend.sh`
- `scripts/deploy-frontend.sh`

```bash
cd /var/www/ojt-tracking-system
chmod +x scripts/deploy-backend.sh scripts/deploy-frontend.sh
bash scripts/deploy-backend.sh
bash scripts/deploy-frontend.sh
```

## 8) Post-Deploy Verification

1. Frontend loads:
   - `https://app.your-domain.com`
2. API login endpoint responds:
   - `POST https://api.your-domain.com/api/login`
3. Login works for seeded admin account.
4. Create DTR time-in/time-out from student account.
5. Verify attachments are accessible from `https://api.your-domain.com/storage/...` links.

## 9) Troubleshooting

- CORS errors:
  - Ensure `FRONTEND_URLS` includes exact frontend domain (with `https://`).
  - Run: `php artisan config:clear && php artisan config:cache`
- 403/419 auth issues:
  - Ensure correct `APP_URL`, `SESSION_DOMAIN`, and Sanctum stateful domains.
- 500 errors:
  - Check logs: `tail -f backend/storage/logs/laravel.log`
- Queue notifications not sending:
  - Check `ojt-queue` service status and logs with `journalctl -u ojt-queue -f`.
