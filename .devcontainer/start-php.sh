#!/usr/bin/env bash
set -euo pipefail

# Resolve paths independently of the working directory chosen by VS Code.
workspace="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
pids=()
# Invocado desde trap.
# shellcheck disable=SC2317
cleanup() {
    trap - EXIT INT TERM
    if ((${#pids[@]})); then
        kill "${pids[@]}" 2>/dev/null || true
        wait "${pids[@]}" 2>/dev/null || true
    fi
}
trap cleanup EXIT
trap 'exit 143' TERM
trap 'exit 130' INT

declare -A roots=(
    [8081]="$workspace/evolWars_v1"
    [8082]="$workspace/evolWars_v2"
    [8083]="$workspace/api-public"
)

if [[ ! -x "$workspace/node_modules/.bin/ng" ]]; then
    runuser -u vscode -- npm ci --prefix "$workspace"
fi
EVOLWARS_API_ORIGIN="http://127.0.0.1:8083" \
  runuser -u vscode -- npm run start --prefix "$workspace" -- --host 0.0.0.0 --port 8080 &
pids+=("$!")

for port in 8081 8082 8083; do
    (
        cd "${roots[$port]}"
        if [[ "$port" == 8083 ]]; then
            exec runuser -u vscode -- php -S "127.0.0.1:$port" -t . router.php
        fi
        if [[ "$port" == 8081 ]]; then
            export PGDATABASE="${PGDATABASE:-evolwars_legacy}"
        fi
        if [[ "$port" == 8082 ]]; then
            exec php -S "0.0.0.0:$port" -t . router.php
        fi
        exec php -S "0.0.0.0:$port" -t .
    ) &
    pids+=("$!")
done

EVOLWARS_CONTENT_DIR="${EVOLWARS_CONTENT_DIR:-$workspace/var/content}" \
  runuser -u vscode -- node "$workspace/scripts/serve-content.mjs" &
pids+=("$!")

# Stop the container if either server exits; never leave a silently broken port.
set +e
wait -n "${pids[@]}"
status=$?
set -e
if ((status == 0)); then status=1; fi
exit "$status"
