<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? '';
$pid    = (int)($body['product_id'] ?? 0);
$csrf   = $body['csrf_token'] ?? '';

// CSRF
if ($csrf !== ($_SESSION['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'CSRF']);
    exit;
}

if ($pid <= 0) {
    echo json_encode(['success' => false, 'error' => 'bad_id']);
    exit;
}

$db = getDB();

// Проверяем товар
$stProd = $db->prepare('SELECT id, price, stock_qty, name FROM products WHERE id = ? AND is_active = 1');
$stProd->execute([$pid]);
$product = $stProd->fetch();
if (!$product) {
    echo json_encode(['success' => false, 'error' => 'not_found']);
    exit;
}

// ── Гостевая корзина (сессия) ─────────────────────────────
if (!isLoggedIn()) {
    if ($action === 'add') {
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + 1;
    } elseif ($action === 'update') {
        $qty = max(1, (int)($body['quantity'] ?? 1));
        $_SESSION['cart'][$pid] = $qty;
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$pid]);
    }
    $count = array_sum($_SESSION['cart'] ?? []);
    echo json_encode([
        'success'    => true,
        'cart_count' => $count,
        'redirect'   => null,
    ]);
    exit;
}

// ── Авторизованный пользователь ───────────────────────────
$uid = (int)$_SESSION['user']['id'];

// Находим или создаём корзину
$stCart = $db->prepare('SELECT id FROM carts WHERE user_id = ? LIMIT 1');
$stCart->execute([$uid]);
$cartId = $stCart->fetchColumn();
if (!$cartId) {
    $db->prepare('INSERT INTO carts (user_id) VALUES (?)')->execute([$uid]);
    $cartId = (int)$db->lastInsertId();
}

if ($action === 'add') {
    // Уже в корзине?
    $stItem = $db->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $stItem->execute([$cartId, $pid]);
    $existing = $stItem->fetch();

    $maxQty = (int)$product['stock_qty'];
    if ($existing) {
        $newQty = min($maxQty, $existing['quantity'] + 1);
        $db->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
    } else {
        $db->prepare('INSERT INTO cart_items (cart_id, product_id, quantity, price_snap) VALUES (?,?,1,?)')
           ->execute([$cartId, $pid, $product['price']]);
    }
    // Логируем
    logInteraction($pid, 'add_to_cart');
    // Обновляем счётчик
    $db->prepare('UPDATE products SET cart_count = cart_count + 1 WHERE id = ?')->execute([$pid]);

} elseif ($action === 'update') {
    $qty = max(1, min((int)($body['quantity'] ?? 1), (int)$product['stock_qty']));
    $stItem = $db->prepare('SELECT id FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $stItem->execute([$cartId, $pid]);
    $itemId = $stItem->fetchColumn();
    if ($itemId) {
        $db->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$qty, $itemId]);
    }

} elseif ($action === 'remove') {
    $db->prepare('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.product_id = ?')
       ->execute([$uid, $pid]);
    logInteraction($pid, 'remove_from_cart');
}

// Итого корзины
$stTotal = $db->prepare(
    'SELECT SUM(ci.quantity) AS cnt,
            SUM(ci.quantity * ci.price_snap) AS total,
            (SELECT SUM(ci2.quantity * ci2.price_snap) FROM cart_items ci2 WHERE ci2.cart_id = ? AND ci2.product_id = ?) AS item_total,
            (SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?) AS qty
     FROM carts c
     JOIN cart_items ci ON ci.cart_id = c.id
     WHERE c.user_id = ?'
);
$stTotal->execute([$cartId, $pid, $cartId, $pid, $uid]);
$row = $stTotal->fetch();

$fmt = fn($v) => number_format((float)$v, 0, '.', ' ') . ' ₸';

echo json_encode([
    'success'    => true,
    'cart_count' => (int)($row['cnt'] ?? 0),
    'cart_total' => $fmt($row['total'] ?? 0),
    'item_total' => $fmt($row['item_total'] ?? 0),
    'quantity'   => (int)($row['qty'] ?? 0),
]);
