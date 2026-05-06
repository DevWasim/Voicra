#!/usr/bin/env bash
# ─── Voicra container entrypoint ───────────────────────────
# Runs first-boot bootstrap (config cache, migrations) only on
# the role that owns the database, controlled by env vars:
#   VOICRA_ROLE       = app | horizon | scheduler  (default: app)
#   VOICRA_RUN_MIGRATIONS = 1|0     (default: 1 for app role)
#   VOICRA_OPTIMIZE       = 1|0     (default: 1)
set -euo pipefail

ROLE="${VOICRA_ROLE:-app}"
cd /var/www

log() { printf '\e[36m[voicra:%s]\e[0m %s\n' "$ROLE" "$*"; }

# Wait for postgres + redis (no netcat needed — use PHP)
wait_for_db() {
  log "waiting for database…"
  for _ in {1..60}; do
    if php -r '
      $h=getenv("DB_HOST")?:"postgres"; $p=getenv("DB_PORT")?:5432;
      $f=@fsockopen($h,(int)$p,$e,$s,1); if($f){fclose($f); exit(0);} exit(1);
    '; then log "database reachable"; return; fi
    sleep 1
  done
  log "database not reachable — continuing anyway"
}
wait_for_redis() {
  log "waiting for redis…"
  for _ in {1..30}; do
    if php -r '
      $h=getenv("REDIS_HOST")?:"redis"; $p=getenv("REDIS_PORT")?:6379;
      $f=@fsockopen($h,(int)$p,$e,$s,1); if($f){fclose($f); exit(0);} exit(1);
    '; then log "redis reachable"; return; fi
    sleep 1
  done
}

wait_for_db
wait_for_redis

# Fix bootstrap/cache permissions (volume mount may have different owner)
chown -R www-data:www-data /var/www/bootstrap/cache 2>/dev/null || true

# Storage symlink (idempotent)
[ -L public/storage ] || php artisan storage:link --quiet || true

# Cache config / routes / views (skip if APP_DEBUG=true)
if [ "${VOICRA_OPTIMIZE:-1}" = "1" ] && [ "${APP_DEBUG:-false}" != "true" ]; then
  log "optimizing (config/route/view cache)…"
  php artisan config:cache --quiet || true
  php artisan route:cache  --quiet || true
  php artisan view:cache   --quiet || true
  php artisan event:cache  --quiet || true
fi

# Migrations (only the 'app' role runs them, to avoid races)
if [ "$ROLE" = "app" ] && [ "${VOICRA_RUN_MIGRATIONS:-1}" = "1" ]; then
  log "running migrations…"
  php artisan migrate --force --no-interaction
fi

# Horizon: terminate stale workers on container restart
if [ "$ROLE" = "horizon" ]; then
  php artisan horizon:terminate --quiet || true
fi

log "exec: $*"
exec "$@"
