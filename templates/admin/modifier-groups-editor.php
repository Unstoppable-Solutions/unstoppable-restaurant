<?php
/**
 * Admin Template: Modifier Groups Editor
 *
 * @package Unstoppable_Restaurant
 *
 * @var array $groups Existing groups data.
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="urst-modifier-editor" id="urst-modifier-editor">
    <p class="description">
        <?php esc_html_e( 'Create modifier groups that will be shown step-by-step when customers order this product. Think of each group as a question: "Choose your size", "Add toppings", etc.', 'unstoppable-restaurant' ); ?>
    </p>

    <div class="urst-modifier-groups" id="urst-modifier-groups">
        <?php if ( empty( $groups ) ) : ?>
            <div class="urst-modifier-empty">
                <p><?php esc_html_e( 'No modifier groups yet. Click "Add Group" to create your first step.', 'unstoppable-restaurant' ); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <button type="button" class="button button-secondary" id="urst-add-group">
        <span class="dashicons dashicons-plus-alt2"></span>
        <?php esc_html_e( 'Add Group', 'unstoppable-restaurant' ); ?>
    </button>

    <input type="hidden" name="urst_groups" id="urst-groups-json" value="<?php echo esc_attr( wp_json_encode( $groups ) ); ?>" />
</div>



