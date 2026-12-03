<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand footer-brand">
                <span class="brand-mark">S</span>
                <span>ShopSphere</span>
            </div>
            <p class="footer-desc">
                Full-stack multi-role e-commerce marketplace featuring Customer storefront, Seller hub, Staff fulfillment, and Admin governance powered by PHP &amp; MySQL.
            </p>
        </div>
        <div>
            <h4>Shop</h4>
            <ul>
                <li><a href="<?= e(base_url('products.php')) ?>">All Products</a></li>
                <li><a href="<?= e(base_url('products.php?category=electronics')) ?>">Electronics</a></li>
                <li><a href="<?= e(base_url('products.php?category=fashion-apparel')) ?>">Fashion &amp; Apparel</a></li>
                <li><a href="<?= e(base_url('products.php?category=home-kitchen')) ?>">Home &amp; Kitchen</a></li>
            </ul>
        </div>
        <div>
            <h4>Portals</h4>
            <ul>
                <li><a href="<?= e(base_url('login.php?role=user')) ?>">Customer Login</a></li>
                <li><a href="<?= e(base_url('login.php?role=seller')) ?>">Seller Portal</a></li>
                <li><a href="<?= e(base_url('login.php?role=staff')) ?>">Staff Fulfillment</a></li>
                <li><a href="<?= e(base_url('login.php?role=admin')) ?>">Admin Console</a></li>
            </ul>
        </div>
        <div>
            <h4>Account &amp; Setup</h4>
            <ul>
                <li><a href="<?= e(base_url('register.php')) ?>">Create Account</a></li>
                <li><a href="<?= e(base_url('cart.php')) ?>">Shopping Cart</a></li>
                <li><a href="<?= e(base_url('user/orders.php')) ?>">Order History</a></li>
                <li><a href="<?= e(base_url('setup.php')) ?>">Local Demo Setup</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-wrap">
            <span>&copy; <?= date('Y') ?> ShopSphere E-Commerce. Built with HTML5, CSS3, JavaScript, PHP &amp; MySQL.</span>
            <span>XAMPP Local Marketplace Architecture</span>
        </div>
    </div>
</footer>
<div id="toastContainer" class="toast-container"></div>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
