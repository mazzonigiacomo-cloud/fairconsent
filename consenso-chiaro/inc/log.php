<?php
defined( 'ABSPATH' ) || exit;

const CCHIARO_ACTIONS = array( 'accept_all', 'reject_all', 'close', 'custom', 'embed' );

add_action( 'init', 'cchiaro_setup' );
add_action( 'cchiaro_cleanup', 'cchiaro_delete_old' );
add_action( 'wp_ajax_cchiaro_consent', 'cchiaro_receive' );
add_action( 'wp_ajax_nopriv_cchiaro_consent', 'cchiaro_receive' );
add_action( 'admin_post_cchiaro_export', 'cchiaro_export' );
register_deactivation_hook( CCHIARO_FILE, function () {
	wp_clear_scheduled_hook( 'cchiaro_cleanup' );
} );

function cchiaro_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'cchiaro_log';
}

function cchiaro_setup(): void {
	if ( '1' !== get_option( 'cchiaro_db' ) ) {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . cchiaro_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id char(32) NOT NULL,
			created_at datetime NOT NULL,
			choice varchar(20) NOT NULL,
			categories varchar(100) NOT NULL,
			revision int(10) unsigned NOT NULL,
			lang varchar(5) NOT NULL,
			version varchar(20) NOT NULL,
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'cchiaro_db', '1' );
	}
	if ( ! wp_next_scheduled( 'cchiaro_cleanup' ) ) {
		wp_schedule_event( time(), 'daily', 'cchiaro_cleanup' );
	}
}

/** Riga pronta per il registro, oppure null se i dati non sono validi. */
function cchiaro_validate_choice( array $in ): ?array {
	foreach ( array( 'id', 'choice', 'categories', 'lang', 'version', 'rev' ) as $name ) {
		if ( ! isset( $in[ $name ] ) || ! is_string( $in[ $name ] ) ) {
			return null;
		}
	}
	$categories = '' === $in['categories'] ? array() : explode( ',', $in['categories'] );
	$valid      = preg_match( '/^[0-9a-f]{32}\z/', $in['id'] )
		&& in_array( $in['choice'], CCHIARO_ACTIONS, true )
		&& ! array_diff( $categories, CCHIARO_CATEGORIES )
		&& in_array( $in['lang'], array( 'it', 'en' ), true )
		&& preg_match( '/^\d{1,4}\.\d{1,4}\.\d{1,4}\z/', $in['version'] )
		&& ctype_digit( $in['rev'] )
		&& isset( cchiaro_revisions()[ (int) $in['rev'] ] );

	return ! $valid ? null : array(
		'consent_id' => $in['id'],
		'created_at' => gmdate( 'Y-m-d H:i:s' ),
		'choice'     => $in['choice'],
		'categories' => implode( ',', array_unique( $categories ) ),
		'revision'   => (int) $in['rev'],
		'lang'       => $in['lang'],
		'version'    => $in['version'],
	);
}

/** Senza nonce di proposito: sulle pagine in cache sarebbe scaduto e la prova del consenso andrebbe persa. */
function cchiaro_receive(): void {
	global $wpdb;
	$row = cchiaro_validate_choice( wp_unslash( $_POST ) );
	if ( ! $row ) {
		wp_send_json_error( null, 400 );
	}
	// L'IP non viene salvato: serve solo un'impronta temporanea contro gli invii a raffica.
	// shortcut: dietro un proxy che non passa l'IP reale il limite è comune a tutti, da alzare sui siti molto visitati.
	$key   = 'cchiaro_' . substr( wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= 200 ) {
		wp_send_json_error( null, 429 );
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

	if ( ! $wpdb->insert( cchiaro_table(), $row ) ) {
		wp_send_json_error( null, 500 );
	}
	// Safari limita a 7 giorni i cookie scritti da JavaScript: quello del server dura 6 mesi.
	$value = array(
		'id'  => $row['consent_id'],
		'rev' => $row['revision'],
		'c'   => $row['categories'] ? explode( ',', $row['categories'] ) : array(),
	);
	setrawcookie(
		CCHIARO_COOKIE,
		rawurlencode( wp_json_encode( $value ) ),
		array(
			'expires'  => time() + CCHIARO_DAYS * DAY_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => false, // Il banner deve leggerlo.
			'samesite' => 'Lax',
		)
	);
	wp_send_json_success();
}

function cchiaro_delete_old(): void {
	global $wpdb;
	$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . (int) cchiaro_settings()['retention'] . ' months' ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . cchiaro_table() . ' WHERE created_at < %s', $limit ) );
}

function cchiaro_export(): void {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Non autorizzato.', 403 );
	}
	check_admin_referer( 'cchiaro_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=consensi-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'id_consenso', 'data_utc', 'azione', 'categorie', 'revisione', 'lingua', 'versione_plugin', 'servizi_della_revisione' ), ',', '"', '' );
	$services = array_map(
		function ( $revision ) {
			return implode( ' ', array_keys( $revision['services'] ) );
		},
		cchiaro_revisions()
	);
	$last     = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . cchiaro_table() . ' WHERE id > %d ORDER BY id LIMIT 1000', $last ), ARRAY_A );
		foreach ( $rows as $row ) {
			$last = (int) array_shift( $row );
			$row[] = $services[ $row['revision'] ] ?? '';
			fputcsv( $out, $row, ',', '"', '' );
		}
	} while ( $rows );
	exit;
}
