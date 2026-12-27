<?php
/**
 * Restaurant Control Center Dashboard.
 *
 * Phase 7.6: Modern, task-oriented dashboard.
 * UI-only - links to existing screens.
 *
 * @package Unstoppable_Restaurant
 */

namespace Unstoppable\Restaurant\Admin;

use Unstoppable\Restaurant\Menu\MenuRepository;
use Unstoppable\Restaurant\Menu\MenuRulesEngine;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Dashboard class.
 *
 * @since 2.16.0
 */
class Dashboard {

    /**
     * Instance.
     *
     * @var Dashboard|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Dashboard
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize dashboard.
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'register_menu' ), 9 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Register admin menu.
     */
    public function register_menu() {
        // Main menu - Dashboard.
        add_menu_page(
            __( 'Restaurant', 'unstoppable-restaurant' ),
            __( 'Restaurant', 'unstoppable-restaurant' ),
            'manage_woocommerce',
            'unstoppable-restaurant',
            array( $this, 'render_dashboard' ),
            'dashicons-food',
            56
        );

        // Dashboard submenu (same as parent).
        add_submenu_page(
            'unstoppable-restaurant',
            __( 'Dashboard', 'unstoppable-restaurant' ),
            __( 'Dashboard', 'unstoppable-restaurant' ),
            'manage_woocommerce',
            'unstoppable-restaurant',
            array( $this, 'render_dashboard' )
        );

        // Add gold color styling to menu icon.
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_menu_icon_style' ) );
    }

    /**
     * Add gold color styling to admin menu icon.
     */
    public function admin_menu_icon_style() {
        wp_enqueue_style(
            'urst-admin-menu',
            URST_PLUGIN_URL . 'assets/css/admin-menu.css',
            array(),
            URST_VERSION
        );
    }

    /**
     * Enqueue dashboard assets.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( $hook ) {
        if ( 'toplevel_page_unstoppable-restaurant' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'urst-dashboard',
            URST_PLUGIN_URL . 'assets/css/admin-dashboard.css',
            array(),
            URST_VERSION
        );

        wp_enqueue_script(
            'urst-admin-dashboard',
            URST_PLUGIN_URL . 'assets/js/admin-dashboard.js',
            array( 'jquery' ),
            URST_VERSION,
            true
        );
        wp_localize_script(
            'urst-admin-dashboard',
            'urstDashboardConfig',
            array(
                'i18n' => array(
                    'copied' => __( 'Copied to clipboard!', 'unstoppable-restaurant' ),
                ),
            )
        );
    }

    /**
     * Render the dashboard.
     */
    public function render_dashboard() {
        $status = $this->get_status_data();
        ?>
        <div class="wrap urst-dashboard">
            <h1 class="wp-heading-inline urst-notice-anchor"><?php esc_html_e( 'Restaurant', 'unstoppable-restaurant' ); ?></h1>
            <hr class="wp-header-end">
            <?php $this->render_header( $status ); ?>
            
            <?php $this->render_insights( $status ); ?>
            
            <div class="urst-dashboard-grid">
                <?php $this->render_action_cards( $status ); ?>
            </div>

            <div class="urst-utilities">
                <?php $this->render_utilities(); ?>
            </div>
        </div>
        <?php
    }

