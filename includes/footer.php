<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand footer-brand">
                <span class="brand-mark">S</span>
                <span><?= e(site_config('project_name')) ?></span>
            </div>
            <p class="footer-desc">
                <?= e(site_config('project_tagline')) ?> featuring Customer storefront, Seller hub, Staff fulfillment, and Admin governance powered by PHP &amp; MySQL.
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
            <h4>Support &amp; Contact</h4>
            <ul>
                <li><a href="<?= e(base_url('index.php#contact-support')) ?>">Contact &amp; Support</a></li>
                <li><a href="mailto:<?= e(site_config('support_email')) ?>"><?= e(site_config('support_email')) ?></a></li>
                <li><a href="tel:<?= e(site_config('support_phone_tel')) ?>"><?= e(site_config('support_phone')) ?></a></li>
                <li><a href="<?= e(site_config('whatsapp_url')) ?>" target="_blank" rel="noopener noreferrer">WhatsApp Support</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-wrap">
            <span>
                Designed &amp; Developed by
                <a href="<?= e(site_config('github_profile')) ?>" target="_blank" rel="noopener noreferrer" class="footer-dev-link"><?= e(site_config('developer_name')) ?></a>
            </span>
            <span><?= e(site_config('project_tagline')) ?></span>
        </div>
    </div>
</footer>
<div id="toastContainer" class="toast-container"></div>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
