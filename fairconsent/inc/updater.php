<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'update_plugins_github.com', 'fairconsent_check_update', 10, 3 );
add_filter( 'plugins_api', 'fairconsent_update_details', 10, 3 );

/** Dati di una release, oppure null se incompleti o con un pacchetto che non viene dal repository. */
function fairconsent_parse_release( $data ): ?array {
	$strings = is_array( $data ) ? array_filter( $data, 'is_string' ) : array();
	$version = $strings['version'] ?? '';
	if ( ! preg_match( '/^\d+\.\d+\.\d+\z/', $version ) || ! isset( $strings['tested'], $strings['requires'], $strings['requires_php'] ) ) {
		return null;
	}
	return array(
		'slug'         => 'fairconsent',
		'version'      => $version,
		'url'          => FAIRCONSENT_REPO,
		'package'      => FAIRCONSENT_REPO . "/releases/download/v$version/fairconsent.zip",
		'tested'       => $strings['tested'],
		'requires'     => $strings['requires'],
		'requires_php' => $strings['requires_php'],
		'changelog'    => $strings['changelog'] ?? '',
		'icons'        => array( 'svg' => plugins_url( 'assets/icon.svg', FAIRCONSENT_FILE ) ),
	);
}

function fairconsent_fetch_release(): ?array {
	$response = wp_remote_get( FAIRCONSENT_REPO . '/releases/latest/download/update.json', array( 'timeout' => 10, 'user-agent' => 'fairconsent' ) );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	return fairconsent_parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) );
}

function fairconsent_check_update( $update, $plugin_data, $plugin_file ) {
	return plugin_basename( FAIRCONSENT_FILE ) === $plugin_file ? ( fairconsent_fetch_release() ?? $update ) : $update;
}

function fairconsent_update_details( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || 'fairconsent' !== ( $args->slug ?? '' ) ) {
		return $result;
	}
	$release = fairconsent_fetch_release();
	if ( ! $release ) {
		return new WP_Error( 'fairconsent', 'Dettagli non disponibili: GitHub non risponde.' );
	}
	return (object) array(
		'name'          => 'FairConsent',
		'slug'          => $release['slug'],
		'version'       => $release['version'],
		'author'        => '<a href="https://www.giacomomazzoni.it/">Giacomo Mazzoni</a>',
		'homepage'      => $release['url'],
		'requires'      => $release['requires'],
		'tested'        => $release['tested'],
		'requires_php'  => $release['requires_php'],
		'download_link' => $release['package'],
		'sections'      => array( 'changelog' => '<pre style="white-space:pre-wrap">' . esc_html( $release['changelog'] ) . '</pre>' ),
	);
}
