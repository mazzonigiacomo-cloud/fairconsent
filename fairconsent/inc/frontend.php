<?php
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'fairconsent_start_buffer', 0 );
add_action( 'wp_footer', 'fairconsent_footer_links' );
add_action( 'wp_ajax_fairconsent_seen', 'fairconsent_receive_seen' );
add_action( 'wp_ajax_fairconsent_colors', 'fairconsent_receive_colors' );
add_action( 'wp_ajax_fairconsent_footer', 'fairconsent_receive_footer' );

function fairconsent_start_buffer(): void {
	if ( is_feed() || is_robots() || is_customize_preview() ) {
		return;
	}
	// Gli editor visuali devono vedere la pagina originale; il permesso impedisce ai visitatori di aggirare il blocco.
	$builder = isset( $_GET['bricks'] ) || isset( $_GET['elementor-preview'] );
	if ( $builder && current_user_can( 'edit_posts' ) ) {
		return;
	}
	ob_start( 'fairconsent_filter_html' );
}

/** Blocca gli elementi dei servizi noti e inserisce gli script del banner. Uguale per tutti: compatibile con le cache. */
function fairconsent_filter_html( string $html ): string {
	foreach ( headers_list() as $header ) {
		if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'html' ) ) {
			return $html;
		}
	}

	$services = fairconsent_services();
	$code     = fairconsent_code_only( $html );
	$found    = array();
	foreach ( $services as $key => $service ) {
		foreach ( $service['detect'] as $needle ) {
			if ( false !== stripos( $code, $needle ) ) {
				$found[] = $key;
			}
		}
	}

	$hosts = array();
	$tags  = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		$tag = $tags->get_tag();
		if ( 'LINK' === $tag && ! fairconsent_is_stylesheet( $tags ) ) {
			// Serve solo ad anticipare la connessione: si toglie, senza ripristinarlo dopo il consenso.
			$href = $tags->get_attribute( 'href' );
			if ( is_string( $href ) && preg_match( '/preconnect|prefetch|preload|prerender/i', (string) $tags->get_attribute( 'rel' ) ) && fairconsent_is_blocked_hint( $href, $services ) ) {
				$tags->remove_attribute( 'href' );
			}
			continue;
		}
		if ( ! in_array( $tag, array( 'SCRIPT', 'IFRAME', 'IMG', 'LINK' ), true ) ) {
			// Bricks tiene qui l'indirizzo dei video e crea l'iframe da JavaScript.
			$lazy = $tags->get_attribute( 'data-iframe-src' );
			if ( is_string( $lazy ) ) {
				$key     = fairconsent_match_service( $lazy, $services );
				$found[] = $key;
				$hosts[] = '' === $key ? $lazy : '';
			}
			continue;
		}
		foreach ( array( 'data-src', 'data-lazy-src' ) as $name ) {
			$lazy = $tags->get_attribute( $name );
			if ( is_string( $lazy ) ) {
				$key     = fairconsent_match_service( $lazy, $services );
				$found[] = $key;
				$hosts[] = '' === $key && 'IMG' !== $tag ? $lazy : '';
			}
		}
		$name = 'LINK' === $tag ? 'href' : 'src';
		$src  = $tags->get_attribute( $name );
		$key  = is_string( $src ) ? fairconsent_match_service( $src, $services ) : '';
		if ( '' === $key ) {
			$hosts[] = is_string( $src ) && 'IMG' !== $tag ? $src : '';
			continue;
		}
		$found[] = $key;
		if ( 'necessary' === $services[ $key ]['category'] ) {
			continue;
		}
		$tags->remove_attribute( $name );
		$tags->set_attribute( 'data-fairconsent-src', $src );
		if ( 'SCRIPT' === $tag ) {
			$type = $tags->get_attribute( 'type' );
			if ( is_string( $type ) ) {
				$tags->set_attribute( 'data-fairconsent-type', $type );
			}
			$tags->set_attribute( 'type', 'text/plain' );
		}
	}
	$html = $tags->get_updated_html();

	fairconsent_remember_publisher( $html, $code );
	fairconsent_remember_detected( array_unique( array_filter( $found ) ) );
	fairconsent_remember_hosts( array_map( 'fairconsent_external_host', $hosts ) );

	return fairconsent_insert_scripts( $html );
}

