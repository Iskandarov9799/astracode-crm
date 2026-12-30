<?php
namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/** SQLite'dagi LOWER() faqat lotin harflarini biladi; qidiruv kirillchada ham ishlashi uchun almashtiramiz. */
class UnicodeLowerMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            public function connect(#[\SensitiveParameter] array $params): Driver\Connection
            {
                $connection = parent::connect($params);
                $pdo = $connection->getNativeConnection();
                if ($pdo instanceof \PDO && $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                    $pdo->sqliteCreateFunction('LOWER', fn ($v) => $v === null ? null : mb_strtolower((string) $v), 1);
                }
                return $connection;
            }
        };
    }
}
