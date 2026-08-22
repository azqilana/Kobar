<?php

/**
 * Konfigurasi Kobar Framework
 */
return [

    // Nama aplikasi — muncul di <title> HTML
    'app_name' => 'Kobar App',

    // Environment:
    //   'development' → tampilkan error detail
    //   'production'  → tampilkan halaman error generik
    'env' => 'development',

    // Mode output:
    //   'dynamic' → render langsung ke browser tiap request
    //   'static'  → generate file .html ke folder output/
    'mode' => 'dynamic',

    // Folder views (auto-discovered)
    'views_dir' => KOBAR_BASE . '/views',

    // Folder output untuk mode static
    'output_dir' => KOBAR_BASE . '/output',

];
