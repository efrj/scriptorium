<?php

declare(strict_types=1);

namespace App\Db;

use PDO;
use RuntimeException;
use Throwable;
use Yiisoft\Cache\ArrayCache;
use Yiisoft\Db\Cache\SchemaCache;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Mysql\Connection as MysqlConnection;
use Yiisoft\Db\Mysql\Driver as MysqlDriver;
use Yiisoft\Db\Pgsql\Connection as PgsqlConnection;
use Yiisoft\Db\Pgsql\Driver as PgsqlDriver;
use Yiisoft\Db\Sqlite\Connection as SqliteConnection;

/**
 * Builds the Yii DB connection from the `db` params array.
 *
 * PostgreSQL falls back to the local SQLite file only when explicitly
 * allowed (development), and the fallback is always logged — it never
 * happens silently.
 */
final class ConnectionFactory
{
    /**
     * @param array{driver: string, host: string, port: string, database: string,
     *     username: string, password: string, sqlitePath: string, allowSqliteFallback?: bool} $db
     */
    public static function create(array $db): ConnectionInterface
    {
        return match ($db['driver']) {
            'mysql' => self::mysql($db),
            'sqlite' => self::sqlite($db['sqlitePath']),
            'pgsql' => self::pgsql($db),
            default => throw new RuntimeException(sprintf('Unsupported DB_DRIVER "%s". Use pgsql, mysql or sqlite.', (string) $db['driver'])),
        };
    }

    /**
     * @param array{driver: string, host: string, port: string, database: string,
     *     username: string, password: string, sqlitePath: string, allowSqliteFallback?: bool} $db
     */
    private static function pgsql(array $db): ConnectionInterface
    {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $db['host'], $db['port'], $db['database']);
        $connection = new PgsqlConnection(
            new PgsqlDriver($dsn, (string) $db['username'], (string) $db['password'], self::attributes()),
            self::schemaCache(),
        );

        try {
            $connection->open();
        } catch (Throwable $e) {
            if (empty($db['allowSqliteFallback'])) {
                throw $e;
            }
            self::logFallbackOnce($e->getMessage(), (string) $db['sqlitePath']);
            return self::sqlite($db['sqlitePath']);
        }

        return $connection;
    }

    /**
     * The container is rebuilt on every request, so log the dev fallback at
     * most once an hour (marker file) instead of once per page view.
     */
    private static function logFallbackOnce(string $reason, string $sqlitePath): void
    {
        $marker = sys_get_temp_dir() . '/scriptorium-db-fallback.log';
        if (is_file($marker) && time() - (int) filemtime($marker) < 3600) {
            return;
        }

        error_log(sprintf(
            '[Scriptorium] PostgreSQL unavailable (%s); falling back to SQLite at %s. Set DB_DRIVER=sqlite to silence this.',
            $reason,
            $sqlitePath,
        ));
        @touch($marker);
    }

    /**
     * @param array{driver: string, host: string, port: string, database: string,
     *     username: string, password: string, sqlitePath: string, allowSqliteFallback?: bool} $db
     */
    private static function mysql(array $db): ConnectionInterface
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['database']);
        return new MysqlConnection(
            new MysqlDriver($dsn, (string) $db['username'], (string) $db['password'], self::attributes()),
            self::schemaCache(),
        );
    }

    private static function sqlite(string $path): ConnectionInterface
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException(sprintf('Cannot create SQLite directory "%s".', $dir));
        }

        return new SqliteConnection(
            new SqliteDriver('sqlite:' . $path, '', '', self::attributes()),
            self::schemaCache(),
        );
    }

    private static function schemaCache(): SchemaCache
    {
        return new SchemaCache(new ArrayCache());
    }

    /** @return array<int, mixed> */
    private static function attributes(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
    }
}
