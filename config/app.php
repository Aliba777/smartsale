<?php
/**
 * SmartSale AI — глобальные настройки
 * Этот файл должен подключаться ПЕРВЫМ в каждой странице.
 * Он запускает сессию — до любых вызовов isLoggedIn() / requireAdmin().
 */

define('APP_NAME',    'SmartSale AI');
define('APP_URL',     'http://localhost/smartsale');
define('APP_VERSION', '1.0.0');

// Роли — определяем до старта сессии, они нужны в requireAdmin()
define('ROLE_ADMIN',    1);
define('ROLE_CUSTOMER', 2);
define('ROLE_GUEST',    3);

define('PRODUCTS_PER_PAGE', 12);

// Часовой пояс
date_default_timezone_set('Asia/Almaty');

// ── Сессия ────────────────────────────────────────────────
// session_start() ОБЯЗАТЕЛЬНО до любых обращений к $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,   // 24 часа
        'path'     => '/',
        'secure'   => false,   // поменять на true при HTTPS
        'httponly' => true,    // защита от XSS
        'samesite' => 'Lax',
    ]);
    session_start();
}

// CSRF-токен — генерируем один раз за сессию
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
