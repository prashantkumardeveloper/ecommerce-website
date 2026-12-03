<?php
$pageTitle = 'Product Catalog — ShopSphere';
require_once __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'featured';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

$where = ["p.status = 'active'", "s.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE :q1 OR p.description LIKE :q2 OR p.sku LIKE :q3 OR c.name LIKE :q4)";
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

if ($categorySlug !== '') {
    $where[] = "c.slug = :cat_slug";
    $params[':cat_slug'] = $categorySlug;
}

if ($minPrice !== '' && is_numeric($minPrice)) {
    $where[] = "COALESCE(p.discount_price, p.price) >= :min_price";
    $params[':min_price'] = (float) $minPrice;
}

if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $where[] = "COALESCE(p.discount_price, p.price) <= :max_price";
    $params[':max_price'] = (float) $maxPrice;
}

$orderBy = match ($sort) {
    'price_asc'  => 'COALESCE(p.discount_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.discount_price, p.price) DESC',
    'rating'     => 'p.rating DESC, p.review_count DESC',
    'newest'     => 'p.id DESC',
    default      => 'p.id ASC',
};

$whereSql = implode(' AND ', $where);

$countSql = "
    SELECT COUNT(*)
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    WHERE {$whereSql}
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$dataSql = "
    SELECT p.*, c.name AS category_name, c.slug AS category_slug,
           s.store_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
";
$dataStmt = $pdo->prepare($dataSql);
$dataStmt->execute($params);
$products = $dataStmt->fetchAll();

$categories = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();
?>

<main class="section">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Product Catalog</h1>
                <p>Showing <?= count($products) ?> of <?= $totalItems ?> products</p>
            </div>
        </div>

        <form method="GET" action="<?= e(base_url('products.php')) ?>" class="filter-bar">
            <input type="text" name="q" placeholder="Search keyword or SKU..." value="<?= e($q) ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="min_price" step="0.01" min="0" placeholder="Min $" value="<?= e((string) $minPrice) ?>">
            <input type="number" name="max_price" step="0.01" min="0" placeholder="Max $" value="<?= e((string) $maxPrice) ?>">
            <select name="sort">
                <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Sort: Featured</option>
                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            </select>
            <button type="submit" class="btn-primary-sm">Apply</button>
            <a href="<?= e(base_url('products.php')) ?>" class="btn-outline-sm">Reset</a>
        </form>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <h3>No matching products found</h3>
                <p>Try adjusting your search keywords, category, or price range.</p>
                <a href="<?= e(base_url('products.php')) ?>" class="btn-primary">Browse All Products</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product):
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
                            <p class="product-seller">SKU: <?= e($product['sku']) ?> &middot; <?= e($product['store_name']) ?></p>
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

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Catalog pagination">
                    <?php for ($p = 1; $p <= $totalPages; $p++):
                        $qs = http_build_query([
                            'q'         => $q,
                            'category'  => $categorySlug,
                            'min_price' => $minPrice,
                            'max_price' => $maxPrice,
                            'sort'      => $sort,
                            'page'      => $p,
                        ]);
                    ?>
                        <a href="<?= e(base_url('products.php?' . $qs)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
