<?php

use Kobar\Core\BuildFactory      as build;
use Kobar\Core\StyleFactory      as style;
use Kobar\Core\UseElementFactory as useElement;

/**
 * layouts/elements.php — Global elements Kobar
 * Auto-load saat boot. Pakai via useElement::namaElement()
 */

// ── Navbar ───────────────────────────────────────────────────────────────────
useElement::define('navbar', function (array $options = []) {
    $appName = $options['brand'] ?? '🔥 Kobar';

    $brand = build::span($appName);
    $brand->style(['font-weight' => '700', 'font-size' => '1.1rem', 'color' => '#1a1a1a']);

    $nav = build::nav([$brand]);
    $nav->style([
        'background'  => '#ffffff',
        'padding'     => '14px 32px',
        'box-shadow'  => '0 1px 3px rgba(0,0,0,0.08)',
        'display'     => 'flex',
        'align-items' => 'center',
    ]);

    return $nav;
});

// ── Footer ───────────────────────────────────────────────────────────────────
useElement::define('footer', function (array $options = []) {
    $text = $options['text'] ?? '© ' . date('Y') . ' Kobar Framework';

    $p = build::p($text);
    $p->style(['margin' => '0', 'color' => '#888', 'font-size' => '0.85rem']);

    $footer = build::footer([$p]);
    $footer->style([
        'text-align' => 'center',
        'padding'    => '24px 32px',
        'border-top' => '1px solid #eee',
        'background' => '#fafafa',
    ]);

    return $footer;
});

// ── Container ─────────────────────────────────────────────────────────────────
useElement::define('container', function (array $children = []) {
    $div = build::div($children);
    $div->style(['max-width' => '800px', 'margin' => '0 auto', 'padding' => '32px']);
    return $div;
});

// ── Divider ───────────────────────────────────────────────────────────────────
useElement::define('divider', function () {
    $hr = build::hr();
    $hr->style(['border' => 'none', 'border-top' => '1px solid #eee', 'margin' => '24px 0']);
    return $hr;
});
