<?php

declare(strict_types=1);

namespace App;

use function in_array;

use RuntimeException;

use function sprintf;

final class Environment
{
    public const DEV = 'dev';
    public const TEST = 'test';
    public const PROD = 'prod';

    public const ENVIRONMENTS = [
        self::DEV,
        self::TEST,
        self::PROD,
    ];

    /** @var array<string, mixed> */
    private static array $values = [];

    public static function prepare(): void
    {
        self::setEnvironment();
        // Debug is on by default only outside production.
        self::setBoolean('APP_DEBUG', self::$values['APP_ENV'] !== self::PROD);
        self::setString('DB_DRIVER', 'pgsql');
        self::setString('DB_HOST', '127.0.0.1');
        self::setString('DB_PORT', '5432');
        self::setString('DB_NAME', 'holybible');
        self::setString('DB_USER', 'postgres');
        // No built-in password: set DB_PASSWORD in the environment (.env).
        self::setString('DB_PASSWORD', '');
    }

    public static function appEnv(): string
    {
        /** @var non-empty-string */
        return self::$values['APP_ENV'];
    }

    public static function isDev(): bool
    {
        return self::appEnv() === self::DEV;
    }

    public static function isTest(): bool
    {
        return self::appEnv() === self::TEST;
    }

    public static function isProd(): bool
    {
        return self::appEnv() === self::PROD;
    }

    public static function appDebug(): bool
    {
        /** @var bool */
        return self::$values['APP_DEBUG'] ?? false;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$values[$key] ?? self::getRawValue($key) ?? $default;
    }

    private static function setEnvironment(): void
    {
        $environment = self::getRawValue('APP_ENV') ?: self::DEV;

        if (!in_array($environment, self::ENVIRONMENTS, true)) {
            throw new RuntimeException(
                sprintf(
                    'APP_ENV="%s" is invalid. Valid values are "%s".',
                    $environment,
                    implode('", "', self::ENVIRONMENTS),
                ),
            );
        }

        self::$values['APP_ENV'] = $environment;
    }

    private static function setBoolean(string $key, bool $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value === null
            ? $default
            : (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default);
    }

    private static function setString(string $key, string $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value ?? $default;
    }

    private static function getRawValue(string $key): ?string
    {
        $value = getenv($key, true);
        if ($value !== false) {
            return $value;
        }

        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        return isset($_ENV[$key]) ? (string) $_ENV[$key] : null;
    }
}
