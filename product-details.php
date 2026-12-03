<?php
$pageTitle = 'Product Details — ShopSphere';
require_once __DIR__ . '/includes/header.php';

$productId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug,
           s.store_name, s.full_name AS seller_name,
           COALESCE(i.stock_quantity, 0) AS stock_quantity,
           COALESCE(i.warehouse_location, 'WH-MAIN') AS warehouse_location
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.id = :id AND p.status = 'active'
    LIMIT 1
");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found or no longer available.');
    redirect('products.php');
}

// Handle standard POST fallback for Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    require_valid_csrf();
    if (!is_logged_in('user')) {
        set_flash('error', 'Please sign in as a Customer to add items to your cart.');
        redirect('login.php?role=user');
    }
    $qty = max(1, (int) ($_POST['quantity'] ?? 1));
    $stock = (int) $product['stock_quantity'];
    if ($qty > $stock) {
        set_flash('error', 'Requested quantity exceeds available stock.');
        redirect('product-details.php?id=' . $productId);
    }

    $uid = current_auth()['id'];
    $existStmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid');
    $existStmt->execute([':uid' => $uid, ':pid' => $productId]);
    $existing = $existStmt->fetch();

    if ($existing) {
        $newQty = min($stock, (int) $existing['quantity'] + $qty);
        $upd = $pdo->prepare('UPDATE cart SET quantity = :qty WHERE id = :id');
        $upd->execute([':qty' => $newQty, ':id' => $existing['id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (:uid, :pid, :qty)');
        $ins->execute([':uid' => $uid, ':pid' => $productId, ':qty' => $qty]);
    }
    set_flash('success', $product['name'] . ' added to your cart.');
    redirect('cart.php');
}

$relStmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, s.store_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.category_id = :cid AND p.id <> :pid AND p.status = 'active'
    ORDER BY p.rating DESC
    LIMIT 4
");
$relStmt->execute([':cid' => $product['category_id'], ':pid' => $productId]);
$related = $relStmt->fetchAll();

$effPrice = effective_price($product);
$discPct = discount_percent($product);
$stock = (int) $product['stock_quantity'];
?>

<main class="section">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Home</a> /
            <a href="<?= e(base_url('products.php?category=' . urlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a> /
            <span><?= e($product['name']) ?></span>
        </div>

        <div class="detail-grid">
            <div class="detail-media">
                <img src="<?= e(base_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>">
            </div>

            <div class="detail-info">
                <span class="badge badge-neutral"><?= e($product['category_name']) ?></span>
                <h1><?= e($product['name']) ?></h1>
                <div class="detail-meta">
                    <span class="rating-text"><?= e(render_stars($product['rating'])) ?> <?= e((string) $product['rating']) ?> (<?= (int) $product['review_count'] ?> reviews)</span>
                    <span>&middot;</span>
                    <span>SKU: <strong><?= e($product['sku']) ?></strong></span>
                </div>

                <div class="detail-price">
                    <span class="price-lg"><?= e(format_price($effPrice)) ?></span>
                    <?php if ($discPct > 0): ?>
                        <span class="price-old"><?= e(format_price($product['price'])) ?></span>
                        <span class="badge badge-success">Save <?= $discPct ?>%</span>
                    <?php endif; ?>
                </div>

                <p class="detail-desc"><?= e($product['description']) ?></p>

                <div class="detail-specs">
                    <div><span>Sold By</span><strong><?= e($product['store_name']) ?></strong></div>
                    <div><span>Warehouse</span><strong><?= e($product['warehouse_location']) ?></strong></div>
                    <div>
                        <span>Availability</span>
                        <?php if ($stock > 10): ?>
                            <strong class="text-success">In Stock (<?= $stock ?> units)</strong>
                        <?php elseif ($stock > 0): ?>
                            <strong class="text-warning">Low Stock (Only <?= $stock ?> left)</strong>
                        <?php else: ?>
                            <strong class="text-danger">Out of Stock</strong>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($stock > 0): ?>
                    <form method="POST" class="detail-cart-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_to_cart">
                        <label for="qtyInput">Quantity</label>
                        <input id="qtyInput" type="number" name="quantity" value="1" min="1" max="<?= $stock ?>">
                        <button type="submit" class="btn-primary">Add to Cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <section class="related-section">
                <h2>Related in <?= e($product['category_name']) ?></h2>
                <div class="product-grid">
                    <?php foreach ($related as $rel): ?>
                        <article class="product-card">
                            <a href="<?= e(base_url('product-details.php?id=' . (int) $rel['id'])) ?>" class="product-thumb">
                                <img src="<?= e(base_url($rel['image_url'])) ?>" alt="<?= e($rel['name']) ?>">
                            </a>
                            <div class="product-body">
                                <h3 class="product-title">
                                    <a href="<?= e(base_url('product-details.php?id=' . (int) $rel['id'])) ?>"><?= e($rel['name']) ?></a>
                                </h3>
                                <div class="product-footer">
                                    <span class="price-now"><?= e(format_price(effective_price($rel))) ?></span>
                                    <a href="<?= e(base_url('product-details.php?id=' . (int) $rel['id'])) ?>" class="btn-outline-sm">View</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
