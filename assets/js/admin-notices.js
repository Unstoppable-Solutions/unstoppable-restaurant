/**
 * Unstoppable Restaurant - dismissible notices on the plugin's own screens.
 *
 * Config comes from urstNoticesConfig (wp_localize_script in Admin_Notices.php).
 *
 * @package Unstoppable_Restaurant
 */
jQuery(function($) {
    const config = window.urstNoticesConfig || {};

    $(document).on('click', '.urst-notice .notice-dismiss, .urst-dismiss-notice', function(e) {
        const $notice = $(this).closest('.urst-notice');
        const noticeType = $notice.data('notice');
        const noticeCode = $notice.data('code') || '';

        if (noticeType && config.ajaxUrl) {
            $.post(config.ajaxUrl, {
                action: 'urst_dismiss_notice',
                notice: noticeType,
                code: noticeCode,
                nonce: config.nonce
            });
        }

        if ($(this).hasClass('urst-dismiss-notice')) {
            e.preventDefault();
            $notice.fadeOut();
        }
    });
});
