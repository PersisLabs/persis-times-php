<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core;

/**
 * Pemuat tabel koefisien VSOP87D & ELPMPP02 (folder `data/`, dihasilkan scripts/convert-data.php).
 * Setiap file dimuat sekali saat pertama dipakai; dengan opcache, array-nya tinggal di shared memory.
 */
final class DataStore
{
    /** @var array<string, array<string, list<list<float>>>> */
    private static array $cache = [];

    /** @return array<string, list<list<float>>> tabel per nama field, mis. `['elpMpp02MtL1' => [[...], ...]]` */
    public static function get(string $name): array
    {
        return self::$cache[$name] ??= require self::path($name);
    }

    /** Satu tabel: `DataStore::table('MoonDataL101', 'elpMpp02MtL1')`. @return list<list<float>> */
    public static function table(string $name, string $field): array
    {
        return self::get($name)[$field];
    }

    private static function path(string $name): string
    {
        if (!preg_match('/^(Moon|Sun)Data[A-Z]\d+$/', $name)) {
            throw new \InvalidArgumentException("Nama data tidak dikenal: $name");
        }
        return dirname(__DIR__, 2) . "/data/$name.php";
    }
}
