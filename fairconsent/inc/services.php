<?php
defined( 'ABSPATH' ) || exit;

const FAIRCONSENT_CATEGORIES = array( 'external', 'statistics', 'marketing' );
// Entrati nel catalogo quando i loro domini si potevano già valutare nel pannello (dalla 2.4.2). Aggiungere qui i prossimi.
const FAIRCONSENT_LATE_SERVICES = array( 'paypal', 'stripe', 'klarna', 'turnstile', 'hcaptcha', 'microsoft_ads', 'osm', 'calendly', 'tripadvisor', 'thefork', 'booking', 'getyourguide', 'fareharbor', 'bokun', 'trustpilot', 'elfsight', 'soundcloud', 'tiktok_embed', 'smartsupp', 'livechat', 'zendesk', 'intercom', 'klaviyo', 'activecampaign', 'plausible' );
const FAIRCONSENT_FONT_HOSTS = array( 'fonts.googleapis.com', 'fonts.gstatic.com' );

/**
 * Catalogo dei servizi. L'ordine conta: vince la prima corrispondenza.
 * match:  parti di URL (minuscole) da bloccare in script, iframe e immagini.
 * detect: testi che nell'HTML rivelano il servizio anche se è uno script a caricarlo.
 * cookies: nome => durata indicativa in giorni (0 = sessione, null = la indica il fornitore).
 *          Per i dati che non sono cookie: 'tab' = sessionStorage, 'local' = localStorage.
 */
