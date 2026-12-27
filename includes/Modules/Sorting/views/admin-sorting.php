<?php
/**
 * Admin Sorting Page.
 *
 * @package Unstoppable_Restaurant
 *
 * @var array $categories Product categories.
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Menu Order', 'unstoppable-restaurant' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Drag and drop to reorder categories and products. Changes are saved automatically.', 'unstoppable-restaurant' ); ?></p>

    <div class="urst-sorting-container">
        <div class="urst-sorting-panel">
            <h2><?php esc_html_e( 'Categories', 'unstoppable-restaurant' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Drag to reorder how categories appear in the menu.', 'unstoppable-restaurant' ); ?></p>
            
            <ul class="urst-sortable-list" id="urst-category-list">
                <?php foreach ( $categories as $category ) : ?>
                    <li class="urst-sortable-item" data-id="<?php echo esc_attr( $category->term_id ); ?>">
                        <span class="urst-sortable-handle dashicons dashicons-menu"></span>
                        <span class="urst-sortable-name"><?php echo esc_html( $category->name ); ?></span>
                        <span class="urst-sortable-count"><?php echo esc_html( $category->count ); ?> <?php esc_html_e( 'products', 'unstoppable-restaurant' ); ?></span>
                        <button type="button" class="button-link urst-edit-products" data-category-id="<?php echo esc_attr( $category->term_id ); ?>" data-category-name="<?php echo esc_attr( $category->name ); ?>">
                            <?php esc_html_e( 'Edit products', 'unstoppable-restaurant' ); ?> →
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            
            <?php if ( empty( $categories ) ) : ?>
                <p class="urst-empty-message"><?php esc_html_e( 'No categories found. Create product categories in WooCommerce first.', 'unstoppable-restaurant' ); ?></p>
            <?php endif; ?>
        </div>

        <div class="urst-sorting-panel" id="urst-products-panel" hidden>
            <h2>
                <button type="button" class="button-link urst-back-to-categories">← <?php esc_html_e( 'Back', 'unstoppable-restaurant' ); ?></button>
                <span id="urst-products-title"><?php esc_html_e( 'Products', 'unstoppable-restaurant' ); ?></span>
            </h2>
            <p class="description"><?php esc_html_e( 'Drag to reorder products within this category.', 'unstoppable-restaurant' ); ?></p>
            
            <ul class="urst-sortable-list" id="urst-product-list">
                <!-- Populated via AJAX -->
            </ul>
            
            <p class="urst-empty-message" id="urst-no-products" hidden>
                <?php esc_html_e( 'No products in this category.', 'unstoppable-restaurant' ); ?>
            </p>
        </div>
    </div>

    <div class="urst-save-status" id="urst-save-status">
        <span class="dashicons dashicons-yes-alt"></span>
        <?php esc_html_e( 'Saved', 'unstoppable-restaurant' ); ?>
    </div>
</div>


