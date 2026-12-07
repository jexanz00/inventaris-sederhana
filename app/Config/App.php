<?php

declare(strict_types=1);

namespace App\Config;

use App\Core\Env;

final class App
{
    public const string NAME = 'InventarisPro';
    public const string BASE_URL = 'http://localhost/inventaris-app/public';

    public static function name(): string
    {
        return Env::get('APP_NAME', self::NAME);
    }

    public static function baseUrl(): string
    {
        return rtrim(Env::get('APP_URL', self::BASE_URL), '/');
    }

    public static function isProduction(): bool
    {
        return Env::get('APP_ENV', 'local') === 'production';
    }
}