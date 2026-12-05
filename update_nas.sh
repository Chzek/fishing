#!/usr/bin/env bash
set -euo pipefail

# Convenience wrapper delegating to the canonical Synology NAS deployment script.
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
exec bash "$SCRIPT_DIR/synology-nas-deploy/update_nas.sh" "$@"
