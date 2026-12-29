<?php
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'cchiaro_start_buffer', 0 );
add_action( 'wp_footer', 'cchiaro_footer_links' );
add_action( 'wp_ajax_cchiaro_seen', 'cchiaro_receive_seen' );
add_action( 'wp_ajax_cchiaro_colors', 'cchiaro_receive_colors' );

function cchiaro_start_buffer(): void {
	if ( is_feed() || is_robots() || is_customize_preview() ) {
		return;
	}
	// Gli editor visuali devono vedere la pagina originale; il permesso impedisce ai visitatori di aggirare il blocco.
	$builder = isset( $_GET['bricks'] ) || isset( $_GET['elementor-preview'] );
	if ( $builder && current_user_can( 'edit_posts' ) ) {
		return;
	}
	ob_start( 'cchiaro_filter_html' );
}

/** Blocca gli elementi dei servizi noti e inserisce gli script del banner. Uguale per tutti: compatibile con le cache. */
function cchiaro_filter_html( string $html ): string {
	foreach ( headers_list() as $header ) {
		if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'html' ) ) {
			return $html;
		}
	}

	$services = cchiaro_services();
	$found    = array();
	foreach ( $services as $key => $service ) {
		foreach ( $service['detect'] as $needle ) {
			if ( false !== stripos( $html, $needle ) ) {
				$found[] = $key;
			}
		}
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		$tag = $tags->get_tag();
		if ( ! in_array( $tag, array( 'SCRIPT', 'IFRAME', 'IMG' ), true ) ) {
			// Bricks tiene qui l'indirizzo dei video e crea l'iframe da JavaScript.
			$lazy = $tags->get_attribute( 'data-iframe-src' );
			if ( is_string( $lazy ) ) {
				$found[] = cchiaro_match_service( $lazy, $services );
			}
			continue;
		}
		foreach ( array( 'data-src', 'data-lazy-src' ) as $name ) {
			$lazy = $tags->get_attribute( $name );
			if ( is_string( $lazy ) ) {
				$found[] = cchiaro_match_service( $lazy, $services );
			}
		}
		$src = $tags->get_attribute( 'src' );
		$key = is_string( $src ) ? cchiaro_match_service( $src, $services ) : '';
		if ( '' === $key ) {
			continue;
		}
		$found[] = $key;
		if ( 'necessary' === $services[ $key ]['category'] ) {
			continue;
		}
		$tags->remove_attribute( 'src' );
		$tags->set_attribute( 'data-cchiaro-src', $src );
		if ( 'SCRIPT' === $tag ) {
			$type = $tags->get_attribute( 'type' );
			if ( is_string( $type ) ) {
				$tags->set_attribute( 'data-cchiaro-type', $type );
			}
			$tags->set_attribute( 'type', 'text/plain' );
		}
	}
	$html = $tags->get_updated_html();

	cchiaro_remember_detected( array_unique( array_filter( $found ) ) );

	return preg_replace_callback(
		'/<head\b[^>]*>/i',
		function ( $m ) {
			return $m[0] . cchiaro_head_scripts();
		},
		$html,
		1
	) ?? $html;
}

function cchiaro_remember_detected( array $found ): void {
	$known = (array) get_option( 'cchiaro_detected', array() );
	$new   = array_diff( $found, $known );
	if ( $new ) {
		update_option( 'cchiaro_detected', array_values( array_merge( $known, $new ) ) );
	}
}

function cchiaro_receive_seen(): void {
	check_ajax_referer( 'cchiaro_seen' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$found = explode( ',', sanitize_text_field( wp_unslash( $_POST['found'] ?? '' ) ) );
	cchiaro_remember_detected( array_intersect( $found, array_keys( cchiaro_catalogue() ) ) );
	wp_send_json_success();
}

function cchiaro_head_scripts(): string {
	$settings = cchiaro_settings();
	$admin    = current_user_can( 'manage_options' );
	$preview  = $admin && isset( $_GET['cchiaro_preview'] );
	if ( $preview ) {
		// Anteprima del pannello: impostazioni non ancora salvate, visibili solo a chi le sta modificando.
		$settings = cchiaro_sanitize( (array) wp_unslash( $_GET['cchiaro_settings'] ?? array() ) + $settings );
	}
	$lang     = cchiaro_lang();
	$active   = cchiaro_active_services();
	$services = array();
	foreach ( cchiaro_services() as $key => $s ) {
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
		'cookie'  => CCHIARO_COOKIE,
		'days'    => CCHIARO_DAYS,
		'rev'     => cchiaro_sync_revision(),
		'version' => CCHIARO_VERSION,
		'lang'    => $lang,
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'style'   => cchiaro_style( $settings ),
		'side'    => $settings['position'],
		'policy'  => cchiaro_policy_url(),
		'privacy' => get_privacy_policy_url(),
		'str'     => cchiaro_strings( $lang ),
		'svc'     => $services,
	);
	$scripts = array( 'banner' );
	if ( $admin ) {
		$config['nonce']   = wp_create_nonce( 'cchiaro_seen' );
		$config['preview'] = $preview;
		if ( 'auto' === $settings['colors'] && ( $preview || is_front_page() ) ) {
			array_unshift( $scripts, 'colors' );
		}
	}
	// Attributi che chiedono ai plugin di ottimizzazione di non ritardare il blocco.
	$keep = 'data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-cfasync="false" nowprocket';
	$html = "<script $keep>window.cchiaro=" . wp_json_encode( $config, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ";\n"
		. file_get_contents( dirname( CCHIARO_FILE ) . '/assets/guard.js' ) . "</script>\n";
	foreach ( $scripts as $script ) {
		$html .= "<script $keep defer src=\"" . esc_url( plugins_url( "assets/$script.js", CCHIARO_FILE ) . '?ver=' . CCHIARO_VERSION ) . "\"></script>\n";
	}
	return $html;
}

/** Aspetto del banner: con i colori automatici valgono quelli letti dalla home. */
function cchiaro_style( array $settings ): array {
	$style = array_intersect_key( $settings, array_flip( array( 'accent', 'bg', 'fg', 'radius', 'layout', 'font' ) ) );
	return 'auto' === $settings['colors'] ? array_merge( $style, (array) get_option( 'cchiaro_site_colors', array() ) ) : $style;
}

function cchiaro_receive_colors(): void {
	check_ajax_referer( 'cchiaro_seen' );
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
	update_option( 'cchiaro_site_colors', $colors );
	wp_send_json_success();
}

function cchiaro_policy_url(): string {
	$id = (int) cchiaro_settings()['policy_page'];
	return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}

function cchiaro_review_link(): string {
	return '<a href="#cchiaro" data-cchiaro-open>' . esc_html( cchiaro_strings( cchiaro_lang() )['review'] ) . '</a>';
}

function cchiaro_footer_links(): void {
	$str   = cchiaro_strings( cchiaro_lang() );
	$links = array();
	if ( cchiaro_policy_url() ) {
		$links[] = '<a href="' . esc_url( cchiaro_policy_url() ) . '">' . esc_html( $str['policy'] ) . '</a>';
	}
	if ( get_privacy_policy_url() ) {
		$links[] = '<a href="' . esc_url( get_privacy_policy_url() ) . '">' . esc_html( $str['privacy'] ) . '</a>';
	}
	$links[] = cchiaro_review_link();
	echo '<div class="cchiaro-footer" style="text-align:center;padding:12px;font-size:14px">' . implode( ' &middot; ', $links ) . '</div>';
}
