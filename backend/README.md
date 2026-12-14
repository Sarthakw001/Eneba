# Backend (Symfony 7.4 + MariaDB)

See the main [README](../README.md) for the full picture.

```bash
composer install
php bin/console doctrine:migrations:migrate -n
php bin/console app:seed                 # demo data (deletes existing data)
php bin/console app:seed --if-empty      # only when the database is empty
php bin/console app:orders:expire        # free keys of unpaid orders (cron)
php -S 127.0.0.1:8000 -t public public/index.php
vendor/bin/phpunit
```

Settings are environment variables (defaults in `.env`, your own in `.env.local`):

| Variable | Meaning |
|---|---|
| `DATABASE_URL` | MariaDB connection |
| `DATABASE_SSL_CA` | Turns on TLS for the database (path to trusted certificates). Needed for MariaDB Cloud |
| `APP_SECRET` | Symfony secret |
| `APP_ENV` / `APP_DEBUG` | `dev` + `1` locally, `prod` + `0` on the server |
| `CORS_ALLOW_ORIGIN` | Regex of frontend origins allowed to call the API (only if the frontend is on another domain) |
