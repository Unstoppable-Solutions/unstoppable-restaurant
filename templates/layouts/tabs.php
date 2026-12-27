<?php
/**
 * Layout: Modern Tabs
 *
 * Sticky horizontal category/section tabs with smooth scroll navigation.
 * Active tab highlighting on scroll.
 *
 * Phase 7.3: This template receives either categories OR sections via
 * the $categories variable (from get_display_groups()). The data structure
 * is identical - both have: id, slug, name, description, products[].
 *
 * This template can be overridden by copying it to:
 * yourtheme/unstoppable-restaurant/layouts/tabs.php
 *
 * @package Unstoppable_Restaurant
 *
 * @var string $menu_id     Menu ID.
 * @var string $menu_slug   Menu slug.
 * @var string $layout      Layout type.
 * @var array  $categories  Display groups (categories OR sections) with products.
 * @var bool   $has_sections True if using sections instead of categories.
 * @var int    $columns     Number of columns.
 * @var bool   $show_images Show product images.
 * @var bool   $show_prices Show prices.
 * @var bool   $show_descriptions Show descriptions.
 * @var array  $settings    Plugin settings.
 * @var object $payload     Full MenuPayload object for advanced usage.
 */

defined( 'ABSPATH' ) || exit;

$template_loader = \Unstoppable\Restaurant\Core\TemplateLoader::instance();

// Phase 7.3.1: Graceful fallback if $categories is empty or invalid.
if ( empty( $categories ) || ! is_array( $categories ) ) {
    echo '<div class="ur-wrap ur-menu ur-layout-tabs ur-empty"><p>' . esc_html__( 'No menu items available.', 'unstoppable-restaurant' ) . '</p></div>';
    return;
}
?>

<div class="ur-wrap ur-menu ur-layout-tabs" data-layout="tabs">
    
    <?php // Sticky Category Tabs ?>
    <nav class="ur-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Menu categories', 'unstoppable-restaurant' ); ?>">
        <div class="ur-tabs__fade-left" aria-hidden="true"></div>
        <div class="ur-tabs__scroll">
            <ul class="ur-tabs__list">
                <?php foreach ( $categories as $index => $category ) : ?>
                    <li class="ur-tab" role="presentation">
                        <button 
                            type="button"
                            role="tab"
                            class="ur-tab__button<?php echo 0 === $index ? ' is-active' : ''; ?>"
                            id="tab-<?php echo esc_attr( $category['slug'] ); ?>"
                            aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
                            aria-controls="panel-<?php echo esc_attr( $category['slug'] ); ?>"
                            data-category="<?php echo esc_attr( $category['slug'] ); ?>"
                        >
                            <?php echo esc_html( $category['name'] ); ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="ur-tabs__fade-right" aria-hidden="true"></div>
    </nav>

    <?php // Main Content ?>
    <main class="ur-main">
        <?php foreach ( $categories as $index => $category ) : ?>
            <section 
                id="panel-<?php echo esc_attr( $category['slug'] ); ?>" 
                class="ur-category"
                role="tabpanel"
                aria-labelledby="tab-<?php echo esc_attr( $category['slug'] ); ?>"
                data-category-id="<?php echo esc_attr( $category['id'] ); ?>"
                style="display: block !important; visibility: visible !important; opacity: 1 !important;"
            >
                <header class="ur-category__header">
                    <h2 class="ur-category__title"><?php echo esc_html( $category['name'] ); ?></h2>
                    <?php if ( ! empty( $category['description'] ) ) : ?>
                        <p class="ur-category__description"><?php echo esc_html( $category['description'] ); ?></p>
                    <?php endif; ?>
                </header>

                <div class="ur-products" style="--ur-grid-columns: <?php echo esc_attr( $columns ); ?>; display: grid !important; visibility: visible !important;">
                    <?php
                    foreach ( $category['products'] as $product ) :
                        // Pass menu context - comes from payload->to_array() format.
                        $menu_context = isset( $product['menu_context'] ) ? $product['menu_context'] : array(
                            'menu_id'       => $menu_id ?? '',
                            'menu_slug'     => $menu_slug ?? '',
                            'category_id'   => $category['id'] ?? 0,
                            'category_name' => $category['name'] ?? '',
                        );
                        
                        $template_loader->get( 'layouts/partials/product-card.php', [
                            'product'           => $product,
                            'show_images'       => $show_images,
                            'show_prices'       => $show_prices,
                            'show_descriptions' => $show_descriptions,
                            'menu_context'      => $menu_context,
                        ] );
                    endforeach;
                    ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>

</div>

<?php wp_enqueue_script( 'urst-layout-tabs' ); ?>