function fairconsent_catalogue(): array {
	$google = 'https://policies.google.com/privacy';
	$meta   = 'https://www.facebook.com/privacy/policy/';
	$ga     = array( '_ga' => 730, '_ga_*' => 730, '_gid' => 1, '_gat*' => 1 );

	return array(
		'gtm'         => array( 'Google Tag Manager', 'Google', 'statistics marketing', array( 'googletagmanager.com/gtm.js', 'googletagmanager.com/ns.html' ), array( 'googletagmanager.com/gtm.js' ), array(), $google ),
		'google_ads'  => array( 'Google Ads', 'Google', 'marketing', array( 'googletagmanager.com/gtag/js?id=aw-', 'googletagmanager.com/gtag/js?id=dc-', 'googleadservices.com', 'doubleclick.net' ), array(), array( '_gcl_*' => 90, '_gcl_ls' => 'local' ), $google ),
		'adsense'     => array( 'Google AdSense', 'Google', 'marketing', array( 'googlesyndication.com', 'fundingchoicesmessages.google.com', 'adtrafficquality.google' ), array(), array( '__gads' => 390, '__gpi' => 390, '__eoi' => 180, 'FCCDCF' => 390, 'FCNEC' => 365 ), $google ),
		'ga4'         => array( 'Google Analytics', 'Google', 'statistics', array( 'googletagmanager.com/gtag/js', 'google-analytics.com' ), array( 'google-analytics.com/analytics.js' ), $ga, $google ),
		'meta_pixel'  => array( 'Meta Pixel', 'Meta', 'marketing', array( 'fbevents.js', 'facebook.com/tr' ), array( 'fbevents.js' ), array( '_fbp' => 90, '_fbc' => 90 ), $meta ),
		'meta_embed'  => array( 'Facebook / Instagram', 'Meta', 'external', array( 'connect.facebook.net', 'facebook.com/plugins', '//www.facebook.com/v', 'instagram.com/embed', 'instagram.com/p/', 'instagram.com/reel/' ), array(), array(), $meta ),
		'youtube'     => array( 'YouTube', 'Google', 'external', array( 'youtube.com/embed', 'youtube-nocookie.com', 'youtube.com/iframe_api', 'youtube.com/player_api' ), array( 'youtube_url&quot;:&quot;http' ), array( 'VISITOR_INFO1_LIVE' => 180, 'YSC' => 0 ), $google ),
		'vimeo'       => array( 'Vimeo', 'Vimeo', 'external', array( 'player.vimeo.com' ), array( 'vimeo_url&quot;:&quot;http' ), array( 'vuid' => 400 ), 'https://vimeo.com/privacy' ),
		'maps'        => array( 'Google Maps', 'Google', 'external', array( 'google.com/maps', 'maps.google.', 'maps.googleapis.com' ), array(), array( 'NID' => 180 ), $google ),
		// Non bloccato di proposito: senza, i moduli non si inviano. Il pannello segnala il rischio.
		// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Indirizzi da riconoscere: qui non si carica nulla.
		'recaptcha'   => array( 'Google reCAPTCHA', 'Google', 'necessary', array( 'google.com/recaptcha', 'recaptcha.net', 'gstatic.com/recaptcha' ), array(), array( '_GRECAPTCHA' => 180 ), $google ),
		// Non bloccato di proposito: serve a chi paga. Il dato salvato è quello visto caricando lo script ufficiale.
		'paypal'      => array( 'PayPal', 'PayPal', 'necessary', array( 'paypal.com/', 'paypalobjects.com/' ), array( 'paypal.com/sdk/js' ), array( '__paypal_storage__' => 'local' ), 'https://www.paypal.com/it/legalhub/paypal/privacy-full' ),
		// Come PayPal. Il cookie "m", di m.stripe.com, resta fuori: il nome è troppo generico.
		'stripe'      => array( 'Stripe', 'Stripe', 'necessary', array( 'js.stripe.com/', 'm.stripe.network/', 'checkout.stripe.com/', 'hooks.stripe.com/' ), array( 'js.stripe.com' ), array( '__stripe_mid' => 365, '__stripe_sid' => 1 ), 'https://stripe.com/privacy' ),
		'klarna'      => array( 'Klarna', 'Klarna', 'necessary', array( 'klarna.com/', 'klarnacdn.net/' ), array( 'js.klarna.com', 'x.klarnacdn.net' ), array(), 'https://www.klarna.com/it/privacy/' ),
		// Come reCAPTCHA. Nelle prove non salvano nulla sul sito.
		'turnstile'   => array( 'Cloudflare Turnstile', 'Cloudflare', 'necessary', array( 'challenges.cloudflare.com/' ), array( 'challenges.cloudflare.com/turnstile' ), array(), 'https://www.cloudflare.com/turnstile-privacy-policy/' ),
		'hcaptcha'    => array( 'hCaptcha', 'Intuition Machines', 'necessary', array( 'hcaptcha.com/' ), array( 'js.hcaptcha.com' ), array(), 'https://www.hcaptcha.com/privacy' ),
		'microsoft_ads' => array( 'Microsoft Advertising', 'Microsoft', 'marketing', array( 'bat.bing.com/', 'bat.bing.net/' ), array( 'bat.bing.com/bat.js' ), array( '_uetvid' => 390, '_uetsid' => null ), 'https://privacy.microsoft.com/privacystatement' ),
		'osm'         => array( 'OpenStreetMap', 'OpenStreetMap Foundation', 'external', array( 'openstreetmap.org/' ), array( 'tile.openstreetmap.org' ), array(), 'https://osmfoundation.org/wiki/Privacy_Policy' ),
		'calendly'    => array( 'Calendly', 'Calendly', 'external', array( 'calendly.com/' ), array( 'assets.calendly.com' ), array(), 'https://calendly.com/legal/privacy-notice' ),
		'tripadvisor' => array( 'Tripadvisor', 'Tripadvisor', 'external', array( 'jscache.com/', 'www.tripadvisor.', 'tacdn.com/' ), array( 'jscache.com/wejs' ), array(), 'https://tripadvisor.mediaroom.com/IT-privacy-policy' ),
		'thefork'     => array( 'TheFork', 'TheFork', 'external', array( 'widget.thefork.com/' ), array(), array(), 'https://www.thefork.co.uk/legal#privacy-and-cookie-statement' ),
		// Con il www: senza, prenderebbe anche altri motori di prenotazione, come simplebooking.com.
		'booking'     => array( 'Booking.com', 'Booking.com', 'external', array( 'www.booking.com/' ), array(), array( 'bkng' => 400 ), 'https://www.booking.com/content/privacy.html' ),
		'getyourguide' => array( 'GetYourGuide', 'GetYourGuide', 'external', array( 'widget.getyourguide.com/', 'cdn.getyourguide.com/' ), array( 'widget.getyourguide.com' ), array(), 'https://www.getyourguide.com/c/privacy-policy' ),
		// Scrive anche _fbp e _fbc: restano fuori, sono già del Pixel di Meta.
		'fareharbor'  => array( 'FareHarbor', 'FareHarbor', 'external', array( 'fareharbor.com/' ), array( 'fareharbor.com/embeds' ), array( 'fareharbor-*' => 'local', 'fareharbor-utm-*' => 'tab' ), 'https://fareharbor.com/legal/privacy/' ),
		'bokun'       => array( 'Bókun', 'Tripadvisor', 'external', array( 'bokun.io/' ), array( 'widgets.bokun.io' ), array( 'bokunSessionId_*' => 1 ), 'https://www.bokun.io/privacy-policy' ),
		'trustpilot'  => array( 'Trustpilot', 'Trustpilot', 'external', array( 'widget.trustpilot.com/' ), array( 'widget.trustpilot.com' ), array(), 'https://it.corporate.trustpilot.com/legal/for-reviewers/privacy-policy-end-user' ),
		'elfsight'    => array( 'Elfsight', 'Elfsight', 'external', array( 'elfsight.com/', 'elfsightcdn.com/' ), array( 'elfsightcdn.com', 'static.elfsight.com' ), array( 'elfsight_viewed_recently' => 1 ), 'https://elfsight.com/privacy-policy/' ),
		'soundcloud'  => array( 'SoundCloud', 'SoundCloud', 'external', array( 'w.soundcloud.com/player' ), array(), array(), 'https://soundcloud.com/pages/privacy' ),
		'tiktok_embed' => array( 'TikTok (video)', 'TikTok', 'external', array( 'tiktok.com/embed', 'tiktok.com/player/', 'ttwstatic.com/', 'tiktokcdn-eu.com/' ), array( 'tiktok.com/embed.js' ), array( 'ttwid' => 365, 'tt_chain_token' => 180, 'msToken' => 10, '__tt_embed__*' => 'tab' ), 'https://www.tiktok.com/legal/privacy-policy-eea' ),
		'spotify'     => array( 'Spotify', 'Spotify', 'external', array( 'open.spotify.com/embed' ), array(), array( 'sp_t' => 365 ), 'https://www.spotify.com/legal/privacy-policy/' ),
		'x_embed'     => array( 'X (Twitter)', 'X Corp.', 'external', array( 'platform.twitter.com', 'platform.x.com' ), array(), array( 'guest_id' => 400 ), 'https://x.com/privacy' ),
		'hotjar'      => array( 'Hotjar', 'Contentsquare', 'statistics', array( 'static.hotjar.com', 'script.hotjar.com' ), array( 'static.hotjar.com' ), array( '_hjSessionUser_*' => 365, '_hjSession_*' => 1, '_hjUserAttributes' => 'local' ), 'https://www.hotjar.com/legal/policies/privacy/' ),
		'clarity'     => array( 'Microsoft Clarity', 'Microsoft', 'statistics', array( 'clarity.ms' ), array( 'clarity.ms/tag' ), array( '_clck' => 365, '_clsk' => 1, '_cltk' => 'tab' ), 'https://privacy.microsoft.com/privacystatement' ),
		'jetpack'     => array( 'Jetpack Stats', 'Automattic', 'statistics', array( 'stats.wp.com/e-', 'pixel.wp.com' ), array(), array(), 'https://automattic.com/privacy/' ),
		'linkedin'    => array( 'LinkedIn Insight', 'LinkedIn', 'marketing', array( 'snap.licdn.com', 'px.ads.linkedin.com' ), array( 'snap.licdn.com' ), array( 'li_fat_id' => 30 ), 'https://www.linkedin.com/legal/privacy-policy' ),
		'tiktok'      => array( 'TikTok Pixel', 'TikTok', 'marketing', array( 'analytics.tiktok.com' ), array( 'analytics.tiktok.com' ), array( '_ttp' => 390, '_tt_enable_cookie' => 390 ), 'https://www.tiktok.com/legal/privacy-policy-eea' ),
		'pinterest'   => array( 'Pinterest Tag', 'Pinterest', 'marketing', array( 's.pinimg.com/ct', 'ct.pinterest.com' ), array( 's.pinimg.com/ct' ), array( '_pin_unauth' => 365 ), 'https://policy.pinterest.com/privacy-policy' ),
		// Solo i caricatori: i moduli di iscrizione (hsforms.net, sibforms.com, list-manage.com) devono funzionare anche per chi rifiuta.
		'tawk'        => array( 'Tawk.to', 'Tawk.to', 'external', array( 'embed.tawk.to' ), array( 'embed.tawk.to' ), array( 'twk_uuid_*' => 180, 'twk_idm_key' => 0, 'TawkConnectionTime' => 0, 'twk_*' => 'local', 'tawk_sv' => 'tab', 'tawk_has_register_visitor' => 'tab' ), 'https://www.tawk.to/privacy-policy/' ),
		'tidio'       => array( 'Tidio', 'Tidio', 'external', array( 'code.tidio.co', 'tidiochat.com' ), array( 'code.tidio.co' ), array(), 'https://www.tidio.com/privacy-policy/' ),
		'crisp'       => array( 'Crisp', 'Crisp', 'external', array( 'client.crisp.chat' ), array( 'client.crisp.chat' ), array( 'crisp-client*' => 180 ), 'https://crisp.chat/en/privacy/' ),
		'smartsupp'   => array( 'Smartsupp', 'Smartsupp', 'external', array( 'smartsuppchat.com/', 'smartsuppcdn.com/' ), array( 'smartsuppchat.com/loader.js' ), array( 'ssupp.vid' => 180, 'ssupp.visits' => 180, 'ssupp_*' => 'local', '_ss.enableSounds' => 'local' ), 'https://help.smartsupp.com/en/articles/12647743-privacy-policy' ),
		'livechat'    => array( 'LiveChat', 'Text', 'external', array( 'livechatinc.com/' ), array( 'cdn.livechatinc.com' ), array( '__lc_cid' => 730, '__lc_cst' => 730 ), 'https://www.livechat.com/legal/privacy-policy/' ),
		'zendesk'     => array( 'Zendesk', 'Zendesk', 'external', array( 'static.zdassets.com/', 'ekr.zdassets.com/' ), array( 'static.zdassets.com' ), array( '__zlcmid' => 365, '__zlcstore' => 'local', 'ZD-*' => 'local' ), 'https://www.zendesk.com/company/agreements-and-terms/privacy-notice/' ),
		'intercom'    => array( 'Intercom', 'Intercom', 'external', array( 'widget.intercom.io/', 'js.intercomcdn.com/' ), array( 'widget.intercom.io' ), array( 'intercom-id-*' => 'local', 'intercom-session-*' => 7, 'intercom-device-id-*' => 270 ), 'https://www.intercom.com/legal/privacy' ),
		'hubspot'     => array( 'HubSpot', 'HubSpot', 'marketing', array( 'hs-scripts.com', 'hs-analytics.net', 'hs-banner.com', 'hsadspixel.net', 'usemessages.com', 'js.hubspot.com' ), array( 'hs-scripts.com' ), array( '__hstc' => 180, 'hubspotutk' => 180, '__hssc' => 1, '__hssrc' => 0, '__hmpl' => null, 'hublytics_events_53' => null ), 'https://legal.hubspot.com/privacy-policy' ),
		'brevo'       => array( 'Brevo', 'Brevo', 'marketing', array( 'cdn.brevo.com/js/', 'sibautomation.com', 'conversations-widget.brevo.com' ), array( 'cdn.brevo.com/js/', 'sibautomation.com', 'conversations-widget.brevo.com' ), array( 'sib_cuid' => 180 ), 'https://www.brevo.com/legal/privacypolicy/' ),
		'mailchimp'   => array( 'Mailchimp', 'Intuit Mailchimp', 'marketing', array( 'chimpstatic.com' ), array( 'chimpstatic.com' ), array( '_mcid' => null ), 'https://www.intuit.com/privacy/statement/' ),
		'klaviyo'     => array( 'Klaviyo', 'Klaviyo', 'marketing', array( 'static.klaviyo.com/', 'static-tracking.klaviyo.com/' ), array( 'static.klaviyo.com' ), array( '__kla_id' => 730, 'klaviyoOnsite' => 'local', 'klaviyoPagesVisitCountV2' => 'tab' ), 'https://privacy.klaviyo.com/policies/?name=klaviyo-privacy-policy' ),
		'activecampaign' => array( 'ActiveCampaign', 'ActiveCampaign', 'marketing', array( 'diffuser-cdn.app-us1.com/', 'prism.app-us1.com/', 'trackcmp.net/' ), array( 'diffuser-cdn.app-us1.com', 'trackcmp.net' ), array( 'prism_*' => 30 ), 'https://www.activecampaign.com/legal/privacy-policy' ),
		// Di solito è installato sul sito stesso: si riconosce dal nome dei file.
		'matomo'      => array( 'Matomo', 'Matomo', 'statistics', array( '/matomo.js', '/matomo.php', '/piwik.js', '/piwik.php' ), array( 'matomo.js', 'piwik.js' ), array( '_pk_id*' => 393, '_pk_ref*' => 180, '_pk_ses*' => 1, '_pk_cvar*' => 1, '_pk_hsr*' => 1 ), 'https://matomo.org/privacy-policy/' ),
		'plausible'   => array( 'Plausible', 'Plausible', 'statistics', array( 'plausible.io/' ), array( 'plausible.io/js/' ), array(), 'https://plausible.io/data-policy' ),
		'woo_attrib'  => array( 'WooCommerce Order Attribution', 'Titolare del sito', 'marketing', array( 'js/sourcebuster/', 'js/frontend/order-attribution' ), array(), array( 'sbjs_*' => 180 ), '' ),
	);
}

