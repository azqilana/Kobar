<?php

namespace Kobar\Core;

/**
 * Component — base class untuk semua component Kobar.
 */
abstract class Component {
    protected array $props = [];
    protected array $slots = [];
    protected ?Node $node  = null;

    public function __construct(array $props = []) {
        $this->props = $props;
    }

    abstract public function build(): Node;

    public function resolve(): Node {
        if ($this->node === null) {
            $this->node = $this->build();
            if (!empty($this->slots)) {
                $existing = $this->node->children;
                $this->node->children = array_merge($existing, $this->slots);
            }
        }
        return $this->node;
    }

    public function children(array $children): static {
        $this->slots = Node::normalizeChildren($children);
        $this->node  = null;
        return $this;
    }

    public function style(array|string $selectorOrProps, array $props = []): static {
        $this->resolve()->style($selectorOrProps, $props);
        return $this;
    }

    public function render(): string {
        return $this->resolve()->render();
    }
}

/**
 * ComponentFactory — factory untuk instantiate component via __callStatic.
 * Di-alias sebagai "component" di index.php supaya bisa component::card(...)
 */
class ComponentFactory {
    public static function __callStatic(string $name, array $args): Component {
        $props = $args[0] ?? [];
        $class = ComponentRegistry::resolve($name);

        if ($class === null) {
            throw new \RuntimeException(
                "Component \"$name\" tidak ditemukan. Pastikan file ada di folder components/."
            );
        }

        return new $class($props);
    }
}

/**
 * ComponentRegistry — mapping name → class component.
 */
class ComponentRegistry {
    private static array $map = [];

    public static function register(string $name, string $class): void {
        self::$map[strtolower($name)] = $class;
    }

    public static function resolve(string $name): ?string {
        return self::$map[strtolower($name)] ?? null;
    }

    public static function all(): array {
        return self::$map;
    }
}
