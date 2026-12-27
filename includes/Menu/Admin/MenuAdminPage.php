<?php
/**
 * Menu Admin Page.
 *
 * Admin interface for managing menu definitions.
 * Scope v1: List, Add, Edit (name, slug, layout, categories)
 *
 * NO filters. NO scheduling. NO visibility. NO preview.
 *
 * @package Unstoppable_Restaurant
 * @since 2.8.0
 */

namespace Unstoppable\Restaurant\Menu\Admin;

use Unstoppable\Restaurant\Menu\MenuRepository;
use Unstoppable\Restaurant\Menu\MenuDefinition;
use Unstoppable\Restaurant\Core\LayoutRegistry;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MenuAdminPage class.
 *
 * @since 2.8.0
 */
class MenuAdminPage {

    /**
     * Singleton instance.
     *
     * @var MenuAdminPage|null
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return MenuAdminPage
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize admin page.
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'register_menu_page' ), 20 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_init', array( $this, 'handle_actions' ) );
    }

    /**
     * Register the menu page.
     */
    public function register_menu_page() {
        add_submenu_page(
            'unstoppable-restaurant',
            __( 'Menus', 'unstoppable-restaurant' ),
            __( 'Menus', 'unstoppable-restaurant' ),
            'manage_woocommerce',
            'urst-menus',
            array( $this, 'render_page' )
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( $hook ) {
        unset( $hook );
        // Matched by page slug: the hook name changes with the menu title's translation.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the current admin page slug only.
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        if ( 'urst-menus' !== $page ) {
            return;
        }

        wp_enqueue_style(
            'urst-admin-menus',
            URST_PLUGIN_URL . 'assets/css/admin-menus.css',
            array(),
            URST_VERSION
        );

        wp_enqueue_script(
            'urst-admin-menus',
            URST_PLUGIN_URL . 'assets/js/admin-menus.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            URST_VERSION,
            true
        );

        wp_localize_script(
            'urst-admin-menus',
            'urstMenusConfig',
            array(
                'i18n' => array(
                    'removeSection' => __( 'Remove this section?', 'unstoppable-restaurant' ),
                    'pickDateTime'  => __( 'Please select a date and time to test.', 'unstoppable-restaurant' ),
                    'rulesOff'      => __( 'Scheduling is disabled - menu always active', 'unstoppable-restaurant' ),
                    'wrongDay'      => __( 'Not active on this day of week', 'unstoppable-restaurant' ),
                    'outsideTime'   => __( 'Outside time window', 'unstoppable-restaurant' ),
                    'beforeStart'   => __( 'Before start date', 'unstoppable-restaurant' ),
                    'afterEnd'      => __( 'After end date', 'unstoppable-restaurant' ),
                    'allOk'         => __( 'All rules satisfied', 'unstoppable-restaurant' ),
                    'active'        => __( '✓ ACTIVE', 'unstoppable-restaurant' ),
                    'inactive'      => __( '✗ INACTIVE', 'unstoppable-restaurant' ),
                ),
            )
        );
    }

    /**
     * Handle form actions.
     */
    public function handle_actions() {
        // Only on our page.
        if ( ! isset( $_GET['page'] ) || 'urst-menus' !== $_GET['page'] ) {
            return;
        }

        $repository = MenuRepository::instance();

        // Handle save.
        if ( isset( $_POST['urst_save_menu'] ) ) {
            $this->handle_save( $repository );
        }

        // Handle delete.
        if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['menu_id'] ) ) {
            $this->handle_delete( $repository );
        }
    }

    /**
     * Handle menu save.
     *
     * @param MenuRepository $repository Repository instance.
     */
    private function handle_save( MenuRepository $repository ) {
        // Verify nonce.
        if ( ! isset( $_POST['urst_menu_nonce'] ) || ! wp_verify_nonce( $_POST['urst_menu_nonce'], 'urst_save_menu' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'unstoppable-restaurant' ) );
        }

