<?php
/**
 * Uninstall handler for Unstoppable Restaurant for WooCommerce.
 *
 * Runs only when the plugin is deleted from Plugins -> Installed Plugins.
 * Deactivation does NOT trigger this file.
 *
 * Removes plugin settings and transients. Menus and modifier flows (custom
 * post types) are intentionally kept: they are the restaurant's own content,
 * and deleting them on uninstall would destroy work a site owner may want
 * back if they reinstall.
 *
 * @package Unstoppable_Restaurant
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this plugin's settings and transients from the current site.
 */
function urst_uninstall_site() {
	global $wpdb;

	$urst_options = array(
		'urst_settings',
		'urst_version',
		'urst_install_date',
		'urst_product_labels',
		'urst_menu_definitions',
		'urst_menu_migration_complete',
		'urst_schedule',
		'urst_closures',
		'urst_service_types',
		'urst_welcome_notice_dismissed',
		'urst_review_notice_dismissed',
		'urst_health_warnings_dismissed',
		'urst_health_warnings_dismissed_time',
	);

	foreach ( $urst_options as $urst_option ) {
		delete_option( $urst_option );
	}

	delete_transient( 'urst_flash_notices' );

	// Short-lived transients: modifier validation warnings (urst_modifier_warnings_{post_id})
	// and the product list cache (urst_menu_v2, urst_menu_v2_{hash}).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall; no API exists to delete transients by prefix.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_urst_modifier_warnings_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_urst_modifier_warnings_' ) . '%',
			$wpdb->esc_like( '_transient_urst_menu_v2' ) . '%',
			$wpdb->esc_like( '_transient_timeout_urst_menu_v2' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$urst_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $urst_site_ids as $urst_site_id ) {
		switch_to_blog( $urst_site_id );
		urst_uninstall_site();
		restore_current_blog();
	}
} else {
	urst_uninstall_site();
}
