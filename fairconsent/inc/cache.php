<?php
defined( 'ABSPATH' ) || exit;

// Le pagine in cache contengono il banner com'era quando sono state salvate.
foreach ( array( 'fairconsent_settings', 'fairconsent_revisions', 'fairconsent_site_colors', 'fairconsent_fields', 'fairconsent_publisher' ) as $fairconsent_option ) {
	add_action( "add_option_$fairconsent_option", 'fairconsent_purge_later', 10, 0 );
	add_action( "update_option_$fairconsent_option", 'fairconsent_purge_later', 10, 0 );
}

/** A fine richiesta: un servizio nuovo si scopre dentro il buffer HTML, dove svuotare una cache non è sicuro. */
function fairconsent_purge_later(): void {
	add_action( 'shutdown', 'fairconsent_purge_caches', 20 );
}

function fairconsent_purge_caches(): void {
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	do_action( 'litespeed_purge_all' );
}
