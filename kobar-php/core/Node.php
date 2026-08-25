<?php

namespace Kobar\Core;

/**
 * TextNode — menyimpan teks biasa sebagai object
 */
class TextNode {
    public string $text;

    public function __construct(string $text) {
        $this->text = htmlspecialchars($text, ENT_QUOTES);
    }

    public function render(): string {
        return $this->text;
    }
}

/**
 * Node — representasi satu elemen HTML
 * Semua lazy: belum jadi string sampai render() dipanggil
 */
class Node {
    public string  $tag;
    public array   $attrs    = [];
    public array   $children = [];
    public ?string $styleId  = null;

    private static array $voidTags = [
        'br','hr','img','input','meta','link',
        'area','base','col','embed','param',
        'source','track','wbr',
    ];

    public function __construct(string $tag, array $attrs = [], array $children = []) {
        $this->tag      = $tag;
        $this->attrs    = $attrs;
        $this->children = $children;
        $this->styleId  = uniqid('k-');
    }

    /**
     * Tambah style ke node ini.
     * $node->style(['color' => 'red'])
     * $node->style('.classname', ['color' => 'red'])
     */
    public function style(array|string $selectorOrProps, array $props = []): static {
        if (is_array($selectorOrProps)) {
            $selector = '[data-kid="' . $this->styleId . '"]';
            $props    = $selectorOrProps;
        } else {
            $selector = $selectorOrProps;
        }

        StyleRegistry::add($selector, $props);

        if (str_starts_with($selector, '[data-kid=')) {
            $this->attrs['data-kid'] = $this->styleId;
        }

        return $this;
    }

    /**
     * Pasang event + aksi ke node ini.
     * Kobar otomatis generate querySelector + addEventListener di balik layar.
     *
     * $btn->on('click', 'showAlert')
     * $input->on('input', 'validateEmail')
     * $form->on('submit', 'handleSubmit')
     *
     * @param string $event      Nama event JS: click, input, submit, change, hover, dll
     * @param string $actionName Nama aksi yang sudah di-define di scripts/actions.php
     */
    public function on(string $event, string $actionName): static {
        // Pastikan node punya data-kid supaya selector unik
        $this->attrs['data-kid'] = $this->styleId;

        // Daftarkan binding ke ScriptRegistry
        $selector = '[data-kid="' . $this->styleId . '"]';
        ScriptRegistry::add($selector, $event, $actionName);

        return $this;
    }

    /**
     * Set atau replace children node ini.
     */
    public function children(array $children): static {
        $this->children = self::normalizeChildren($children);
        return $this;
    }

    /**
     * Tambah child ke node tanpa replace yang sudah ada.
     */
    public function append(Node|TextNode|string ...$items): static {
        foreach ($items as $item) {
            $this->children[] = is_string($item) ? new TextNode($item) : $item;
        }
        return $this;
    }

    /**
     * Render node ini + semua turunannya jadi string HTML.
     */
    public function render(): string {
        $attrStr = '';
        foreach ($this->attrs as $k => $v) {
            $attrStr .= " $k=\"" . htmlspecialchars($v, ENT_QUOTES) . "\"";
        }

        if (in_array(strtolower($this->tag), self::$voidTags)) {
            return "<{$this->tag}{$attrStr} />";
        }

        $inner = '';
        foreach ($this->children as $child) {
            $inner .= $child->render();
        }

        return "<{$this->tag}{$attrStr}>{$inner}</{$this->tag}>";
    }

    /**
     * Normalisasi array children — string jadi TextNode, null di-skip.
     */
    public static function normalizeChildren(array $raw): array {
        $result = [];
        foreach ($raw as $item) {
            if ($item === null) {
                continue;
            } elseif ($item instanceof Node || $item instanceof TextNode) {
                $result[] = $item;
            } elseif (is_string($item)) {
                $result[] = new TextNode($item);
            } elseif (is_array($item)) {
                foreach (self::normalizeChildren($item) as $child) {
                    $result[] = $child;
                }
            }
        }
        return $result;
    }
}
