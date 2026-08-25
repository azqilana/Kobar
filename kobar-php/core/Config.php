<?php

namespace Kobar\Core;

/**
 * Config — baca nilai dari config/app.php
 */
class Config {
    private static ?array $data = null;

    public static function load(array $data): void {
        self::$data = $data;
    }

    public static function get(string $key, mixed $default = null): mixed {
        return self::$data[$key] ?? $default;
    }

    public static function all(): array {
        return self::$data ?? [];
    }
}
