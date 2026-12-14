<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

// Functional tests need a fresh test database (<name>_test) with the demo data.
// Set SKIP_DB_SETUP=1 to run only unit tests without a database.
if (!getenv('SKIP_DB_SETUP')) {
    $console = 'php '.escapeshellarg(dirname(__DIR__).'/bin/console').' --env=test -q ';
    foreach ([
        'doctrine:database:create --if-not-exists',
        'doctrine:schema:drop --force --full-database',
        'doctrine:migrations:migrate --no-interaction',
        'app:seed',
    ] as $command) {
        passthru($console.$command, $code);
        if (0 !== $code) {
            fwrite(STDERR, "Test database setup failed at: {$command}\n");
            exit(1);
        }
    }
}
