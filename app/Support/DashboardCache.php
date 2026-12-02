<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class DashboardCache
{
    private const VERSION_KEY = 'dashboard:cache-version';

    public static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn () => (string) microtime(true));
    }

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, (string) microtime(true));
    }
}