/** Scelte fatte sui domini prima che il servizio entrasse nel catalogo: valgono per il servizio. Tra due diverse vince il blocco. */
function fairconsent_host_choices( array $hosts ): array {
	$out = array();
	foreach ( array_intersect_key( $hosts ? fairconsent_catalogue() : array(), array_flip( FAIRCONSENT_LATE_SERVICES ) ) as $key => $row ) {
		foreach ( $hosts as $host => $category ) {
			foreach ( $row[3] as $needle ) {
				if ( false !== strpos( "https://$host/", $needle ) && 'necessary' === ( $out[ $key ] ?? 'necessary' ) ) {
					$out[ $key ] = $category;
				}
			}
		}
	}
	return $out;
}

/** Tutti i servizi noti, con regole personalizzate, domini e categorie scelti nel pannello. */
function fairconsent_services(): array {
	$settings = fairconsent_settings();
	$out      = array();
	$known    = fairconsent_catalogue();
	// Matomo per ultimo: se il suo dominio è stato valutato nel pannello, vale quella scelta.
	$early    = array_diff_key( $known, array( 'matomo' => 0 ) );
	foreach ( fairconsent_custom_services( $settings['custom'] ) + $early + fairconsent_host_services( $settings['hosts'] ) + $known as $key => $row ) {
		$service = array_combine( array( 'name', 'provider', 'category', 'match', 'detect', 'cookies', 'privacy' ), $row );
		if ( isset( $settings['categories'][ $key ] ) ) {
			$service['category'] = $settings['categories'][ $key ];
		}
		$out[ $key ] = $service;
	}
	return $out;
}

