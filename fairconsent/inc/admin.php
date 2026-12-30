<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'FairConsent', 'FairConsent', 'manage_options', 'fairconsent', 'fairconsent_admin_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'fairconsent', 'fairconsent_settings', array( 'type' => 'array', 'sanitize_callback' => 'fairconsent_sanitize' ) );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'settings_page_fairconsent' === $hook ) {
		wp_enqueue_style( 'fairconsent-admin', plugins_url( 'assets/admin.css', FAIRCONSENT_FILE ), array(), FAIRCONSENT_VERSION );
		wp_enqueue_script( 'fairconsent-admin', plugins_url( 'assets/admin.js', FAIRCONSENT_FILE ), array(), FAIRCONSENT_VERSION, true );
	}
} );
add_filter( 'plugin_action_links_' . plugin_basename( FAIRCONSENT_FILE ), function ( $links ) {
	return array_merge( array( '<a href="' . esc_url( admin_url( 'options-general.php?page=fairconsent' ) ) . '">Impostazioni</a>' ), $links );
} );
add_action( 'admin_post_fairconsent_create_policy', 'fairconsent_create_policy' );
add_action( 'admin_post_fairconsent_create_privacy', 'fairconsent_create_privacy' );
add_action( 'admin_post_fairconsent_reset_detected', 'fairconsent_reset_detected' );

function fairconsent_sanitize( $in ): array {
	$in         = (array) $in;
	$text       = function ( $name ) use ( $in ) {
		return sanitize_text_field( $in[ $name ] ?? '' );
	};
	$catalogue  = fairconsent_catalogue();
	$allowed    = array_merge( FAIRCONSENT_CATEGORIES, array( 'necessary', 'statistics marketing' ) );
	$categories = array();
	foreach ( (array) ( $in['categories'] ?? array() ) as $key => $category ) {
		// Si salva solo ciò che differisce dal catalogo, così le correzioni future arrivano ai siti.
		if ( isset( $catalogue[ $key ] ) && in_array( $category, $allowed, true ) && $category !== $catalogue[ $key ][2] ) {
			$categories[ $key ] = $category;
		}
	}
	$hosts      = array();
	foreach ( (array) ( $in['hosts'] ?? array() ) as $host => $category ) {
		if ( fairconsent_external_host( "https://$host/" ) === $host && in_array( $category, array_merge( FAIRCONSENT_CATEGORIES, array( 'necessary' ) ), true ) ) {
			$hosts[ $host ] = $category;
		}
	}
	$color      = function ( $name, $default ) use ( $in ) {
		return is_string( $in[ $name ] ?? null ) && preg_match( '/^#[0-9a-f]{6}\z/i', $in[ $name ] ) ? strtolower( $in[ $name ] ) : $default;
	};
	return array(
		'owner_name'    => $text( 'owner_name' ),
		'owner_address' => $text( 'owner_address' ),
		'owner_email'   => sanitize_email( $in['owner_email'] ?? '' ),
		'dpo'           => $text( 'dpo' ),
		'hosting'       => $text( 'hosting' ),
		'activities'    => array_intersect_key( array_intersect( (array) ( $in['activities'] ?? array() ), array( 'yes', 'no' ) ), FAIRCONSENT_ACTIVITIES ),
		'forms_retention' => min( 120, max( 1, absint( $in['forms_retention'] ?? 12 ) ) ),
		'privacy_extra' => sanitize_textarea_field( $in['privacy_extra'] ?? '' ),
		'privacy_box'   => 'off' === ( $in['privacy_box'] ?? '' ) ? 'off' : 'auto',
		'footer_links'  => in_array( $in['footer_links'] ?? '', array( 'review', 'off' ), true ) ? $in['footer_links'] : 'all',
		'show'          => 'always' === ( $in['show'] ?? '' ) ? 'always' : 'auto',
		'colors'        => 'manual' === ( $in['colors'] ?? '' ) ? 'manual' : 'auto',
		'accent'        => $color( 'accent', '#1f2937' ),
		'bg'            => $color( 'bg', '#ffffff' ),
		'fg'            => $color( 'fg', '#1a1a1a' ),
		'corners'       => 'manual' === ( $in['corners'] ?? '' ) ? 'manual' : 'auto',
		'radius'        => min( 50, absint( $in['radius'] ?? 6 ) ),
		'layout'        => in_array( $in['layout'] ?? '', array( 'box', 'bar', 'corner', 'center' ), true ) ? $in['layout'] : 'box',
		'font'          => empty( $in['font'] ) ? 0 : 1,
		'position'      => 'right' === ( $in['position'] ?? '' ) ? 'right' : 'left',
		'policy_page'   => absint( $in['policy_page'] ?? 0 ),
		'retention'     => min( 120, max( 6, absint( $in['retention'] ?? 24 ) ) ),
		'declared'      => array_values( array_intersect( (array) ( $in['declared'] ?? array() ), array_keys( $catalogue ) ) ),
		'categories'    => $categories,
		'hosts'         => $hosts,
		'custom'        => sanitize_textarea_field( $in['custom'] ?? '' ),
		'purge'         => empty( $in['purge'] ) ? 0 : 1,
	);
}

