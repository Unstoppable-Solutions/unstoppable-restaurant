<?php
/**
 * Global helper functions.
 *
 * @package Unstoppable_Restaurant
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the main plugin instance.
 *
 * @since 1.0.0
 * @return Unstoppable_Restaurant
 */
function unstoppable_restaurant() {
	return Unstoppable_Restaurant::instance();
}
