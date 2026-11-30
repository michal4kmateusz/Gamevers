#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

sudo service docker start

bash scripts/start-production.sh

cloudflared tunnel --url http://localhost:5173
