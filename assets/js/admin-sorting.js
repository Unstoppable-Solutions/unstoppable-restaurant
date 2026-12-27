/**
 * Unstoppable Restaurant - Menu Order admin page.
 *
 * Drag-and-drop ordering for categories and products. Config comes from
 * urstSortingConfig (wp_localize_script in Sorting.php).
 *
 * @package Unstoppable_Restaurant
 */
// Runs on DOM ready, after WordPress has loaded jQuery UI Sortable in the footer.
jQuery(function($) {
    const config = window.urstSortingConfig || {};
    const i18n = config.i18n || {};

    let saveTimeout;

    function showSaveStatus() {
        $('#urst-save-status').addClass('is-visible');
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            $('#urst-save-status').removeClass('is-visible');
        }, 2000);
    }

    // Category sorting
    $('#urst-category-list').sortable({
        handle: '.urst-sortable-handle',
        placeholder: 'urst-sortable-item ui-sortable-placeholder',
        update: function() {
            const order = $(this).sortable('toArray', { attribute: 'data-id' });
            
            $.post(config.ajaxUrl, {
                action: 'urst_save_category_order',
                nonce: config.nonce,
                order: order
            }, function(response) {
                if (response.success) {
                    showSaveStatus();
                }
            });
        }
    });

    // Product sorting
    $('#urst-product-list').sortable({
        handle: '.urst-sortable-handle',
        placeholder: 'urst-sortable-item ui-sortable-placeholder',
        update: function() {
            const order = $(this).sortable('toArray', { attribute: 'data-id' });
            
            $.post(config.ajaxUrl, {
                action: 'urst_save_product_order',
                nonce: config.nonce,
                order: order
            }, function(response) {
                if (response.success) {
                    showSaveStatus();
                }
            });
        }
    });

    // Edit products button
    $('.urst-edit-products').on('click', function() {
        const categoryId = $(this).data('category-id');
        const categoryName = $(this).data('category-name');
        
        $('#urst-products-title').text(categoryName);
        $('#urst-product-list').empty().append($('<li class="urst-sorting-loading"></li>').text(i18n.loading || 'Loading...'));
        $('#urst-no-products').hide();
        $('#urst-products-panel').show();
        
        // Fetch products via AJAX
        $.post(config.ajaxUrl, {
            action: 'urst_get_category_products',
            nonce: config.nonce,
            category_id: categoryId
        }, function(response) {
            if (response.success && response.data.products.length) {
                const $list = $('#urst-product-list').empty();
                response.data.products.forEach(function(product) {
                    // Built with .text() so product names are never parsed as HTML.
                    $('<li class="urst-sortable-item"></li>')
                        .attr('data-id', parseInt(product.id, 10))
                        .append('<span class="urst-sortable-handle dashicons dashicons-menu"></span>')
                        .append($('<span class="urst-sortable-name"></span>').text(product.title))
                        .appendTo($list);
                });
                $('#urst-product-list').sortable('refresh');
            } else {
                $('#urst-product-list').html('');
                $('#urst-no-products').show();
            }
        });
    });

    // Back to categories
    $('.urst-back-to-categories').on('click', function() {
        $('#urst-products-panel').hide();
    });
});
