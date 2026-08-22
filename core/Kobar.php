<?php

namespace Kobar\Core;

/**
 * Kobar — helper class untuk view.
 * Berisi utility untuk kondisional, loop, dan manipulasi Node.
 *
 * Cara pakai:
 *   Kobar::each($items, fn($item) => build::li($item))
 *   Kobar::when($isAdmin, build::span("Admin"))
 *   Kobar::unless($isGuest, build::a("Dashboard"))
 *   Kobar::maybe($user, fn($u) => build::span($u['name']))
 */
class Kobar {

    // ── Loop ─────────────────────────────────────────────────────────────────

    /**
     * Map array ke array Node.
     * Return array Node, bisa langsung dipakai sebagai children.
     *
     * Kobar::each($items, fn($item) => build::li($item))
     * Kobar::each($items, fn($item, $index) => build::li("$index. $item"))
     *
     * @param array    $items    Data yang di-loop
     * @param \Closure $callback fn($item, $key) → Node
     * @return Node[]
     */
    public static function each(array $items, \Closure $callback): array {
        $nodes = [];
        foreach ($items as $key => $item) {
            $result = $callback($item, $key);
            if ($result instanceof Node) {
                $nodes[] = $result;
            } elseif (is_array($result)) {
                // callback return array of Node
                foreach ($result as $node) {
                    if ($node instanceof Node) $nodes[] = $node;
                }
            }
        }
        return $nodes;
    }

    /**
     * Loop dengan chunk — berguna untuk grid.
     * Tiap chunk di-wrap dalam Node wrapper.
     *
     * Kobar::chunk($items, 3, fn($chunk) => build::div(
     *     Kobar::each($chunk, fn($item) => build::div($item))
     * ))
     *
     * @param array    $items    Data yang di-chunk
     * @param int      $size     Ukuran tiap chunk
     * @param \Closure $callback fn($chunk) → Node
     * @return Node[]
     */
    public static function chunk(array $items, int $size, \Closure $callback): array {
        return self::each(array_chunk($items, $size), $callback);
    }

    // ── Kondisional ───────────────────────────────────────────────────────────

    /**
     * Render Node hanya kalau kondisi true.
     * Return Node kalau true, null kalau false (di-skip saat render).
     *
     * Kobar::when($isAdmin, build::span("Admin"))
     * Kobar::when($isAdmin, fn() => build::span("Admin"))  // lazy
     *
     * @param bool              $condition
     * @param Node|\Closure     $node       Node atau fn() → Node
     * @return Node|null
     */
    public static function when(bool $condition, Node|\Closure $node): ?Node {
        if (!$condition) return null;
        return $node instanceof \Closure ? $node() : $node;
    }

    /**
     * Kebalikan when() — render Node kalau kondisi FALSE.
     *
     * Kobar::unless($isLoggedIn, build::a("Login"))
     *
     * @param bool          $condition
     * @param Node|\Closure $node
     * @return Node|null
     */
    public static function unless(bool $condition, Node|\Closure $node): ?Node {
        return self::when(!$condition, $node);
    }

    /**
     * Render salah satu dari dua Node tergantung kondisi — mirip ternary.
     *
     * Kobar::either($isAdmin, build::span("Admin"), build::span("Guest"))
     *
     * @param bool          $condition
     * @param Node|\Closure $ifTrue
     * @param Node|\Closure $ifFalse
     * @return Node
     */
    public static function either(bool $condition, Node|\Closure $ifTrue, Node|\Closure $ifFalse): Node {
        $pick = $condition ? $ifTrue : $ifFalse;
        return $pick instanceof \Closure ? $pick() : $pick;
    }

    /**
     * Render Node hanya kalau value tidak null/empty.
     * Berguna untuk optional data dari database/API.
     *
     * Kobar::maybe($user['avatar'], fn($src) => build::img(['src' => $src]))
     *
     * @param mixed    $value
     * @param \Closure $callback fn($value) → Node
     * @return Node|null
     */
    public static function maybe(mixed $value, \Closure $callback): ?Node {
        if ($value === null || $value === '' || $value === []) return null;
        return $callback($value);
    }

    // ── Utility ───────────────────────────────────────────────────────────────

    /**
     * Gabungkan beberapa array Node jadi satu array flat.
     * Berguna kalau punya beberapa hasil Kobar::each() yang mau digabung.
     *
     * Kobar::merge(
     *     Kobar::each($headers, fn($h) => build::th($h)),
     *     Kobar::each($rows,   fn($r) => build::td($r)),
     * )
     *
     * @param Node[]|null ...$groups
     * @return Node[]
     */
    public static function merge(array|null ...$groups): array {
        $result = [];
        foreach ($groups as $group) {
            if ($group === null) continue;
            foreach ($group as $node) {
                if ($node instanceof Node) $result[] = $node;
            }
        }
        return $result;
    }

    /**
     * Wrap array Node dalam sebuah Node wrapper.
     *
     * Kobar::wrap('ul', Kobar::each($items, fn($i) => build::li($i)))
     * → build::ul([build::li(...), build::li(...), ...])
     *
     * @param string  $tag      Tag wrapper
     * @param Node[]  $children
     * @param array   $attrs    Atribut HTML opsional
     * @return Node
     */
    public static function wrap(string $tag, array $children, array $attrs = []): Node {
        return new Node($tag, $attrs, array_filter($children, fn($c) => $c instanceof Node || $c instanceof TextNode));
    }

    /**
     * Text node — buat TextNode secara eksplisit.
     * Berguna kalau mau campur teks dan Node di dalam children.
     *
     * build::p([Kobar::text("Harga: "), build::strong("Rp 50.000")])
     *
     * @param string $text
     * @return TextNode
     */
    public static function text(string $text): TextNode {
        return new TextNode($text);
    }
}
