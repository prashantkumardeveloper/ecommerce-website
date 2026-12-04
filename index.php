<?php
$pageTitle = 'ShopSphere — Multi-Role E-Commerce Marketplace';
require_once __DIR__ . '/includes/header.php';

$catStmt = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.id ASC
");
$categories = $catStmt->fetchAll();

$featStmt = $pdo->query("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug,
           s.store_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.status = 'active' AND s.status = 'active'
    ORDER BY p.rating DESC, p.review_count DESC
    LIMIT 12
");
$featuredProducts = $featStmt->fetchAll();

$totalCatalog = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
?>

<main>
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="hero-eyebrow">Multi-Role Marketplace Platform</span>
                <h1>Everything You Need, Curated Across Trusted Sellers</h1>
                <p>
                    Explore <strong><?= $totalCatalog ?>+</strong> quality products across 8 categories with real-time inventory tracking, instant cart updates, atomic checkout, and dedicated dashboards for Customers, Sellers, Staff, and Admins.
                </p>
                <div class="hero-actions">
                    <a href="<?= e(base_url('products.php')) ?>" class="btn-primary">Browse All Products</a>
                    <a href="<?= e(base_url('register.php')) ?>" class="btn-outline">Create Account</a>
                </div>
                <div class="hero-stats">
                    <div><strong><?= $totalCatalog ?>+</strong><span>Active Products</span></div>
                    <div><strong><?= count($categories) ?></strong><span>Categories</span></div>
                    <div><strong>4</strong><span>Role Portals</span></div>
                </div>
            </div>
            <div class="hero-panel">
                <div class="role-card-grid">
                    <a href="<?= e(base_url('products.php')) ?>" class="role-mini-card">
                        <span class="role-tag badge-success">Customer</span>
                        <h3>Shop &amp; Track Orders</h3>
                        <p>Search 50+ products, manage cart, and checkout securely.</p>
                    </a>
                    <a href="<?= e(base_url('login.php?role=seller')) ?>" class="role-mini-card">
                        <span class="role-tag badge-warning">Seller</span>
                        <h3>Manage Storefront</h3>
                        <p>Publish products, update stock, and monitor store revenue.</p>
                    </a>
                    <a href="<?= e(base_url('login.php?role=staff')) ?>" class="role-mini-card">
                        <span class="role-tag badge-neutral">Staff</span>
                        <h3>Order Fulfillment</h3>
                        <p>Process assigned orders and inspect warehouse stock.</p>
                    </a>
                    <a href="<?= e(base_url('login.php?role=admin')) ?>" class="role-mini-card">
                        <span class="role-tag badge-danger">Admin</span>
                        <h3>Platform Control</h3>
                        <p>Govern users, sellers, staff, categories, and inventory.</p>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Shop by Category</h2>
                    <p>Browse curated collections across every department</p>
                </div>
                <a href="<?= e(base_url('products.php')) ?>" class="link-arrow">View Full Catalog &rarr;</a>
            </div>
            <div class="category-grid">
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= e(base_url('products.php?category=' . urlencode($cat['slug']))) ?>" class="category-card">
                        <h3><?= e($cat['name']) ?></h3>
                        <p><?= e($cat['description']) ?></p>
                        <span class="cat-count"><?= (int) $cat['product_count'] ?> products</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Top-Rated Products</h2>
                    <p>Customer favorites with live stock availability</p>
                </div>
                <a href="<?= e(base_url('products.php?sort=rating')) ?>" class="link-arrow">See All <?= $totalCatalog ?> Products &rarr;</a>
            </div>

            <div class="product-grid">
                <?php foreach ($featuredProducts as $product):
                    $effPrice = effective_price($product);
                    $discPct = discount_percent($product);
                    $inStock = (int) $product['stock_quantity'] > 0;
                ?>
                    <article class="product-card">
                        <a href="<?= e(base_url('product-details.php?id=' . (int) $product['id'])) ?>" class="product-thumb">
                            <?php if ($discPct > 0): ?>
                                <span class="badge-discount">-<?= $discPct ?>%</span>
                            <?php endif; ?>
                            <img src="<?= e(base_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        </a>
                        <div class="product-body">
                            <div class="product-meta">
                                <span><?= e($product['category_name']) ?></span>
                                <span class="rating-text"><?= e(render_stars($product['rating'])) ?> (<?= (int) $product['review_count'] ?>)</span>
                            </div>
                            <h3 class="product-title">
                                <a href="<?= e(base_url('product-details.php?id=' . (int) $product['id'])) ?>"><?= e($product['name']) ?></a>
                            </h3>
                            <p class="product-seller">by <?= e($product['store_name']) ?></p>
                            <div class="product-footer">
                                <div class="price-box">
                                    <span class="price-now"><?= e(format_price($effPrice)) ?></span>
                                    <?php if ($discPct > 0): ?>
                                        <span class="price-old"><?= e(format_price($product['price'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($inStock): ?>
                                    <button type="button" class="btn-add-cart" data-product-id="<?= (int) $product['id'] ?>">Add to Cart</button>
                                <?php else: ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section support-section" id="contact-support">
        <div class="container">
            <div class="support-shell">
                <div class="support-intro">
                    <span class="hero-eyebrow">Direct Developer Support</span>
                    <h2>Contact &amp; Support</h2>
                    <p>
                        Have questions, feedback, or technical assistance? Contact the developer directly. I'm here to help!
                    </p>
                    <div class="support-cta-row">
                        <a href="mailto:<?= e(site_config('support_email')) ?>" class="btn-primary">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2zm0 2 8 5 8-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Send Email
                        </a>
                        <a href="tel:<?= e(site_config('support_phone_tel')) ?>" class="btn-support-ghost">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Call Now
                        </a>
                        <a href="<?= e(site_config('whatsapp_url')) ?>" target="_blank" rel="noopener noreferrer" class="btn-whatsapp">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            WhatsApp
                        </a>
                    </div>
                </div>

                <div class="support-cards">
                    <div class="support-card">
                        <div class="support-icon">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <div>
                            <span class="support-label">Developer</span>
                            <a href="<?= e(site_config('github_profile')) ?>" target="_blank" rel="noopener noreferrer" class="support-value">
                                <?= e(site_config('developer_name')) ?>
                            </a>
                        </div>
                    </div>

                    <div class="support-card">
                        <div class="support-icon">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2zm0 2 8 5 8-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <div>
                            <span class="support-label">Support Email</span>
                            <a href="mailto:<?= e(site_config('support_email')) ?>" class="support-value">
                                <?= e(site_config('support_email')) ?>
                            </a>
                        </div>
                    </div>

                    <div class="support-card">
                        <div class="support-icon">
                            <svg class="icon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <div>
                            <span class="support-label">Support Mobile</span>
                            <a href="tel:<?= e(site_config('support_phone_tel')) ?>" class="support-value">
                                <?= e(site_config('support_phone')) ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
