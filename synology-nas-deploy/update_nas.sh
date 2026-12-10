#!/usr/bin/env bash

# Source user and system profiles before enabling nounset (-u), since /etc/profile may reference unset vars
[ -f /etc/profile ] && source /etc/profile 2>/dev/null || true
[ -f ~/.profile ] && source ~/.profile 2>/dev/null || true
[ -f ~/.bashrc ] && source ~/.bashrc 2>/dev/null || true

set -euo pipefail

# Ensure common Synology DSM package paths are available in non-interactive shells
export PATH="${PATH:+$PATH:}/usr/syno/bin:/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin:/var/packages/Git/target/bin:/var/packages/Git/target/usr/bin:/var/packages/ContainerManager/target/usr/bin:/var/packages/Docker/target/usr/bin"

BRANCH="${1:-${DEPLOY_BRANCH:-production}}"
REPO_URL="${DEPLOY_REPO_URL:-https://github.com/Chzek/fishing.git}"
APP_CONTAINER="${DEPLOY_APP_CONTAINER:-fishinglog_app}"
WEB_CONTAINER="${DEPLOY_WEB_CONTAINER:-fishinglog_web}"
WORKER_CONTAINER="${DEPLOY_WORKER_CONTAINER:-fishinglog_worker}"
SCHEDULER_CONTAINER="${DEPLOY_SCHEDULER_CONTAINER:-fishinglog_scheduler}"

echo "=================================================="
echo "    Synology NAS Application Update Script        "
echo "    Target branch: origin/${BRANCH}               "
echo "=================================================="

# Move to repository root directory
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
PROJECT_DIR="${DEPLOY_PROJECT_DIR:-$( cd "$SCRIPT_DIR/.." 2>/dev/null && pwd || echo "$SCRIPT_DIR" )}"
cd "$PROJECT_DIR"

# Locate git binary
GIT_BIN="git"
if ! command -v git >/dev/null 2>&1; then
    if [ -x "/var/packages/Git/target/bin/git" ]; then
        GIT_BIN="/var/packages/Git/target/bin/git"
    elif [ -x "/var/packages/Git/target/usr/bin/git" ]; then
        GIT_BIN="/var/packages/Git/target/usr/bin/git"
    elif [ -x "/usr/local/bin/git" ]; then
        GIT_BIN="/usr/local/bin/git"
    else
        echo "--> [Error] Git binary not found in PATH or Synology package directories." >&2
        echo "--> PATH is: $PATH" >&2
        exit 1
    fi
fi

"$GIT_BIN" config --global --add safe.directory "$PROJECT_DIR" 2>/dev/null || true

# Record previous commit SHA before updating (can also be provided by poll_nas_deploy.sh)
PREV_SHA="${DEPLOY_PREV_SHA:-}"
if [ -z "$PREV_SHA" ] && [ -d ".git" ]; then
    PREV_SHA="$("$GIT_BIN" rev-parse HEAD 2>/dev/null || true)"
fi

# 1. Pull latest changes from target branch (or initialize git repo if previously extracted from ZIP)
if [ ! -d ".git" ]; then
    echo "--> [Notice] .git directory missing. Initializing git repository..."
    "$GIT_BIN" init
    "$GIT_BIN" remote add origin "$REPO_URL" 2>/dev/null || "$GIT_BIN" remote set-url origin "$REPO_URL"
    echo "--> Fetching origin/${BRANCH}..."
    "$GIT_BIN" fetch --no-tags origin "$BRANCH"
    "$GIT_BIN" reset --hard "origin/${BRANCH}"
    "$GIT_BIN" checkout -B "$BRANCH" "origin/${BRANCH}" 2>/dev/null || true
else
    echo "--> Fetching and resetting to latest origin/${BRANCH} using ($GIT_BIN)..."
    "$GIT_BIN" fetch --no-tags origin "$BRANCH"
    "$GIT_BIN" reset --hard "origin/${BRANCH}"
fi

NEW_SHA="$("$GIT_BIN" rev-parse HEAD)"
echo "--> Active commit: ${NEW_SHA} (previous: ${PREV_SHA:-none})"

# 2. Detect infrastructure file changes before syncing NAS deployment configs to project root
NEEDS_COMPOSE_UP=0
NEEDS_APP_REBUILD=0
NEEDS_NGINX_RELOAD=0

if [ -n "$PREV_SHA" ] && [ "$PREV_SHA" != "$NEW_SHA" ]; then
    CHANGED_FILES="$("$GIT_BIN" diff --name-only "$PREV_SHA" "$NEW_SHA" 2>/dev/null || true)"
    if printf '%s\n' "$CHANGED_FILES" | grep -Eq '^synology-nas-deploy/docker-compose\.yml$'; then
        NEEDS_COMPOSE_UP=1
    fi
    if printf '%s\n' "$CHANGED_FILES" | grep -Eq '^synology-nas-deploy/Dockerfile(\.nas)?$'; then
        NEEDS_APP_REBUILD=1
    fi
    if printf '%s\n' "$CHANGED_FILES" | grep -Eq '^synology-nas-deploy/nginx\.conf$'; then
        NEEDS_NGINX_RELOAD=1
    fi
