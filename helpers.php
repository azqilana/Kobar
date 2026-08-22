<?php

/**
 * Kobar Global Helpers
 * Di-load otomatis oleh Composer autoloader.
 */

if (!function_exists('view')) {
    function view(array $nodes): array {
        return $nodes;
    }
}
