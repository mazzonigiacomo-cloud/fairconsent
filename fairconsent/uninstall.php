<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Il registro è la prova dei consensi: si elimina solo se richiesto nel pannello.
$fairconsent = get_option( 'fairconsent_settings', array() );
if ( ! empty( $fairconsent['purge'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}fairconsent_log" );
	foreach ( array( 'settings', 'detected', 'hosts', 'forms', 'fields', 'headless', 'publisher', 'ads', 'footer', 'revisions', 'db', 'privacy', 'site_colors', 'version' ) as $fairconsent_name ) {
		delete_option( "fairconsent_$fairconsent_name" );
	}
}
