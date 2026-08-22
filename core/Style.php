<?php

namespace Kobar\Core;

/**
 * StyleFactory — mendaftarkan CSS rule global via static method call.
 * Di-alias sebagai "style" di index.php.
 *
 * Cara pakai:
 *   style::body(['margin' => '0'])
 *   style::div('.container', ['max-width' => '1200px'])
 *   style::a(':hover', ['color' => 'red'])
 */
class StyleFactory {

    public static function __callStatic(string $tag, array $args): void {
        if (count($args) === 1 && is_array($args[0])) {
            // style::body(['margin' => '0']) → selector: "body"
            StyleRegistry::add($tag, $args[0]);

        } elseif (count($args) === 2 && is_string($args[0]) && is_array($args[1])) {
            // style::div('.container', [...])
            $extra = $args[0];
            $selector = (strlen($extra) > 0 && !in_array($extra[0], ['.','#',':','[','>',' ','+','~']))
                ? "$tag $extra"
                : "$tag$extra";

            StyleRegistry::add($selector, $args[1]);
        }
    }
}