fi

# Also check whether root deployment files have drifted from synology-nas-deploy/
if [ -d "synology-nas-deploy" ]; then
    if [ -f "synology-nas-deploy/docker-compose.yml" ] && ! cmp -s "synology-nas-deploy/docker-compose.yml" "docker-compose.yml" 2>/dev/null; then
        NEEDS_COMPOSE_UP=1
    fi
    if [ -f "synology-nas-deploy/Dockerfile.nas" ] && ! cmp -s "synology-nas-deploy/Dockerfile.nas" "Dockerfile.nas" 2>/dev/null; then
        NEEDS_APP_REBUILD=1
    fi
    if [ -f "synology-nas-deploy/nginx.conf" ] && ! cmp -s "synology-nas-deploy/nginx.conf" "nginx.conf" 2>/dev/null; then
        NEEDS_NGINX_RELOAD=1
    fi

    echo "--> Syncing Synology NAS configurations to project root..."
    [ -f "synology-nas-deploy/docker-compose.yml" ] && cp "synology-nas-deploy/docker-compose.yml" "docker-compose.yml"
    [ -f "synology-nas-deploy/Dockerfile.nas" ] && cp "synology-nas-deploy/Dockerfile.nas" "Dockerfile.nas"
    [ -f "synology-nas-deploy/Dockerfile.nas" ] && cp "synology-nas-deploy/Dockerfile.nas" "Dockerfile"
    # Overwrite nginx.conf in-place to preserve the bind-mounted file inode inside fishinglog_web
    if [ -f "synology-nas-deploy/nginx.conf" ]; then
        cat "synology-nas-deploy/nginx.conf" > "nginx.conf"
    fi
fi

# Ensure .env file exists
if [ ! -f ".env" ] && [ -f "synology-nas-deploy/.env.nas" ]; then
    echo "--> Creating default .env from .env.nas template..."
    cp "synology-nas-deploy/.env.nas" ".env"
fi

# Determine docker and docker compose execution commands (direct or with passwordless sudo)
DOCKER_CMD=()
COMPOSE_CMD=()
if command -v docker >/dev/null 2>&1; then
    if docker ps >/dev/null 2>&1; then
        DOCKER_CMD=(docker)
    elif sudo -n docker ps >/dev/null 2>&1; then
        DOCKER_CMD=(sudo docker)
    fi
fi

if [ "${#DOCKER_CMD[@]}" -gt 0 ]; then
    if "${DOCKER_CMD[@]}" compose version >/dev/null 2>&1; then
        COMPOSE_CMD=("${DOCKER_CMD[@]}" compose)
    elif command -v docker-compose >/dev/null 2>&1; then
        if [ "${DOCKER_CMD[0]}" = "sudo" ]; then
            COMPOSE_CMD=(sudo docker-compose)
        else
            COMPOSE_CMD=(docker-compose)
        fi
    fi
fi

# Gracefully stop running containers through Synology Container Manager's Web API (synowebapi)
# before Docker Compose recreates them so DSM records an intentional stop instead of emailing
# false-positive "Container stopped unexpectedly" notifications.
graceful_stop_synology_containers() {
    local synowebapi_bin=""
    if command -v synowebapi >/dev/null 2>&1; then
        synowebapi_bin="$(command -v synowebapi)"
    elif [ -x "/usr/syno/bin/synowebapi" ]; then
        synowebapi_bin="/usr/syno/bin/synowebapi"
    else
        return 0
    fi

    local syno_cmd=("$synowebapi_bin")
    if [ "$(id -u)" -ne 0 ]; then
        if sudo -n "$synowebapi_bin" --help >/dev/null 2>&1; then
            syno_cmd=(sudo "$synowebapi_bin")
        else
            return 0
        fi
    fi

    local container
    for container in "$@"; do
        [ -z "$container" ] && continue
        if "${DOCKER_CMD[@]}" ps --format '{{.Names}}' | grep -qx "$container"; then
            echo "--> Gracefully stopping ${container} via Synology Container Manager API..."
            "${syno_cmd[@]}" --exec api=SYNO.Docker.Container version=1 method=stop "name=\"${container}\"" >/dev/null 2>&1 || true
            for _ in 1 2 3 4 5 6 7 8 9 10; do
                if ! "${DOCKER_CMD[@]}" ps --format '{{.Names}}' | grep -qx "$container"; then
                    break
                fi
                sleep 1
            done
        fi
    done
}

