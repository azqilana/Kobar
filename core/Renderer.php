<?php

namespace Kobar\Core;

/**
 * Renderer — mengubah Node tree + StyleRegistry + ScriptRegistry jadi output HTML final.
 */
class Renderer {

    /**
     * Render array of Node/Component jadi HTML string lengkap.
     * Urutan: <style> → body HTML → <script>
     */
    public static function compile(array $nodes): string {
        $body = '';
        foreach ($nodes as $node) {
            if ($node instanceof Component) {
                $body .= $node->render();
            } elseif ($node instanceof Node) {
                $body .= $node->render();
            } elseif ($node instanceof TextNode) {
                $body .= $node->render();
            }
        }

        $style  = StyleRegistry::compile();
        $script = ScriptRegistry::compile();

        return $style . "\n" . $body . "\n" . $script;
    }

    /**
     * Output ke browser (dynamic mode).
     */
    public static function toScreen(array $nodes): void {
        echo self::wrapHtml(self::compile($nodes));
    }

    /**
     * Tulis ke file .html (static mode).
     */
    public static function toFile(string $filename, array $nodes): void {
        $config  = Config::get('output_dir', dirname(__DIR__) . '/output');
        $content = self::wrapHtml(self::compile($nodes));
        $path    = rtrim($config, '/') . '/' . ltrim($filename, '/');

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $content);
        echo "✓ Generated: $path\n";
    }

    /**
     * Wrap konten dalam HTML boilerplate lengkap.
     */
    private static function wrapHtml(string $content): string {
        $title = Config::get('app_name', 'Kobar App');
        return <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
          <meta charset="UTF-8" />
          <meta name="viewport" content="width=device-width, initial-scale=1.0" />
          <title>{$title}</title>
        </head>
        <body>
        {$content}
        </body>
        </html>
        HTML;
    }
}
