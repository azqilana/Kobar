<?php

namespace Kobar\Core;

/**
 * StyleRegistry — menyimpan semua CSS rule yang didaftarkan.
 * Dicompile jadi <style> tag saat Renderer::render() dipanggil.
 */
class StyleRegistry {
    private static array $rules = [];

    /**
     * Daftarkan CSS rule.
     * Kalau selector sudah ada, property di-merge (yang baru override yang lama).
     */
    public static function add(string $selector, array $props): void {
        if (!isset(self::$rules[$selector])) {
            self::$rules[$selector] = [];
        }
        self::$rules[$selector] = array_merge(self::$rules[$selector], $props);
    }

    /**
     * Compile semua rule jadi string <style>...</style>.
     */
    public static function compile(): string {
        if (empty(self::$rules)) return '';

        $css = "<style>\n";
        foreach (self::$rules as $selector => $props) {
            $css .= "  $selector {\n";
            foreach ($props as $prop => $val) {
                $css .= "    $prop: $val;\n";
            }
            $css .= "  }\n";
        }
        $css .= "</style>";

        return $css;
    }

    /**
     * Reset registry — berguna untuk static generation multi-page.
     */
    public static function flush(): void {
        self::$rules = [];
    }

    public static function all(): array {
        return self::$rules;
    }
}
