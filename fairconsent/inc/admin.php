<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	// Il biscotto di assets/icon.svg in una sola tinta: WordPress lo ricolora come le altre icone del menu.
	$icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="38 44 176 176"><clipPath id="m"><path clip-rule="evenodd" d="M0 0h256v256H0zM244 62a40 40 0 1 0-80 0a40 40 0 1 0 80 0"/></clipPath>'
		. '<path clip-path="url(#m)" fill="#a7aaad" fill-rule="evenodd" d="M214 132a88 88 0 1 0-176 0a88 88 0 1 0 176 0M73.5 144.5l17-17 23.2 23.2 49.5-52.9 17.6 16.4-66.5 71.1zM106 84a10 10 0 1 0-20 0a10 10 0 1 0 20 0M72 118a8 8 0 1 0-16 0a8 8 0 1 0 16 0M87 184a9 9 0 1 0-18 0a9 9 0 1 0 18 0M164 188a10 10 0 1 0-20 0a10 10 0 1 0 20 0M198 140a8 8 0 1 0-16 0a8 8 0 1 0 16 0"/></svg>';
	// 81: subito dopo Impostazioni.
	add_menu_page( 'FairConsent', 'FairConsent', 'manage_options', 'fairconsent', 'fairconsent_admin_page', 'data:image/svg+xml;base64,' . base64_encode( $icon ), 81 );
} );
add_action( 'admin_init', function () {
	register_setting( 'fairconsent', 'fairconsent_settings', array( 'type' => 'array', 'sanitize_callback' => 'fairconsent_sanitize' ) );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_fairconsent' === $hook ) {
		wp_enqueue_style( 'fairconsent-admin', plugins_url( 'assets/admin.css', FAIRCONSENT_FILE ), array(), FAIRCONSENT_VERSION );
		wp_enqueue_script( 'fairconsent-admin', plugins_url( 'assets/admin.js', FAIRCONSENT_FILE ), array(), FAIRCONSENT_VERSION, true );
		wp_localize_script( 'fairconsent-admin', 'fairconsentAdmin', array(
			'unsaved' => __( 'There are unsaved changes.', 'fairconsent' ),
			/* translators: numbers of pages, or list of pages */
			'scanning' => __( 'Scanning: %1$d of %2$d', 'fairconsent' ),
			/* translators: numbers of pages, or list of pages */
			'progress' => __( 'Pages read: %1$d of %2$d.', 'fairconsent' ),
			/* translators: numbers of pages, or list of pages */
			'started' => __( 'Scan started: %d pages.', 'fairconsent' ),
			/* translators: numbers of pages, or list of pages */
			'done' => __( 'Scan complete: %1$d pages read out of %2$d.', 'fairconsent' ),
			/* translators: numbers of pages, or list of pages */
			'failed' => __( 'Pages not read, to be visited by hand: %s.', 'fairconsent' ),
			'save' => __( 'Save the changes to see the results.', 'fairconsent' ),
			/* translators: list of parts of the banner */
			'faint' => __( 'Hard to read: %s. Choose a colour that stands out more from the one behind it.', 'fairconsent' ),
			/* translators: list of parts of the banner */
			'ignored' => __( 'Too similar to the colour behind it, so the automatic colour is used: %s.', 'fairconsent' ),
		) );
	}
} );
add_filter( 'plugin_action_links_' . plugin_basename( FAIRCONSENT_FILE ), function ( $links ) {
	return array_merge( array( '<a href="' . esc_url( admin_url( 'admin.php?page=fairconsent' ) ) . '">' . esc_html__( 'Settings', 'fairconsent' ) . '</a>' ), $links );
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
	$parts      = array();
	foreach ( FAIRCONSENT_PARTS as $name ) {
		$parts[ $name ] = $color( $name, '' );
	}
	return $parts + array(
		'owner_name'    => $text( 'owner_name' ),
		'owner_address' => $text( 'owner_address' ),
		'owner_email'   => sanitize_email( $in['owner_email'] ?? '' ),
		'dpo'           => $text( 'dpo' ),
		'hosting'       => $text( 'hosting' ),
		'activities'    => array_intersect_key( array_intersect( (array) ( $in['activities'] ?? array() ), array( 'yes', 'no' ) ), fairconsent_activity_labels() ),
		'forms_retention' => min( 120, max( 1, absint( $in['forms_retention'] ?? 12 ) ) ),
		'privacy_extra' => sanitize_textarea_field( $in['privacy_extra'] ?? '' ),
		'privacy_box'   => 'off' === ( $in['privacy_box'] ?? '' ) ? 'off' : 'auto',
		'footer_links'  => in_array( $in['footer_links'] ?? '', array( 'review', 'site', 'off' ), true ) ? $in['footer_links'] : 'all',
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
		'ads_consent'   => 'google' === ( $in['ads_consent'] ?? '' ) ? 'google' : 'own',
		'ads_publisher' => preg_match( '/^(?:ca-)?(pub-\d{10,20})\z/', $text( 'ads_publisher' ), $m ) ? $m[1] : '',
		'ads_reject'    => empty( $in['ads_reject'] ) ? 0 : 1,
		'purge'         => empty( $in['purge'] ) ? 0 : 1,
	);
}

function fairconsent_admin_guard( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'fairconsent' ), 403 );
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
	wp_safe_redirect( admin_url( 'admin.php?page=fairconsent' ) );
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
	wp_safe_redirect( admin_url( 'admin.php?page=fairconsent' ) );
	exit;
}