        // Check capability.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'unstoppable-restaurant' ) );
        }

        // Sanitize input.
        $menu_id = isset( $_POST['menu_id'] ) ? absint( $_POST['menu_id'] ) : 0;
        $name = isset( $_POST['menu_name'] ) ? sanitize_text_field( $_POST['menu_name'] ) : '';
        $slug = isset( $_POST['menu_slug'] ) ? sanitize_title( $_POST['menu_slug'] ) : '';
        // Empty = use the site default from Appearance; anything else must be a registered layout.
        $layout = isset( $_POST['menu_layout'] ) ? sanitize_key( wp_unslash( $_POST['menu_layout'] ) ) : '';
        if ( '' !== $layout && ! LayoutRegistry::instance()->exists( $layout ) ) {
            $layout = '';
        }
        $category_ids = isset( $_POST['menu_categories'] ) ? array_map( 'absint', (array) $_POST['menu_categories'] ) : array();

        // Phase 7.3: Process sections data.
        $sections = $this->sanitize_sections_input();

        // Phase 7.5: Process rules data.
        $rules = $this->sanitize_rules_input();
        $priority = isset( $_POST['menu_priority'] ) ? absint( $_POST['menu_priority'] ) : 10;
        if ( $priority < 1 ) {
            $priority = 10;
        }
        if ( $priority > 100 ) {
            $priority = 100;
        }

        // Validate.
        if ( empty( $name ) ) {
            add_settings_error( 'urst_menus', 'empty_name', __( 'Menu name is required.', 'unstoppable-restaurant' ), 'error' );
            return;
        }

        // Build menu data using NEW schema (v2.11.0+).
        $menu_data = array(
            'name'         => $name,
            'slug'         => $slug,
            'category_ids' => $category_ids,
            'status'       => 'publish',
            'settings'     => array(
                'layout'   => $layout,
                'sections' => $sections, // Phase 7.3
                'rules'    => $rules,    // Phase 7.5
                'priority' => $priority, // Phase 7.5
            ),
        );

        // Update or create.
        if ( $menu_id > 0 ) {
            // Updating existing.
            $existing = $repository->get_by_id( $menu_id );
            if ( $existing ) {
                $menu_data['id'] = $menu_id;
                // Preserve existing settings, merge new.
                $existing_settings = $existing->get_settings();
                $menu_data['settings'] = array_merge(
                    $existing_settings,
                    $menu_data['settings']
                );
            }
            $menu = MenuDefinition::from_array( $menu_data );
            $repository->save( $menu );
            add_settings_error( 'urst_menus', 'updated', __( 'Menu updated.', 'unstoppable-restaurant' ), 'success' );
        } else {
            // Creating new.
            $repository->create( $menu_data );
            add_settings_error( 'urst_menus', 'created', __( 'Menu created.', 'unstoppable-restaurant' ), 'success' );
        }

        // Clear cache.
        $repository->clear_cache();

        // Redirect to list.
        wp_safe_redirect( admin_url( 'admin.php?page=urst-menus&saved=1' ) );
        exit;
    }

    /**
     * Phase 7.5: Sanitize rules input from POST data.
     *
     * @return array Sanitized rules array.
     */
    private function sanitize_rules_input() {
        $rules = array(
            'enabled'    => isset( $_POST['menu_rules_enabled'] ) && '1' === $_POST['menu_rules_enabled'],
            'days'       => array(),
            'time_start' => '',
            'time_end'   => '',
            'date_start' => '',
            'date_end'   => '',
        );

        // Days of week (0-6).
        if ( isset( $_POST['menu_rules_days'] ) && is_array( $_POST['menu_rules_days'] ) ) {
            $rules['days'] = array_filter( array_map( function( $day ) {
                $day = absint( $day );
                return ( $day >= 0 && $day <= 6 ) ? $day : null;
            }, $_POST['menu_rules_days'] ), function( $v ) {
                return null !== $v;
            } );
            $rules['days'] = array_values( $rules['days'] ); // Re-index.
        }

        // Time window (HH:MM format).
        if ( isset( $_POST['menu_rules_time_start'] ) && preg_match( '/^\d{2}:\d{2}$/', $_POST['menu_rules_time_start'] ) ) {
            $rules['time_start'] = sanitize_text_field( $_POST['menu_rules_time_start'] );
        }
        if ( isset( $_POST['menu_rules_time_end'] ) && preg_match( '/^\d{2}:\d{2}$/', $_POST['menu_rules_time_end'] ) ) {
            $rules['time_end'] = sanitize_text_field( $_POST['menu_rules_time_end'] );
        }

        // Date range (YYYY-MM-DD format).
        if ( isset( $_POST['menu_rules_date_start'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_POST['menu_rules_date_start'] ) ) {
            $rules['date_start'] = sanitize_text_field( $_POST['menu_rules_date_start'] );
        }
        if ( isset( $_POST['menu_rules_date_end'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_POST['menu_rules_date_end'] ) ) {
            $rules['date_end'] = sanitize_text_field( $_POST['menu_rules_date_end'] );
        }

        return $rules;
    }

    /**
     * Phase 7.3: Sanitize sections input from POST data.
     *
     * @return array Sanitized sections array.
     */
    private function sanitize_sections_input() {
        if ( ! isset( $_POST['menu_sections'] ) || ! is_array( $_POST['menu_sections'] ) ) {
            return array();
        }

        $sections = array();
        $order = 1;

        foreach ( $_POST['menu_sections'] as $section_data ) {
            // Skip empty sections.
            $label = isset( $section_data['label'] ) ? sanitize_text_field( $section_data['label'] ) : '';
            if ( empty( $label ) ) {
                continue;
            }

            // Generate ID from label or use existing.
            $id = isset( $section_data['id'] ) && ! empty( $section_data['id'] ) 
                ? sanitize_key( $section_data['id'] ) 
                : sanitize_key( $label );

            // Sanitize product IDs.
            $product_ids = array();
            if ( isset( $section_data['product_ids'] ) && is_array( $section_data['product_ids'] ) ) {
                $product_ids = array_filter( array_map( 'absint', $section_data['product_ids'] ) );
            }

            $sections[] = array(
                'id'          => $id,
                'label'       => $label,
                'description' => isset( $section_data['description'] ) ? sanitize_textarea_field( $section_data['description'] ) : '',
                'product_ids' => $product_ids,
                'order'       => $order++,
                'is_active'   => isset( $section_data['is_active'] ) ? (bool) $section_data['is_active'] : true,
            );
        }

        return $sections;
    }

    /**
     * Handle menu delete.
     *
     * @param MenuRepository $repository Repository instance.
     */
    private function handle_delete( MenuRepository $repository ) {
        $menu_id = isset( $_GET['menu_id'] ) ? absint( $_GET['menu_id'] ) : 0;

        if ( $menu_id <= 0 ) {
            return;
        }

        // Verify nonce.
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'urst_delete_menu_' . $menu_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'unstoppable-restaurant' ) );
        }

        // Check capability.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'unstoppable-restaurant' ) );
        }

        // Don't allow deleting default menu.
        $menu = $repository->get_by_id( $menu_id );
        if ( $menu && 'default-menu' === $menu->get_slug() ) {
            add_settings_error( 'urst_menus', 'cannot_delete', __( 'Cannot delete the default menu.', 'unstoppable-restaurant' ), 'error' );
            return;
        }

        $repository->delete( $menu_id );
        $repository->clear_cache();

        wp_safe_redirect( admin_url( 'admin.php?page=urst-menus&deleted=1' ) );
        exit;
    }

    /**
     * Render the admin page.
     */
    public function render_page() {
        $action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
        $menu_id = isset( $_GET['menu_id'] ) ? absint( $_GET['menu_id'] ) : 0;

        ?>
        <div class="wrap urst-menus-wrap">
            <?php
            // Show notices.
            settings_errors( 'urst_menus' );

            if ( isset( $_GET['saved'] ) ) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Menu saved successfully.', 'unstoppable-restaurant' ) . '</p></div>';
            }
            if ( isset( $_GET['deleted'] ) ) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Menu deleted.', 'unstoppable-restaurant' ) . '</p></div>';
            }

            switch ( $action ) {
                case 'add':
                    $this->render_edit_form( null );
                    break;

                case 'edit':
                    $menu = MenuRepository::instance()->get_by_id( $menu_id );
                    if ( $menu ) {
                        $this->render_edit_form( $menu );
                    } else {
                        echo '<div class="notice notice-error"><p>' . esc_html__( 'Menu not found.', 'unstoppable-restaurant' ) . '</p></div>';
                        $this->render_list();
                    }
                    break;

                case 'list':
                default:
                    $this->render_list();
                    break;
            }
            ?>
        </div>
        <?php
    }

    /**
     * Render menu list.
     */
    private function render_list() {
        $menus = MenuRepository::instance()->get_all();
        $layouts = LayoutRegistry::instance()->get_all();

        ?>
        <h1 class="wp-heading-inline"><?php esc_html_e( 'Menus', 'unstoppable-restaurant' ); ?></h1>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus&action=add' ) ); ?>" class="page-title-action">
            <?php esc_html_e( 'Add New', 'unstoppable-restaurant' ); ?>
        </a>
        <hr class="wp-header-end">

        <table class="wp-list-table widefat fixed striped urst-menus-table">
            <thead>
                <tr>
                    <th scope="col" class="column-name"><?php esc_html_e( 'Name', 'unstoppable-restaurant' ); ?></th>
                    <th scope="col" class="column-slug"><?php esc_html_e( 'Slug', 'unstoppable-restaurant' ); ?></th>
                    <th scope="col" class="column-layout"><?php esc_html_e( 'Layout', 'unstoppable-restaurant' ); ?></th>
                    <th scope="col" class="column-categories"><?php esc_html_e( 'Categories', 'unstoppable-restaurant' ); ?></th>
                    <th scope="col" class="column-shortcode"><?php esc_html_e( 'Shortcode', 'unstoppable-restaurant' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $menus ) ) : ?>
                    <tr>
                        <td colspan="5"><?php esc_html_e( 'No menus found.', 'unstoppable-restaurant' ); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $menus as $menu ) : 
                        $layout_key = $menu->get_layout();
                        $layout_name = $layout_key; // Default to key itself.
                        if ( isset( $layouts[ $layout_key ] ) && isset( $layouts[ $layout_key ]['name'] ) ) {
                            $layout_name = $layouts[ $layout_key ]['name'];
                        }
                        $cat_count = count( $menu->get_category_ids() );
                        $cat_label = $cat_count > 0 ? sprintf( /* translators: %d: number of categories */ _n( '%d category', '%d categories', $cat_count, 'unstoppable-restaurant' ), $cat_count ) : __( 'All', 'unstoppable-restaurant' );
                        $is_default = 'default-menu' === $menu->get_slug();
                    ?>
                        <tr>
                            <td class="column-name">
                                <strong>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus&action=edit&menu_id=' . $menu->get_id() ) ); ?>">
                                        <?php echo esc_html( $menu->get_name() ); ?>
                                    </a>
                                    <?php if ( $is_default ) : ?>
                                        <span class="urst-default-badge"><?php esc_html_e( 'Default', 'unstoppable-restaurant' ); ?></span>
                                    <?php endif; ?>
                                </strong>
                                <div class="row-actions">
                                    <span class="edit">
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus&action=edit&menu_id=' . $menu->get_id() ) ); ?>">
                                            <?php esc_html_e( 'Edit', 'unstoppable-restaurant' ); ?>
                                        </a>
                                    </span>
                                    <?php if ( ! $is_default ) : ?>
                                        <span class="delete"> | 
                                            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=urst-menus&action=delete&menu_id=' . $menu->get_id() ), 'urst_delete_menu_' . $menu->get_id() ) ); ?>" class="urst-delete-link" onclick="return confirm('<?php esc_attr_e( 'Delete this menu?', 'unstoppable-restaurant' ); ?>');">
                                                <?php esc_html_e( 'Delete', 'unstoppable-restaurant' ); ?>
                                            </a>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="column-slug">
                                <code><?php echo esc_html( $menu->get_slug() ); ?></code>
                            </td>
                            <td class="column-layout">
                                <?php echo esc_html( $layout_name ); ?>
                            </td>
                            <td class="column-categories">
                                <?php echo esc_html( $cat_label ); ?>
                            </td>
                            <td class="column-shortcode">
                                <code>[unstoppable_menu menu="<?php echo esc_attr( $menu->get_slug() ); ?>"]</code>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Render edit form.
     *
     * @param MenuDefinition|null $menu Menu to edit, or null for new.
     */
    private function render_edit_form( $menu ) {
        $is_new = null === $menu;
        $page_title = $is_new ? __( 'Add New Menu', 'unstoppable-restaurant' ) : __( 'Edit Menu', 'unstoppable-restaurant' );
        $is_default = $menu && 'default-menu' === $menu->get_slug();

        // Get available layouts.
        $layouts = LayoutRegistry::instance()->get_all();

        // Get available categories.
        $categories = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );

        // Get selected categories (preserving order).
        $selected_categories = $menu ? $menu->get_category_ids() : array();

        ?>
        <h1>
            <?php echo esc_html( $page_title ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=urst-menus' ) ); ?>" class="page-title-action">
                <?php esc_html_e( '← Back to List', 'unstoppable-restaurant' ); ?>
            </a>
        </h1>
        <hr class="wp-header-end">

        <form method="post" class="urst-menu-form">
            <?php wp_nonce_field( 'urst_save_menu', 'urst_menu_nonce' ); ?>
            <input type="hidden" name="menu_id" value="<?php echo esc_attr( $menu ? $menu->get_id() : '' ); ?>">

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="menu_name"><?php esc_html_e( 'Menu Name', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <input type="text" name="menu_name" id="menu_name" class="regular-text" required
                            value="<?php echo esc_attr( $menu ? $menu->get_name() : '' ); ?>">
                        <p class="description"><?php esc_html_e( 'A descriptive name for this menu.', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="menu_slug"><?php esc_html_e( 'Slug', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <input type="text" name="menu_slug" id="menu_slug" class="regular-text"
                            value="<?php echo esc_attr( $menu ? $menu->get_slug() : '' ); ?>"
                            <?php echo $is_default ? 'readonly' : ''; ?>>
                        <p class="description">
                            <?php esc_html_e( 'URL-friendly identifier. Leave blank to auto-generate.', 'unstoppable-restaurant' ); ?>
                            <?php if ( $is_default ) : ?>
                                <br><em><?php esc_html_e( 'The default menu slug cannot be changed.', 'unstoppable-restaurant' ); ?></em>
                            <?php endif; ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="menu_layout"><?php esc_html_e( 'Layout', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-layout-selector">
                            <?php
                            $layout_choice   = $menu ? $menu->get_layout_choice() : '';
                            $global_settings = get_option( 'urst_settings', array() );
                            $global_layout   = ! empty( $global_settings['layout'] ) ? $global_settings['layout'] : 'classic';
                            $global_label    = isset( $layouts[ $global_layout ] ) ? ( $layouts[ $global_layout ]['label'] ?? $layouts[ $global_layout ]['name'] ?? $global_layout ) : $global_layout;
                            ?>
                            <label class="urst-layout-option <?php echo '' === $layout_choice ? 'selected' : ''; ?>">
                                <input type="radio" name="menu_layout" value="" <?php checked( '' === $layout_choice ); ?>>
                                <span class="urst-layout-name"><?php esc_html_e( 'Use site default', 'unstoppable-restaurant' ); ?></span>
                                <span class="urst-layout-desc">
                                    <?php
                                    printf(
                                        /* translators: %s: name of the layout chosen in Restaurant > Appearance */
                                        esc_html__( 'Follows Restaurant > Appearance (currently %s).', 'unstoppable-restaurant' ),
                                        esc_html( $global_label )
                                    );
                                    ?>
                                </span>
                            </label>
                            <?php foreach ( $layouts as $layout_id => $layout ) :
                                $checked = $layout_choice === $layout_id;
                                $layout_name = isset( $layout['label'] ) ? $layout['label'] : ( isset( $layout['name'] ) ? $layout['name'] : $layout_id );
                            ?>
                                <label class="urst-layout-option <?php echo $checked ? 'selected' : ''; ?>">
                                    <input type="radio" name="menu_layout" value="<?php echo esc_attr( $layout_id ); ?>" <?php checked( $checked ); ?>>
                                    <span class="urst-layout-name"><?php echo esc_html( $layout_name ); ?></span>
                                    <?php if ( ! empty( $layout['description'] ) ) : ?>
                                        <span class="urst-layout-desc"><?php echo esc_html( $layout['description'] ); ?></span>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Categories', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <p class="description urst-mb-10">
                            <?php esc_html_e( 'Select categories to include. Drag to reorder. Leave empty for all categories.', 'unstoppable-restaurant' ); ?>
                        </p>
                        
                        <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                            <div class="urst-category-picker">
                                <div class="urst-category-available">
                                    <h4><?php esc_html_e( 'Available', 'unstoppable-restaurant' ); ?></h4>
                                    <ul class="urst-category-list" id="urst-available-categories">
                                        <?php foreach ( $categories as $cat ) : 
                                            if ( in_array( $cat->term_id, $selected_categories, true ) ) continue;
                                        ?>
                                            <li data-id="<?php echo esc_attr( $cat->term_id ); ?>">
                                                <label>
                                                    <input type="checkbox" value="<?php echo esc_attr( $cat->term_id ); ?>">
                                                    <?php echo esc_html( $cat->name ); ?>
                                                    <span class="count">(<?php echo esc_html( $cat->count ); ?>)</span>
                                                </label>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>

                                <div class="urst-category-buttons">
                                    <button type="button" class="button" id="urst-add-categories">→</button>
                                    <button type="button" class="button" id="urst-remove-categories">←</button>
                                </div>

                                <div class="urst-category-selected">
                                    <h4><?php esc_html_e( 'Selected (drag to reorder)', 'unstoppable-restaurant' ); ?></h4>
                                    <ul class="urst-category-list urst-sortable" id="urst-selected-categories">
                                        <?php foreach ( $selected_categories as $cat_id ) : 
                                            $cat = get_term( $cat_id, 'product_cat' );
                                            if ( ! $cat || is_wp_error( $cat ) ) continue;
                                        ?>
                                            <li data-id="<?php echo esc_attr( $cat->term_id ); ?>">
                                                <input type="hidden" name="menu_categories[]" value="<?php echo esc_attr( $cat->term_id ); ?>">
                                                <span class="dashicons dashicons-menu"></span>
                                                <?php echo esc_html( $cat->name ); ?>
                                                <span class="count">(<?php echo esc_html( $cat->count ); ?>)</span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php else : ?>
                            <p><?php esc_html_e( 'No product categories found.', 'unstoppable-restaurant' ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>

                <?php // Phase 7.3: Sections UI ?>
                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Menu Sections', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <p class="description urst-mb-10">
                            <?php esc_html_e( 'Optional: Group products into custom sections. If no sections are defined, products will be grouped by category.', 'unstoppable-restaurant' ); ?>
                        </p>
                        
                        <?php 
                        $existing_sections = $menu ? $menu->get_sections() : array();
                        $all_products = $this->get_all_menu_products( $selected_categories );
                        ?>
                        
                        <div id="urst-sections-container">
                            <?php if ( ! empty( $existing_sections ) ) : ?>
                                <?php foreach ( $existing_sections as $index => $section ) : ?>
                                    <?php $this->render_section_row( $index, $section, $all_products ); ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <p class="urst-mt-12">
                            <button type="button" class="button" id="urst-add-section">
                                <span class="dashicons dashicons-plus-alt urst-mt-4"></span>
                                <?php esc_html_e( 'Add Section', 'unstoppable-restaurant' ); ?>
                            </button>
                        </p>

                        <?php // Hidden template for new sections ?>
                        <template id="urst-section-template">
                            <?php $this->render_section_row( '{{INDEX}}', array(), $all_products ); ?>
                        </template>
                    </td>
                </tr>
            </table>

            <?php // Phase 7.5: Rules Admin UI ?>
            <h2 class="urst-section-title">
                <span class="dashicons dashicons-clock"></span>
                <?php esc_html_e( 'Scheduling Rules', 'unstoppable-restaurant' ); ?>
            </h2>
            <p class="description urst-mb-16">
                <?php esc_html_e( 'Control when this menu is active. Leave all options empty for an always-active menu.', 'unstoppable-restaurant' ); ?>
            </p>
            
            <?php 
            $rules = $menu ? $menu->get_setting( 'rules', array() ) : array();
            $rules_enabled = isset( $rules['enabled'] ) ? (bool) $rules['enabled'] : false;
            $priority = $menu ? absint( $menu->get_setting( 'priority', 10 ) ) : 10;
            $days = isset( $rules['days'] ) ? (array) $rules['days'] : array();
            $time_start = isset( $rules['time_start'] ) ? $rules['time_start'] : '';
            $time_end = isset( $rules['time_end'] ) ? $rules['time_end'] : '';
            $date_start = isset( $rules['date_start'] ) ? $rules['date_start'] : '';
            $date_end = isset( $rules['date_end'] ) ? $rules['date_end'] : '';
            
            $day_names = array(
                0 => __( 'Sunday', 'unstoppable-restaurant' ),
                1 => __( 'Monday', 'unstoppable-restaurant' ),
                2 => __( 'Tuesday', 'unstoppable-restaurant' ),
                3 => __( 'Wednesday', 'unstoppable-restaurant' ),
                4 => __( 'Thursday', 'unstoppable-restaurant' ),
                5 => __( 'Friday', 'unstoppable-restaurant' ),
                6 => __( 'Saturday', 'unstoppable-restaurant' ),
            );
            ?>
            
            <table class="form-table urst-rules-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="menu_rules_enabled"><?php esc_html_e( 'Enable Scheduling', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-toggle-wrapper">
                            <label class="urst-toggle" for="menu_rules_enabled">
                                <input type="checkbox" name="menu_rules_enabled" id="menu_rules_enabled" value="1" <?php checked( $rules_enabled ); ?>>
                                <span class="urst-toggle-slider"></span>
                            </label>
                            <label class="urst-toggle-text" for="menu_rules_enabled"><?php esc_html_e( 'Use scheduling rules for this menu', 'unstoppable-restaurant' ); ?></label>
                        </div>
                        <p class="description"><?php esc_html_e( 'When enabled, this menu will only be active when ALL rules below are satisfied.', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="menu_priority"><?php esc_html_e( 'Priority', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <input type="number" name="menu_priority" id="menu_priority" class="small-text" 
                               value="<?php echo esc_attr( $priority ); ?>" min="1" max="100">
                        <p class="description"><?php esc_html_e( 'Lower number = higher priority. When multiple menus are active, the highest priority menu is shown first. Default: 10', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>

                <tr class="urst-rules-row">
                    <th scope="row">
                        <label><?php esc_html_e( 'Days of Week', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-days-picker">
                            <?php foreach ( $day_names as $day_num => $day_name ) : ?>
                                <label class="urst-day-option <?php echo in_array( $day_num, $days, false ) ? 'selected' : ''; ?>">
                                    <input type="checkbox" name="menu_rules_days[]" value="<?php echo esc_attr( $day_num ); ?>" <?php checked( in_array( $day_num, $days, false ) ); ?>>
                                    <span class="urst-day-abbr"><?php echo esc_html( mb_substr( $day_name, 0, 3 ) ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="description"><?php esc_html_e( 'Select days when this menu should be active. Leave all unchecked for every day.', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>

                <tr class="urst-rules-row">
                    <th scope="row">
                        <label><?php esc_html_e( 'Time Window', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-time-picker">
                            <input type="time" name="menu_rules_time_start" id="menu_rules_time_start" 
                                   value="<?php echo esc_attr( $time_start ); ?>" class="urst-time-input">
                            <span class="urst-time-separator"><?php esc_html_e( 'to', 'unstoppable-restaurant' ); ?></span>
                            <input type="time" name="menu_rules_time_end" id="menu_rules_time_end" 
                                   value="<?php echo esc_attr( $time_end ); ?>" class="urst-time-input">
                        </div>
                        <p class="description"><?php esc_html_e( 'Active only during this time range. Leave empty for all day. Example: 11:00 to 15:00 for lunch menu.', 'unstoppable-restaurant' ); ?></p>
                        
                        <?php // Quick presets ?>
                        <div class="urst-time-presets">
                            <span class="urst-presets-label"><?php esc_html_e( 'Presets:', 'unstoppable-restaurant' ); ?></span>
                            <button type="button" class="button-link urst-time-preset" data-start="06:00" data-end="11:00"><?php esc_html_e( 'Breakfast', 'unstoppable-restaurant' ); ?></button>
                            <button type="button" class="button-link urst-time-preset" data-start="11:00" data-end="15:00"><?php esc_html_e( 'Lunch', 'unstoppable-restaurant' ); ?></button>
                            <button type="button" class="button-link urst-time-preset" data-start="17:00" data-end="22:00"><?php esc_html_e( 'Dinner', 'unstoppable-restaurant' ); ?></button>
                            <button type="button" class="button-link urst-time-preset" data-start="22:00" data-end="02:00"><?php esc_html_e( 'Late Night', 'unstoppable-restaurant' ); ?></button>
                            <button type="button" class="button-link urst-time-preset" data-start="" data-end=""><?php esc_html_e( 'All Day', 'unstoppable-restaurant' ); ?></button>
                        </div>
                    </td>
                </tr>

                <tr class="urst-rules-row">
                    <th scope="row">
                        <label><?php esc_html_e( 'Date Range', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-date-picker">
                            <input type="date" name="menu_rules_date_start" id="menu_rules_date_start" 
                                   value="<?php echo esc_attr( $date_start ); ?>" class="urst-date-input">
                            <span class="urst-date-separator"><?php esc_html_e( 'to', 'unstoppable-restaurant' ); ?></span>
                            <input type="date" name="menu_rules_date_end" id="menu_rules_date_end" 
                                   value="<?php echo esc_attr( $date_end ); ?>" class="urst-date-input">
                        </div>
                        <p class="description"><?php esc_html_e( 'Active only during this date range. Leave empty for no date restrictions. Useful for seasonal menus.', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>
                
                <?php if ( ! $is_new && $menu ) : ?>
                <tr class="urst-rules-row">
                    <th scope="row">
                        <label><?php esc_html_e( 'Preview Schedule', 'unstoppable-restaurant' ); ?></label>
                    </th>
                    <td>
                        <div class="urst-preview-tester">
                            <input type="datetime-local" id="urst-preview-datetime" class="urst-datetime-input">
                            <button type="button" class="button" id="urst-preview-rules">
                                <span class="dashicons dashicons-visibility"></span>
                                <?php esc_html_e( 'Test', 'unstoppable-restaurant' ); ?>
                            </button>
                            <button type="button" class="button-link" id="urst-preview-now">
                                <?php esc_html_e( 'Use current time', 'unstoppable-restaurant' ); ?>
                            </button>
                        </div>
                        <div id="urst-preview-result" class="urst-preview-result" hidden>
                            <span class="urst-preview-status"></span>
                            <span class="urst-preview-reason"></span>
                        </div>
                        <p class="description"><?php esc_html_e( 'Test if this menu would be active at a specific date and time.', 'unstoppable-restaurant' ); ?></p>
                    </td>
                </tr>
                <?php endif; ?>
            </table>

            <p class="submit">
                <button type="submit" name="urst_save_menu" class="button button-primary">
                    <?php echo $is_new ? esc_html__( 'Create Menu', 'unstoppable-restaurant' ) : esc_html__( 'Save Changes', 'unstoppable-restaurant' ); ?>
                </button>
            </p>
        </form>
        <?php
    }

    /**
     * Phase 7.3: Render a single section row.
     *
     * @param int|string $index    Section index.
     * @param array      $section  Section data.
     * @param array      $products Available products.
     */
    private function render_section_row( $index, $section, $products ) {
        $id = isset( $section['id'] ) ? $section['id'] : '';
        $label = isset( $section['label'] ) ? $section['label'] : '';
        $description = isset( $section['description'] ) ? $section['description'] : '';
        $product_ids = isset( $section['product_ids'] ) ? (array) $section['product_ids'] : array();
        $is_active = isset( $section['is_active'] ) ? (bool) $section['is_active'] : true;
        ?>
        <div class="urst-section-row" data-index="<?php echo esc_attr( $index ); ?>">
            <div class="urst-section-header">
                <span class="dashicons dashicons-menu urst-section-handle" title="<?php esc_attr_e( 'Drag to reorder', 'unstoppable-restaurant' ); ?>"></span>
                <input type="text" 
                       name="menu_sections[<?php echo esc_attr( $index ); ?>][label]" 
                       value="<?php echo esc_attr( $label ); ?>"
                       class="urst-section-label"
                       placeholder="<?php esc_attr_e( 'Section name', 'unstoppable-restaurant' ); ?>">
                <input type="hidden" name="menu_sections[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $id ); ?>">
                <input type="hidden" name="menu_sections[<?php echo esc_attr( $index ); ?>][is_active]" value="1">
                <button type="button" class="button-link urst-section-toggle" title="<?php esc_attr_e( 'Expand/Collapse', 'unstoppable-restaurant' ); ?>">
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <button type="button" class="button-link urst-section-remove" title="<?php esc_attr_e( 'Remove section', 'unstoppable-restaurant' ); ?>">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>
            <div class="urst-section-body">
                <div class="urst-section-products">
                    <label><?php esc_html_e( 'Products:', 'unstoppable-restaurant' ); ?></label>
                    <select name="menu_sections[<?php echo esc_attr( $index ); ?>][product_ids][]" 
                            multiple="multiple" 
                            class="urst-product-select"
                            data-placeholder="<?php esc_attr_e( 'Select products...', 'unstoppable-restaurant' ); ?>">
                        <?php foreach ( $products as $product ) : ?>
                            <option value="<?php echo esc_attr( $product['id'] ); ?>" <?php selected( in_array( $product['id'], $product_ids, true ) ); ?>>
                                <?php echo esc_html( $product['name'] ); ?>
                                <?php if ( ! empty( $product['category'] ) ) : ?>
                                    (<?php echo esc_html( $product['category'] ); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Select products to include in this section. Hold Ctrl/Cmd to select multiple.', 'unstoppable-restaurant' ); ?></p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Phase 7.3: Get all products available for the menu.
     *
     * @param array $category_ids Selected category IDs (empty = all).
     * @return array Products with id, name, category.
     */
    private function get_all_menu_products( $category_ids = array() ) {
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        );

        // Filter by categories if specified.
        if ( ! empty( $category_ids ) ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $category_ids,
                ),
            );
        }

        $query = new \WP_Query( $args );
        $products = array();

        foreach ( $query->posts as $post ) {
            $categories = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'names' ) );
            $products[] = array(
                'id'       => $post->ID,
                'name'     => $post->post_title,
                'category' => is_array( $categories ) && ! empty( $categories ) ? $categories[0] : '',
            );
        }

        return $products;
    }


}
