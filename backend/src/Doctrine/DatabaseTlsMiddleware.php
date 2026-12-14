<?php

namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Turns on TLS for the database connection when DATABASE_SSL_CA is set.
 *
 * Managed databases (for example MariaDB Cloud) only accept encrypted connections.
 * Set DATABASE_SSL_CA to a file with trusted certificates, e.g. the system list
 * /etc/ssl/certs/ca-certificates.crt, or the CA file your provider gives you.
 * Locally (no variable) nothing changes.
 *
 * DoctrineBundle finds this class by itself (Doctrine middlewares are autoconfigured).
 */
final class DatabaseTlsMiddleware implements Middleware
{
    public function __construct(
        #[Autowire('%env(default::DATABASE_SSL_CA)%')]
        private readonly ?string $caFile = null,
    ) {
    }

    public function wrap(Driver $driver): Driver
    {
        if (null === $this->caFile || '' === $this->caFile) {
            return $driver;
        }

        return new class($driver, $this->caFile) extends AbstractDriverMiddleware {
            public function __construct(Driver $wrapped, private readonly string $caFile)
            {
                parent::__construct($wrapped);
            }

            public function connect(#[\SensitiveParameter] array $params): Connection
            {
                // PHP 8.4+ has Pdo\Mysql::ATTR_*, older versions PDO::MYSQL_ATTR_*.
                $ca = \defined('Pdo\Mysql::ATTR_SSL_CA') ? \constant('Pdo\Mysql::ATTR_SSL_CA') : \PDO::MYSQL_ATTR_SSL_CA;
                $verify = \defined('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') ? \constant('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') : \PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;

                $params['driverOptions'][$ca] = $this->caFile;
                $params['driverOptions'][$verify] = true;

                return parent::connect($params);
            }
        };
    }
}
