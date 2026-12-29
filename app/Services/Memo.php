<?php

namespace App\Services;

/**
 * Memo — cache in-memory per request agar query konfigurasi, siklus, profil,
 * dan komposisi tidak diulang puluhan kali dalam satu siklus HTTP request.
 */
class Memo
{
    /** @var array<string, mixed> */
    private static array $store = [];

    public static function remember(string $key, callable $resolver): mixed
    {
        if (array_key_exists($key, self::$store)) {
            return self::$store[$key];
        }

        return self::$store[$key] = $resolver();
    }

    public static function flush(): void
    {
        self::$store = [];
    }
}