/** Dopo <head>. In HTML quel tag è facoltativo: se manca, nel primo punto che il browser considera testa della pagina. */
function fairconsent_insert_scripts( string $html ): string {
	// Dal primo script in poi «<head>» può essere solo un testo dentro JavaScript.
	$end = preg_match( '~<(?:script|body)\b~i', $html, $m, PREG_OFFSET_CAPTURE ) ? $m[0][1] : strlen( $html );
	$at  = $m && 0 === stripos( $m[0][0], '<body' ) ? $end : null;
	foreach ( array( 'head', 'html', '!doctype' ) as $name ) {
		if ( preg_match( "~<!--.*?-->(*SKIP)(*F)|<$name\b[^>]*>~is", substr( $html, 0, $end ), $m, PREG_OFFSET_CAPTURE ) ) {
			$at = $m[0][1] + strlen( $m[0][0] );
			break;
		}
	}
	// Un frammento chiesto da JavaScript non è una pagina: lì il banner non serve.
	if ( current_user_can( 'manage_options' ) && in_array( $_SERVER['HTTP_SEC_FETCH_DEST'] ?? 'document', array( 'document', 'iframe' ), true ) ) {
		fairconsent_remember_page( 'fairconsent_headless', fairconsent_current_path(), null === $at && false !== strpos( $html, '<' ) ? 1 : 0 );
	}
	return null === $at ? $html : substr_replace( $html, fairconsent_head_scripts(), $at, 0 );
}

function fairconsent_current_path(): string {
	if ( ! get_option( 'permalink_structure' ) && is_singular() ) {
		return '/?p=' . get_queried_object_id(); // Senza permalink ogni pagina ha lo stesso percorso.
	}
	return (string) strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), '?' );
}

/**
 * Script e impostazioni dei page builder, senza i testi: un servizio citato in un articolo o cercato da un visitatore non è in uso.
 */
function fairconsent_code_only( string $html ): string {
	if ( is_search() || ! preg_match_all( '~<script\b(?![^>]*ld\+json).*?</script|\sdata-settings="[^"]*"~is', $html, $m ) ) {
		return '';
	}
	return implode( "\n", $m[0] );
}

/** Anche i fogli di stile caricati in differita, che nell'HTML sono dei preload. */
function fairconsent_is_stylesheet( WP_HTML_Tag_Processor $tag ): bool {
	return false !== stripos( (string) $tag->get_attribute( 'rel' ), 'stylesheet' ) || 'style' === $tag->get_attribute( 'as' );
}

function fairconsent_remember_detected( array $found ): void {
	$known = (array) get_option( 'fairconsent_detected', array() );
	$new   = array_diff( $found, $known );
	if ( $new ) {
		update_option( 'fairconsent_detected', array_values( array_merge( $known, $new ) ) );
	}
}

/** Pagine con moduli senza casella privacy: percorso => quanti moduli. Zero quando la pagina è a posto. */
function fairconsent_remember_forms( string $path, int $count ): void {
	fairconsent_remember_page( 'fairconsent_forms', $path, $count );
}

/** Dati chiesti dai moduli di una pagina: tipi noti (@email) oppure etichette dei campi. */
function fairconsent_remember_fields( string $path, string $lang, array $items ): void {
	$clean = array();
	foreach ( array_filter( $items, 'is_string' ) as $item ) {
		$clean[] = '@' === substr( $item, 0, 1 ) ? ( in_array( $item, FAIRCONSENT_FIELDS, true ) ? $item : '' ) : mb_substr( sanitize_text_field( $item ), 0, 80 );
	}
	$clean = array_slice( array_values( array_unique( array_filter( $clean ) ) ), 0, 40 );
	fairconsent_remember_page( 'fairconsent_fields', $path, $clean ? array( 'lang' => 'it' === $lang ? 'it' : 'en', 'items' => $clean ) : array() );
}

/** Al massimo 100 pagine; un valore vuoto fa dimenticare la pagina. */
function fairconsent_remember_page( string $option, string $path, $value ): void {
	$path  = '/' === substr( $path, 0, 1 ) ? esc_url_raw( $path ) : '';
	$known = (array) get_option( $option, array() );
	$new   = $known;
	unset( $new[ $path ] );
	if ( '' !== $path && $value && count( $new ) < 100 ) {
		$new[ $path ] = $value;
	}
	if ( $new != $known ) { // L'ordine non conta.
		update_option( $option, $new );
	}
}

/** Senza una privacy policy pubblicata la casella non avrebbe nulla da far leggere. */
function fairconsent_adds_privacy_box(): bool {
	return 'auto' === fairconsent_settings()['privacy_box'] && get_privacy_policy_url();
}

