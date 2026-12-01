<?php
/**
 * SmartSale AI — вспомогательные функции
 */

/** Экранирование вывода (защита от XSS) */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Форматирование цены */
function price(float $amount): string {
    return number_format($amount, 0, '.', ' ') . ' ₸';
}

/**
 * Редирект. Путь передаётся БЕЗ APP_URL — например '/catalog/'
 * Функция сама подставляет полный URL.
 */
function redirect(string $path): void {
    // Если уже полный URL — не дублируем
    if (str_starts_with($path, 'http')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . APP_URL . $path);
    }
    exit;
}

/** Проверка CSRF-токена */
function checkCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || $token !== ($_SESSION['csrf_token'] ?? '')) {
        http_response_code(403);
        die('Недействительный CSRF-токен.');
    }
}

/** Текущий пользователь из сессии */
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/** Авторизован ли пользователь */
function isLoggedIn(): bool {
    return isset($_SESSION['user']['id']);
}

/** Является ли администратором */
function isAdmin(): bool {
    return isset($_SESSION['user']['role_id'])
        && (int)$_SESSION['user']['role_id'] === ROLE_ADMIN;
}

/**
 * Требование авторизации.
 * Незалогиненного — на страницу входа.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . APP_URL . '/auth/login.php?next=' . $next);
        exit;
    }
}

/**
 * Требование роли admin.
 * Не-администратора: незалогиненного — на вход, залогиненного — 403.
 */
function requireAdmin(): void {
    if (!isLoggedIn()) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . APP_URL . '/auth/login.php?next=' . $next);
        exit;
    }
    if (!isAdmin()) {
        http_response_code(403);
        // Простая страница без зависимостей
        echo '<!DOCTYPE html><html lang="kk"><head><meta charset="UTF-8">
              <title>403</title>
              <style>body{font-family:sans-serif;text-align:center;padding:80px;background:#f9fafb}
              h1{color:#111}a{color:#1a56db}</style></head><body>
              <h1>403 — Рұқсат жоқ</h1>
              <p>Бұл бетке кіруге рұқсатыңыз жоқ.</p>
              <a href="' . APP_URL . '/">Басты бетке оралу</a>
              </body></html>';
        exit;
    }
}

/** Количество товаров в корзине (для шапки) */
function cartCount(): int {
    if (!isLoggedIn()) {
        return isset($_SESSION['cart']) ? (int)array_sum($_SESSION['cart']) : 0;
    }
    static $count = null;
    if ($count !== null) return $count;
    try {
        $db  = getDB();
        $uid = (int)$_SESSION['user']['id'];
        $st  = $db->prepare(
            'SELECT COALESCE(SUM(ci.quantity), 0)
             FROM carts c
             JOIN cart_items ci ON ci.cart_id = c.id
             WHERE c.user_id = ?'
        );
        $st->execute([$uid]);
        $count = (int)$st->fetchColumn();
    } catch (Exception $e) {
        $count = 0;
    }
    return $count;
}

/** Количество избранных (для шапки) */
function favCount(): int {
    if (!isLoggedIn()) return 0;
    static $count = null;
    if ($count !== null) return $count;
    try {
        $db  = getDB();
        $uid = (int)$_SESSION['user']['id'];
        $st  = $db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
        $st->execute([$uid]);
        $count = (int)$st->fetchColumn();
    } catch (Exception $e) {
        $count = 0;
    }
    return $count;
}

/** Усечение текста */
function truncate(string $text, int $len = 80): string {
    return mb_strlen($text) <= $len ? $text : mb_substr($text, 0, $len) . '…';
}

/** Лог взаимодействия пользователя с товаром */
function logInteraction(int $productId, string $eventType): void {
    try {
        $db  = getDB();
        $uid = isLoggedIn() ? (int)$_SESSION['user']['id'] : null;
        $sid = session_id() ?: null;
        $ip  = $_SERVER['REMOTE_ADDR'] ?? null;
        $db->prepare(
            'INSERT INTO product_interactions
             (user_id, session_id, product_id, event_type, ip_address)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$uid, $sid, $productId, $eventType, $ip]);
    } catch (Exception $e) {
        error_log('logInteraction: ' . $e->getMessage());
    }
}
