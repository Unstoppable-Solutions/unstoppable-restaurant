<?php
/**
 * Assets Manager.
 *
 * Handles enqueuing of CSS and JavaScript files.
 *
 * @package Unstoppable_Restaurant
 */

namespace Unstoppable\Restaurant\Core;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Assets class.
 *
 * @since 1.0.0
 */
class Assets {

    /**
     * Instance.
     *
     * @var Assets|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Assets
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize assets.
     */
    public function init() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_frontend_assets() {
        // Debug mode: skip all JS if URST_DISABLE_JS is defined.
        $disable_js = defined( 'URST_DISABLE_JS' ) && URST_DISABLE_JS;
        
        // Also check for URST_NO_JS (simpler constant name).
        if ( defined( 'URST_NO_JS' ) && URST_NO_JS ) {
            $disable_js = true;
        }
        

        // Design system CSS - always load (lightweight).
        wp_enqueue_style(
            'urst-design-system',
            URST_PLUGIN_URL . 'assets/css/design-system.css',
            array(),
            URST_VERSION
        );

        // Frontend CSS - always load.
        wp_enqueue_style(
            'urst-frontend',
            URST_PLUGIN_URL . 'assets/css/frontend.css',
            array( 'urst-design-system' ),
            URST_VERSION
        );

        // Skip JS entirely if disabled.
        if ( $disable_js ) {
            return;
        }

        // Frontend JS - only register, will be enqueued when needed.
        wp_register_script(
            'urst-frontend',
            URST_PLUGIN_URL . 'assets/js/frontend.js',
            array( 'jquery' ),
            URST_VERSION,
            true
        );

        // Localize script (will be printed when script is enqueued).
        wp_localize_script(
            'urst-frontend',
            'urstConfig',
            $this->get_frontend_config()
        );
        
        // Enqueue immediately - we need it for cart functionality.
        wp_enqueue_script( 'urst-frontend' );

        // Layout scripts: registered here, enqueued by each layout template so
        // they load only where that layout is used.
        foreach ( array( 'classic', 'tabs', 'minimal' ) as $layout ) {
            wp_register_script(
                'urst-layout-' . $layout,
                URST_PLUGIN_URL . 'assets/js/layouts/' . $layout . '.js',
                array( 'urst-frontend' ),
                URST_VERSION,
                true
            );
        }
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( $hook ) {
        unset( $hook );
        if ( ! self::is_plugin_screen() ) {
            return;
        }

        // Admin CSS.
        wp_enqueue_style(
            'urst-admin',
            URST_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            URST_VERSION
        );

        // Admin JS.
        wp_enqueue_script(
            'urst-admin',
            URST_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            URST_VERSION,
            true
        );

        // Localize script.
        wp_localize_script(
            'urst-admin',
            'urstAdminConfig',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'urst_admin_nonce' ),
                'i18n'     => array(
                    'addGroup'      => __( 'Enter group label...', 'unstoppable-restaurant' ),
                    'addModifier'   => __( 'Add Option', 'unstoppable-restaurant' ),
                    'confirmDelete' => __( 'Are you sure you want to delete this?', 'unstoppable-restaurant' ),
                    'saving'        => __( 'Saving...', 'unstoppable-restaurant' ),
                    'saved'         => __( 'Saved!', 'unstoppable-restaurant' ),
                    'error'         => __( 'An error occurred.', 'unstoppable-restaurant' ),
                    'groupTitle'    => __( 'Group title (e.g., Choose your size)', 'unstoppable-restaurant' ),
                    'removeGroup'   => __( 'Remove group', 'unstoppable-restaurant' ),
                    'removeGroupConfirm' => __( 'Remove this modifier group?', 'unstoppable-restaurant' ),
                    'single'        => __( 'Single selection (radio)', 'unstoppable-restaurant' ),
                    'multiple'      => __( 'Multiple selection (checkbox)', 'unstoppable-restaurant' ),
                    'required'      => __( 'Required', 'unstoppable-restaurant' ),
                    'min'           => __( 'Min:', 'unstoppable-restaurant' ),
                    'max'           => __( 'Max:', 'unstoppable-restaurant' ),
                    'optionLabel'   => __( 'Option Label', 'unstoppable-restaurant' ),
                    'price'         => __( 'Price +/-', 'unstoppable-restaurant' ),
                    'kitchenLabel'  => __( 'Kitchen Label', 'unstoppable-restaurant' ),
                    'isDefault'     => __( 'Default', 'unstoppable-restaurant' ),
                    'addOption'     => __( '+ Add Option', 'unstoppable-restaurant' ),
                    'optionName'    => __( 'Option name', 'unstoppable-restaurant' ),
                    'shortText'     => __( 'Short text', 'unstoppable-restaurant' ),
                    'remove'        => __( 'Remove', 'unstoppable-restaurant' ),
                    'oneService'    => __( 'At least one service type must be enabled.', 'unstoppable-restaurant' ),
                ),
            )
        );
    }

    /**
     * Is the current admin screen one of this plugin's own screens?
     *
     * Our pages (matched by page slug, since hook names change with the menu
     * title's translation) and the list and edit screens of our post types.
     * Used for assets and for notices, which appear on our screens only.
     *
     * @return bool
     */
    public static function is_plugin_screen() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the current admin page slug only.
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        if ( 'unstoppable-restaurant' === $page || 0 === strpos( $page, 'urst-' ) ) {
            return true;
        }

        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
            return in_array( $screen->post_type, array( 'ur_modifier_flow', 'urst_menu' ), true );
        }

        return false;
    }

    /**
     * Get frontend configuration.
     *
     * @return array
     */
    private function get_frontend_config() {
        $config = array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'urst_frontend_nonce' ),
            'currency' => array(
                'symbol'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
                'decimal'   => wc_get_price_decimal_separator(),
                'thousand'  => wc_get_price_thousand_separator(),
                'decimals'  => wc_get_price_decimals(),
                'position'  => get_option( 'woocommerce_currency_pos' ),
            ),
            'i18n'     => array(
                // Cart messages.
                'addToCart'         => __( 'Added!', 'unstoppable-restaurant' ),
                /* translators: 1: current step number, 2: total number of steps */
                'stepOf'            => __( 'Step %1$d of %2$d', 'unstoppable-restaurant' ),
                'addToOrder'        => __( 'Add to Order', 'unstoppable-restaurant' ),
                'viewCart'          => __( 'View Order', 'unstoppable-restaurant' ),
                'checkout'          => __( 'Checkout', 'unstoppable-restaurant' ),
                'emptyCart'         => __( 'Your order is empty', 'unstoppable-restaurant' ),
                'emptyCartHint'     => __( 'Browse the menu to get started', 'unstoppable-restaurant' ),

                // Stock.
                'outOfStock'        => __( 'Sold out', 'unstoppable-restaurant' ),
                'soldOut'           => __( 'Sold Out', 'unstoppable-restaurant' ),

                // Loading/errors.
                'loading'           => __( 'Loading...', 'unstoppable-restaurant' ),
                'error'             => __( 'Oops! Something went wrong. Please try again.', 'unstoppable-restaurant' ),

                // Modifiers.
                'next'              => __( 'Continue', 'unstoppable-restaurant' ),
                'back'              => __( 'Back', 'unstoppable-restaurant' ),
                'modifierRequired'  => __( 'Please make a selection to continue.', 'unstoppable-restaurant' ),
                /* translators: %d: minimum number of options */
                'selectAtLeast'     => __( 'Please select at least %d option(s).', 'unstoppable-restaurant' ),
                /* translators: %d: maximum number of options */
                'selectAtMost'      => __( 'You can select up to %d option(s).', 'unstoppable-restaurant' ),

                // Scheduling.
                'closed'            => __( 'We\'re currently closed for orders.', 'unstoppable-restaurant' ),
                /* translators: %s: opening time */
                'opensAt'           => __( 'Opens at %s', 'unstoppable-restaurant' ),
            ),
        );

        // Add scheduling data.
        $config['scheduling'] = $this->get_scheduling_data();

        return $config;
    }

    /**
     * Get scheduling data for frontend.
     *
     * @return array
     */
    private function get_scheduling_data() {
        // Check if ScheduleManager class exists.
        if ( ! class_exists( '\\Unstoppable\\Restaurant\\Modules\\Scheduling\\ScheduleManager' ) ) {
            return array(
                'is_open'  => true,
                'message'  => '',
                'services' => array( 'pickup' ),
            );
        }

        $manager = \Unstoppable\Restaurant\Modules\Scheduling\ScheduleManager::instance();

        return array(
            'is_open'  => $manager->is_open(),
            'message'  => $manager->get_availability_message(),
            'services' => $manager->get_enabled_services(),
        );
    }
}
