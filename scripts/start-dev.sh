#!/usr/bin/env bash
# Starts the Symfony API on :8000 and the React dev server on :5173.
# Open http://localhost:5173 . Press Ctrl+C to stop both.
set -euo pipefail
cd "$(dirname "$0")/.."

mkdir -p backend/var
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php > backend/var/api-server.log 2>&1 &
API_PID=$!
trap 'kill $API_PID 2> /dev/null || true' EXIT

echo "API:      http://127.0.0.1:8000/api/health   (log: backend/var/api-server.log)"
echo "Frontend: http://localhost:5173"
cd frontend && npm run dev