/** Una regola per riga: parte di URL | nome | categoria | link privacy | cookie separati da virgola. */
function fairconsent_custom_services( string $text ): array {
	$out = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		$p = array_pad( array_map( 'trim', explode( '|', $line ) ), 5, '' );
		if ( strlen( $p[0] ) < 4 || '' === $p[1] || ! in_array( $p[2], FAIRCONSENT_CATEGORIES, true ) ) {
			continue;
		}
		$cookies = array_fill_keys( array_filter( array_map( 'trim', explode( ',', $p[4] ) ) ), null );
		$match   = strtolower( $p[0] );

		$out[ 'custom_' . substr( md5( $match ), 0, 8 ) ] = array( $p[1], $p[1], $p[2], array( $match ), array(), $cookies, esc_url_raw( $p[3] ) );
	}
	return $out;
}

/** Un dominio valutato nel pannello diventa un servizio come gli altri, ma si confronta l'host: il nome può comparire anche nella query di altri indirizzi. La chiave è leggibile perché finisce nel registro. */
function fairconsent_host_services( array $hosts ): array {
	$out = array();
	foreach ( $hosts as $host => $category ) {
		$out[ 'host_' . $host ] = array( $host, $host, $category, array(), array(), array(), '' );
	}
	return $out;
}

/** Dominio di un URL esterno; vuoto se l'URL è del sito, di un suo sottodominio o non valido. */
function fairconsent_external_host( string $url ): string {
	if ( ! preg_match( '~^(?:https?:)?//([a-z0-9-]+(?:\.[a-z0-9-]+)+)(?=[:/?#]|\z)~i', trim( $url ), $m ) ) {
		return '';
	}
	$host = strtolower( $m[1] );
	$own  = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	return $host === $own || substr( $host, -strlen( ".$own" ) ) === ".$own" ? '' : $host;
}

