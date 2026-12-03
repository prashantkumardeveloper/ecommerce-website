<?php
$pageTitle = 'Shopping Cart — ShopSphere';
require_once __DIR__ . '/includes/header.php';

$auth = require_role('user');
$userId = (int) $auth['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $pid = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'update' && $pid > 0) {
        $qty = (int) ($_POST['quantity'] ?? 1);
        if ($qty <= 0) {
            $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid')->execute([':uid' => $userId, ':pid' => $pid]);
            set_flash('success', 'Item removed from cart.');
        } else {
            $stockStmt = $pdo->prepare('SELECT stock_quantity FROM inventory WHERE product_id = :pid');
            $stockStmt->execute([':pid' => $pid]);
            $stock = (int) $stockStmt->fetchColumn();
            if ($qty > $stock) {
                set_flash('error', "Only {$stock} unit(s) available in stock.");
            } else {
                $pdo->prepare('UPDATE cart SET quantity = :qty WHERE user_id = :uid AND product_id = :pid')
                    ->execute([':qty' => $qty, ':uid' => $userId, ':pid' => $pid]);
                set_flash('success', 'Cart updated.');
            }
        }
    } elseif ($action === 'remove' && $pid > 0) {
        $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid')->execute([':uid' => $userId, ':pid' => $pid]);
        set_flash('success', 'Item removed from cart.');
    } elseif ($action === 'clear') {
        $pdo->prepare('DELETE FROM cart WHERE user_id = :uid')->execute([':uid' => $userId]);
        set_flash('success', 'Shopping cart cleared.');
    }
    redirect('cart.php');
}

$stmt = $pdo->prepare("
    SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.sku, p.price, p.discount_price, p.image_url,
           s.store_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM cart c
    JOIN products p ON p.id = c.product_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE c.user_id = :uid
    ORDER BY c.updated_at DESC
");
$stmt->execute([':uid' => $userId]);
$cartItems = $stmt->fetchAll();
$totals = calculate_cart_totals($cartItems);
?>

<main class="section">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Your Shopping Cart</h1>
                <p><?= (int) $totals['item_count'] ?> item(s) ready for checkout</p>
            </div>
            <?php if (!empty($cartItems)): ?>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn-outline-sm">Clear Cart</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($cartItems)): ?>
            <div class="empty-state">
                <h3>Your cart is empty</h3>
                <p>Explore our catalog of 50+ products and add items to your cart.</p>
                <a href="<?= e(base_url('products.php')) ?>" class="btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="card">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th>Line Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item):
                                    $unit = effective_price($item);
                                    $line = $unit * (int) $item['quantity'];
                                ?>
                                    <tr>
                                        <td>
                                            <div class="cart-prod-cell">
                                                <img src="<?= e(base_url($item['image_url'])) ?>" alt="<?= e($item['name']) ?>">
                                                <div>
                                                    <a href="<?= e(base_url('product-details.php?id=' . (int) $item['product_id'])) ?>" class="font-semibold"><?= e($item['name']) ?></a>
                                                    <div class="muted-sm">SKU: <?= e($item['sku']) ?> &middot; Stock: <?= (int) $item['stock_quantity'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= e(format_price($unit)) ?></td>
                                        <td>
                                            <form method="POST" class="qty-inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                                <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, (int) $item['stock_quantity']) ?>">
                                                <button type="submit" class="btn-outline-sm">Update</button>
                                            </form>
                                        </td>
                                        <td><strong><?= e(format_price($line)) ?></strong></td>
                                        <td>
                                            <form method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                                <button type="submit" class="btn-danger-sm">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="card summary-card">
                    <h2>Order Summary</h2>
                    <div class="summary-row"><span>Subtotal</span><span><?= e(format_price($totals['subtotal'])) ?></span></div>
                    <div class="summary-row"><span>Estimated Tax (10%)</span><span><?= e(format_price($totals['tax'])) ?></span></div>
                    <div class="summary-row">
                        <span>Shipping <?= $totals['shipping'] == 0.0 ? '(Free $75+)' : '' ?></span>
                        <span><?= e(format_price($totals['shipping'])) ?></span>
                    </div>
                    <hr>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span><?= e(format_price($totals['total'])) ?></span>
                    </div>
                    <a href="<?= e(base_url('checkout.php')) ?>" class="btn-primary btn-block">Proceed to Checkout</a>
                    <a href="<?= e(base_url('products.php')) ?>" class="btn-outline btn-block">Continue Shopping</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
