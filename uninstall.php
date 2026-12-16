<?php
/**
 * Removes everything the plugin stored when it is deleted from the Plugins screen.
 *
 * The plugin keeps a single option and nothing else: no custom tables,
 * post meta, cookies, transients or scheduled events.
 *
 * @package WAChatOrder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$wa_chat_order_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $wa_chat_order_sites as $wa_chat_order_site_id ) {
		switch_to_blog( $wa_chat_order_site_id );
		delete_option( 'wa_chat_order_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'wa_chat_order_settings' );
}
