<?php
/**
 * Admin Notices Class.
 *
 * Handles all admin dashboard notices for the plugin.
 *
 * @package Unstoppable_Restaurant
 */

namespace Unstoppable\Restaurant\Admin;

use Unstoppable\Restaurant\Core\Assets;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin_Notices class.
 *
 * @since 1.0.0
 */
class Admin_Notices {

    /**
     * Instance.
     *
     * @var Admin_Notices|null
     */
    private static $instance = null;

    /**
     * Plugin prefix.
     *
     * @var string
     */
    private $prefix = 'urst';

    /**
     * Plugin name.
     *
     * @var string
     */
    private $plugin_name = 'Unstoppable Restaurant';

    /**
     * Get instance.
     *
     * @return Admin_Notices
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize notices.
     */
    public function init() {
        add_action( 'admin_notices', array( $this, 'display_notices' ) );
        add_action( 'admin_notices', array( $this, 'display_flash_notices' ) );
        add_action( 'wp_ajax_' . $this->prefix . '_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    /**
     * Enqueue the notice dismissal script on the plugin's own screens.
     */
    public function enqueue_scripts() {
        if ( ! Assets::is_plugin_screen() ) {
            return;
        }

        wp_enqueue_script(
            'urst-admin-notices',
            URST_PLUGIN_URL . 'assets/js/admin-notices.js',
            array( 'jquery' ),
            URST_VERSION,
            true
        );

        wp_localize_script(
            'urst-admin-notices',
            'urstNoticesConfig',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'urst_dismiss_notice' ),
            )
        );
    }

    /**
     * Display all active notices.
     */
    public function display_notices() {
        // Welcome/Setup notice (shows once after activation, on our screens only).
        $this->maybe_show_welcome_notice();
    }

    /**
     * Welcome/Setup notice after plugin activation.
     */
    private function maybe_show_welcome_notice() {
        // Check if already dismissed.
        if ( get_option( $this->prefix . '_welcome_notice_dismissed' ) ) {
            return;
        }

        // Only show to admins.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Notices appear on the plugin's own screens and nowhere else.
        if ( ! Assets::is_plugin_screen() ) {
            return;
        }

        ?>
        <div class="notice notice-success is-dismissible urst-notice" data-notice="welcome">
            <p>
                <strong><?php echo esc_html( $this->plugin_name ); ?></strong> —
                <?php esc_html_e( 'Thanks for installing! Get started by configuring your settings and adding the menu to a page.', 'unstoppable-restaurant' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus' ) ); ?>" class="button button-primary urst-ml-10">
                    <?php esc_html_e( 'Set Up Your Menu', 'unstoppable-restaurant' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * AJAX handler to dismiss notices.
     */
    public function ajax_dismiss_notice() {
        // Verify nonce.
        if ( ! check_ajax_referer( 'urst_dismiss_notice', 'nonce', false ) ) {
            wp_send_json_error( __( 'Invalid security token.', 'unstoppable-restaurant' ) );
        }

        // Verify permissions.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Permission denied.', 'unstoppable-restaurant' ) );
        }

        $notice = isset( $_POST['notice'] ) ? sanitize_key( wp_unslash( $_POST['notice'] ) ) : '';

        if ( empty( $notice ) ) {
            wp_send_json_error( __( 'Invalid notice.', 'unstoppable-restaurant' ) );
        }

        // Whitelist allowed notice types.
        $allowed_notices = array( 'welcome', 'health' );
        if ( ! in_array( $notice, $allowed_notices, true ) ) {
            wp_send_json_error( __( 'Invalid notice type.', 'unstoppable-restaurant' ) );
        }

        // Special handling for health warnings (track individual codes).
        if ( 'health' === $notice ) {
            $code = isset( $_POST['code'] ) ? sanitize_key( wp_unslash( $_POST['code'] ) ) : '';
            if ( $code ) {
                $dismissed = get_option( 'urst_health_warnings_dismissed', array() );
                if ( ! in_array( $code, $dismissed, true ) ) {
                    $dismissed[] = $code;
                    update_option( 'urst_health_warnings_dismissed', $dismissed );
                    update_option( 'urst_health_warnings_dismissed_time', time() );
                }
            }
            wp_send_json_success();
        }

        // Save dismissal.
        update_option( $this->prefix . '_' . $notice . '_notice_dismissed', true );

        wp_send_json_success();
    }

    /**
     * Display flash notices (success/error messages).
     * These are one-time notices triggered by user actions.
     */
    public function display_flash_notices() {
        $notices = get_transient( $this->prefix . '_flash_notices' );

        if ( empty( $notices ) || ! is_array( $notices ) ) {
            return;
        }

        foreach ( $notices as $notice ) {
            $type    = isset( $notice['type'] ) ? $notice['type'] : 'info';
            $message = isset( $notice['message'] ) ? $notice['message'] : '';

            if ( empty( $message ) ) {
                continue;
            }

            $allowed_types = array( 'success', 'error', 'warning', 'info' );
            if ( ! in_array( $type, $allowed_types, true ) ) {
                $type = 'info';
            }

            ?>
            <div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
                <p><?php echo wp_kses_post( $message ); ?></p>
            </div>
            <?php
        }

        // Clear flash notices after displaying.
        delete_transient( $this->prefix . '_flash_notices' );
    }

    /**
     * Add a flash notice to be displayed on next page load.
     *
     * @param string $message The notice message.
     * @param string $type    Notice type: success, error, warning, info.
     */
    public static function add_flash_notice( $message, $type = 'success' ) {
        $prefix  = 'urst';
        $notices = get_transient( $prefix . '_flash_notices' );

        if ( ! is_array( $notices ) ) {
            $notices = array();
        }

        $notices[] = array(
            'message' => $message,
            'type'    => $type,
        );

        set_transient( $prefix . '_flash_notices', $notices, 60 );
    }
}
