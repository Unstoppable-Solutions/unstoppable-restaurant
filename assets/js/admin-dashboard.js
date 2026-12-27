/**
 * Unstoppable Restaurant - Dashboard screen.
 *
 * @package Unstoppable_Restaurant
 */
jQuery(function($) {
    const i18n = (window.urstDashboardConfig && window.urstDashboardConfig.i18n) || {};

    // Copy shortcode.
    $('.urst-copy-btn').on('click', function() {
        const text = $(this).data('copy');
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                alert(i18n.copied);
            });
        }
    });

    // Toggle diagnostics.
    $('.urst-show-diagnostics').on('click', function() {
        $(this).closest('.urst-utility-card').find('.urst-diagnostics-panel').slideToggle();
    });
});
