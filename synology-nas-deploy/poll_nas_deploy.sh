#!/usr/bin/env bash

# Synology DSM Task Scheduler polling wrapper for Fishing Logbook
# Designed to run every 2-5 minutes as root (or docker-capable admin) with zero noisy output when unchanged.

# Source system profiles before enabling nounset (-u), since /etc/profile may reference unset vars
[ -f /etc/profile ] && source /etc/profile 2>/dev/null || true
[ -f ~/.profile ] && source ~/.profile 2>/dev/null || true

set -euo pipefail

# Ensure common Synology DSM package paths are available in non-interactive Task Scheduler runs
export PATH="${PATH:+$PATH:}/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin:/var/packages/Git/target/bin:/var/packages/Git/target/usr/bin:/var/packages/ContainerManager/target/usr/bin:/var/packages/Docker/target/usr/bin"

SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
PROJECT_DIR="${DEPLOY_PROJECT_DIR:-$( cd "$SCRIPT_DIR/.." 2>/dev/null && pwd || echo "$SCRIPT_DIR" )}"
UPDATE_SCRIPT="${DEPLOY_UPDATE_SCRIPT:-$SCRIPT_DIR/update_nas.sh}"
BRANCH="${1:-${DEPLOY_BRANCH:-production}}"

LOCK_BASE="${DEPLOY_LOCK_PATH:-/tmp/fishinglog-nas-deploy}"
LOCK_STALE_SECONDS="${DEPLOY_LOCK_STALE_SECONDS:-3600}"

LOG_FILE="${DEPLOY_LOG_FILE:-$PROJECT_DIR/storage/logs/nas-deploy.log}"
LOG_MAX_BYTES="${DEPLOY_LOG_MAX_BYTES:-5242880}" # 5 MiB per file
LOG_ROTATIONS="${DEPLOY_LOG_ROTATIONS:-3}"

timestamp() {
    date '+%Y-%m-%d %H:%M:%S %z'
}

rotate_log_if_needed() {
    local log_dir
    log_dir="$(dirname "$LOG_FILE")"
    mkdir -p "$log_dir"

    if [ -f "$LOG_FILE" ]; then
        local size
        size="$(wc -c < "$LOG_FILE" 2>/dev/null || echo 0)"
        if [ "${size:-0}" -ge "$LOG_MAX_BYTES" ]; then
            local i
            for (( i=LOG_ROTATIONS; i>=1; i-- )); do
                if [ "$i" -eq "$LOG_ROTATIONS" ]; then
                    rm -f "${LOG_FILE}.${i}"
                elif [ -f "${LOG_FILE}.${i}" ]; then
                    mv "${LOG_FILE}.${i}" "${LOG_FILE}.$((i + 1))"
                fi
            done
            mv "$LOG_FILE" "${LOG_FILE}.1"
        fi
    fi
}

log_line() {
    rotate_log_if_needed
    printf '[%s] %s\n' "$(timestamp)" "$*" >> "$LOG_FILE"
}

# Acquire exclusive non-blocking lock (prefers flock; falls back to atomic mkdir with stale-lock cleanup)
LOCK_MODE=""
LOCK_DIR="${LOCK_BASE}.lockdir"
LOCK_FILE="${LOCK_BASE}.lock"

cleanup_lock() {
    if [ "$LOCK_MODE" = "mkdir" ]; then
        rm -rf "$LOCK_DIR" 2>/dev/null || true
    elif [ "$LOCK_MODE" = "flock" ]; then
        exec 9>&- 2>/dev/null || true
    fi
}

