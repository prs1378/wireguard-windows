#!/bin/bash
set -e

cd /var/www/html

# The shared storage volume may be missing Laravel's skeleton directories
# (fresh volume / trimmed build context). Recreate them before any artisan
# call — a missing storage/framework/views makes view.compiled resolve to
# false and every cache command dies with "View path not found."
mkdir -p storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/framework/testing \
    storage/app/public storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

KEY_FILE=storage/app/app.key
VAPID_FILE=storage/app/vapid.json
MARKER=storage/app/.bootstrapped

# Web-push VAPID keys live beside the APP_KEY on the shared volume so every
# container (app, horizon, reverb, scheduler) signs pushes identically.
load_vapid() {
    if [ -z "$VAPID_PUBLIC_KEY" ] && [ -s "$VAPID_FILE" ]; then
        export VAPID_PUBLIC_KEY="$(php -r 'echo json_decode(file_get_contents("storage/app/vapid.json"))->publicKey;')"
        export VAPID_PRIVATE_KEY="$(php -r 'echo json_decode(file_get_contents("storage/app/vapid.json"))->privateKey;')"
        export VAPID_SUBJECT="${VAPID_SUBJECT:-mailto:admin@taskwork.local}"
    fi
}

# Only the main app container runs the bootstrap steps; sidecars
# (horizon / reverb / scheduler) wait for it instead of racing it.
if [ "${APP_BOOTSTRAP:-0}" = "1" ]; then
    rm -f "$MARKER"

    echo "[taskwork] waiting for database..."
    tries=0
    until php -r '
        $h = getenv("DB_HOST") ?: "mysql";
        $p = getenv("DB_PORT") ?: "3306";
        try { new PDO("mysql:host=$h;port=$p", getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 2]); exit(0); }
        catch (Throwable $e) { exit(1); }
    ' >/dev/null 2>&1; do
        tries=$((tries + 1))
        if [ "$tries" -gt 60 ]; then
            echo "[taskwork] database never became ready" >&2
            exit 1
        fi
        sleep 2
    done

    # The APP_KEY lives in the shared storage volume so it survives
    # container rebuilds and is identical across all app containers.
    if [ -z "$APP_KEY" ]; then
        if [ ! -s "$KEY_FILE" ]; then
            echo "[taskwork] generating APP_KEY..."
            php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
        fi
        export APP_KEY="$(cat "$KEY_FILE")"
    fi

    if [ ! -s "$VAPID_FILE" ]; then
        echo "[taskwork] generating web-push VAPID keys..."
        php -r 'require "vendor/autoload.php"; echo json_encode(Minishlink\WebPush\VAPID::createVapidKeys());' > "$VAPID_FILE"
    fi
    load_vapid

    php artisan storage:link >/dev/null 2>&1 || true
    php artisan migrate --force

    if [ "${SEED_DEMO:-0}" = "1" ] && [ ! -f storage/app/.seeded ]; then
        echo "[taskwork] seeding demo data..."
        php artisan db:seed --force
        touch storage/app/.seeded
    fi

    # Note: no route:cache — the app registers closure routes.
    php artisan config:cache
    php artisan view:cache

    touch "$MARKER"
else
    echo "[taskwork] waiting for app bootstrap..."
    tries=0
    until [ -f "$MARKER" ]; do
        tries=$((tries + 1))
        if [ "$tries" -gt 90 ]; then
            echo "[taskwork] app container never finished bootstrapping" >&2
            exit 1
        fi
        sleep 2
    done

    if [ -z "$APP_KEY" ] && [ -s "$KEY_FILE" ]; then
        export APP_KEY="$(cat "$KEY_FILE")"
    fi
    load_vapid
fi

exec "$@"
