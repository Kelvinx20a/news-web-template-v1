# Railway deployment

## Services

Create three Railway services in one project:

- App service from this repository.
- MySQL service.
- Redis service.

Reference service variables from App service:

```env
DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}
REDIS_CLIENT=predis
REDIS_URL=${{Redis.REDIS_URL}}
CACHE_STORE=database
CONTENT_CACHE_STORES=redis,database
```

`CONTENT_CACHE_STORES` uses Redis first and database as fallback. Keep `CACHE_STORE=database` until framework cache has been intentionally moved to Redis.

## Required app variables

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://your-generated-domain.up.railway.app
LOG_CHANNEL=stderr
SESSION_DRIVER=database
QUEUE_CONNECTION=sync
```

Generate `APP_KEY` locally with `php artisan key:generate --show`. Never commit `.env` or expose this value.

## Deploy settings

- Generate public domain only for App service.
- Use `/up` as healthcheck path.
- Keep Railway's Laravel startup process enabled; it runs migrations, `storage:link`, and optimization.
- Do not use Docker Compose; Railway does not support it.

## Upload persistence

Attach one volume to App service at:

```text
/app/storage/app/public
```

Without this volume, uploaded article media and ad images disappear after redeploy. Volume storage is not a backup; enable MySQL backups and plan object storage for larger media later.

## First deploy checks

1. Provision MySQL and Redis before deploying App.
2. Set all variables above.
3. Deploy App and inspect logs for migration success.
4. Confirm `/up` returns success.
5. Confirm `/storage/...` media URLs load.
6. Confirm public ads/video work when Redis is available.
7. Stop/restart Redis once and confirm public pages still work through database fallback.
