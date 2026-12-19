<?php

declare(strict_types=1);

namespace App\Db;

use PDO;
use Yiisoft\Db\Driver\Pdo\AbstractPdoDriver;

/**
 * Returns the PHP 8.5 driver-specific Pdo\Sqlite connection so callers can
 * use its non-deprecated createFunction() API (PDO::sqliteCreateFunction()
 * is deprecated since PHP 8.5). Mirrors Yiisoft\Db\Sqlite\Driver, which is
 * final and still builds a base PDO instance.
 */
final class SqliteDriver extends AbstractPdoDriver
{
    public function createConnection(): PDO
    {
        $this->attributes += [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        $this->attributes += [PDO::ATTR_STRINGIFY_FETCHES => true];

        return PDO::connect($this->dsn, $this->username, $this->password, $this->attributes);
    }

    public function getDriverName(): string
    {
        return 'sqlite';
    }
}
