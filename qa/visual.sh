#!/usr/bin/env bash
# Run visual regression inside the official Playwright Docker image, so baselines
# render with the same fonts on every machine (macOS and Linux differ).
# Usage: LP_PATH=/toronto-king-st/ qa/visual.sh [--update-snapshots]
set -euo pipefail

cd "$(dirname "$0")/.."
PW_VERSION=$(node -p "require('@playwright/test/package.json').version")
BASE_URL="${BASE_URL:-https://flexdesk.local}"
HOST=$(echo "$BASE_URL" | sed -E 's#^https?://([^/:]+).*#\1#')

# --add-host maps the local site's hostname to the Mac host, where LocalWP's router runs.
docker run --rm --ipc=host \
  --add-host="$HOST:host-gateway" \
  -v "$PWD":/work -w /work \
  -e BASE_URL="$BASE_URL" -e LP_PATH="${LP_PATH:-/}" \
  "mcr.microsoft.com/playwright:v${PW_VERSION}-noble" \
  npx playwright test --project=visual "$@"
