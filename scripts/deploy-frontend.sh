#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/ojt-tracking-system/frontend}"

echo "Deploying frontend from: ${APP_DIR}"
cd "${APP_DIR}"

npm ci
npm run build

echo "Frontend deployment complete."
