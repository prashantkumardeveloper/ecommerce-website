<?php
$pageTitle = 'Checkout — ShopSphere';
require_once __DIR__ . '/includes/header.php';

$auth = require_role('user');
$userId = (int) $auth['id'];

$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$userStmt->execute([':id' => $userId]);
$user = $userStmt->fetch();

$cartStmt = $pdo->prepare("
    SELECT c.quantity, p.id AS product_id, p.seller_id, p.name, p.price, p.discount_price,
           COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM cart c
    JOIN products p ON p.id = c.product_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE c.user_id = :uid
");
$cartStmt->execute([':uid' => $userId]);
$cartItems = $cartStmt->fetchAll();

if (empty($cartItems)) {
    set_flash('error', 'Your cart is empty. Add products before checking out.');
    redirect('products.php');
}

$totals = calculate_cart_totals($cartItems);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $shippingName   = trim($_POST['shipping_name'] ?? '');
    $shippingPhone  = trim($_POST['shipping_phone'] ?? '');
    $shippingAddr   = trim($_POST['shipping_address'] ?? '');
    $shippingCity   = trim($_POST['shipping_city'] ?? '');
    $shippingState  = trim($_POST['shipping_state'] ?? '');
    $shippingPostal = trim($_POST['shipping_postal'] ?? '');
    $paymentMethod  = $_POST['payment_method'] ?? 'card';
    $notes          = trim($_POST['notes'] ?? '');

    if ($shippingName === '' || $shippingPhone === '' || $shippingAddr === '' || $shippingCity === '' || $shippingState === '' || $shippingPostal === '') {
        $errors[] = 'Please complete all required shipping address fields.';
    }
    if (!in_array($paymentMethod, ['card', 'upi', 'cod', 'netbanking'], true)) {
        $errors[] = 'Invalid payment method selected.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-read cart and lock inventory rows to prevent race conditions
            $lockedStmt = $pdo->prepare("
                SELECT c.quantity, p.id AS product_id, p.seller_id, p.name, p.price, p.discount_price,
                       i.stock_quantity
                FROM cart c
                JOIN products p ON p.id = c.product_id
                JOIN inventory i ON i.product_id = p.id
                WHERE c.user_id = :uid AND p.status = 'active'
                FOR UPDATE
            ");
            $lockedStmt->execute([':uid' => $userId]);
            $lockedItems = $lockedStmt->fetchAll();

            if (empty($lockedItems)) {
                throw new RuntimeException('Your cart has no active items.');
            }

            foreach ($lockedItems as $item) {
                if ((int) $item['quantity'] > (int) $item['stock_quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . $item['name'] . '. Available: ' . (int) $item['stock_quantity']);
                }
            }

            $lockedTotals = calculate_cart_totals($lockedItems);
            $orderNumber = 'ORD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $paymentStatus = ($paymentMethod === 'cod') ? 'pending' : 'paid';

            // Auto-assign least-loaded active staff member if available
            $staffId = $pdo->query("
                SELECT s.id
                FROM staff s
                LEFT JOIN orders o ON o.assigned_staff_id = s.id AND o.order_status NOT IN ('delivered', 'cancelled')
                WHERE s.status = 'active'
                GROUP BY s.id
                ORDER BY COUNT(o.id) ASC, s.id ASC
                LIMIT 1
            ")->fetchColumn();

            $orderIns = $pdo->prepare("
                INSERT INTO orders (
                    order_number, user_id, assigned_staff_id,
                    subtotal, tax_amount, shipping_amount, total_amount,
                    payment_method, payment_status, order_status,
                    shipping_name, shipping_phone, shipping_address,
                    shipping_city, shipping_state, shipping_postal, notes
                ) VALUES (
                    :order_number, :user_id, :staff_id,
                    :subtotal, :tax, :shipping, :total,
                    :pay_method, :pay_status, 'confirmed',
                    :s_name, :s_phone, :s_addr, :s_city, :s_state, :s_postal, :notes
                )
            ");
            $orderIns->execute([
                ':order_number' => $orderNumber,
                ':user_id'      => $userId,
                ':staff_id'     => $staffId ?: null,
                ':subtotal'     => $lockedTotals['subtotal'],
                ':tax'          => $lockedTotals['tax'],
                ':shipping'     => $lockedTotals['shipping'],
                ':total'        => $lockedTotals['total'],
                ':pay_method'   => $paymentMethod,
                ':pay_status'   => $paymentStatus,
                ':s_name'       => $shippingName,
                ':s_phone'      => $shippingPhone,
                ':s_addr'       => $shippingAddr,
                ':s_city'       => $shippingCity,
                ':s_state'      => $shippingState,
                ':s_postal'     => $shippingPostal,
                ':notes'        => $notes !== '' ? $notes : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemIns = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, seller_id, product_name, unit_price, quantity, line_total, item_status)
                VALUES (:oid, :pid, :sid, :pname, :uprice, :qty, :ltotal, 'pending')
            ");
            $stockUpd = $pdo->prepare("
                UPDATE inventory
                SET stock_quantity = stock_quantity - :qty
                WHERE product_id = :pid AND stock_quantity >= :qty_check
            ");

            foreach ($lockedItems as $item) {
                $unit = effective_price($item);
                $qty = (int) $item['quantity'];
                $lineTotal = round($unit * $qty, 2);

                $itemIns->execute([
                    ':oid'    => $orderId,
                    ':pid'    => $item['product_id'],
                    ':sid'    => $item['seller_id'],
                    ':pname'  => $item['name'],
                    ':uprice' => $unit,
                    ':qty'    => $qty,
                    ':ltotal' => $lineTotal,
                ]);

                $stockUpd->execute([
                    ':qty'       => $qty,
                    ':pid'       => $item['product_id'],
                    ':qty_check' => $qty,
                ]);

                if ($stockUpd->rowCount() === 0) {
                    throw new RuntimeException('Inventory lock check failed for ' . $item['name']);
                }
            }

            $pdo->prepare('DELETE FROM cart WHERE user_id = :uid')->execute([':uid' => $userId]);
            $pdo->commit();

            set_flash('success', "Order {$orderNumber} placed successfully!");
            redirect('user/orders.php?highlight=' . urlencode($orderNumber));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}
?>

<main class="section">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Secure Checkout</h1>
                <p>Complete shipping and payment details to place your order</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="cart-layout">
            <form method="POST" class="card form-card" data-validate="true">
                <?= csrf_field() ?>
                <h2>Shipping Information</h2>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="shipping_name">Recipient Name *</label>
                        <input id="shipping_name" type="text" name="shipping_name" required value="<?= e($_POST['shipping_name'] ?? $user['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="shipping_phone">Phone Number *</label>
                        <input id="shipping_phone" type="text" name="shipping_phone" required value="<?= e($_POST['shipping_phone'] ?? $user['phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="shipping_address">Street Address *</label>
                    <input id="shipping_address" type="text" name="shipping_address" required value="<?= e($_POST['shipping_address'] ?? $user['address'] ?? '') ?>">
                </div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="shipping_city">City *</label>
                        <input id="shipping_city" type="text" name="shipping_city" required value="<?= e($_POST['shipping_city'] ?? $user['city'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="shipping_state">State *</label>
                        <input id="shipping_state" type="text" name="shipping_state" required value="<?= e($_POST['shipping_state'] ?? $user['state'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="shipping_postal">Postal Code *</label>
                        <input id="shipping_postal" type="text" name="shipping_postal" required value="<?= e($_POST['shipping_postal'] ?? $user['postal_code'] ?? '') ?>">
                    </div>
                </div>

                <h2>Payment Method</h2>
                <div class="payment-options">
                    <label class="radio-card"><input type="radio" name="payment_method" value="card" checked> Credit / Debit Card</label>
                    <label class="radio-card"><input type="radio" name="payment_method" value="upi"> UPI Instant Pay</label>
                    <label class="radio-card"><input type="radio" name="payment_method" value="netbanking"> NetBanking</label>
                    <label class="radio-card"><input type="radio" name="payment_method" value="cod"> Cash on Delivery</label>
                </div>

                <div class="form-group">
                    <label for="notes">Delivery Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="2"><?= e($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn-primary btn-block">Place Order (<?= e(format_price($totals['total'])) ?>)</button>
            </form>

            <aside class="card summary-card">
                <h2>Order Items (<?= (int) $totals['item_count'] ?>)</h2>
                <ul class="checkout-items">
                    <?php foreach ($cartItems as $item): ?>
                        <li>
                            <span><?= e($item['name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                            <strong><?= e(format_price(effective_price($item) * (int) $item['quantity'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <hr>
                <div class="summary-row"><span>Subtotal</span><span><?= e(format_price($totals['subtotal'])) ?></span></div>
                <div class="summary-row"><span>Tax (10%)</span><span><?= e(format_price($totals['tax'])) ?></span></div>
                <div class="summary-row"><span>Shipping</span><span><?= e(format_price($totals['shipping'])) ?></span></div>
                <hr>
                <div class="summary-row summary-total"><span>Total</span><span><?= e(format_price($totals['total'])) ?></span></div>
            </aside>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
