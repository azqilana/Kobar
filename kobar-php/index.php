<?php

/**
 * Kobar Framework — Entry Point
 */

$basePath = __DIR__;

// Pakai Composer autoloader kalau ada, fallback ke manual require
if (file_exists($basePath . '/vendor/autoload.php')) {
    require_once $basePath . '/vendor/autoload.php';
} else {
    require_once $basePath . '/core/Config.php';
    require_once $basePath . '/core/StyleRegistry.php';
    require_once $basePath . '/core/Node.php';
    require_once $basePath . '/core/Build.php';
    require_once $basePath . '/core/Style.php';
    require_once $basePath . '/core/Component.php';
    require_once $basePath . '/core/Script.php';
    require_once $basePath . '/core/Renderer.php';
    require_once $basePath . '/core/Middleware.php';
    require_once $basePath . '/core/Router.php';
    require_once $basePath . '/core/useElement.php';
    require_once $basePath . '/core/Kobar.php';
    require_once $basePath . '/core/ErrorHandler.php';
    require_once $basePath . '/core/Loader.php';

    // helpers.php — fungsi global view()
    require_once $basePath . '/helpers.php';
}

// Alias
use Kobar\Core\BuildFactory      as build;
use Kobar\Core\StyleFactory      as style;
use Kobar\Core\ComponentFactory  as component;
use Kobar\Core\UseElementFactory as useElement;
use Kobar\Core\MiddlewareFactory as middleware;
use Kobar\Core\action;
use Kobar\Core\Kobar;
use Kobar\Core\Router;
use Kobar\Core\Loader;
use Kobar\Core\ErrorHandler;

// Boot framework
Loader::boot($basePath);

// Register error handler
ErrorHandler::register();

// Dispatch request
Router::dispatch();
