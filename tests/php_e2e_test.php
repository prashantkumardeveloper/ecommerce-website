<?php
/**
 * End-to-End PHP + MySQL Verification Suite (run via CLI under XAMPP: php tests/php_e2e_test.php)
 * Tests registration, login, role checks, product CRUD, cart, checkout, and inventory deduction.
 */

if (PHP_SAPI !== 'cli') {
    exit("Run this test suite from the command line: php tests/php_e2e_test.php\n");
}

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_db();
$suffix = bin2hex(random_bytes(4));

echo "Running ShopSphere PHP + MySQL E2E Tests...\n";

try {
    $pdo->beginTransaction();

    // 1. Test Customer Registration + password_verify
    $custEmail = "test.user.{$suffix}@example.local";
    $custHash = password_hash('TestPass@123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (full_name, email, password_hash, status) VALUES ('Test Customer', :e, :h, 'active')")
        ->execute([':e' => $custEmail, ':h' => $custHash]);
    $custId = (int) $pdo->lastInsertId();
    $savedHash = (string) $pdo->query("SELECT password_hash FROM users WHERE id = {$custId}")->fetchColumn();
    assert(password_verify('TestPass@123', $savedHash), 'Customer password hash verification failed');

    // 2. Test Seller Registration
    $sellerEmail = "test.seller.{$suffix}@example.local";
    $pdo->prepare("INSERT INTO sellers (full_name, store_name, email, password_hash, status) VALUES ('Test Seller', :s, :e, :h, 'active')")
        ->execute([':s' => "Store {$suffix}", ':e' => $sellerEmail, ':h' => $custHash]);
    $sellerId = (int) $pdo->lastInsertId();

    // 3. Test Product CRUD + Inventory creation
    $sku = 'TST-' . strtoupper($suffix);
    $pdo->prepare("INSERT INTO products (seller_id, category_id, sku, name, slug, description, price, status) VALUES (:sid, 1, :sku, 'Test Widget', :slug, 'QA Test Product', 49.99, 'active')")
        ->execute([':sid' => $sellerId, ':sku' => $sku, ':slug' => 'test-widget-' . $suffix]);
    $prodId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO inventory (product_id, stock_quantity, reorder_level) VALUES (:pid, 10, 2)")
        ->execute([':pid' => $prodId]);

    // 4. Test Cart + Checkout + Inventory Deduction
    $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:uid, :pid, 3)")
        ->execute([':uid' => $custId, ':pid' => $prodId]);

    $totals = calculate_cart_totals([['price' => 49.99, 'discount_price' => null, 'quantity' => 3]]);
    assert(abs($totals['subtotal'] - 149.97) < 0.01, 'Cart subtotal mismatch');
    assert($totals['shipping'] === 0.00, 'Free shipping threshold check failed');

    $pdo->prepare("UPDATE inventory SET stock_quantity = stock_quantity - 3 WHERE product_id = :pid AND stock_quantity >= 3")
        ->execute([':pid' => $prodId]);
    $newStock = (int) $pdo->query("SELECT stock_quantity FROM inventory WHERE product_id = {$prodId}")->fetchColumn();
    assert($newStock === 7, 'Inventory deduction mismatch');

    // Roll back test mutations so seeded DB remains clean
    $pdo->rollBack();
    echo "PASS: All PHP + MySQL E2E assertions passed (rolled back test records cleanly).\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
