<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Il registro è la prova dei consensi: si elimina solo se richiesto nel pannello.
$cchiaro = get_option( 'cchiaro_settings', array() );
if ( ! empty( $cchiaro['purge'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cchiaro_log" );
	foreach ( array( 'settings', 'detected', 'revisions', 'db', 'privacy', 'site_colors' ) as $cchiaro_name ) {
		delete_option( "cchiaro_$cchiaro_name" );
	}
}