function fairconsent_remember_hosts( array $hosts ): void {
	$known = (array) get_option( 'fairconsent_hosts', array() );
	$new   = array_diff( array_unique( array_filter( $hosts ) ), $known );
	if ( $new && count( $known ) < 100 ) {
		update_option( 'fairconsent_hosts', array_slice( array_merge( $known, array_values( $new ) ), 0, 100 ) );
	}
}

/** Domini da elencare nel pannello, visti o già valutati. Google Fonts ha un avviso suo. */
function fairconsent_listed_hosts(): array {
	$services = fairconsent_services();
	$hosts    = array_unique( array_merge( array_map( 'strval', array_keys( fairconsent_settings()['hosts'] ) ), (array) get_option( 'fairconsent_hosts', array() ) ) );
	return array_values( array_filter(
		array_diff( $hosts, FAIRCONSENT_FONT_HOSTS ),
		function ( $host ) use ( $services ) {
			$key = fairconsent_match_service( "https://$host/", $services );
			return '' === $key || 0 === strpos( $key, 'host_' );
		}
	) );
}

function fairconsent_pending_hosts(): array {
	return array_values( array_diff( fairconsent_listed_hosts(), array_keys( fairconsent_settings()['hosts'] ) ) );
}

/** Servizi presenti sul sito: rilevati, dichiarati nel pannello o personalizzati. */
function fairconsent_active_services(): array {
	$keys = array_merge( (array) get_option( 'fairconsent_detected', array() ), fairconsent_settings()['declared'] );
	return array_filter(
		fairconsent_services(),
		function ( $key ) use ( $keys ) {
			return 0 === strpos( $key, 'custom_' ) || 0 === strpos( $key, 'host_' ) || in_array( $key, $keys, true );
		},
		ARRAY_FILTER_USE_KEY
	);
}