function fairconsent_admin_guard( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Non autorizzato.', 403 );
	}
	check_admin_referer( $action );
}

function fairconsent_create_page( string $title, string $shortcode ): int {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $shortcode ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	return $id;
}

function fairconsent_create_policy(): void {
	fairconsent_admin_guard( 'fairconsent_create_policy' );
	update_option( 'fairconsent_settings', array( 'policy_page' => fairconsent_create_page( 'Cookie policy', '[fairconsent_cookie_policy]' ) ) + fairconsent_settings() );
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
	exit;
}

function fairconsent_create_privacy(): void {
	fairconsent_admin_guard( 'fairconsent_create_privacy' );
	// Riusa la bozza creata da WordPress solo se nessuno l'ha mai modificata; altrimenti la lascia intatta.
	$draft = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	$reuse = $draft && 'draft' === $draft->post_status && $draft->post_date === $draft->post_modified;
	if ( $reuse ) {
		wp_update_post( array( 'ID' => $draft->ID, 'post_status' => 'publish', 'post_title' => 'Privacy policy', 'post_content' => '[fairconsent_privacy_policy]' ) );
	} else {
		update_option( 'wp_page_for_privacy_policy', fairconsent_create_page( 'Privacy policy', '[fairconsent_privacy_policy]' ) );
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
	exit;
}

/** Le prime cinque pagine e quante altre: un modulo nel footer sta in tutte. */
function fairconsent_page_list( array $pages ): string {
	return implode( ', ', array_slice( $pages, 0, 5 ) ) . ( count( $pages ) > 5 ? ' e altre ' . ( count( $pages ) - 5 ) : '' );
}

/** Pagine lette dalla scansione: home, pagine e ultimi contenuti di ogni tipo pubblico. */
function fairconsent_scan_urls(): array {
	$urls = array( home_url( '/' ) );
	foreach ( get_post_types( array( 'public' => true, 'exclude_from_search' => false ) ) as $type ) {
		if ( 'attachment' === $type ) {
			continue;
		}
		$ids  = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids', 'numberposts' => 'page' === $type ? 60 : 10 ) );
		$urls = array_merge( $urls, array_map( 'get_permalink', $ids ) );
	}
	return array_slice( array_values( array_unique( array_filter( $urls ) ) ), 0, 100 );
}

function fairconsent_reset_detected(): void {
	fairconsent_admin_guard( 'fairconsent_reset_detected' );
	delete_option( 'fairconsent_detected' );
	delete_option( 'fairconsent_hosts' );
	delete_option( 'fairconsent_forms' );
	delete_option( 'fairconsent_fields' );
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
	exit;
}

/** Vero se il banner resta nascosto perché nessun servizio presente richiede un consenso. */
function fairconsent_banner_hidden(): bool {
	return 'auto' === fairconsent_settings()['show'] && ! array_diff( wp_list_pluck( fairconsent_active_services(), 'category' ), array( 'necessary' ) );
}

/**
 * Cosa manca (todo) o merita una valutazione (note) su questo sito.
 * Ogni voce: tipo, titolo, spiegazione, scheda in cui si risolve, eventuale azione immediata.
 */
function fairconsent_warnings(): array {
	$s      = fairconsent_settings();
	$active = fairconsent_active_services();
	$out    = array();
	if ( ! $s['owner_name'] || ! $s['owner_address'] || ! $s['owner_email'] ) {
		$out[] = array( 'todo', 'Completa i dati del titolare', 'Compaiono nella cookie policy e nella privacy policy.', 'documenti', '' );
	}
	if ( ! fairconsent_policy_url() ) {
		$out[] = array( 'todo', 'Manca la cookie policy', 'Creala qui, oppure scegli una pagina esistente nella scheda Documenti.', 'documenti', 'fairconsent_create_policy' );
	}
	if ( ! get_privacy_policy_url() ) {
		$out[] = array( 'todo', 'Manca la privacy policy', 'Creala qui, oppure impostala in Impostazioni > Privacy.', 'documenti', 'fairconsent_create_privacy' );
	} elseif ( ! has_shortcode( (string) get_post_field( 'post_content', (int) get_option( 'wp_page_for_privacy_policy' ) ), 'fairconsent_privacy_policy' ) ) {
		$out[] = array( 'note', 'La privacy policy non si aggiorna da sola', 'Per renderla automatica inserisci [fairconsent_privacy_policy] nella pagina al posto del testo.', 'documenti', '' );
	}
	$forms = array_keys( (array) get_option( 'fairconsent_forms', array() ) );
	if ( $forms ) {
		$pages = fairconsent_page_list( $forms );
		$out[] = fairconsent_adds_privacy_box()
			? array( 'note', 'Casella privacy aggiunta ai moduli', "Mancava nei moduli di: $pages. FairConsent la aggiunge da solo, ma la spunta non compare nei messaggi che ricevi: per averla anche lì inserisci la casella nel modulo.", 'documenti', '' )
			: array( 'todo', 'Manca la casella privacy nei moduli', "Pagine: $pages. " . ( get_privacy_policy_url() ? 'Inseriscila nei moduli oppure scegli «Aggiungi dove manca» nella scheda Documenti.' : 'FairConsent può aggiungerla da solo, ma prima serve la privacy policy.' ), 'documenti', '' );
	}
	$pending = fairconsent_pending_hosts();
	if ( $pending ) {
		$out[] = array( 'todo', 1 === count( $pending ) ? 'Un dominio da valutare' : count( $pending ) . ' domini da valutare', 'Il sito carica contenuti da: ' . implode( ', ', $pending ) . '. Finché non scegli, partono senza consenso.', 'servizi', '' );
	}
	if ( array_intersect( FAIRCONSENT_FONT_HOSTS, (array) get_option( 'fairconsent_hosts', array() ) ) ) {
		$out[] = array( 'note', 'Google Fonts parte senza consenso', 'Ogni visita comunica l\'indirizzo IP a Google. Carica i caratteri dal tuo sito: molti temi e page builder hanno un\'opzione apposita. Poi premi «Azzera servizi rilevati».', 'servizi', '' );
	}
	if ( isset( $active['adsense'] ) ) {
		$out[] = array( 'todo', 'AdSense richiede un altro banner', 'Google vuole un banner certificato (TCF) sui siti che ospitano i suoi annunci, e questo plugin non lo è.', 'servizi', '' );
	}
	if ( fairconsent_banner_hidden() ) {
		$out[] = array( 'note', 'Il banner è nascosto ai visitatori', 'Finora nessun servizio rilevato richiede il consenso: non è un errore. Se il sito è nuovo, premi «Scansiona il sito». Per mostrarlo comunque scegli «Sempre».', 'banner', '' );
	}
	if ( isset( $active['gtm'] ) ) {
		$out[] = array( 'note', 'Tag Manager può contenere altri servizi', 'Non si possono rilevare da soli: segnali come presenti nella scheda Servizi.', 'servizi', '' );
	}
	foreach ( $active as $key => $service ) {
		if ( 'recaptcha' === $key ) {
			$out[] = 'necessary' === $service['category']
				? array( 'note', 'reCAPTCHA parte senza consenso', 'Così i moduli funzionano per tutti, ma è una scelta contestabile perché invia dati a Google. Per la massima prudenza passa a un honeypot, oppure spostalo in «Contenuti esterni».', 'servizi', '' )
				: array( 'note', 'reCAPTCHA è bloccato fino al consenso', 'Chi rifiuta potrebbe non riuscire a inviare i moduli.', 'servizi', '' );
		} elseif ( 'necessary' === $service['category'] && 0 !== strpos( $key, 'host_' ) ) {
			$out[] = array( 'note', $service['name'] . ' parte senza consenso', 'È impostato come necessario: assicurati di poterlo giustificare.', 'servizi', '' );
		}
	}
	return $out;
}
