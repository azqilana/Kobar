<?php

namespace Kobar\Core;

/**
 * Router — mapping URL path ke view file.
 *
 * Cara pakai di routes/web.php:
 *   Router::get('/', 'home');
 *   Router::get('/dashboard', 'dashboard', ['auth']);
 *   Router::get('/admin', 'admin', ['auth', 'isAdmin']);
 *   Router::get('/blog/:slug', 'blog.show');
 */
class Router {
    private static array $routes = [];

    /**
     * Daftarkan route GET.
     *
     * @param string $path        URL path, bisa pakai :param
     * @param string $view        Nama view (dot notation → folder/file)
     * @param array  $middleware  Nama middleware yang dijalankan sebelum view
     */
    public static function get(string $path, string $view, array $middleware = []): void {
        self::$routes[] = [
            'method'     => 'GET',
            'path'       => $path,
            'view'       => $view,
            'middleware' => $middleware,
            'pattern'    => self::toPattern($path),
        ];
    }

    /**
     * Redirect ke URL lain.
     * Bisa dipanggil dari dalam middleware.
     *
     * Router::redirect('/login');
     * Router::redirect('/dashboard', 302);
     */
    public static function redirect(string $url, int $code = 302): void {
        http_response_code($code);
        header("Location: $url");
        exit;
    }

    /**
     * Dispatch request yang masuk ke route yang cocok.
     */
    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri    = trim($uri, '/');
        $uri    = $uri === '' ? '/' : '/' . $uri;

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) continue;

            $params = [];
            if (preg_match($route['pattern'], $uri, $matches)) {
                foreach ($matches as $k => $v) {
                    if (is_string($k)) $params[$k] = $v;
                }

                // Jalankan middleware dulu sebelum view
                if (!empty($route['middleware'])) {
                    $passed = MiddlewarePipeline::run($route['middleware']);
                    if (!$passed) return; // middleware stop execution
                }

                self::runView($route['view'], $params);
                return;
            }
        }

        // 404
        http_response_code(404);
        echo self::render404();
    }

    /**
     * Load dan jalankan view file.
     */
    private static function runView(string $viewName, array $params = []): void {
        $viewPath = self::resolveViewPath($viewName);

        if (!file_exists($viewPath)) {
            throw new \RuntimeException(
                "View \"$viewName\" tidak ditemukan di: $viewPath"
            );
        }

        StyleRegistry::flush();
        ScriptRegistry::flush();

        $nodes = (static function () use ($viewPath, $params) {
            extract($params);
            return require $viewPath;
        })();

        $config = Config::get('mode', 'dynamic');

        if ($config === 'static') {
            $filename = ($viewName === 'home' ? 'index' : str_replace('.', '/', $viewName)) . '.html';
            Renderer::toFile($filename, $nodes);
        } else {
            Renderer::toScreen($nodes);
        }
    }

    /**
     * Resolve nama view ke path file.
     * 'blog.show' → views/blog/show.view.php
     */
    private static function resolveViewPath(string $name): string {
        $relative = str_replace('.', '/', $name) . '.view.php';
        return Config::get('views_dir', dirname(__DIR__) . '/views') . '/' . $relative;
    }

    /**
     * Konversi path pattern ke regex.
     * '/blog/:slug' → '/blog/(?P<slug>[^/]+)'
     */
    private static function toPattern(string $path): string {
        $pattern = preg_replace('/\/:([a-z_]+)/', '/(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Render halaman 404.
     */
    private static function render404(): string {
        $name = Config::get('app_name', 'Kobar');
        return <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>404 — {$name}</title>
          <style>
            body { font-family: system-ui, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f3f4f6; }
            .box { text-align: center; padding: 40px; }
            .code { font-size: 4rem; font-weight: 800; color: #e4e4e7; line-height: 1; margin-bottom: 12px; }
            h1 { font-size: 1.2rem; color: #1a1a1a; margin-bottom: 8px; }
            p { color: #6b7280; font-size: 0.9rem; }
            a { color: #4f46e5; text-decoration: none; }
          </style>
        </head>
        <body>
          <div class="box">
            <div class="code">404</div>
            <h1>Halaman tidak ditemukan</h1>
            <p>Halaman yang kamu cari tidak ada. <a href="/">Kembali ke beranda</a></p>
          </div>
        </body>
        </html>
        HTML;
    }

    public static function all(): array {
        return self::$routes;
    }
}
