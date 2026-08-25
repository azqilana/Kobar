<?php

use Kobar\Core\Component;
use Kobar\Core\Node;
use Kobar\Core\BuildFactory as build;

class Card extends Component {

    public function build(): Node {
        $title = build::h2($this->props['title'] ?? 'Untitled');
        $title->style(['margin' => '0 0 4px', 'color' => '#1a1a1a', 'font-size' => '1.1rem']);

        $children = [$title];

        if (!empty($this->props['subtitle'])) {
            $sub = build::p($this->props['subtitle']);
            $sub->style(['margin' => '0 0 12px', 'color' => '#888', 'font-size' => '0.85rem']);
            $children[] = $sub;
        }

        $wrapper = build::div($children);
        $wrapper->style([
            'background'    => '#ffffff',
            'border-radius' => '8px',
            'padding'       => '20px',
            'box-shadow'    => '0 1px 4px rgba(0,0,0,0.08)',
        ]);

        return $wrapper;
    }
}
