<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @var array<string,mixed> */
    private static $items = [];

    public static function load(string $file): void
    {
        /** @var array<string,mixed> $data */
        $data       = require $file;
        self::$items = $data;
    }

    /**
     * Read a config value with dot notation: Config::get('db.host').
     *
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $parts = explode('.', $key);
        $value = self::$items;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
