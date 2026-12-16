#!/bin/sh
# Starts the app. Runs database migrations and adds demo data on the first start.
set -e
cd /var/www/app

if [ -z "$DATABASE_URL" ]; then
    # Zero-config demo mode: no external database given, so start MariaDB inside the container.
    # Good for a free demo deploy. Data (accounts, orders) is lost when the container restarts.
    echo "[entrypoint] DATABASE_URL is not set: starting the built-in MariaDB (demo mode)."
    mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
    if [ ! -d /var/lib/mysql/mysql ]; then
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null
    fi
    mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 \
        --innodb-buffer-pool-size=32M --performance-schema=OFF --max-connections=40 \
        --skip-name-resolve > /var/log/mariadb.log 2>&1 &
    for i in $(seq 1 30); do
        mariadb-admin ping --silent 2> /dev/null && break
        sleep 1
    done
    mariadb -uroot -e "CREATE DATABASE IF NOT EXISTS eneba CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
        CREATE USER IF NOT EXISTS 'eneba'@'127.0.0.1' IDENTIFIED BY 'eneba';
        GRANT ALL ON eneba.* TO 'eneba'@'127.0.0.1'; FLUSH PRIVILEGES;"
    export DATABASE_URL="mysql://eneba:eneba@127.0.0.1:3306/eneba?serverVersion=10.11.2-MariaDB&charset=utf8mb4"
fi

if [ -z "$APP_SECRET" ]; then
    export APP_SECRET="$(head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n')"
fi

# Wait for the database (managed databases can take a moment to accept connections,
# and a serverless database may need a few seconds to wake up).
DB_READY=0
for i in $(seq 1 30); do
    if php bin/console dbal:run-sql "SELECT 1" > /dev/null 2>&1; then
        DB_READY=1
        break
    fi
    echo "[entrypoint] waiting for the database ($i)..."
    sleep 2
done
if [ "$DB_READY" != "1" ]; then
    # Show the real reason once (wrong password, IP not allowed, TLS problem...). The password is not printed.
    echo "[entrypoint] the database is still not reachable. Last error:"
    php bin/console dbal:run-sql "SELECT 1" 2>&1 | grep -v '^\s*$' | head -n 8 || true
fi

# Create the database if the user is allowed to (managed services often give you only a user).
php bin/console doctrine:database:create --if-not-exists > /dev/null 2>&1 || true
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:seed --if-empty
php bin/console cache:clear
chown -R www-data:www-data var

exec "$@"
