<?php

namespace Kobar\Core;

/**
 * MiddlewareRegistry — menyimpan semua middleware yang didefinisikan.
 */
class MiddlewareRegistry {
    private static array $map = [];

    public static function register(string $name, \Closure $handler): void {
        self::$map[strtolower($name)] = $handler;
    }

    public static function resolve(string $name): ?\Closure {
        return self::$map[strtolower($name)] ?? null;
    }

    public static function all(): array {
        return self::$map;
    }
}

/**
 * MiddlewareFactory — definisi middleware via static method.
 * Di-alias sebagai "middleware" di index.php.
 *
 * Definisi (di middlewares/nama.php):
 *   middleware::define('auth', function() {
 *       if (!isset($_SESSION['user'])) {
 *           Router::redirect('/login');
 *       }
 *   });
 *
 * Pemakaian (di routes/web.php):
 *   Router::get('/dashboard', 'dashboard', ['auth']);
 *   Router::get('/admin', 'admin', ['auth', 'admin']);
 */
class MiddlewareFactory {

    public static function define(string $name, \Closure $handler): void {
        MiddlewareRegistry::register($name, $handler);
    }
}

/**
 * MiddlewarePipeline — jalankan semua middleware sebelum view.
 * Kalau salah satu middleware redirect/exit, view tidak dijalankan.
 */
class MiddlewarePipeline {

    /**
     * Jalankan array middleware satu per satu.
     * Return false kalau ada yang stop execution (redirect/exit).
     */
    public static function run(array $names): bool {
        foreach ($names as $name) {
            $handler = MiddlewareRegistry::resolve($name);

            if ($handler === null) {
                throw new \RuntimeException(
                    "Middleware \"$name\" tidak ditemukan. " .
                    "Pastikan sudah di-define di folder middlewares/."
                );
            }

            // Jalankan middleware
            // Kalau di dalam handler ada redirect() atau exit, execution berhenti di sini
            $result = $handler();

            // Kalau middleware return false secara eksplisit → stop
            if ($result === false) {
                return false;
            }
        }

        return true;
    }
}
