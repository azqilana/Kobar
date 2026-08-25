<?php

use Kobar\Core\BuildFactory      as build;
use Kobar\Core\StyleFactory      as style;
use Kobar\Core\ComponentFactory  as component;
use Kobar\Core\UseElementFactory as useElement;
use Kobar\Core\action;
use Kobar\Core\Kobar;

style::body(['margin' => '0', 'font-family' => 'system-ui, sans-serif', 'background' => '#f3f4f6', 'color' => '#1a1a1a']);

$navbar = useElement::navbar(['brand' => '🔥 Kobar']);

// ── Hero ──────────────────────────────────────────────────────────
$heading = build::h1("PHP Framework yang Berkobar 🔥");
$heading->style(['margin' => '0 0 12px', 'font-size' => '2rem']);

$sub = build::p("Build HTML + CSS + JS langsung dari PHP. Zero JS knowledge required.");
$sub->style(['margin' => '0 0 20px', 'color' => '#555']);

// Tombol — action::combine() gabung beberapa aksi sekaligus
$btn = build::button("Klik Aku");
$btn->style([
    'background' => '#4f46e5', 'color' => '#fff',
    'border' => 'none', 'padding' => '10px 20px',
    'border-radius' => '6px', 'cursor' => 'pointer',
    'font-size' => '0.9rem', 'margin-right' => '8px',
]);
$btn->on('click', action::alert('Halo dari Kobar! 🔥'));

// Tombol scroll
$scrollBtn = build::button("Scroll ke Atas");
$scrollBtn->style([
    'background' => '#fff', 'color' => '#4f46e5',
    'border' => '1px solid #4f46e5', 'padding' => '10px 20px',
    'border-radius' => '6px', 'cursor' => 'pointer',
    'font-size' => '0.9rem',
]);
$scrollBtn->on('click', action::scrollTop());

$hero = build::section([$heading, $sub, $btn, $scrollBtn]);
$hero->style(['padding' => '60px 32px 40px', 'max-width' => '800px', 'margin' => '0 auto']);

// ── Cards ─────────────────────────────────────────────────────────
$fitur = [
    ['title' => 'build::', 'desc' => 'HTML Builder — lazy render, semua return Node object'],
    ['title' => 'style::', 'desc' => 'CSS Builder — scoped via $node->style() atau global'],
    ['title' => 'component::', 'desc' => 'Reusable UI — props, children, style dari luar'],
    ['title' => 'useElement::', 'desc' => 'Global elements — definisi sekali, pakai di semua view'],
    ['title' => 'Kobar::', 'desc' => 'Helper — each, when, unless, either, maybe, wrap'],
    ['title' => '$node->on()', 'desc' => 'JS actions — pasang event tanpa tulis satu baris JS pun'],
];

$cards = Kobar::each($fitur, function($f) {
    $c = component::card(['title' => $f['title']]);
    $c->children([build::p($f['desc'])]);
    return $c->resolve();
});

$grid = Kobar::wrap('div', $cards);
$grid->style([
    'display' => 'grid',
    'grid-template-columns' => 'repeat(auto-fit, minmax(220px, 1fr))',
    'gap' => '16px', 'max-width' => '800px',
    'margin' => '0 auto', 'padding' => '0 32px',
]);

$divider = useElement::divider();
$footer  = useElement::footer();

return view([$navbar, $hero, $grid, $divider, $footer]);
