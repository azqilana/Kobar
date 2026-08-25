<?php

namespace Kobar\Core;

/**
 * ErrorHandler — tampilan error yang informatif saat development.
 * Di production, cukup tampil pesan generik.
 */
class ErrorHandler {

    public static function register(): void {
        $mode = Config::get('mode', 'dynamic');
        $env  = Config::get('env', 'development');

        // Tangkap semua error & exception
        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);

        // Di development, tampilkan semua error
        if ($env === 'development') {
            ini_set('display_errors', '0'); // kita handle sendiri
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            error_reporting(0);
        }
    }

    public static function handleException(\Throwable $e): void {
        $env = Config::get('env', 'development');

        if (headers_sent() === false) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        if ($env === 'development') {
            echo self::renderDevPage($e);
        } else {
            echo self::renderProdPage();
        }
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool {
        if (!(error_reporting() & $errno)) return false;
        throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    public static function handleShutdown(): void {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $e = new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
            self::handleException($e);
        }
    }

    private static function renderDevPage(\Throwable $e): string {
        $type    = get_class($e);
        $message = htmlspecialchars($e->getMessage());
        $file    = htmlspecialchars($e->getFile());
        $line    = $e->getLine();
        $trace   = self::renderTrace($e->getTrace(), $file, $line);
        $snippet = self::renderSnippet($e->getFile(), $line);

        return <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Error — Kobar</title>
          <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: system-ui, sans-serif; background: #0f0f0f; color: #e4e4e7; min-height: 100vh; }
            .header { background: #dc2626; padding: 20px 24px; }
            .header-type { font-size: 0.75rem; font-weight: 600; color: #fca5a5; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 6px; }
            .header-msg { font-size: 1.1rem; font-weight: 600; color: #fff; line-height: 1.4; }
            .section { padding: 20px 24px; border-bottom: 1px solid #27272a; }
            .section-title { font-size: 0.7rem; font-weight: 700; color: #71717a; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 12px; }
            .location { font-family: monospace; font-size: 0.85rem; color: #a1a1aa; }
            .location span { color: #f59e0b; font-weight: 600; }
            .snippet { background: #18181b; border-radius: 6px; overflow: hidden; }
            .snippet-line { display: flex; font-family: monospace; font-size: 0.8rem; line-height: 1.8; }
            .snippet-line.active { background: #7f1d1d; }
            .snippet-num { width: 40px; text-align: right; padding: 0 10px; color: #52525b; user-select: none; flex-shrink: 0; }
            .snippet-line.active .snippet-num { color: #fca5a5; }
            .snippet-code { padding: 0 12px; color: #d4d4d8; white-space: pre; overflow-x: auto; }
            .snippet-line.active .snippet-code { color: #fff; }
            .trace { list-style: none; }
            .trace-item { padding: 10px 0; border-bottom: 1px solid #27272a; }
            .trace-item:last-child { border-bottom: none; }
            .trace-fn { font-family: monospace; font-size: 0.85rem; color: #c084fc; margin-bottom: 3px; }
            .trace-loc { font-family: monospace; font-size: 0.75rem; color: #52525b; }
            .trace-loc span { color: #f59e0b; }
            .badge { display: inline-block; background: #dc2626; color: #fff; font-size: 0.65rem; font-weight: 700; padding: 1px 6px; border-radius: 3px; margin-right: 6px; vertical-align: middle; }
          </style>
        </head>
        <body>
          <div class="header">
            <div class="header-type">🔥 Kobar — {$type}</div>
            <div class="header-msg">{$message}</div>
          </div>

          <div class="section">
            <div class="section-title">Lokasi</div>
            <div class="location">{$file} baris <span>{$line}</span></div>
          </div>

          <div class="section">
            <div class="section-title">Kode</div>
            {$snippet}
          </div>

          <div class="section">
            <div class="section-title">Stack Trace</div>
            <ul class="trace">{$trace}</ul>
          </div>
        </body>
        </html>
        HTML;
    }

    private static function renderSnippet(string $file, int $errorLine, int $context = 6): string {
        if (!file_exists($file)) return '<div class="snippet"><div style="padding:12px;color:#52525b">File tidak ditemukan</div></div>';

        $lines = file($file);
        $start = max(0, $errorLine - $context - 1);
        $end   = min(count($lines) - 1, $errorLine + $context - 1);

        $html = '<div class="snippet">';
        for ($i = $start; $i <= $end; $i++) {
            $num      = $i + 1;
            $code     = htmlspecialchars(rtrim($lines[$i] ?? ''));
            $isActive = ($num === $errorLine) ? ' active' : '';
            $html    .= "<div class=\"snippet-line{$isActive}\"><span class=\"snippet-num\">{$num}</span><span class=\"snippet-code\">{$code}</span></div>";
        }
        $html .= '</div>';
        return $html;
    }

    private static function renderTrace(array $trace, string $errorFile, int $errorLine): string {
        $html = '';
        foreach ($trace as $i => $frame) {
            $fn   = htmlspecialchars(($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '') . '()');
            $file = htmlspecialchars($frame['file'] ?? '[internal]');
            $line = $frame['line'] ?? '?';
            $num  = $i + 1;
            $html .= <<<ITEM
            <li class="trace-item">
              <div class="trace-fn"><span class="badge">#{$num}</span>{$fn}</div>
              <div class="trace-loc">{$file} baris <span>{$line}</span></div>
            </li>
            ITEM;
        }
        return $html ?: '<li class="trace-item" style="color:#52525b">Tidak ada trace tersedia</li>';
    }

    private static function renderProdPage(): string {
        $name = Config::get('app_name', 'Aplikasi');
        return <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Error — {$name}</title>
          <style>
            body { font-family: system-ui, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f3f4f6; }
            .box { text-align: center; padding: 40px; }
            h1 { font-size: 1.5rem; color: #1a1a1a; margin-bottom: 8px; }
            p { color: #6b7280; }
          </style>
        </head>
        <body>
          <div class="box">
            <h1>Terjadi Kesalahan</h1>
            <p>Kami sedang memperbaikinya. Silakan coba lagi nanti.</p>
          </div>
        </body>
        </html>
        HTML;
    }
}
