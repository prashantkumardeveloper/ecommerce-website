<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$auth = current_auth();
if (!$auth || $auth['role'] !== 'user') {
    http_response_code(401);
    echo json_encode([
        'ok'       => false,
        'message'  => 'Please log in as a Customer to manage your shopping cart.',
        'redirect' => base_url('login.php?role=user'),
    ]);
    exit;
}

$userId = (int) $auth['id'];
$action = $data['action'] ?? '';
$productId = (int) ($data['product_id'] ?? 0);
$quantity = (int) ($data['quantity'] ?? 1);

try {
    if ($action === 'add') {
        if ($productId <= 0 || $quantity <= 0) {
            throw new InvalidArgumentException('Invalid product or quantity.');
        }

        $pStmt = $pdo->prepare("
            SELECT p.id, p.name, COALESCE(i.stock_quantity, 0) AS stock_quantity
            FROM products p
            LEFT JOIN inventory i ON i.product_id = p.id
            WHERE p.id = :pid AND p.status = 'active'
            LIMIT 1
        ");
        $pStmt->execute([':pid' => $productId]);
        $product = $pStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found.');
        }

        $stock = (int) $product['stock_quantity'];
        if ($stock <= 0) {
            throw new RuntimeException('This product is currently out of stock.');
        }

        $cStmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid');
        $cStmt->execute([':uid' => $userId, ':pid' => $productId]);
        $existing = $cStmt->fetch();

        if ($existing) {
            $newQty = (int) $existing['quantity'] + $quantity;
            if ($newQty > $stock) {
                throw new RuntimeException("Only {$stock} unit(s) available in stock.");
            }
            $upd = $pdo->prepare('UPDATE cart SET quantity = :qty WHERE id = :id');
            $upd->execute([':qty' => $newQty, ':id' => $existing['id']]);
        } else {
            if ($quantity > $stock) {
                throw new RuntimeException("Only {$stock} unit(s) available in stock.");
            }
            $ins = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (:uid, :pid, :qty)');
            $ins->execute([':uid' => $userId, ':pid' => $productId, ':qty' => $quantity]);
        }
        $msg = $product['name'] . ' added to cart.';
    } elseif ($action === 'update') {
        if ($productId <= 0) {
            throw new InvalidArgumentException('Invalid product.');
        }
        if ($quantity <= 0) {
            $del = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid');
            $del->execute([':uid' => $userId, ':pid' => $productId]);
            $msg = 'Item removed from cart.';
        } else {
            $sStmt = $pdo->prepare('SELECT stock_quantity FROM inventory WHERE product_id = :pid');
            $sStmt->execute([':pid' => $productId]);
            $stock = (int) $sStmt->fetchColumn();
            if ($quantity > $stock) {
                throw new RuntimeException("Only {$stock} unit(s) available.");
            }
            $upd = $pdo->prepare('UPDATE cart SET quantity = :qty WHERE user_id = :uid AND product_id = :pid');
            $upd->execute([':qty' => $quantity, ':uid' => $userId, ':pid' => $productId]);
            $msg = 'Cart quantity updated.';
        }
    } elseif ($action === 'remove') {
        $del = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid');
        $del->execute([':uid' => $userId, ':pid' => $productId]);
        $msg = 'Item removed from cart.';
    } else {
        throw new InvalidArgumentException('Unsupported cart action.');
    }

    $itemsStmt = $pdo->prepare("
        SELECT c.quantity, p.price, p.discount_price
        FROM cart c
        JOIN products p ON p.id = c.product_id
        WHERE c.user_id = :uid
    ");
    $itemsStmt->execute([':uid' => $userId]);
    $totals = calculate_cart_totals($itemsStmt->fetchAll());

    echo json_encode([
        'ok'      => true,
        'message' => $msg,
        'totals'  => $totals,
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => $e->getMessage(),
    ]);
}