function fairconsent_receive_seen(): void {
	check_ajax_referer( 'fairconsent_seen' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$found = explode( ',', sanitize_text_field( wp_unslash( $_POST['found'] ?? '' ) ) );
	fairconsent_remember_detected( array_intersect( $found, array_keys( fairconsent_catalogue() ) ) );
	$hosts = explode( ',', sanitize_text_field( wp_unslash( $_POST['hosts'] ?? '' ) ) );
	fairconsent_remember_hosts( array_map( function ( $host ) {
		return fairconsent_external_host( "https://$host/" );
	}, $hosts ) );
	if ( isset( $_POST['forms'], $_POST['path'] ) ) {
		$path = esc_url_raw( wp_unslash( $_POST['path'] ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON: ogni voce si pulisce in fairconsent_remember_fields().
		$fields = (array) json_decode( (string) wp_unslash( $_POST['fields'] ?? '' ), true );
		fairconsent_remember_forms( $path, absint( $_POST['forms'] ) );
		fairconsent_remember_fields( $path, sanitize_key( wp_unslash( $_POST['lang'] ?? '' ) ), $fields );
	}
	wp_send_json_success();
}

function fairconsent_head_scripts(): string {
	$settings = fairconsent_settings();
	$admin    = current_user_can( 'manage_options' );
	$preview  = $admin && isset( $_GET['fairconsent_preview'] );
	if ( $preview ) {
		// Anteprima del pannello: impostazioni non ancora salvate, visibili solo a chi le sta modificando.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Ci pensa fairconsent_sanitize(), voce per voce.
		$settings = fairconsent_sanitize( (array) wp_unslash( $_GET['fairconsent_settings'] ?? array() ) + $settings );
	}
	$lang     = fairconsent_lang();
	$str      = fairconsent_strings( $lang );
	// Senza la riga in fondo, o con un link dal nome diverso, il banner deve indicare il pulsante, che c'è sempre dopo la scelta.
	$str['text'] .= ' ' . $str[ in_array( $settings['footer_links'], array( 'off', 'site' ), true ) ? 'change_off' : 'change' ];
	$active   = fairconsent_active_services();
	$services = array();
	foreach ( fairconsent_services() as $key => $s ) {
		$services[] = array(
			'k'  => $key,
			'n'  => $s['name'],
			'c'  => $s['category'],
			'm'  => $s['match'],
			'ck' => array_map( 'strval', array_keys( $s['cookies'] ) ),
			'p'  => $s['privacy'],
			'on' => isset( $active[ $key ] ),
		);
	}
	$config = array(
		'cookie'  => FAIRCONSENT_COOKIE,
		'days'    => FAIRCONSENT_DAYS,
		'rev'     => fairconsent_sync_revision(),
		'version' => FAIRCONSENT_VERSION,
		'lang'    => $lang,
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'always'  => 'always' === $settings['show'],
		'style'   => fairconsent_style( $settings ),
		'side'    => $settings['position'],
		'policy'  => fairconsent_policy_url(),
		'privacy' => get_privacy_policy_url(),
		'box'     => fairconsent_adds_privacy_box(),
		'str'     => $str,
		'svc'     => $services,
	);
	if ( fairconsent_google_message() && ! $preview ) {
		$config['ads'] = array( 'pub' => fairconsent_publisher() ) + ( $admin ? array( 'state' => fairconsent_ads_state() ) : array() );
	} else {
		$config['str'] = array_diff_key( $str, array_flip( array( 'ads', 'ads_text', 'ads_yes', 'ads_no', 'ads_off', 'ads_review' ) ) );
	}
	if ( 'site' === $settings['footer_links'] ) {
		// Lo stato serve solo nella home, dove l'amministratore fa la verifica.
		$config['footer'] = $admin && is_front_page() ? array( 'state' => (string) get_option( 'fairconsent_footer', '' ) ) : 1;
	}
	$scripts = array( 'banner' );
	if ( $admin ) {
		$config['nonce']   = wp_create_nonce( 'fairconsent_seen' );
		$path              = fairconsent_current_path();
		$config['path']    = $path;
		$config['forms']   = (int) ( get_option( 'fairconsent_forms', array() )[ $path ] ?? 0 );
		$config['fields']  = get_option( 'fairconsent_fields', array() )[ $path ]['items'] ?? array();
		$config['preview'] = $preview;
		$config['auto']    = array( 'colors' => 'auto' === $settings['colors'], 'corners' => 'auto' === $settings['corners'] );
		$config['site']    = get_option( 'fairconsent_site_colors', array() );
		if ( in_array( true, $config['auto'], true ) && ( $preview || is_front_page() ) ) {
			array_unshift( $scripts, 'colors' );
		}
	}
	// Attributi che chiedono ai plugin di ottimizzazione di non ritardare il blocco.
	$keep = 'data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-cfasync="false" nowprocket';
	$html = "<script $keep>window.fairconsent=" . wp_json_encode( $config, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ";\n"
		. file_get_contents( dirname( FAIRCONSENT_FILE ) . '/assets/guard.js' ) . "</script>\n";
	foreach ( $scripts as $script ) {
		// Non in coda con gli altri: devono stare subito dopo il blocco, prima di ciò che temi e plugin mettono in testa.
		$html .= wp_get_script_tag( array(
			'src'              => plugins_url( "assets/$script.js", FAIRCONSENT_FILE ) . '?ver=' . FAIRCONSENT_VERSION,
			'defer'            => true,
			'data-no-optimize' => '1',
			'data-no-defer'    => '1',
			'data-no-minify'   => '1',
			'data-cfasync'     => 'false',
			'nowprocket'       => true,
		) );
	}
	return $html;
}

/** Aspetto del banner: colori e angoli automatici sono quelli letti dalla home. */
function fairconsent_style( array $settings ): array {
	$style = array_intersect_key( $settings, array_flip( array( 'accent', 'bg', 'fg', 'layout', 'font' ) ) );
	$site  = (array) get_option( 'fairconsent_site_colors', array() );
	if ( 'auto' === $settings['colors'] ) {
		$style = array_merge( $style, array_intersect_key( $site, array_flip( array( 'accent', 'bg', 'fg' ) ) ) );
	} else {
		$style += array_filter( array_intersect_key( $settings, array_flip( FAIRCONSENT_PARTS ) ) );
	}
	$style['corners'] = 'auto' === $settings['corners'] && ! empty( $site['corners'] ) ? $site['corners'] : $settings['radius'] . 'px';
	return $style;
}

function fairconsent_receive_colors(): void {
	check_ajax_referer( 'fairconsent_seen' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$colors = array();
	foreach ( array( 'accent', 'bg', 'fg' ) as $name ) {
		$colors[ $name ] = sanitize_hex_color( wp_unslash( $_POST[ $name ] ?? '' ) );
		if ( ! $colors[ $name ] || 7 !== strlen( $colors[ $name ] ) ) {
			wp_send_json_error( null, 400 );
		}
	}
	// Vuoto se la home non ha pulsanti da cui copiarli.
	$corners           = sanitize_text_field( wp_unslash( $_POST['corners'] ?? '' ) );
	$colors['corners'] = preg_match( '/^\d{1,2}px( \d{1,2}px){3}\z/', $corners ) ? $corners : '';
	update_option( 'fairconsent_site_colors', $colors );
	wp_send_json_success();
}

function fairconsent_receive_footer(): void {
	check_ajax_referer( 'fairconsent_seen' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$state = sanitize_key( wp_unslash( $_POST['state'] ?? '' ) );
	if ( ! in_array( $state, array( 'added', 'complete', 'missing' ), true ) ) {
		wp_send_json_error( null, 400 );
	}
	update_option( 'fairconsent_footer', $state );
	wp_send_json_success();
}

function fairconsent_policy_url(): string {
	$id = (int) fairconsent_settings()['policy_page'];
	return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}

/** Anche shortcode: senza attributi WordPress passa una stringa vuota. */
function fairconsent_review_link( $atts = array() ): string {
	$text = shortcode_atts( array( 'text' => '' ), $atts )['text'];
	return '<a href="#fairconsent" data-fairconsent-open>' . esc_html( '' === $text ? fairconsent_strings( fairconsent_lang() )['review'] : $text ) . '</a>';
}

function fairconsent_footer_links(): void {
	$mode = fairconsent_settings()['footer_links'];
	if ( 'off' === $mode ) {
		return;
	}
	$str   = fairconsent_strings( fairconsent_lang() );
	$links = array();
	if ( 'review' !== $mode && fairconsent_policy_url() ) {
		$links[] = '<a href="' . esc_url( fairconsent_policy_url() ) . '">' . esc_html( $str['policy'] ) . '</a>';
	}
	if ( 'review' !== $mode && get_privacy_policy_url() ) {
		$links[] = '<a href="' . esc_url( get_privacy_policy_url() ) . '">' . esc_html( $str['privacy'] ) . '</a>';
	}
	$links[] = fairconsent_review_link();
	echo '<div class="fairconsent-footer" style="text-align:center;padding:12px;font-size:14px">' . wp_kses_post( implode( ' &middot; ', $links ) ) . '</div>';
}