function fairconsent_match_service( string $url, array $services ): string {
	$host = fairconsent_external_host( $url );
	$url  = strtolower( $url );
	foreach ( $services as $key => $service ) {
		if ( 0 === strpos( $key, 'host_' ) && $service['name'] === $host ) {
			return $key;
		}
		foreach ( $service['match'] as $needle ) {
			if ( false !== strpos( $url, $needle ) ) {
				return $key;
			}
		}
	}
	return '';
}

/** Vero se una connessione anticipata a questo indirizzo contatterebbe un servizio che richiede il consenso. */
function fairconsent_is_blocked_hint( string $url, array $services ): bool {
	$host = fairconsent_external_host( $url );
	$key  = fairconsent_match_service( $url, $services );
	if ( '' === $host || '' !== $key ) {
		return '' !== $host && 'necessary' !== $services[ $key ]['category'];
	}
	// Spesso c'è solo il dominio, mentre il catalogo indica anche il percorso.
	foreach ( $services as $service ) {
		foreach ( $service['match'] as $needle ) {
			$domain = strtok( $needle, '/' );
			if ( 'necessary' !== $service['category'] && strpos( $domain, '.' ) && preg_match( '/(^|\.)' . preg_quote( $domain, '/' ) . '\z/', $host ) ) {
				return true;
			}
		}
	}
	return false;
}

function fairconsent_revisions(): array {
	return get_option( 'fairconsent_revisions', array() ) ?: array( 1 => array( 'date' => gmdate( 'Y-m-d H:i:s' ), 'services' => array() ) );
}

/**
 * Un servizio nuovo, o spostato di categoria, è un cambiamento rilevante: nuova revisione, nuovo consenso.
 */
function fairconsent_sync_revision(): int {
	$revisions = fairconsent_revisions();
	$current   = (int) max( array_keys( $revisions ) );
	// I servizi necessari non chiedono consenso: non devono far ricomparire il banner.
	$now       = array_diff( wp_list_pluck( fairconsent_active_services(), 'category' ), array( 'necessary' ) );
	$known     = $revisions[ $current ]['services'];
	if ( array_diff_assoc( $now, $known ) ) {
		// Conserva anche i servizi tolti: se tornano non serve chiedere di nuovo.
		$revisions[ ++$current ] = array( 'date' => gmdate( 'Y-m-d H:i:s' ), 'services' => array_merge( $known, $now ) );
		update_option( 'fairconsent_revisions', $revisions );
	} elseif ( ! get_option( 'fairconsent_revisions' ) ) {
		update_option( 'fairconsent_revisions', $revisions );
	}
	return $current;
}