/** Le prime cinque pagine e quante altre: un modulo nel footer sta in tutte. */
function fairconsent_page_list( array $pages ): string {
	return implode( ', ', array_slice( $pages, 0, 5 ) ) . ( count( $pages ) > 5 ? ' ' . sprintf( /* translators: %d: number of further pages */ __( 'and %d more', 'fairconsent' ), count( $pages ) - 5 ) : '' );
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
	delete_option( 'fairconsent_headless' );
	wp_safe_redirect( admin_url( 'admin.php?page=fairconsent' ) );
	exit;
}

/** Vero se il banner resta nascosto perché nessun servizio presente richiede un consenso. */
function fairconsent_banner_hidden(): bool {
	return 'auto' === fairconsent_settings()['show'] && ! array_diff( wp_list_pluck( fairconsent_active_services(), 'category' ), array( 'necessary' ) );
}

/**
 * Vero se la pagina della privacy contiene lo shortcode, anche nei campi dove lo salvano Bricks, Elementor e simili.
 * shortcut: non vede lo shortcode messo in un template del builder, da estendere se qualche sito lo usa così.
 */
function fairconsent_privacy_is_automatic(): bool {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	return has_shortcode( get_post_field( 'post_content', $id ) . serialize( get_post_meta( $id ) ), 'fairconsent_privacy_policy' );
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
		$out[] = array( 'todo', __( 'Complete the data controller details', 'fairconsent' ), __( 'They appear in the cookie policy and in the privacy policy.', 'fairconsent' ), 'documenti', '' );
	}
	if ( ! fairconsent_policy_url() ) {
		$out[] = array( 'todo', __( 'The cookie policy is missing', 'fairconsent' ), __( 'Create it here, or choose an existing page in the Documents tab.', 'fairconsent' ), 'documenti', 'fairconsent_create_policy' );
	}
	if ( ! get_privacy_policy_url() ) {
		$out[] = array( 'todo', __( 'The privacy policy is missing', 'fairconsent' ), __( 'Create it here, or set it in Settings > Privacy.', 'fairconsent' ), 'documenti', 'fairconsent_create_privacy' );
	} elseif ( ! fairconsent_privacy_is_automatic() ) {
		$out[] = array( 'note', __( 'The privacy policy does not update itself', 'fairconsent' ), __( 'To make it automatic, replace the text of the page with [fairconsent_privacy_policy].', 'fairconsent' ), 'documenti', '' );
	}
	$headless = array_keys( (array) get_option( 'fairconsent_headless', array() ) );
	if ( $headless ) {
		$out[] = array( 'todo', __( 'Pages without the banner', 'fairconsent' ), sprintf( /* translators: %s: list of pages */ __( 'The banner could not be added to: %s. Services stay blocked there and nobody can consent. The theme must write at least the doctype, html or body tag.', 'fairconsent' ), fairconsent_page_list( $headless ) ), 'servizi', '' );
	}
	$forms = array_keys( (array) get_option( 'fairconsent_forms', array() ) );
	if ( $forms ) {
		$pages = fairconsent_page_list( $forms );
		$out[] = fairconsent_adds_privacy_box()
			? array( 'note', __( 'Privacy checkbox added to forms', 'fairconsent' ), sprintf( /* translators: %s: list of pages */ __( 'Missing in the forms on: %s. FairConsent adds it by itself, but the tick does not appear in the messages you receive: to have it there too, put the checkbox in the form.', 'fairconsent' ), $pages ), 'documenti', '' )
			: array( 'todo', __( 'Forms without a privacy checkbox', 'fairconsent' ), sprintf( /* translators: %s: list of pages */ __( 'Pages: %s.', 'fairconsent' ), $pages ) . ' ' . ( get_privacy_policy_url() ? __( 'Add it to the forms or choose “Add where missing” in the Documents tab.', 'fairconsent' ) : __( 'FairConsent can add it by itself, but it needs the privacy policy first.', 'fairconsent' ) ), 'documenti', '' );
	}
	$pending = fairconsent_pending_hosts();
	if ( $pending ) {
		$out[] = array( 'todo', sprintf( /* translators: %d: number of domains */ _n( '%d domain to review', '%d domains to review', count( $pending ), 'fairconsent' ), count( $pending ) ), sprintf( /* translators: %s: list of domains */ __( 'The site loads content from: %s. Until you choose, it runs without consent.', 'fairconsent' ), implode( ', ', $pending ) ), 'servizi', '' );
	}
	if ( array_intersect( FAIRCONSENT_FONT_HOSTS, (array) get_option( 'fairconsent_hosts', array() ) ) ) {
		$out[] = array( 'note', __( 'Google Fonts runs without consent', 'fairconsent' ), __( 'Every visit sends the IP address to Google. Load the fonts from your own site: many themes and page builders have an option for it. Then press “Reset detected services”.', 'fairconsent' ), 'servizi', '' );
	}
	foreach ( isset( $active['adsense'] ) ? fairconsent_ads_problems() : array() as list( $title, $text ) ) {
		$out[] = array( 'todo', $title, $text, 'servizi', '' );
	}
	if ( fairconsent_banner_hidden() ) {
		$out[] = array( 'note', __( 'The banner is hidden from visitors', 'fairconsent' ), __( 'No service detected so far needs consent, so this is not an error. If the site is new, press “Scan the site”. To show it anyway choose “Always”.', 'fairconsent' ), 'banner', '' );
	}
	if ( isset( $active['gtm'] ) ) {
		$out[] = array( 'note', __( 'Tag Manager may contain other services', 'fairconsent' ), __( 'They cannot be detected: mark them as present in the Services tab.', 'fairconsent' ), 'servizi', '' );
	}
	foreach ( $active as $key => $service ) {
		if ( 'recaptcha' === $key ) {
			$out[] = 'necessary' === $service['category']
				? array( 'note', __( 'reCAPTCHA runs without consent', 'fairconsent' ), __( 'Forms work for everyone this way, but the choice can be challenged because it sends data to Google. To be safest, switch to a honeypot or move it to “External content”.', 'fairconsent' ), 'servizi', '' )
				: array( 'note', __( 'reCAPTCHA is blocked until consent', 'fairconsent' ), __( 'People who reject may be unable to submit forms.', 'fairconsent' ), 'servizi', '' );
		} elseif ( 'necessary' === $service['category'] && 0 !== strpos( $key, 'host_' ) ) {
			$out[] = array( 'note', sprintf( /* translators: %s: service name */ __( '%s runs without consent', 'fairconsent' ), $service['name'] ), __( 'It is set as necessary: make sure you can justify it.', 'fairconsent' ), 'servizi', '' );
		}
	}
	return $out;
}
