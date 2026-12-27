# Production Deployment Guide

## Prerequisites
- PHP 8.3+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `intl`, `json`, `mbstring`, `openssl`, `pdo_pgsql` (or `pdo_mysql`), `sodium`, `tokenizer`, `xml`, `zip`
- Composer 2.x
- PostgreSQL 15+ (recommended) or MySQL 8+
- Redis (recommended for queues, cache, sessions, rate limiters)
- Supervisor or systemd for queue workers

## Production `.env` Checklist
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.yourdomain.com
FRONTEND_URL=https://app.yourdomain.com
CORS_ALLOWED_ORIGINS=https://app.yourdomain.com
SANCTUM_STATEFUL_DOMAINS=app.yourdomain.com
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
OTP_EXPOSE_IN_RESPONSE=false

DB_CONNECTION=pgsql
DB_HOST=...
DB_PORT=5432
DB_DATABASE=kartavya_crm
DB_USERNAME=...
DB_PASSWORD=...

QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
SECURE_FILES_DISK=s3
COMMUNICATION_SANDBOX=false
PAYMENT_SANDBOX_MODE=false
```

## Setup Commands
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # First deploy only; rotate seeded passwords immediately
php artisan config:cache
php artisan route:cache
php artisan event:cache
```

## Workers & Scheduler
- **Queue worker**: `php artisan queue:work --queue=default --tries=3 --timeout=90`
- **Scheduler cron**: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
  - Runs `kartavya:send-due-reminders` every 5 minutes.
  - Runs `kartavya:check-memberships --days=7` daily at 09:00.

## Backup & Monitoring
- Automate daily PostgreSQL/MySQL encrypted backups + S3 bucket versioning.
- Monitor failed jobs (`php artisan queue:failed`), `audit_logs`, and `payment_gateway_logs`.
- Terminate TLS at Nginx/Cloudflare/ALB and configure `TRUSTED_PROXIES` if behind a load balancer.
