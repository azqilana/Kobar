<?php

namespace Kobar\Core;

/**
 * Loader — bootstrap Kobar.
 */
class Loader {

    public static function boot(string $basePath): void {
        define('KOBAR_BASE', $basePath);

        // 1. Autoloader untuk Kobar\Core\*
        spl_autoload_register(function (string $class) use ($basePath) {
            if (str_starts_with($class, 'Kobar\\Core\\')) {
                $name = str_replace('Kobar\\Core\\', '', $class);
                $file = $basePath . '/core/' . $name . '.php';
                if (file_exists($file)) require_once $file;
            }
        });

        // 2. Load config
        $configFile = $basePath . '/config/app.php';
        if (file_exists($configFile)) {
            Config::load(require $configFile);
        }

        // 3. Auto-discover component
        self::discoverComponents($basePath . '/components');

        // 4. Load global elements
        self::loadFile($basePath . '/layouts/elements.php');

        // 5. Auto-discover middleware
        self::discoverFolder($basePath . '/middlewares');

        // 6. Load routes
        self::loadFile($basePath . '/routes/web.php');
    }

    private static function discoverComponents(string $dir): void {
        if (!is_dir($dir)) return;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') continue;
            require_once $file->getPathname();
            $className  = $file->getBasename('.php');
            $candidates = [$className, 'Kobar\\Components\\' . $className];
            foreach ($candidates as $fqcn) {
                if (class_exists($fqcn) && is_subclass_of($fqcn, Component::class)) {
                    ComponentRegistry::register(strtolower($className), $fqcn);
                    break;
                }
            }
        }
    }

    private static function discoverFolder(string $dir): void {
        if (!is_dir($dir)) return;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') require_once $file->getPathname();
        }
    }

    private static function loadFile(string $path): void {
        if (file_exists($path)) require_once $path;
    }
}
