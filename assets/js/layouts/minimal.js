/**
 * Unstoppable Restaurant - Minimal layout behaviour.
 *
 * Loaded as a file (not printed inside the shortcode output) so WordPress
 * content filters can't rewrite characters like && in it.
 *
 * @package Unstoppable_Restaurant
 */
(function() {
    // Tab switching
    document.querySelectorAll('.urm-sidebar-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = this.getAttribute('data-target');
            
            // Update sidebar buttons
            document.querySelectorAll('.urm-sidebar-btn').forEach(function(b) { 
                b.classList.remove('active'); 
            });
            this.classList.add('active');
            
            // Update panels
            document.querySelectorAll('.urm-panel').forEach(function(p) { 
                p.classList.remove('active'); 
            });
            document.getElementById('panel-' + target).classList.add('active');
            
            // Scroll to top of main area on mobile
            if (window.innerWidth < 768) {
                document.querySelector('.urm-main').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
    
    // Select product - add to cart with menu context
    // Hands off to the shared cart code, so Minimal gets the cart drawer,
    // the options popup for products with modifiers, and the shipping guard.
    window.urmSelectProduct = function(productId, btn) {
        btn = btn || (window.event && window.event.target) || null;
        var productEl = btn ? btn.closest('.urm-product') : null;

        var menuContext = {};
        if (productEl) {
            if (productEl.dataset.menuId) menuContext.menu_id = productEl.dataset.menuId;
            if (productEl.dataset.menuSlug) menuContext.menu_slug = productEl.dataset.menuSlug;
            if (productEl.dataset.categoryId) menuContext.category_id = productEl.dataset.categoryId;
            if (productEl.dataset.categoryName) menuContext.category_name = productEl.dataset.categoryName;
        }

        var ur = window.UnstoppableRestaurant;
        if (ur && ur.Cart && typeof ur.Cart.addToCart === 'function') {
            ur.Cart.addToCart(productId, 1, { menu_context: menuContext }, btn);
            return;
        }

        // Fallback if the shared cart script isn't available.
        var config = window.urstConfig || {};
        if (!config.ajaxUrl) return;

        var originalText = btn ? btn.textContent : '';
        if (btn) btn.disabled = true;

        var formData = new FormData();
        formData.append('action', 'urst_add_to_cart');
        formData.append('nonce', config.nonce || '');
        formData.append('product_id', productId);
        formData.append('quantity', 1);
        formData.append('menu_context', JSON.stringify(menuContext));

        fetch(config.ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin' })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (btn) btn.textContent = data && data.success ? '\u2713' : ((data && data.data && data.data.message) || '!');
                if (typeof jQuery !== 'undefined') {
                    jQuery(document.body).trigger('wc_fragment_refresh');
                }
            })
            .catch(function() {
                if (btn) btn.textContent = '!';
            })
            .finally(function() {
                setTimeout(function() {
                    if (!btn) return;
                    btn.disabled = false;
                    btn.textContent = originalText;
                }, 2000);
            });
    };
})();