    /**
     * Get status data for the dashboard.
     *
     * Phase 7.7: Enhanced with intelligent insights.
     *
     * @return array
     */
    private function get_status_data() {
        $repository = MenuRepository::instance();
        $menus = $repository->get_all();
        $menu_count = count( $menus );

        // Get active menu via rules engine.
        $active_menu = null;
        $active_menu_name = __( 'None', 'unstoppable-restaurant' );
        $active_menu_time_window = '';
        $active_menu_has_sections = false;
        $active_menu_section_count = 0;
        $active_menu_category_count = 0;
        
        if ( $menu_count > 0 ) {
            $engine = MenuRulesEngine::instance();
            $active_menu = $engine->get_best_menu( 'web' );
            if ( $active_menu ) {
                $active_menu_name = $active_menu->get_name();
                
                // Get time window if rules are set.
                $rules = $active_menu->get_setting( 'rules', array() );
                if ( ! empty( $rules['enabled'] ) && ! empty( $rules['time_start'] ) && ! empty( $rules['time_end'] ) ) {
                    $active_menu_time_window = $rules['time_start'] . ' – ' . $rules['time_end'];
                }
                
                // Check for sections.
                $sections = $active_menu->get_setting( 'sections', array() );
                $active_sections = array_filter( $sections, function( $s ) {
                    return ! empty( $s['is_active'] );
                } );
                $active_menu_has_sections = ! empty( $active_sections );
                $active_menu_section_count = count( $active_sections );
                
                // Get category count.
                $categories = $active_menu->get_setting( 'categories', array() );
                $active_menu_category_count = count( $categories );
            }
        }

        // Count menus with scheduling rules enabled.
        $menus_with_rules = 0;
        $menus_with_sections = 0;
        $total_sections = 0;
        
        foreach ( $menus as $menu ) {
            $rules = $menu->get_setting( 'rules', array() );
            if ( ! empty( $rules['enabled'] ) ) {
                $menus_with_rules++;
            }
            
            $sections = $menu->get_setting( 'sections', array() );
            $active_sections = array_filter( $sections, function( $s ) {
                return ! empty( $s['is_active'] );
            } );
            if ( ! empty( $active_sections ) ) {
                $menus_with_sections++;
                $total_sections += count( $active_sections );
            }
        }

        // Get modifier groups count (from CPT, not legacy option).
        $modifier_count = wp_count_posts( 'ur_modifier_flow' );
        $modifier_count = isset( $modifier_count->publish ) ? (int) $modifier_count->publish : 0;

        // Get labels count.
        $labels = get_option( 'urst_product_labels', array() );
        $label_count = count( $labels );
        
        // Build insights array.
        $insights = $this->build_insights(
            $menu_count,
            $menus_with_rules,
            $menus_with_sections,
            $total_sections,
            $active_menu,
            $active_menu_time_window,
            $modifier_count,
            $label_count
        );

        return array(
            'ordering_live'              => true, // Always live in Free version.
            'active_menu'                => $active_menu_name,
            'active_menu_slug'           => $active_menu ? $active_menu->get_slug() : '',
            'active_menu_time_window'    => $active_menu_time_window,
            'active_menu_has_sections'   => $active_menu_has_sections,
            'active_menu_section_count'  => $active_menu_section_count,
            'active_menu_category_count' => $active_menu_category_count,
            'channel'                    => 'web',
            'menu_count'                 => $menu_count,
            'menus_with_rules'           => $menus_with_rules,
            'menus_with_sections'        => $menus_with_sections,
            'total_sections'             => $total_sections,
            'scheduling_active'          => $menus_with_rules > 0,
            'modifier_count'             => $modifier_count,
            'label_count'                => $label_count,
            'insights'                   => $insights,
        );
    }
    
