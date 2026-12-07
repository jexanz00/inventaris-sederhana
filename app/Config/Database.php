<?php

declare(strict_types=1);

namespace App\Config;

use App\Core\Env;

final class Database
{
    public const string HOST = '127.0.0.1';
    public const int PORT = 3306;
    public const string NAME = 'db_inventaris';
    public const string USER = 'root';
    public const string PASS = '';
    public const string CHARSET = 'utf8mb4';

    public static function host(): string
    {
        return Env::get('DB_HOST', self::HOST);
    }

    public static function port(): int
    {
        return (int) Env::get('DB_PORT', (string) self::PORT);
    }

    public static function name(): string
    {
        return Env::get('DB_NAME', self::NAME);
    }

    public static function user(): string
    {
        return Env::get('DB_USER', self::USER);
    }

    public static function pass(): string
    {
        return Env::get('DB_PASS', self::PASS);
    }
}