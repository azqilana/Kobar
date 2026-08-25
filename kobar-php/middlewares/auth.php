<?php

use Kobar\Core\MiddlewareFactory as middleware;
use Kobar\Core\Router;

/**
 * Middleware: auth
 * Pastikan user sudah login sebelum akses halaman.
 *
 * Pemakaian di routes/web.php:
 *   Router::get('/dashboard', 'dashboard', ['auth']);
 */
middleware::define('auth', function () {
    session_start();
    if (!isset($_SESSION['user'])) {
        Router::redirect('/login');
    }
});

/**
 * Middleware: guest
 * Hanya untuk user yang belum login (misal halaman login/register).
 *
 * Router::get('/login', 'auth.login', ['guest']);
 */
middleware::define('guest', function () {
    session_start();
    if (isset($_SESSION['user'])) {
        Router::redirect('/');
    }
});

/**
 * Middleware: isAdmin
 * Pastikan user adalah admin.
 *
 * Router::get('/admin', 'admin.index', ['auth', 'isAdmin']);
 */
middleware::define('isAdmin', function () {
    session_start();
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        Router::redirect('/');
    }
});