    /**
     * Build intelligent insights based on current configuration.
     *
     * Phase 7.7: Read-only insights to help restaurant owners understand their setup.
     *
     * @param int              $menu_count          Total menu count.
     * @param int              $menus_with_rules    Menus with scheduling rules.
     * @param int              $menus_with_sections Menus using sections.
     * @param int              $total_sections      Total sections across all menus.
     * @param MenuDefinition|null $active_menu      Currently active menu.
     * @param string           $time_window         Active menu time window.
     * @param int              $modifier_count      Number of modifier groups.
     * @param int              $label_count         Number of product labels.
     * @return array Array of insight items with type, icon, and message.
     */
    private function build_insights( $menu_count, $menus_with_rules, $menus_with_sections, $total_sections, $active_menu, $time_window, $modifier_count, $label_count ) {
        $insights = array();
        
        // No menus configured - critical.
        if ( 0 === $menu_count ) {
            $insights[] = array(
                'type'    => 'warning',
                'icon'    => 'dashicons-warning',
                'message' => __( 'No menus configured. Create your first menu to start accepting orders.', 'unstoppable-restaurant' ),
            );
            return $insights; // No point showing other insights.
        }
        
        // Active menu info.
        if ( $active_menu ) {
            $menu_info = $active_menu->get_name();
            if ( ! empty( $time_window ) ) {
                /* translators: 1: menu name, 2: time window */
                $insights[] = array(
                    'type'    => 'success',
                    'icon'    => 'dashicons-clock',
                    'message' => sprintf( /* translators: 1: menu name, 2: time window */ __( 'Active Menu: %1$s (%2$s)', 'unstoppable-restaurant' ), '<strong>' . esc_html( $menu_info ) . '</strong>', esc_html( $time_window ) ),
                );
            } else {
                /* translators: %s: menu name */
                $insights[] = array(
                    'type'    => 'info',
                    'icon'    => 'dashicons-restaurant',
                    'message' => sprintf( /* translators: %s: menu name */ __( 'Active Menu: %s', 'unstoppable-restaurant' ), '<strong>' . esc_html( $menu_info ) . '</strong>' ),
                );
            }
        } else {
            $insights[] = array(
                'type'    => 'warning',
                'icon'    => 'dashicons-hidden',
                'message' => __( 'No menu is currently active. Check your scheduling rules.', 'unstoppable-restaurant' ),
            );
        }
        
        // Menu summary.
        if ( $menu_count > 1 ) {
            if ( $menus_with_rules > 0 ) {
                /* translators: 1: total menus, 2: menus with active rules */
                $insights[] = array(
                    'type'    => 'info',
                    'icon'    => 'dashicons-list-view',
                    'message' => sprintf( /* translators: 1: number of menus, 2: number of menus with scheduling rules */ __( '%1$d menus configured, %2$d with scheduling rules', 'unstoppable-restaurant' ), $menu_count, $menus_with_rules ),
                );
            } else {
                /* translators: %d: total menus */
                $insights[] = array(
                    'type'    => 'info',
                    'icon'    => 'dashicons-list-view',
                    'message' => sprintf( /* translators: %d: number of menus */ _n( '%d menu configured', '%d menus configured', $menu_count, 'unstoppable-restaurant' ), $menu_count ),
                );
            }
        }
        
        // Scheduling warning.
        if ( $menu_count > 1 && 0 === $menus_with_rules ) {
            $insights[] = array(
                'type'    => 'warning',
                'icon'    => 'dashicons-clock',
                'message' => __( 'Multiple menus but no scheduling rules. Only one menu will display.', 'unstoppable-restaurant' ),
            );
        }
        
        // Sections info.
        if ( $menus_with_sections > 0 ) {
            /* translators: 1: number of sections, 2: number of menus */
            $insights[] = array(
                'type'    => 'success',
                'icon'    => 'dashicons-category',
                'message' => sprintf( 
                    /* translators: 1: number of sections, 2: number of menus */ _n( 
                        '%1$d section configured on %2$d menu', 
                        '%1$d sections configured across %2$d menus', 
                        $total_sections, 
                        'unstoppable-restaurant' 
                    ), 
                    $total_sections, 
                    $menus_with_sections 
                ),
            );
        }
        
        // Modifiers info.
        if ( $modifier_count > 0 ) {
            /* translators: %d: number of modifier groups */
            $insights[] = array(
                'type'    => 'success',
                'icon'    => 'dashicons-forms',
                'message' => sprintf( 
                    /* translators: %d: number of modifier groups */ _n( 
                        '%d modifier group ready for products', 
                        '%d modifier groups ready for products', 
                        $modifier_count, 
                        'unstoppable-restaurant' 
                    ), 
                    $modifier_count 
                ),
            );
        }
        
        // Labels info.
        if ( $label_count > 0 ) {
            /* translators: %d: number of labels */
            $insights[] = array(
                'type'    => 'success',
                'icon'    => 'dashicons-tag',
                'message' => sprintf( 
                    /* translators: %d: number of product labels */ _n( 
                        '%d product label available', 
                        '%d product labels available', 
                        $label_count, 
                        'unstoppable-restaurant' 
                    ), 
                    $label_count 
                ),
            );
        }
        
        return $insights;
    }

