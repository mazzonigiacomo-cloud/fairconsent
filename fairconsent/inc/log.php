<?php
defined( 'ABSPATH' ) || exit;

const FAIRCONSENT_ACTIONS = array( 'accept_all', 'reject_all', 'close', 'custom', 'embed', 'google_accept', 'google_reject', 'google_custom' );

add_action( 'init', 'fairconsent_setup' );
add_action( 'fairconsent_cleanup', 'fairconsent_delete_old' );
add_action( 'wp_ajax_fairconsent_consent', 'fairconsent_receive' );
add_action( 'wp_ajax_nopriv_fairconsent_consent', 'fairconsent_receive' );
add_action( 'admin_post_fairconsent_export', 'fairconsent_export' );
register_deactivation_hook( FAIRCONSENT_FILE, function () {
	wp_clear_scheduled_hook( 'fairconsent_cleanup' );
} );

function fairconsent_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'fairconsent_log';
}

function fairconsent_setup(): void {
	if ( '3' !== get_option( 'fairconsent_db' ) ) {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . fairconsent_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id char(32) NOT NULL,
			created_at datetime NOT NULL,
			choice varchar(20) NOT NULL,
			categories varchar(100) NOT NULL,
			revision int(10) unsigned NOT NULL,
			lang varchar(5) NOT NULL,
			version varchar(20) NOT NULL,
			chosen_at datetime NULL,
			tcf varchar(60) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'fairconsent_db', '3' );
	}
	if ( FAIRCONSENT_VERSION !== get_option( 'fairconsent_version' ) ) {
		update_option( 'fairconsent_version', FAIRCONSENT_VERSION );
		fairconsent_purge_later();
	}
	if ( ! wp_next_scheduled( 'fairconsent_cleanup' ) ) {
		wp_schedule_event( time(), 'daily', 'fairconsent_cleanup' );
	}
}

/** Riga pronta per il registro, oppure null se i dati non sono validi. */
function fairconsent_validate_choice( array $in ): ?array {
	foreach ( array( 'id', 'choice', 'categories', 'lang', 'version', 'rev' ) as $name ) {
		if ( ! isset( $in[ $name ] ) || ! is_string( $in[ $name ] ) ) {
			return null;
		}
	}
	// Millisecondi dal browser. Mancano nelle pagine rimaste in cache dalla 2.1.
	$time = $in['t'] ?? null;
	if ( null !== $time && ( ! is_string( $time ) || ! preg_match( '/^\d{13}\z/', $time ) ) ) {
		return null;
	}
	// Messaggio di Google: decisione sugli annunci (g) e scopi TCF accettati, con v755 se è accettato Google come fornitore.
	$google = 0 === strpos( $in['choice'], 'google_' );
	$tcf    = $in['tcf'] ?? ( $google ? null : '' );
	if ( ! in_array( $in['g'] ?? ( $google ? null : 'n' ), array( 'y', 'n' ), true ) || ! is_string( $tcf ) || ! preg_match( '/^(?:(?:\d{1,2}|v755)(?:,(?!\z)|\z)){0,12}\z/', $tcf ) ) {
		return null;
	}
	$categories = '' === $in['categories'] ? array() : explode( ',', $in['categories'] );
	$valid      = preg_match( '/^[0-9a-f]{32}\z/', $in['id'] )
		&& in_array( $in['choice'], FAIRCONSENT_ACTIONS, true )
		&& ! array_diff( $categories, FAIRCONSENT_CATEGORIES )
		&& in_array( $in['lang'], array( 'it', 'en' ), true )
		&& preg_match( '/^\d{1,4}\.\d{1,4}\.\d{1,4}\z/', $in['version'] )
		&& ctype_digit( $in['rev'] )
		&& isset( fairconsent_revisions()[ (int) $in['rev'] ] );

	return ! $valid ? null : array(
		'consent_id' => $in['id'],
		'created_at' => gmdate( 'Y-m-d H:i:s' ),
		'choice'     => $in['choice'],
		'categories' => implode( ',', array_unique( $categories ) ),
		'revision'   => (int) $in['rev'],
		'lang'       => $in['lang'],
		'version'    => $in['version'],
		'chosen_at'  => null === $time ? null : gmdate( 'Y-m-d H:i:s', (int) substr( $time, 0, -3 ) ),
		'tcf'        => $tcf,
	);
}

/** Senza nonce di proposito: sulle pagine in cache sarebbe scaduto e la prova del consenso andrebbe persa. */
function fairconsent_receive(): void {
	global $wpdb;
	$row = fairconsent_validate_choice( wp_unslash( $_POST ) );
	if ( ! $row ) {
		wp_send_json_error( null, 400 );
	}
	// L'IP non viene salvato: serve solo un'impronta temporanea contro gli invii a raffica.
	// shortcut: dietro un proxy che non passa l'IP reale il limite è comune a tutti, da alzare sui siti molto visitati.
	$key   = 'fairconsent_' . substr( wp_hash( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= 200 ) {
		wp_send_json_error( null, 429 );
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

	if ( ! $wpdb->insert( fairconsent_table(), $row ) ) {
		wp_send_json_error( null, 500 );
	}
	// Un nuovo tentativo arriva in ritardo: il suo cookie potrebbe coprire una scelta più recente.
	if ( isset( $_POST['retry'] ) ) {
		wp_send_json_success();
	}
	// Safari limita a 7 giorni i cookie scritti da JavaScript: quello del server dura 6 mesi.
	$value = array(
		'id'  => $row['consent_id'],
		'rev' => $row['revision'],
		't'   => $row['chosen_at'] ? sanitize_key( wp_unslash( $_POST['t'] ?? '' ) ) : '0', // Testo: supera gli interi a 32 bit.
		'c'   => $row['categories'] ? explode( ',', $row['categories'] ) : array(),
	);
	if ( isset( $_POST['g'] ) ) {
		$value['g'] = 'y' === $_POST['g'] ? 'y' : 'n';
	}
	setrawcookie(
		FAIRCONSENT_COOKIE,
		rawurlencode( wp_json_encode( $value ) ),
		array(
			'expires'  => time() + FAIRCONSENT_DAYS * DAY_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => false, // Il banner deve leggerlo.
			'samesite' => 'Lax',
		)
	);
	wp_send_json_success();
}

function fairconsent_delete_old(): void {
	global $wpdb;
	$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . (int) fairconsent_settings()['retention'] . ' months' ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', fairconsent_table(), $limit ) );
}

function fairconsent_export(): void {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'fairconsent' ), 403 );
	}
	check_admin_referer( 'fairconsent_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=fairconsent-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( __( 'consent_id', 'fairconsent' ), __( 'date_utc', 'fairconsent' ), __( 'action', 'fairconsent' ), __( 'categories', 'fairconsent' ), __( 'revision', 'fairconsent' ), __( 'language', 'fairconsent' ), __( 'plugin_version', 'fairconsent' ), __( 'choice_date_utc', 'fairconsent' ), __( 'google_tcf_purposes', 'fairconsent' ), __( 'revision_services', 'fairconsent' ) ), ',', '"', '' );
	$services = array_map(
		function ( $revision ) {
			return implode( ' ', array_keys( $revision['services'] ) );
		},
		fairconsent_revisions()
	);
	$last     = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id > %d ORDER BY id LIMIT 1000', fairconsent_table(), $last ), ARRAY_A );
		foreach ( $rows as $row ) {
			$last = (int) array_shift( $row );
			$row[] = $services[ $row['revision'] ] ?? '';
			fputcsv( $out, $row, ',', '"', '' );
		}
	} while ( $rows );
	exit;
}
