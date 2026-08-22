<?php

namespace Kobar\Core;

/**
 * ElementRegistry — menyimpan semua global element.
 */
class ElementRegistry {
    private static array $elements = [];

    public static function register(string $name, \Closure $builder): void {
        self::$elements[strtolower($name)] = $builder;
    }

    public static function resolve(string $name): ?\Closure {
        return self::$elements[strtolower($name)] ?? null;
    }

    public static function all(): array {
        return self::$elements;
    }
}

/**
 * UseElementFactory — definisi dan pemakaian global element.
 * Di-alias sebagai "useElement" di index.php.
 *
 * Definisi (di layouts/elements.php):
 *   useElement::define('navbar', function() { ... return $nav; });
 *
 * Pemakaian (di view mana aja):
 *   useElement::navbar()
 *   useElement::footer(['text' => '© 2026'])
 */
class UseElementFactory {

    public static function define(string $name, \Closure $builder): void {
        ElementRegistry::register($name, $builder);
    }

    public static function __callStatic(string $name, array $args): Node {
        $builder = ElementRegistry::resolve($name);

        if ($builder === null) {
            throw new \RuntimeException(
                "Element \"$name\" belum didefinisikan. " .
                "Pastikan sudah di-define di layouts/elements.php."
            );
        }

        $node = $builder(...$args);

        if (!$node instanceof Node) {
            throw new \RuntimeException(
                "Element \"$name\" harus return sebuah Node."
            );
        }

        return $node;
    }
}