    /**
     * Render status header.
     *
     * @param array $status Status data.
     */
    private function render_header( $status ) {
        ?>
        <div class="urst-dashboard-header">
            <div class="urst-header-main">
                <h1>
                    <span class="dashicons dashicons-food"></span>
                    <?php esc_html_e( 'Restaurant Control Center', 'unstoppable-restaurant' ); ?>
                </h1>
                <p class="urst-tagline"><?php esc_html_e( 'Manage your online ordering experience', 'unstoppable-restaurant' ); ?></p>
            </div>

            <div class="urst-status-bar">
                <div class="urst-status-item urst-status-live">
                    <span class="urst-status-indicator <?php echo $status['ordering_live'] ? 'is-live' : 'is-paused'; ?>"></span>
                    <span class="urst-status-label">
                        <?php echo $status['ordering_live'] ? esc_html__( 'LIVE', 'unstoppable-restaurant' ) : esc_html__( 'PAUSED', 'unstoppable-restaurant' ); ?>
                    </span>
                </div>

                <div class="urst-status-item">
                    <span class="dashicons dashicons-restaurant"></span>
                    <span class="urst-status-text">
                        <?php 
                        /* translators: %s: active menu name */
                        printf( esc_html__( 'Active: %s', 'unstoppable-restaurant' ), '<strong>' . esc_html( $status['active_menu'] ) . '</strong>' ); 
                        ?>
                    </span>
                </div>

                <div class="urst-status-item">
                    <span class="dashicons dashicons-laptop"></span>
                    <span class="urst-status-text">
                        <?php 
                        /* translators: %s: channel name */
                        printf( esc_html__( 'Channel: %s', 'unstoppable-restaurant' ), '<strong>' . esc_html( ucfirst( $status['channel'] ) ) . '</strong>' ); 
                        ?>
                    </span>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render insights panel.
     *
     * Phase 7.7: Read-only intelligent insights.
     *
     * @param array $status Status data including insights array.
     */
    private function render_insights( $status ) {
        if ( empty( $status['insights'] ) ) {
            return;
        }
        ?>
        <div class="urst-insights-panel">
            <h2 class="urst-insights-title">
                <span class="dashicons dashicons-lightbulb"></span>
                <?php esc_html_e( 'Restaurant Insights', 'unstoppable-restaurant' ); ?>
            </h2>
            <div class="urst-insights-list">
                <?php foreach ( $status['insights'] as $insight ) : ?>
                    <div class="urst-insight urst-insight-<?php echo esc_attr( $insight['type'] ); ?>">
                        <span class="dashicons <?php echo esc_attr( $insight['icon'] ); ?>"></span>
                        <span class="urst-insight-message"><?php echo wp_kses_post( $insight['message'] ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render action cards.
     *
     * @param array $status Status data.
     */
    private function render_action_cards( $status ) {
        ?>
        <!-- Menus Card -->
        <div class="urst-card urst-card-action">
            <div class="urst-card-icon">
                <span class="dashicons dashicons-list-view"></span>
            </div>
            <div class="urst-card-content">
                <h3><?php esc_html_e( 'Menus', 'unstoppable-restaurant' ); ?></h3>
                <p class="urst-card-stat">
                    <?php 
                    /* translators: %d: number of menus */
                    printf( /* translators: %d: number of menus */ esc_html( _n( '%d menu', '%d menus', $status['menu_count'], 'unstoppable-restaurant' ) ), $status['menu_count'] ); 
                    ?>
                </p>
                <p class="urst-card-desc"><?php esc_html_e( 'Create and manage your restaurant menus, categories, and sections.', 'unstoppable-restaurant' ); ?></p>
            </div>
            <div class="urst-card-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Manage Menus', 'unstoppable-restaurant' ); ?>
                </a>
            </div>
        </div>

        <!-- Scheduling Card -->
        <div class="urst-card urst-card-action">
            <div class="urst-card-icon">
                <span class="dashicons dashicons-clock"></span>
            </div>
            <div class="urst-card-content">
                <h3><?php esc_html_e( 'Scheduling', 'unstoppable-restaurant' ); ?></h3>
                <p class="urst-card-stat">
                    <?php 
                    if ( $status['scheduling_active'] ) {
                        echo '<span class="urst-badge urst-badge-success">' . esc_html__( 'Rules Active', 'unstoppable-restaurant' ) . '</span>';
                    } else {
                        echo '<span class="urst-badge">' . esc_html__( 'No Rules', 'unstoppable-restaurant' ) . '</span>';
                    }
                    ?>
                </p>
                <p class="urst-card-desc"><?php esc_html_e( 'Set up time-based menu switching for breakfast, lunch, dinner, etc.', 'unstoppable-restaurant' ); ?></p>
            </div>
            <div class="urst-card-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Edit Schedule', 'unstoppable-restaurant' ); ?>
                </a>
            </div>
        </div>

        <!-- Ordering Experience Card -->
        <div class="urst-card urst-card-action">
            <div class="urst-card-icon">
                <span class="dashicons dashicons-cart"></span>
            </div>
            <div class="urst-card-content">
                <h3><?php esc_html_e( 'Ordering Experience', 'unstoppable-restaurant' ); ?></h3>
                <p class="urst-card-stat">
                    <?php 
                    /* translators: %d: number of modifiers */
                    printf( /* translators: %d: number of modifier groups */ esc_html( _n( '%d modifier group', '%d modifier groups', $status['modifier_count'], 'unstoppable-restaurant' ) ), $status['modifier_count'] ); 
                    ?>
                </p>
                <p class="urst-card-desc"><?php esc_html_e( 'Configure product modifiers, cart drawer, and product modals.', 'unstoppable-restaurant' ); ?></p>
            </div>
            <div class="urst-card-actions">
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ur_modifier_flow' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Configure', 'unstoppable-restaurant' ); ?>
                </a>
            </div>
        </div>

        <!-- Appearance Card -->
        <div class="urst-card urst-card-action">
            <div class="urst-card-icon">
                <span class="dashicons dashicons-admin-appearance"></span>
            </div>
            <div class="urst-card-content">
                <h3><?php esc_html_e( 'Appearance', 'unstoppable-restaurant' ); ?></h3>
                <p class="urst-card-stat">
                    <?php 
                    /* translators: %d: number of labels */
                    printf( esc_html( _n( '%d product label', '%d product labels', $status['label_count'], 'unstoppable-restaurant' ) ), $status['label_count'] ); 
                    ?>
                </p>
                <p class="urst-card-desc"><?php esc_html_e( 'Customize layouts, colors, product labels, and display settings.', 'unstoppable-restaurant' ); ?></p>
            </div>
            <div class="urst-card-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-appearance' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Customize', 'unstoppable-restaurant' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Render utilities section.
     */
    private function render_utilities() {
        ?>
        <h2 class="urst-utilities-title"><?php esc_html_e( 'Quick Actions', 'unstoppable-restaurant' ); ?></h2>
        
        <div class="urst-utilities-grid">
            <!-- Shortcodes -->
            <div class="urst-utility-card">
                <span class="dashicons dashicons-shortcode"></span>
                <h4><?php esc_html_e( 'Shortcodes', 'unstoppable-restaurant' ); ?></h4>
                <p><?php esc_html_e( 'Copy shortcodes to display menus on any page.', 'unstoppable-restaurant' ); ?></p>
                <div class="urst-shortcode-box">
                    <code>[unstoppable_menu]</code>
                    <button type="button" class="button button-small urst-copy-btn" data-copy="[unstoppable_menu]">
                        <span class="dashicons dashicons-clipboard"></span>
                    </button>
                </div>
            </div>

            <!-- View Menu -->
            <div class="urst-utility-card">
                <span class="dashicons dashicons-visibility"></span>
                <h4><?php esc_html_e( 'View Menu', 'unstoppable-restaurant' ); ?></h4>
                <p><?php esc_html_e( 'Preview your menu on the frontend.', 'unstoppable-restaurant' ); ?></p>
                <?php 
                $menu_page_id = $this->find_menu_page();
                if ( $menu_page_id ) : 
                ?>
                    <a href="<?php echo esc_url( get_permalink( $menu_page_id ) ); ?>" class="button" target="_blank">
                        <?php esc_html_e( 'Open Menu', 'unstoppable-restaurant' ); ?>
                        <span class="dashicons dashicons-external"></span>
                    </a>
                <?php else : ?>
                    <p class="urst-muted"><?php esc_html_e( 'Add shortcode to a page first.', 'unstoppable-restaurant' ); ?></p>
                <?php endif; ?>
            </div>

            <!-- Documentation -->
            <div class="urst-utility-card">
                <span class="dashicons dashicons-book"></span>
                <h4><?php esc_html_e( 'Documentation', 'unstoppable-restaurant' ); ?></h4>
                <p><?php esc_html_e( 'Learn how to get the most out of Unstoppable Restaurant.', 'unstoppable-restaurant' ); ?></p>
                <a href="https://unstoppablesolutions.app/docs/restaurant/" class="button" target="_blank">
                    <?php esc_html_e( 'Read Docs', 'unstoppable-restaurant' ); ?>
                    <span class="dashicons dashicons-external"></span>
                </a>
            </div>

            <!-- Diagnostics -->
            <div class="urst-utility-card">
                <span class="dashicons dashicons-admin-tools"></span>
                <h4><?php esc_html_e( 'Diagnostics', 'unstoppable-restaurant' ); ?></h4>
                <p><?php esc_html_e( 'System info and troubleshooting tools.', 'unstoppable-restaurant' ); ?></p>
                <button type="button" class="button urst-show-diagnostics">
                    <?php esc_html_e( 'View Info', 'unstoppable-restaurant' ); ?>
                </button>
                <div class="urst-diagnostics-panel" hidden>
                    <?php $this->render_diagnostics(); ?>
                </div>
            </div>
        </div>

        <?php
    }

    /**
     * Render diagnostics info.
     */
    private function render_diagnostics() {
        $repository = MenuRepository::instance();
        $menus = $repository->get_all();
        ?>
        <table class="urst-diagnostics-table">
            <tr>
                <th><?php esc_html_e( 'Plugin Version', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo esc_html( URST_VERSION ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'WordPress Version', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'WooCommerce Version', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo defined( 'WC_VERSION' ) ? esc_html( WC_VERSION ) : esc_html__( 'Not installed', 'unstoppable-restaurant' ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'PHP Version', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo esc_html( phpversion() ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Active Theme', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo esc_html( wp_get_theme()->get( 'Name' ) ); ?></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Total Menus', 'unstoppable-restaurant' ); ?></th>
                <td><?php echo esc_html( count( $menus ) ); ?></td>
            </tr>
        </table>
        <?php
    }

    /**
     * Find a page that has the menu shortcode.
     *
     * @return int|false Page ID or false.
     */
    private function find_menu_page() {
        global $wpdb;

        $page_id = $wpdb->get_var(
            "SELECT ID FROM {$wpdb->posts} 
            WHERE post_type = 'page' 
            AND post_status = 'publish' 
            AND (post_content LIKE '%[unstoppable_menu%' OR post_content LIKE '%[unstoppable_menus%')
            LIMIT 1"
        );

        return $page_id ? absint( $page_id ) : false;
    }

}
