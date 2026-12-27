<?php
/**
 * Layouts Module.
 *
 * Handles custom CSS output for layouts.
 * Rendering is delegated to Core\LayoutRenderer.
 *
 * @package Unstoppable_Restaurant
 */

namespace Unstoppable\Restaurant\Modules\Layouts;

use Unstoppable\Restaurant\Core\ModuleInterface;
use Unstoppable\Restaurant\Admin\Settings;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Layouts class.
 *
 * @since 1.0.0
 */
class Layouts implements ModuleInterface {

    /**
     * Get module ID.
     *
     * @return string
     */
    public function get_id() {
        return 'layouts';
    }

    /**
     * Get module name.
     *
     * @return string
     */
    public function get_name() {
        return __( 'Layouts', 'unstoppable-restaurant' );
    }

    /**
     * Check requirements.
     *
     * @return bool
     */
    public function meets_requirements() {
        return true;
    }

    /**
     * Initialize the module.
     */
    public function init() {
        // Output custom CSS variables.
        add_action( 'wp_enqueue_scripts', array( $this, 'output_custom_css' ), 20 );
    }

    /**
     * Attach the colour variables from settings to the design-system stylesheet.
     *
     * Uses wp_add_inline_style() so no <style> tag is printed by hand.
     */
    public function output_custom_css() {
        if ( ! wp_style_is( 'urst-design-system', 'registered' ) ) {
            return;
        }

        $settings = Settings::instance();
        $primary  = sanitize_hex_color( $settings->get( 'primary_color', '#2563eb' ) );
        $accent   = sanitize_hex_color( $settings->get( 'accent_color', '#059669' ) );
        $primary  = $primary ? $primary : '#2563eb';
        $accent   = $accent ? $accent : '#059669';

        $css = sprintf(
            ':root{--ur-color-primary:%1$s;--ur-color-primary-hover:%2$s;--ur-color-primary-light:%3$s;--ur-color-accent:%4$s;--ur-color-accent-hover:%5$s;}',
            $primary,
            $this->adjust_brightness( $primary, -15 ),
            $this->hex_to_rgba( $primary, 0.1 ),
            $accent,
            $this->adjust_brightness( $accent, -15 )
        );

        wp_add_inline_style( 'urst-design-system', $css );
    }

    /**
     * Adjust color brightness.
     *
     * @param string $hex    Hex color.
     * @param int    $amount Amount to adjust (-100 to 100).
     * @return string
     */
    private function adjust_brightness( $hex, $amount ) {
        $hex = ltrim( $hex, '#' );

        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = max( 0, min( 255, hexdec( substr( $hex, 0, 2 ) ) + $amount ) );
        $g = max( 0, min( 255, hexdec( substr( $hex, 2, 2 ) ) + $amount ) );
        $b = max( 0, min( 255, hexdec( substr( $hex, 4, 2 ) ) + $amount ) );

        return '#' . sprintf( '%02x%02x%02x', $r, $g, $b );
    }

    /**
     * Convert hex to rgba.
     *
     * @param string $hex   Hex color.
     * @param float  $alpha Alpha value (0-1).
     * @return string
     */
    private function hex_to_rgba( $hex, $alpha = 1 ) {
        $hex = ltrim( $hex, '#' );

        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );

        return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, $alpha );
    }
}