acquire_lock() {
    if command -v flock >/dev/null 2>&1 && [ "${DEPLOY_FORCE_MKDIR_LOCK:-0}" != "1" ]; then
        exec 9>"$LOCK_FILE"
        if ! flock -n 9; then
            # Another scheduled run is already active; exit quietly
            exit 0
        fi
        printf '%s\n' "$$" >&9
        LOCK_MODE="flock"
        trap cleanup_lock EXIT INT TERM
        return 0
    fi

    # Atomic mkdir lock fallback with PID liveness & age-based stale cleanup
    if ! mkdir "$LOCK_DIR" 2>/dev/null; then
        local old_pid=""
        local is_stale=0
        if [ -f "$LOCK_DIR/pid" ]; then
            old_pid="$(cat "$LOCK_DIR/pid" 2>/dev/null || true)"
            if [ -n "$old_pid" ] && ! kill -0 "$old_pid" 2>/dev/null; then
                is_stale=1
            fi
        fi

        if [ "$is_stale" -eq 0 ] && [ -d "$LOCK_DIR" ]; then
            local now mtime age
            now="$(date +%s)"
            mtime="$(stat -c %Y "$LOCK_DIR" 2>/dev/null || stat -f %m "$LOCK_DIR" 2>/dev/null || echo "$now")"
            age=$((now - mtime))
            if [ "$age" -ge "$LOCK_STALE_SECONDS" ]; then
                is_stale=1
            fi
        fi

        if [ "$is_stale" -eq 1 ]; then
            rm -rf "$LOCK_DIR" 2>/dev/null || true
            if ! mkdir "$LOCK_DIR" 2>/dev/null; then
                exit 0
            fi
            log_line "[WARN] Cleared stale deployment lock (previous PID: ${old_pid:-unknown})."
        else
            exit 0
        fi
    fi

    printf '%s\n' "$$" > "$LOCK_DIR/pid"
    LOCK_MODE="mkdir"
    trap cleanup_lock EXIT INT TERM
}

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
        log_line "[ERROR] Git binary not found in PATH or Synology package directories."
        echo "Git binary not found in PATH ($PATH)" >&2
        exit 1
    fi
fi

acquire_lock

cd "$PROJECT_DIR"
"$GIT_BIN" config --global --add safe.directory "$PROJECT_DIR" 2>/dev/null || true

if [ ! -d ".git" ]; then
    log_line "[ERROR] ${PROJECT_DIR} is not a Git repository. Run update_nas.sh manually once to initialize."
    echo "Project directory ${PROJECT_DIR} is not a Git repository." >&2
    exit 1
fi

if ! FETCH_ERR="$("$GIT_BIN" fetch --no-tags --quiet origin "$BRANCH" 2>&1)"; then
    log_line "[ERROR] git fetch origin ${BRANCH} failed: ${FETCH_ERR}"
    echo "git fetch origin ${BRANCH} failed: ${FETCH_ERR}" >&2
    exit 1
fi

LOCAL_SHA="$("$GIT_BIN" rev-parse HEAD 2>/dev/null || true)"
REMOTE_SHA="$("$GIT_BIN" rev-parse "origin/${BRANCH}" 2>/dev/null || true)"

if [ -z "$REMOTE_SHA" ]; then
    log_line "[ERROR] Could not resolve origin/${BRANCH}."
    echo "Could not resolve origin/${BRANCH}." >&2
    exit 1
fi

# Silent exit when already up to date
if [ "$LOCAL_SHA" = "$REMOTE_SHA" ]; then
    exit 0
fi

COMMIT_SUBJECT="$("$GIT_BIN" log -1 --format='%h %s' "$REMOTE_SHA" 2>/dev/null || echo "$REMOTE_SHA")"
log_line "=================================================="
log_line "[START] New commit detected on origin/${BRANCH}: ${COMMIT_SUBJECT}"
log_line "[INFO] Transition: ${LOCAL_SHA:-none} -> ${REMOTE_SHA}"

DEPLOY_RC=0
DEPLOY_PREV_SHA="$LOCAL_SHA" \
DEPLOY_PROJECT_DIR="$PROJECT_DIR" \
bash "$UPDATE_SCRIPT" "$BRANCH" 9>&- 2>&1 | while IFS= read -r line || [ -n "$line" ]; do
    printf '[%s] %s\n' "$(timestamp)" "$line" >> "$LOG_FILE"
done || DEPLOY_RC=$?

if [ "$DEPLOY_RC" -ne 0 ]; then
    log_line "[ERROR] Deployment FAILED (exit code ${DEPLOY_RC}) for commit ${REMOTE_SHA} (previous: ${LOCAL_SHA:-none})."
    echo "Fishing Logbook NAS deploy FAILED (exit code ${DEPLOY_RC}) for ${REMOTE_SHA}. Inspect ${LOG_FILE}." >&2
    exit "$DEPLOY_RC"
fi

log_line "[SUCCESS] Deployed commit ${REMOTE_SHA} cleanly."
exit 0