# 3. Rebuild/recreate containers if Dockerfile.nas or docker-compose.yml changed
if [ "$NEEDS_COMPOSE_UP" -eq 1 ] || [ "$NEEDS_APP_REBUILD" -eq 1 ]; then
    if [ "${#COMPOSE_CMD[@]}" -gt 0 ] && [ -f "docker-compose.yml" ]; then
        if [ "$NEEDS_COMPOSE_UP" -eq 1 ]; then
            echo "--> docker-compose.yml changed. Building updated image before graceful stop & reconcile..."
            "${COMPOSE_CMD[@]}" build
            graceful_stop_synology_containers "$WORKER_CONTAINER" "$SCHEDULER_CONTAINER" "$WEB_CONTAINER" "$APP_CONTAINER"
            "${COMPOSE_CMD[@]}" up -d --no-build
        else
            echo "--> Dockerfile.nas changed. Building app image before graceful stop & recreate (webserver/mysql untouched)..."
            "${COMPOSE_CMD[@]}" build app
            graceful_stop_synology_containers "$WORKER_CONTAINER" "$SCHEDULER_CONTAINER" "$APP_CONTAINER"
            "${COMPOSE_CMD[@]}" up -d --no-build --no-deps app
            # Recreate worker & scheduler containers on the newly built image if defined
            for svc in worker scheduler; do
                if "${COMPOSE_CMD[@]}" config --services 2>/dev/null | grep -qx "$svc"; then
                    "${COMPOSE_CMD[@]}" up -d --no-build --no-deps --force-recreate "$svc"
                fi
            done
        fi
        # Wait briefly for the app container to reach running state before executing Artisan/Composer
        for _ in 1 2 3 4 5 6 7 8 9 10; do
            if "${DOCKER_CMD[@]}" ps --format '{{.Names}}' | grep -qx "$APP_CONTAINER"; then
                break
            fi
            sleep 2
        done
    else
        echo "--> [Warning] Infrastructure files changed, but Docker Compose was not available to rebuild containers." >&2
    fi
fi

# 4. Reload Nginx if nginx.conf changed
if [ "$NEEDS_NGINX_RELOAD" -eq 1 ]; then
    if [ "${#DOCKER_CMD[@]}" -gt 0 ] && "${DOCKER_CMD[@]}" ps --format '{{.Names}}' | grep -qx "$WEB_CONTAINER"; then
        echo "--> nginx.conf changed. Validating and reloading Nginx inside ${WEB_CONTAINER}..."
        "${DOCKER_CMD[@]}" exec "$WEB_CONTAINER" nginx -t
        "${DOCKER_CMD[@]}" exec "$WEB_CONTAINER" nginx -s reload
    else
        echo "--> [Warning] nginx.conf changed, but ${WEB_CONTAINER} container is not running." >&2
    fi
fi

# 5. Execute Laravel optimization, backup, migration, queue restart, and permission hardening
if [ "${#DOCKER_CMD[@]}" -gt 0 ] && "${DOCKER_CMD[@]}" ps --format '{{.Names}}' | grep -qx "$APP_CONTAINER"; then
    echo "--> Installing / updating Composer dependencies inside ${APP_CONTAINER}..."
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" git config --global --add safe.directory /var/www/html 2>/dev/null || true
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" composer install --no-dev --optimize-autoloader --no-interaction

    echo "--> Clearing cached manifests and running pre-migration safety database backup..."
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan optimize:clear
    if ! "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan backup:run --only-db --disable-notifications; then
        echo "--> [Warning] Pre-migration database backup returned non-zero; proceeding with migration." >&2
    fi

    echo "--> Running database migrations and finalizing caches inside ${APP_CONTAINER}..."
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan migrate --force
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan storage:link 2>/dev/null || true
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan config:clear
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan route:clear
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan view:clear
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" php artisan queue:restart 2>/dev/null || true

    echo "--> Tightening permissions on storage and bootstrap/cache (www-data:www-data, 775/664)..."
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" find /var/www/html/storage /var/www/html/bootstrap/cache -type d -exec chmod 775 {} +
    "${DOCKER_CMD[@]}" exec "$APP_CONTAINER" find /var/www/html/storage /var/www/html/bootstrap/cache -type f -exec chmod 664 {} +
elif [ -f "artisan" ]; then
    if command -v composer >/dev/null 2>&1; then
        echo "--> Installing / updating Composer dependencies locally..."
        composer install --no-dev --optimize-autoloader --no-interaction
    fi
    echo "--> Running optimization commands in local environment..."
    php artisan optimize:clear
    echo "--> Creating pre-migration safety database backup..."
    if ! php artisan backup:run --only-db --disable-notifications; then
        echo "--> [Warning] Pre-migration database backup returned non-zero; proceeding with migration." >&2
    fi
    php artisan migrate --force
    php artisan storage:link 2>/dev/null || true
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    find storage bootstrap/cache -type d -exec chmod 775 {} + 2>/dev/null || true
    find storage bootstrap/cache -type f -exec chmod 664 {} + 2>/dev/null || true
else
    echo "--> [Warning] Neither ${APP_CONTAINER} container nor local artisan was found." >&2
fi

echo "=================================================="
echo "  UPDATE COMPLETE! Synology NAS is up to date.    "
echo "=================================================="
