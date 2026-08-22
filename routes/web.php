<?php

use Kobar\Core\Router;

/**
 * routes/web.php — daftar semua route Kobar
 *
 * Format:
 *   Router::get('/path', 'nama.view');
 *
 * Nama view → views/nama/view.view.php
 */

Router::get('/', 'home');

// Contoh route dengan parameter:
// Router::get('/blog/:slug', 'blog.show');
// → views/blog/show.view.php, $slug tersedia sebagai variabel
