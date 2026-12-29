<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'update_plugins_github.com', 'cchiaro_check_update', 10, 3 );
add_filter( 'plugins_api', 'cchiaro_update_details', 10, 3 );

/** Dati di una release, oppure null se incompleti o con un pacchetto che non viene dal repository. */
function cchiaro_parse_release( $data ): ?array {
	$strings = is_array( $data ) ? array_filter( $data, 'is_string' ) : array();
	$version = $strings['version'] ?? '';
	if ( ! preg_match( '/^\d+\.\d+\.\d+\z/', $version ) || ! isset( $strings['tested'], $strings['requires'], $strings['requires_php'] ) ) {
		return null;
	}
	return array(
		'slug'         => 'consenso-chiaro',
		'version'      => $version,
		'url'          => CCHIARO_REPO,
		'package'      => CCHIARO_REPO . "/releases/download/v$version/consenso-chiaro.zip",
		'tested'       => $strings['tested'],
		'requires'     => $strings['requires'],
		'requires_php' => $strings['requires_php'],
		'changelog'    => $strings['changelog'] ?? '',
	);
}

function cchiaro_fetch_release(): ?array {
	$response = wp_remote_get( CCHIARO_REPO . '/releases/latest/download/update.json', array( 'timeout' => 10, 'user-agent' => 'consenso-chiaro' ) );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	return cchiaro_parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) );
}

function cchiaro_check_update( $update, $plugin_data, $plugin_file ) {
	return plugin_basename( CCHIARO_FILE ) === $plugin_file ? ( cchiaro_fetch_release() ?? $update ) : $update;
}

function cchiaro_update_details( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || 'consenso-chiaro' !== ( $args->slug ?? '' ) ) {
		return $result;
	}
	$release = cchiaro_fetch_release();
	if ( ! $release ) {
		return new WP_Error( 'cchiaro', 'Dettagli non disponibili: GitHub non risponde.' );
	}
	return (object) array(
		'name'          => 'Consenso Chiaro',
		'slug'          => $release['slug'],
		'version'       => $release['version'],
		'homepage'      => $release['url'],
		'requires'      => $release['requires'],
		'tested'        => $release['tested'],
		'requires_php'  => $release['requires_php'],
		'download_link' => $release['package'],
		'sections'      => array( 'changelog' => '<pre style="white-space:pre-wrap">' . esc_html( $release['changelog'] ) . '</pre>' ),
	);
}
