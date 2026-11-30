#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

BASE=""

for FILE in compose.yaml compose.yml docker-compose.yml docker-compose.yaml
do
    if [ -f "$FILE" ]; then
        BASE="$FILE"
        break
    fi
done

if [ -z "$BASE" ]; then
    echo "Nie znaleziono konfiguracji Docker Compose."
    exit 1
fi

sudo docker compose -f "$BASE" \
    run --rm --no-deps frontend npm run build

sudo docker compose -f "$BASE" stop frontend

sudo docker compose \
    -f "$BASE" \
    -f compose.production.yaml \
    up -d --build backend db frontend-production

echo "Gamevers: http://localhost:5173"
