<?php

namespace Kobar\Core;

/**
 * BuildFactory — membuat Node HTML via static method call.
 * Di-alias sebagai "build" di index.php.
 *
 * Cara pakai:
 *   build::div([...children...])
 *   build::h1("Teks langsung")
 *   build::div(['class' => 'box', build::p("isi")])
 */
class BuildFactory {

    public static function __callStatic(string $tag, array $args): Node {
        $first = $args[0] ?? null;

        $attrs    = [];
        $children = [];

        if (is_string($first)) {
            $children[] = new TextNode($first);

        } elseif (is_array($first)) {
            $rawChildren = [];
            foreach ($first as $key => $val) {
                if (is_string($key) && is_string($val)) {
                    $attrs[$key] = $val;
                } else {
                    $rawChildren[] = $val;
                }
            }
            $children = Node::normalizeChildren($rawChildren);
        }

        return new Node($tag, $attrs, $children);
    }
}
