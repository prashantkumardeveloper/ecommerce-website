document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');

    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const baseMeta = document.querySelector('meta[name="base-url"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    const baseUrl = baseMeta ? baseMeta.getAttribute('content') : '';

    function showToast(message, isError = false) {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const el = document.createElement('div');
        el.className = 'toast' + (isError ? ' toast-error' : '');
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    // AJAX Add to Cart buttons on catalog / home cards
    document.querySelectorAll('.btn-add-cart').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const productId = Number(btn.dataset.productId || 0);
            if (!productId) return;

            btn.disabled = true;
            const prevText = btn.textContent;
            btn.textContent = 'Adding...';

            try {
                const res = await fetch(`${baseUrl}/api/cart.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({
                        action: 'add',
                        product_id: productId,
                        quantity: 1,
                        csrf_token: csrfToken,
                    }),
                });
                const payload = await res.json();

                if (res.status === 401 && payload.redirect) {
                    showToast(payload.message || 'Please log in first.', true);
                    setTimeout(() => {
                        window.location.href = payload.redirect;
                    }, 900);
                    return;
                }

                if (!payload.ok) {
                    showToast(payload.message || 'Unable to add item.', true);
                } else {
                    const badge = document.getElementById('navCartCount');
                    if (badge && payload.totals) {
                        badge.textContent = String(payload.totals.item_count);
                    }
                    showToast(payload.message || 'Added to cart.');
                }
            } catch (err) {
                showToast('Network error while updating cart.', true);
            } finally {
                btn.disabled = false;
                btn.textContent = prevText;
            }
        });
    });

    // Client-side password confirmation validation
    document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const pw = form.querySelector('input[name="password"], input[name="demo_password"], input[name="new_password"]');
            const confirm = form.querySelector('input[name="confirm_password"]');
            if (pw && confirm && pw.value !== confirm.value) {
                e.preventDefault();
                showToast('Passwords do not match.', true);
                confirm.focus();
            }
        });
    });
});
