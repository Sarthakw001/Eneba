#!/usr/bin/env bash
# One-time setup on a Mac: installs PHP, Composer, MariaDB and Node with Homebrew,
# creates the database, installs packages and loads the demo data.
# Safe to run again.
set -euo pipefail
cd "$(dirname "$0")/.."

if ! command -v brew > /dev/null; then
    echo "Homebrew is missing. Install it first: https://brew.sh"
    exit 1
fi

echo "==> Installing tools (skipped if already installed)"
for pkg in php composer mariadb node; do
    brew list "$pkg" > /dev/null 2>&1 || brew install "$pkg"
done

echo "==> Starting MariaDB"
brew services start mariadb > /dev/null || true
for i in $(seq 1 20); do
    mariadb-admin ping > /dev/null 2>&1 && break
    sleep 1
done

echo "==> Creating databases and the 'eneba' user"
SQL="CREATE DATABASE IF NOT EXISTS eneba CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'eneba'@'localhost' IDENTIFIED BY 'eneba';
CREATE USER IF NOT EXISTS 'eneba'@'127.0.0.1' IDENTIFIED BY 'eneba';
GRANT ALL ON eneba.* TO 'eneba'@'localhost';
GRANT ALL ON eneba_test.* TO 'eneba'@'localhost';
GRANT ALL ON eneba.* TO 'eneba'@'127.0.0.1';
GRANT ALL ON eneba_test.* TO 'eneba'@'127.0.0.1';
FLUSH PRIVILEGES;"
# Homebrew's MariaDB lets your Mac user in without a password; if not, try as root with sudo.
mariadb -e "$SQL" 2> /dev/null || sudo mariadb -e "$SQL"

echo "==> Backend: PHP packages, tables, demo data"
(
    cd backend
    composer install --no-interaction
    php bin/console doctrine:migrations:migrate --no-interaction
    php bin/console app:seed
)

echo "==> Frontend: npm packages"
(cd frontend && npm install)

echo
echo "Done. Start the app with:  ./scripts/start-dev.sh"
