<?php
/**
 * Layout: Minimal (sidebar categories)
 *
 * Sidebar category/section tabs on left, product list on right.
 * Shows one category at a time for better performance.
 *
 * Phase 7.3: This template receives either categories OR sections via
 * the $categories variable (from get_display_groups()). The data structure
 * is identical - both have: id, slug, name, description, products[].
 *
 * @package Unstoppable_Restaurant
 *
 * @var string $menu_id     Menu ID.
 * @var string $menu_slug   Menu slug.
 * @var array  $categories  Display groups (categories OR sections) with products.
 * @var bool   $has_sections True if using sections instead of categories.
 * @var bool   $show_images Show product images.
 * @var bool   $show_prices Show prices.
 * @var bool   $show_descriptions Show descriptions.
 * @var object $payload     Full MenuPayload object for advanced usage.
 */

defined( 'ABSPATH' ) || exit;

// Phase 7.3.1: Graceful fallback if $categories is empty or invalid.
if ( empty( $categories ) || ! is_array( $categories ) ) {
    echo '<div class="urm-wrap urm-empty"><p>' . esc_html__( 'No menu items available.', 'unstoppable-restaurant' ) . '</p></div>';
    return;
}
?>


<div class="urm-wrap">
    
    <!-- Sidebar Categories -->
    <nav class="urm-sidebar">
        <ul class="urm-sidebar-list">
            <?php foreach ( $categories as $index => $category ) : ?>
                <li>
                    <button 
                        type="button" 
                        class="urm-sidebar-btn<?php echo 0 === $index ? ' active' : ''; ?>"
                        data-target="<?php echo esc_attr( $category['slug'] ); ?>"
                    >
                        <?php echo esc_html( $category['name'] ); ?>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="urm-main">
        <?php foreach ( $categories as $index => $category ) : ?>
            <div 
                class="urm-panel<?php echo 0 === $index ? ' active' : ''; ?>" 
                id="panel-<?php echo esc_attr( $category['slug'] ); ?>"
            >
                <div class="urm-product-list">
                    <?php foreach ( $category['products'] as $product ) : 
                        $out_of_stock = ! $product['in_stock'];
                        
                        // Build menu context.
                        $menu_context = isset( $product['menu_context'] ) ? $product['menu_context'] : array(
                            'menu_id'       => $menu_id ?? '',
                            'menu_slug'     => $menu_slug ?? '',
                            'category_id'   => $category['id'] ?? 0,
                            'category_name' => $category['name'] ?? '',
                        );
                    ?>
                        <div class="urm-product<?php echo $out_of_stock ? ' soldout' : ''; ?>" 
                            data-product-id="<?php echo esc_attr( $product['id'] ); ?>"
                            data-menu-id="<?php echo esc_attr( $menu_context['menu_id'] ?? '' ); ?>"
                            data-menu-slug="<?php echo esc_attr( $menu_context['menu_slug'] ?? '' ); ?>"
                            data-category-id="<?php echo esc_attr( $menu_context['category_id'] ?? 0 ); ?>"
                            data-category-name="<?php echo esc_attr( $menu_context['category_name'] ?? '' ); ?>"
                        >
                            
                            <?php if ( $show_images ) : ?>
                                <div class="urm-product-image">
                                    <?php if ( ! empty( $product['image_url'] ) ) : ?>
                                        <img 
                                            src="<?php echo esc_url( $product['image_url'] ); ?>" 
                                            alt="<?php echo esc_attr( $product['name'] ); ?>"
                                            loading="lazy"
                                        >
                                    <?php else : ?>
                                        <div class="urm-product-image-placeholder">No image</div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="urm-product-info">
                                <h3 class="urm-product-name"><?php echo esc_html( $product['name'] ); ?></h3>
                                
                                <?php if ( $show_descriptions && ! empty( $product['description'] ) ) : ?>
                                    <p class="urm-product-desc"><?php echo esc_html( wp_strip_all_tags( $product['description'] ) ); ?></p>
                                <?php endif; ?>
                                
                                <?php if ( $show_prices ) : ?>
                                    <?php if ( $out_of_stock ) : ?>
                                        <span class="urm-soldout-badge">Sold Out</span>
                                    <?php elseif ( ! empty( $product['price'] ) ) : ?>
                                        <span class="urm-product-price">$<?php echo esc_html( number_format( (float) $product['price'], 2 ) ); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="urm-product-actions">
                                <button 
                                    type="button"
                                    class="urm-select-btn"
                                    <?php echo $out_of_stock ? 'disabled' : ''; ?>
                                    onclick="urmSelectProduct(<?php echo esc_attr( $product['id'] ); ?>, this)"
                                >
                                    <?php echo $out_of_stock ? esc_html__( 'Sold Out', 'unstoppable-restaurant' ) : esc_html__( 'Select', 'unstoppable-restaurant' ); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </main>
    
</div>

<?php wp_enqueue_script( 'urst-layout-minimal' ); ?>
