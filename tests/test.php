<?php
// Uso: vedi README.md. Gira dentro WordPress Playground con il plugin attivo.
require '/wordpress/wp-load.php';
load_textdomain( 'fairconsent', WP_PLUGIN_DIR . '/fairconsent/languages/fairconsent-it_IT.mo' ); // Il pannello si controlla in italiano.
$fails = 0;
function check( string $name, bool $ok ) {
	global $fails;
	$fails += $ok ? 0 : 1;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
}
delete_option( 'fairconsent_detected' );
delete_option( 'fairconsent_revisions' );
delete_option( 'fairconsent_settings' );
delete_option( 'fairconsent_hosts' );

$first = fairconsent_sync_revision();
$page  = '<!doctype html><html><head><title>x</title></head><body><header>h</header>'
	. '<script type="module" src="https://www.googletagmanager.com/gtag/js?id=G-1&amp;l=x"></script>'
	. '<script src="/local.js"></script><iframe src="https://www.youtube.com/embed/abc"></iframe>'
	. '<noscript><img src="https://www.facebook.com/tr?id=1"></noscript>'
	. '<script type="application/ld+json">{"embedUrl":"https://www.youtube.com/embed/abc"}</script></body></html>';
$out   = fairconsent_filter_html( $page );
check( 'script bloccato', false === strpos( $out, ' src="https://www.googletagmanager.com' ) && false !== strpos( $out, 'type="text/plain"' ) );
check( 'type originale conservato', false !== strpos( $out, 'data-fairconsent-type="module"' ) );
check( 'iframe bloccato', false !== strpos( $out, 'data-fairconsent-src="https://www.youtube.com/embed/abc"' ) );
check( 'pixel in noscript bloccato', false !== strpos( $out, 'data-fairconsent-src="https://www.facebook.com/tr' ) );
check( 'script locale intatto', false !== strpos( $out, '<script src="/local.js">' ) );
check( 'JSON-LD intatto', false !== strpos( $out, '<script type="application/ld+json">{"embedUrl"' ) );
check( 'guard primo in head', 1 === preg_match( '/<head><script [^>]*>window\.fairconsent=/', $out ) );
check( 'guard inserito una volta', 1 === substr_count( $out, 'window.fairconsent={' ) );
$js = "<script>w.write('<html><head></head>')</script>";
foreach ( array(
	'senza head'             => array( '<!doctype html><html lang="it">', "<title>x</title>$js<p>y</p>" ),
	'senza head e html'      => array( "\n\t<!DOCTYPE html>", "<meta charset=utf-8>$js" ),
	'solo body'              => array( '<title>x</title>', "<body class=a>$js" ),
	'head nel commento'      => array( '<!doctype html><!-- <head> --><html>', '<title>x</title>' ),
	'html per vecchi IE'     => array( '<!doctype html><!--[if IE]><html class=ie><![endif]--><!--[if !IE]><!--><html>', '<!--<![endif]--><title>x</title>' ),
	'header non è head'      => array( '<!doctype html><html>', '<header>x</header>' ),
) as $name => $p ) {
	check( "pagina $name: script al posto giusto", 1 === preg_match( '~\A' . preg_quote( $p[0], '~' ) . '<script [^>]*>window\.fairconsent=.*' . preg_quote( $p[1], '~' ) . '\z~s', fairconsent_filter_html( $p[0] . $p[1] ) ) );
}
check( 'frammento intatto', '<p>x</p><script>1</script>' === fairconsent_filter_html( '<p>x</p><script>1</script>' ) );
$found = get_option( 'fairconsent_detected' );
sort( $found );
check( 'servizi rilevati', array( 'ga4', 'meta_pixel', 'youtube' ) === $found );

check( 'policy con Google: link alla sua pagina sui dati', 1 === substr_count( fairconsent_policy(), 'href="https://business.safety.google/privacy/"' ) );
update_option( 'fairconsent_detected', array( 'meta_pixel' ) );
check( 'policy senza Google: nessun link', false === strpos( fairconsent_policy(), 'business.safety.google' ) );
update_option( 'fairconsent_detected', $found );

$second = fairconsent_sync_revision();
check( 'servizi nuovi: nuova revisione', $second === $first + 1 && fairconsent_sync_revision() === $second );
update_option( 'fairconsent_detected', array( 'ga4' ) );
check( 'servizio tolto: stessa revisione', fairconsent_sync_revision() === $second );
update_option( 'fairconsent_detected', array( 'ga4', 'youtube' ) );
check( 'servizio tornato: stessa revisione', fairconsent_sync_revision() === $second );

$all = fairconsent_services();
check( 'riquadro creato dall\'SDK di Facebook riconosciuto', 'meta_embed' === fairconsent_match_service( 'https://www.facebook.com/v18.0/plugins/page.php?app_id=&channel=x', $all ) );
check( 'pixel di Facebook resta marketing', 'meta_pixel' === fairconsent_match_service( 'https://www.facebook.com/tr?id=1&ev=PageView', $all ) );

$recaptcha = '<html><head></head><body><script src="https://www.google.com/recaptcha/api.js"></script></body></html>';
check( 'reCAPTCHA libero di default', false !== strpos( fairconsent_filter_html( $recaptcha ), '<script src="https://www.google.com/recaptcha/api.js">' ) );
check( 'reCAPTCHA in policy, banner non riproposto', false !== strpos( fairconsent_policy(), 'reCAPTCHA' ) && fairconsent_sync_revision() === $second );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'categories' => array( 'recaptcha' => 'external' ) ) ) );
check( 'reCAPTCHA bloccabile dal pannello', false !== strpos( fairconsent_filter_html( $recaptcha ), 'data-fairconsent-src="https://www.google.com/recaptcha' ) );
delete_option( 'fairconsent_settings' );
$second = fairconsent_sync_revision();

// PayPal: libero di default, ma chi aveva già bloccato il suo dominio dal pannello lo ritrova bloccato.
$paypal = '<html><head></head><body><script src="https://www.paypal.com/sdk/js?client-id=x"></script><img src="https://www.paypalobjects.com/b.gif"></body></html>';
$out    = fairconsent_filter_html( $paypal );
check( 'PayPal libero di default e rilevato', false !== strpos( $out, '<script src="https://www.paypal.com/sdk/js' ) && in_array( 'paypal', get_option( 'fairconsent_detected' ), true ) );
check( 'PayPal in policy con il suo dato, banner non riproposto', 1 === preg_match( '~<td[^>]*>__paypal_storage__</td>~', fairconsent_policy() ) && fairconsent_sync_revision() === $second );
update_option( 'fairconsent_settings', array( 'hosts' => array( 'www.paypal.com' => 'necessary' ) ) );
check( 'dominio PayPal già necessario: resta libero', 'necessary' === fairconsent_services()['paypal']['category'] );
update_option( 'fairconsent_settings', array( 'hosts' => array( 'www.paypal.com' => 'marketing' ) ) );
check( 'dominio PayPal già bloccato: resta bloccato', false !== strpos( fairconsent_filter_html( $paypal ), 'data-fairconsent-src="https://www.paypal.com/sdk/js' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'categories' => array( 'paypal' => fairconsent_settings()['categories']['paypal'] ?? 'necessary' ) ) ) );
check( 'PayPal bloccato anche dopo un salvataggio', 'marketing' === fairconsent_services()['paypal']['category'] );
delete_option( 'fairconsent_settings' );

// Servizi della 2.5.0 e della 2.6.0, con gli indirizzi visti caricandoli davvero.
foreach ( array(
	'stripe'        => array( 'necessary', 'https://js.stripe.com/v3/', 'https://m.stripe.network/inner.html' ),
	'klarna'        => array( 'necessary', 'https://js.klarna.com/web-sdk/v1/klarna.js', 'https://x.klarnacdn.net/kp/lib/v1/api.js' ),
	'turnstile'     => array( 'necessary', 'https://challenges.cloudflare.com/turnstile/v0/api.js' ),
	'hcaptcha'      => array( 'necessary', 'https://js.hcaptcha.com/1/api.js', 'https://newassets.hcaptcha.com/captcha/v1/x' ),
	'microsoft_ads' => array( 'marketing', 'https://bat.bing.com/bat.js', 'https://bat.bing.net/action/0' ),
	'osm'           => array( 'external', 'https://www.openstreetmap.org/export/embed.html?bbox=1', 'https://tile.openstreetmap.org/13/4334/2900.png' ),
	'calendly'      => array( 'external', 'https://assets.calendly.com/assets/external/widget.js', 'https://calendly.com/x' ),
	'tripadvisor'   => array( 'external', 'https://www.jscache.com/wejs?wtype=x', 'https://www.tripadvisor.it/WidgetEmbed-selfserveprop?x=1', 'https://static.tacdn.com/js3/x.js' ),
	'thefork'       => array( 'external', 'https://widget.thefork.com/it/8da96c05' ),
	'booking'       => array( 'external', 'https://www.booking.com/affiliate-program/v2/js/x.js' ),
	'getyourguide'  => array( 'external', 'https://widget.getyourguide.com/dist/pa.umd.production.min.js', 'https://cdn.getyourguide.com/img/x.jpg' ),
	'fareharbor'    => array( 'external', 'https://fareharbor.com/embeds/api/v1/?autolightframe=yes' ),
	'bokun'         => array( 'external', 'https://widgets.bokun.io/assets/javascripts/apps/build/BokunWidgetsLoader.js?x=1', 'https://static.bokun.io/x.js' ),
	'trustpilot'    => array( 'external', 'https://widget.trustpilot.com/bootstrap/v5/tp.widget.bootstrap.min.js' ),
	'elfsight'      => array( 'external', 'https://elfsightcdn.com/platform.js', 'https://static.elfsight.com/platform/platform.js' ),
	'soundcloud'    => array( 'external', 'https://w.soundcloud.com/player/?url=x' ),
	'tiktok_embed'  => array( 'external', 'https://www.tiktok.com/embed.js', 'https://www.tiktok.com/player/v1/1', 'https://sf16-website-login.neutral.ttwstatic.com/x.js' ),
	'tiktok'        => array( 'marketing', 'https://analytics.tiktok.com/i18n/pixel/events.js' ),
	'smartsupp'     => array( 'external', 'https://www.smartsuppchat.com/loader.js?', 'https://widget-v3.smartsuppcdn.com/x.js' ),
	'livechat'      => array( 'external', 'https://cdn.livechatinc.com/tracking.js' ),
	'zendesk'       => array( 'external', 'https://static.zdassets.com/ekr/snippet.js?key=x' ),
	'intercom'      => array( 'external', 'https://widget.intercom.io/widget/x', 'https://js.intercomcdn.com/x.js' ),
	'klaviyo'       => array( 'marketing', 'https://static.klaviyo.com/onsite/js/klaviyo.js?company_id=x' ),
	'activecampaign' => array( 'marketing', 'https://diffuser-cdn.app-us1.com/diffuser/diffuser.js', 'https://prism.app-us1.com/?a=1', 'https://trackcmp.net/visit?x' ),
	'matomo'        => array( 'statistics', 'https://statistiche.y.it/matomo.js', '/wp-content/uploads/matomo/matomo.js', 'https://cdn.matomo.cloud/y.matomo.cloud/matomo.js', 'https://y.it/piwik.php?idsite=1' ),
	'plausible'     => array( 'statistics', 'https://plausible.io/js/script.js' ),
) as $key => $urls ) {
	$category = array_shift( $urls );
	$found    = array_unique( array_map( function ( $url ) {
		return fairconsent_match_service( $url, fairconsent_services() );
	}, $urls ) );
	check( "catalogo: $key", array( $key ) === $found && $category === fairconsent_services()[ $key ]['category'] );
}
$free = array_filter( array( 'https://www.simplebooking.com/a.js', 'https://azienda.activehosted.com/f/embed.php?id=1', 'https://y.it/automatomo.css' ), function ( $url ) {
	return '' !== fairconsent_match_service( $url, fairconsent_services() );
} );
check( 'nomi simili e moduli di iscrizione restano liberi', array() === $free );
// Matomo sta sul dominio del sito o del cliente: la scelta fatta su quel dominio vale di più.
update_option( 'fairconsent_settings', array( 'hosts' => array( 'statistiche.y.it' => 'necessary', 'widget.trustpilot.com' => 'necessary' ) ) );
check( 'Matomo: vale la scelta sul dominio', 'host_statistiche.y.it' === fairconsent_match_service( 'https://statistiche.y.it/matomo.js', fairconsent_services() ) );
check( 'Matomo: gli altri domini aspettano', 'matomo' === fairconsent_match_service( 'https://altro.y.it/matomo.js', fairconsent_services() ) );
check( 'dominio già scelto: vale anche per la 2.6.0', 'necessary' === fairconsent_services()['trustpilot']['category'] );
delete_option( 'fairconsent_settings' );
$widget = '<html><head></head><body><script src="https://js.stripe.com/v3/"></script><script src="https://bat.bing.com/bat.js"></script></body></html>';
$out    = fairconsent_filter_html( $widget );
check( 'Stripe libero, Microsoft Advertising bloccato', false !== strpos( $out, '<script src="https://js.stripe.com/v3/">' ) && false !== strpos( $out, 'data-fairconsent-src="https://bat.bing.com/bat.js"' ) );
check( 'dati di Stripe e Microsoft Advertising in policy', 2 === preg_match_all( '~<td[^>]*>(__stripe_mid|_uetvid)</td>~', fairconsent_policy() ) );
// Le scelte già fatte sui domini valgono per il servizio; tra due diverse vince il blocco.
update_option( 'fairconsent_settings', array( 'hosts' => array( 'js.stripe.com' => 'marketing', 'm.stripe.network' => 'necessary', 'tile.openstreetmap.org' => 'necessary', 'clarity.ms' => 'necessary' ) ) );
$now = wp_list_pluck( fairconsent_services(), 'category' );
check( 'domini già scelti: valgono per i servizi nuovi', 'marketing' === $now['stripe'] && 'necessary' === $now['osm'] && 'external' === $now['calendly'] );
check( 'domini già scelti: servizi vecchi invariati', 'statistics' === $now['clarity'] );
update_option( 'fairconsent_settings', array( 'categories' => array( 'stripe' => 'external' ), 'hosts' => array( 'js.stripe.com' => 'marketing' ) ) );
check( 'categoria scelta per il servizio: prevale', 'external' === fairconsent_services()['stripe']['category'] );
delete_option( 'fairconsent_settings' );
update_option( 'fairconsent_detected', array( 'ga4', 'youtube', 'recaptcha' ) );
$second = fairconsent_sync_revision();

$all = fairconsent_services();
check( 'Ads distinto da Analytics', 'google_ads' === fairconsent_match_service( 'https://www.googletagmanager.com/gtag/js?id=AW-1', $all ) );
check( 'regola personalizzata valida', 1 === count( fairconsent_custom_services( "cdn.x.it/t.js | X | marketing | https://x.it | _x\nrotta | Y | boh\nab | Z | marketing" ) ) );

// Domini esterni non riconosciuti.
$detected = get_option( 'fairconsent_detected' );
check( 'host esterno', 'cdn.x.it' === fairconsent_external_host( '//CDN.x.it/a.js' ) && '' === fairconsent_external_host( '/a.js' ) && '' === fairconsent_external_host( home_url( '/a.js' ) ) );
$own = preg_replace( '/^www\./', '', wp_parse_url( home_url(), PHP_URL_HOST ) );
check( 'sottodominio del sito non esterno', '' === fairconsent_external_host( "https://cdn.$own/a.js" ) );
delete_option( 'fairconsent_settings' );
$ext = '<html><head><link rel="stylesheet" href="https://css.y.it/a.css"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter"><link rel="canonical" href="https://no.y.it/"></head><body><script src="https://js.y.it/a.js?u=https://q.y.it/"></script><iframe data-src="https://www.google.com/maps/embed"></iframe><img src="https://img.y.it/a.png"></body></html>';
$out = fairconsent_filter_html( $ext );
check( 'domini da valutare', array() === array_diff( array( 'css.y.it', 'js.y.it' ), fairconsent_pending_hosts() ) && 2 === count( fairconsent_pending_hosts() ) );
check( 'da valutare: si carica', false !== strpos( $out, '<script src="https://js.y.it/' ) );
check( 'Google Fonts visto, non bloccato', in_array( 'fonts.googleapis.com', get_option( 'fairconsent_hosts' ), true ) && false !== strpos( $out, ' href="https://fonts.googleapis.com' ) );
$before = fairconsent_sync_revision();
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'hosts' => array( 'js.y.it' => 'necessary', 'css.y.it' => 'marketing', 'q.y.it' => 'marketing', 'a"b' => 'marketing', 'z.it' => 'x' ) ) ) );
check( 'scelte ripulite', array( 'js.y.it' => 'necessary', 'css.y.it' => 'marketing', 'q.y.it' => 'marketing' ) === fairconsent_settings()['hosts'] );
$out = fairconsent_filter_html( $ext );
check( 'foglio di stile bloccato', false !== strpos( $out, 'data-fairconsent-src="https://css.y.it/a.css"' ) && false === strpos( $out, ' href="https://css.y.it' ) );
check( 'necessario libero, query ignorata', false !== strpos( $out, '<script src="https://js.y.it/' ) );
check( 'dominio bloccato: nuova revisione', fairconsent_sync_revision() === $before + 1 );
$revisions = fairconsent_revisions();
check( 'registro: dominio leggibile nella revisione', isset( end( $revisions )['services']['host_css.y.it'] ) );
$hints = '<html><head><link rel="preconnect" href="https://css.y.it"><link rel="dns-prefetch" href="//www.youtube.com"><link rel="preload" as="script" href="https://css.y.it/a.js"><link rel="preconnect" href="https://js.y.it"><link rel="canonical" href="https://css.y.it/x"><link rel="preconnect" href="https://notyoutube.com"></head><body></body></html>';
$detected_now = get_option( 'fairconsent_detected' );
$out = fairconsent_filter_html( $hints );
check( 'connessioni anticipate ai servizi bloccati tolte', false === strpos( $out, '"https://css.y.it"' ) && false === strpos( $out, '//www.youtube.com"' ) && false === strpos( $out, 'https://css.y.it/a.js' ) );
check( 'altri link intatti', false !== strpos( $out, 'href="https://js.y.it"' ) && false !== strpos( $out, 'href="https://css.y.it/x"' ) && false !== strpos( $out, 'href="https://notyoutube.com"' ) );
check( 'una connessione anticipata non rileva servizi', get_option( 'fairconsent_detected' ) === $detected_now && false === strpos( $out, ' data-fairconsent-src=' ) );
check( 'domini scelti in policy', false !== strpos( fairconsent_policy(), 'css.y.it' ) && false !== strpos( fairconsent_policy(), 'js.y.it' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'hosts' => array( 'pay.it' => 'necessary', 'q.y.it' => 'marketing' ) ) ) );
$match = function ( $url ) {
	return fairconsent_services()[ fairconsent_match_service( $url, fairconsent_services() ) ]['name'] ?? '';
};
check( 'dominio nella query non blocca', '' === $match( 'https://js.y.it/a.js?u=https://q.y.it/' ) );
check( 'dominio nella query non sblocca', 'q.y.it' === $match( 'https://q.y.it/x.js?ref=https://pay.it/' ) );
check( 'dominio con porta o senza barra', 'q.y.it' === $match( 'https://Q.y.it:8443/x.js' ) && 'q.y.it' === $match( '//q.y.it?id=1' ) );
update_option( 'fairconsent_detected', array() );
fairconsent_filter_html( '<html><head><script type="application/ld+json">{"name":"embed.tawk.to"}</script></head><body><p>embed.tawk.to</p><input value="embed.tawk.to"></body></html>' );
check( 'nome citato nel testo: non rilevato', array() === get_option( 'fairconsent_detected' ) );
fairconsent_filter_html( '<html><head></head><body><script>s.src="https://embed.tawk.to/x";</script><div data-settings="{&quot;youtube_url&quot;:&quot;https://y"></div></body></html>' );
check( 'script e page builder: rilevati', array() === array_diff( array( 'tawk', 'youtube' ), get_option( 'fairconsent_detected' ) ) );
fairconsent_remember_hosts( array_map( function ( $i ) { return "h$i.it"; }, range( 1, 150 ) ) );
check( 'elenco domini limitato', 100 === count( get_option( 'fairconsent_hosts' ) ) );
foreach ( array( 'https://embed.tawk.to/x' => 'tawk', 'https://code.tidio.co/x.js' => 'tidio', 'https://client.crisp.chat/l.js' => 'crisp', 'https://js-eu1.hs-scripts.com/1.js' => 'hubspot', 'https://cdn.brevo.com/js/sdk-loader.js' => 'brevo', 'https://chimpstatic.com/mcjs-connected/x.js' => 'mailchimp' ) as $url => $key ) {
	check( "catalogo: $key", $key === fairconsent_match_service( $url, fairconsent_services() ) );
}
delete_option( 'fairconsent_settings' );
delete_option( 'fairconsent_hosts' );
update_option( 'fairconsent_detected', $detected );
$second = fairconsent_sync_revision();

$ok = array( 'id' => str_repeat( 'a', 32 ), 'rev' => (string) $second, 'choice' => 'custom', 'categories' => 'external', 'lang' => 'it', 'version' => '1.0.0' );
check( 'scelta valida', 'external' === fairconsent_validate_choice( $ok )['categories'] );
foreach ( array( 'id' => 'x', 'rev' => '999', 'choice' => 'hack', 'categories' => 'external,<b>', 'lang' => 'xx', 'version' => '=1' ) as $k => $bad ) {
	check( "scelta con $k errato rifiutata", null === fairconsent_validate_choice( array( $k => $bad ) + $ok ) );
}
check( 'data della scelta', '2026-12-29 12:00:00' === fairconsent_validate_choice( array( 't' => '1798545600000' ) + $ok )['chosen_at'] && null === fairconsent_validate_choice( $ok )['chosen_at'] && null === fairconsent_validate_choice( array( 't' => '1x' ) + $ok ) );
check( 'array al posto di testo rifiutato', null === fairconsent_validate_choice( array( 'id' => array( 'a' ) ) + $ok ) );

fairconsent_setup();
global $wpdb;
$row = fairconsent_validate_choice( $ok );
$wpdb->insert( fairconsent_table(), $row );
$wpdb->insert( fairconsent_table(), array( 'created_at' => '2020-01-01 00:00:00' ) + $row );
fairconsent_delete_old();
check( 'pulizia elimina solo i vecchi', '0' === $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() . " WHERE created_at < '2021-01-01'" ) && 0 < (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() ) );
$wpdb->query( 'ALTER TABLE ' . fairconsent_table() . ' DROP COLUMN chosen_at' );
$rows = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() );
update_option( 'fairconsent_db', '1' );
fairconsent_setup();
check( 'registro della 2.1 aggiornato senza perdite', $rows === $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() ) && 1 === $wpdb->insert( fairconsent_table(), $row ) );
check( 'registro con data della scelta', in_array( 'chosen_at', $wpdb->get_col( 'SHOW COLUMNS FROM ' . fairconsent_table() ), true ) );
check( 'nessuna colonna IP', ! preg_grep( '/ip$|agent/', $wpdb->get_col( 'SHOW COLUMNS FROM ' . fairconsent_table() ) ) );

if ( function_exists( 'fairconsent_parse_release' ) ) { // La Lite si aggiorna da WordPress.org.
	$release = array( 'version' => '1.2.0', 'tested' => '6.9', 'requires' => '6.2', 'requires_php' => '7.4', 'package' => 'https://evil.example/x.zip' );
	check( 'pacchetto solo dal repository', FAIRCONSENT_REPO . '/releases/download/v1.2.0/fairconsent.zip' === fairconsent_parse_release( $release )['package'] );
	check( 'release malformate ignorate', null === fairconsent_parse_release( null ) && null === fairconsent_parse_release( array( 'version' => '../x' ) + $release ) );

	// Percorso completo di WordPress, con le risposte di rete simulate.
	add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( $release ) {
		$body = false !== strpos( $url, 'update.json' ) ? array( 'version' => '9.0.0' ) + $release : array( 'plugins' => array(), 'no_update' => array(), 'translations' => array() );
		return array( 'headers' => array(), 'body' => wp_json_encode( $body ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	}, 10, 3 );
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	$offer = get_site_transient( 'update_plugins' )->response['fairconsent/fairconsent.php'] ?? null;
	check( 'WordPress propone l\'aggiornamento', $offer && '9.0.0' === $offer->new_version );
	check( 'avviso nel pannello: chi non può aggiornare non ha il pulsante', false !== strpos( fairconsent_update_notice(), '9.0.0' ) && false === strpos( fairconsent_update_notice(), 'href' ) );
	wp_set_current_user( 1 );
	check( 'avviso nel pannello: pulsante per l\'amministratore', 1 === preg_match( '~<a class="button[^>]+href="[^"]+action=upgrade-plugin[^"]+_wpnonce=~', wp_kses( fairconsent_update_notice(), FAIRCONSENT_PANEL_HTML ) ) );
	wp_set_current_user( 0 );
	$offer->new_version = FAIRCONSENT_VERSION;
	set_site_transient( 'update_plugins', (object) array( 'response' => array( 'fairconsent/fairconsent.php' => $offer ) ) );
	check( 'già aggiornato: nessun avviso', '' === fairconsent_update_notice() );
	delete_site_transient( 'update_plugins' );
	check( 'nessun controllo fatto: nessun avviso', '' === fairconsent_update_notice() );
	check( 'icona negli aggiornamenti', $offer && is_file( str_replace( plugins_url(), WP_PLUGIN_DIR, $offer->icons['svg'] ) ) );
	require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	$info = plugins_api( 'plugin_information', array( 'slug' => 'fairconsent' ) );
	check( 'dettagli della versione', ! is_wp_error( $info ) && '9.0.0' === $info->version );
}
check( 'changelog in HTML', '<h3>1.0.0 - x</h3><ul><li>Uno &lt;b&gt;</li><li>Due</li></ul>' === fairconsent_changelog_html( "# Storico\r\n\r\n## 1.0.0 - x\r\n- Uno <b>\r\n- Due\r\n" ) );

$clean = fairconsent_sanitize( array( 'accent' => 'red;}', 'retention' => '1', 'categories' => array( 'ga4' => 'marketing', 'youtube' => 'external', 'x' => 'marketing' ) ) );
check( 'impostazioni ripulite', '#1f2937' === $clean['accent'] && 6 === $clean['retention'] && array( 'ga4' => 'marketing' ) === $clean['categories'] );
$policy = fairconsent_policy();
check( 'tabelle con stile proprio, una volta sola', 1 === substr_count( $policy, '<style>' ) && substr_count( $policy, '<table' ) === substr_count( $policy, '<table class="fairconsent-table" role="table">' ) );
check( 'tabelle: ogni cella ha la sua etichetta', substr_count( $policy, '<td' ) === substr_count( $policy, 'data-label="' ) );
check( 'policy elenca i servizi attivi', false !== strpos( $policy, 'YouTube' ) && false === strpos( $policy, 'TikTok' ) );
$privacy = fairconsent_privacy();
check( 'privacy: commenti e servizi, niente negozio', false !== strpos( $privacy, 'Commenti' ) + strpos( $privacy, 'Comments' ) && false !== strpos( $privacy, 'YouTube' ) && ! isset( fairconsent_activities()['shop'] ) );
$plugins = get_option( 'active_plugins' );
update_option( 'active_plugins', array_merge( $plugins, array( 'woocommerce/woocommerce.php', 'fluentform/fluentform.php', 'strano/strano.php' ) ) );
$found = fairconsent_activities();
check( 'privacy: plugin rilevati', isset( $found['shop'], $found['forms'], $found['accounts'] ) && in_array( 'strano', fairconsent_active_plugin_folders(), true ) );
check( 'privacy: testo aggiornato da solo', false !== strpos( fairconsent_privacy(), 'Fluent Forms' ) );
update_option( 'fairconsent_settings', array( 'activities' => array( 'shop' => 'no', 'chat' => 'yes' ), 'privacy_extra' => '<script>x</script>' ) );
$found = fairconsent_activities();
check( 'privacy: scelte del pannello prevalgono', ! isset( $found['shop'] ) && isset( $found['chat'] ) );
check( 'privacy: testo libero reso innocuo', false === strpos( fairconsent_privacy(), '<script>x' ) );
update_option( 'fairconsent_privacy', array( 'hash' => get_option( 'fairconsent_privacy' )['hash'], 'date' => '2026-01-01' ) );
check( 'privacy: data stabile se nulla cambia', false !== strpos( fairconsent_privacy(), '2026-01-01' ) );
update_option( 'active_plugins', $plugins );

update_option( 'fairconsent_site_colors', array( 'accent' => '#aa0000', 'bg' => '#fafafa', 'fg' => '#222222' ) );
check( 'colori automatici e manuali', '#aa0000' === fairconsent_style( fairconsent_settings() )['accent'] && '#1f2937' === fairconsent_style( array( 'colors' => 'manual' ) + fairconsent_settings() )['accent'] );
$look = fairconsent_sanitize( array( 'bg' => array( 'x' ), 'layout' => '};', 'radius' => '999', 'corners' => 'x', 'activities' => array( 'shop' => 'forse', 'x' => 'yes' ) ) );
check( 'aspetto ripulito', '#ffffff' === $look['bg'] && 'box' === $look['layout'] && 50 === $look['radius'] && 'auto' === $look['corners'] && array() === $look['activities'] );
update_option( 'fairconsent_detected', array( 'recaptcha' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array() ) );
check( 'solo necessari: banner nascosto e segnalato', fairconsent_banner_hidden() && false !== strpos( fairconsent_head_scripts(), '"always":false' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'show' => 'always' ) ) );
check( 'opzione Sempre', ! fairconsent_banner_hidden() && false !== strpos( fairconsent_head_scripts(), '"always":true' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'show' => 'x' ) ) );
// _cltk non è un cookie: nella policy ha la durata giusta e non fa riproporre il banner.
$revisions = get_option( 'fairconsent_revisions' );
$clarity   = function () { return array( 'clarity' ); };
add_filter( 'pre_option_fairconsent_detected', $clarity );
check( 'dato di Clarity descritto in policy', 1 === preg_match( '~<td[^>]*>_cltk</td><td[^>]*>(fino alla chiusura della scheda|until the tab is closed)</td>~', fairconsent_policy() ) );
remove_filter( 'pre_option_fairconsent_detected', $clarity );
check( 'dato di Clarity: revisione invariata', get_option( 'fairconsent_revisions' ) === $revisions );

update_option( 'fairconsent_detected', array( 'recaptcha', 'youtube' ) );
check( 'servizio da autorizzare: banner non nascosto', 'auto' === fairconsent_settings()['show'] && ! fairconsent_banner_hidden() );

function wp_cache_clear_cache() {
	$GLOBALS['purged'] = ( $GLOBALS['purged'] ?? 0 ) + 1;
}
function purge_due(): bool {
	$due = 20 === has_action( 'shutdown', 'fairconsent_purge_caches' );
	remove_action( 'shutdown', 'fairconsent_purge_caches', 20 );
	return $due;
}
purge_due();
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'owner_name' => 'Cache' ) ) );
check( 'impostazioni salvate: cache da svuotare', purge_due() );
fairconsent_filter_html( '<html><head></head><body></body></html>' );
purge_due();
fairconsent_filter_html( '<html><head></head><body></body></html>' );
check( 'pagina normale: cache intatta', ! purge_due() );
fairconsent_filter_html( '<html><head></head><body><iframe src="https://open.spotify.com/embed/x"></iframe></body></html>' );
check( 'servizio nuovo: cache da svuotare', purge_due() );
update_option( 'fairconsent_site_colors', array( 'accent' => '#123456' ) );
check( 'colori del sito cambiati: cache da svuotare', purge_due() );
update_option( 'fairconsent_version', '0.0.1' );
fairconsent_setup();
check( 'nuova versione: cache da svuotare', purge_due() && FAIRCONSENT_VERSION === get_option( 'fairconsent_version' ) );
fairconsent_purge_caches();
check( 'cache svuotata', 1 === $GLOBALS['purged'] );
update_option( 'fairconsent_hosts', array( 'js.y.it', 'fonts.googleapis.com' ) );
$titles = implode( '|', array_column( fairconsent_warnings(), 1 ) );
check( 'avvisi: dominio e Google Fonts', false !== strpos( $titles, '1 dominio da valutare' ) && false !== strpos( $titles, 'Google Fonts' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'hosts' => array( 'js.y.it' => 'necessary' ) ) ) );
check( 'dominio valutato: nessun avviso', false === strpos( implode( '|', array_column( fairconsent_warnings(), 1 ) ), 'js.y.it' ) && array() === fairconsent_pending_hosts() );

// Moduli trovati nelle pagine e dati che chiedono.
delete_option( 'fairconsent_fields' );
delete_option( 'fairconsent_settings' );
check( 'moduli: nessuno trovato, attivita assente', ! isset( fairconsent_activities()['forms'] ) );
purge_due();
fairconsent_remember_fields( '/preventivo/', 'it', array( '@email', '@name', 'Budget indicativo', '@finto', '<b>Tempi</b>', array( 'x' ), '@name' ) );
check( 'moduli: campi ripuliti', array( '/preventivo/' => array( 'lang' => 'it', 'items' => array( '@email', '@name', 'Budget indicativo', 'Tempi' ) ) ) === get_option( 'fairconsent_fields' ) );
check( 'moduli: cache da svuotare', purge_due() );
fairconsent_remember_fields( '/preventivo/', 'it', array( '@email', '@name', 'Budget indicativo', 'Tempi' ) );
check( 'moduli: nulla di nuovo, cache intatta', ! purge_due() );
$data = fairconsent_activities()['forms']['data'];
check( 'moduli: dati reali in italiano', 'Nome, email. Inoltre le informazioni che indichi in: «Budget indicativo», «Tempi».' === fairconsent_fields_text( $data, true ) );
check( 'moduli: in inglese niente etichette italiane', 'Name, email, other information requested in the form.' === fairconsent_fields_text( $data, false ) );
check( 'moduli: dati nella privacy policy', false !== strpos( fairconsent_privacy(), esc_html( fairconsent_fields_text( $data, 'it' === fairconsent_lang() ) ) ) );
update_option( 'fairconsent_privacy', array( 'hash' => get_option( 'fairconsent_privacy' )['hash'], 'date' => '2026-01-01' ) );
fairconsent_remember_fields( '/a/', 'it', array( '@email' ) );
fairconsent_remember_fields( '/preventivo/', 'it', array( 'Budget indicativo', 'Tempi', '@name', '@email' ) );
check( 'moduli: stessi dati, stessa data', false !== strpos( fairconsent_privacy(), '2026-01-01' ) );
fairconsent_remember_fields( '/a/', 'it', array( '@phone' ) );
check( 'moduli: dato nuovo, data nuova', false === strpos( fairconsent_privacy(), '2026-01-01' ) );
update_option( 'fairconsent_settings', array( 'activities' => array( 'forms' => 'no' ) ) );
check( 'moduli: la scelta del pannello prevale', ! isset( fairconsent_activities()['forms'] ) );
delete_option( 'fairconsent_settings' );
fairconsent_remember_fields( '/a/', 'it', array( '@newsletter' ) );
fairconsent_remember_fields( '/preventivo/', 'it', array() );
check( 'moduli: solo iscrizione, solo newsletter', isset( fairconsent_activities()['newsletter'] ) && ! isset( fairconsent_activities()['forms'] ) );
fairconsent_remember_fields( '/a/', 'it', array() );
update_option( 'fairconsent_settings', array( 'activities' => array( 'forms' => 'yes' ) ) );
check( 'moduli: senza dati resta il testo generico', (bool) preg_match( '/contenuto del messaggio che scrivi|content of your message/', fairconsent_privacy() ) );
delete_option( 'fairconsent_settings' );
delete_option( 'fairconsent_fields' );

// Pagine della scansione.
$scan = array(
	'si'    => wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Si' ) ),
	'bozza' => wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Bozza' ) ),
	'pass'  => wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Pass', 'post_password' => 'x' ) ),
);
$urls = fairconsent_scan_urls();
check( 'scansione: home per prima, nessun doppione', home_url( '/' ) === $urls[0] && $urls === array_values( array_unique( $urls ) ) );
check( 'scansione: solo contenuti pubblici', in_array( get_permalink( $scan['si'] ), $urls, true ) && ! in_array( get_permalink( $scan['bozza'] ), $urls, true ) && ! in_array( get_permalink( $scan['pass'] ), $urls, true ) );
array_map( 'wp_delete_post', $scan, array( true, true, true ) );

// Riga di link in fondo alla pagina.
$footer = function ( array $in ) {
	update_option( 'fairconsent_settings', $in );
	ob_start();
	fairconsent_footer_links();
	return ob_get_clean();
};
$privacy_id = get_option( 'wp_page_for_privacy_policy' );
$page_id    = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Policy' ) );
update_option( 'wp_page_for_privacy_policy', $page_id );
$with = array( 'policy_page' => $page_id );
check( 'footer: valori ammessi', array( 'all', 'review', 'site', 'off' ) === array_map( function ( $v ) {
	return fairconsent_sanitize( array( 'footer_links' => $v ) )['footer_links'];
}, array( 'all', 'review', 'site', 'off' ) ) );
check( 'footer: mancante o non valido vale all', 'all' === fairconsent_sanitize( array() )['footer_links'] && 'all' === fairconsent_sanitize( array( 'footer_links' => 'x' ) )['footer_links'] && 'all' === fairconsent_sanitize( array( 'footer_links' => array( 'off' ) ) )['footer_links'] );
check( 'footer: siti gia attivi, tre link', 3 === substr_count( $footer( $with ), '<a ' ) );
check( 'footer: all, tre link', 3 === substr_count( $footer( fairconsent_sanitize( array( 'footer_links' => 'all' ) + $with ) ), '<a ' ) );
$html = $footer( fairconsent_sanitize( array( 'footer_links' => 'review' ) + $with ) );
check( 'footer: review, solo le preferenze', 1 === substr_count( $html, '<a ' ) && false !== strpos( $html, 'data-fairconsent-open' ) );
$revision = fairconsent_sync_revision();
purge_due();
check( 'footer: site, la riga resta nel codice per chi non ha link nel footer', 3 === substr_count( $footer( fairconsent_sanitize( array( 'footer_links' => 'site' ) + $with ) ), '<a ' ) );
check( 'footer: off, nessuna riga', '' === $footer( fairconsent_sanitize( array( 'footer_links' => 'off' ) + $with ) ) );
check( 'footer: cache da svuotare, stessa revisione', purge_due() && fairconsent_sync_revision() === $revision );
$text = function () {
	preg_match( '/window\.fairconsent=(\{.*?\});\n/', fairconsent_head_scripts(), $m );
	return json_decode( $m[1], true )['str']['text'];
};
check( 'banner: con off indica il pulsante', false !== strpos( $text(), fairconsent_strings( fairconsent_lang() )['change_off'] ) && false === strpos( $text(), fairconsent_strings( fairconsent_lang() )['review'] ) );
$footer( array( 'footer_links' => 'review' ) );
check( 'banner: altrimenti indica il link', false !== strpos( $text(), fairconsent_strings( fairconsent_lang() )['review'] ) );
update_option( 'wp_page_for_privacy_policy', $privacy_id );
$review = fairconsent_strings( fairconsent_lang() )['review'];
check( 'shortcode senza testo', false !== strpos( do_shortcode( '[fairconsent_preferences]' ), ">$review</a>" ) );
check( 'shortcode con testo', false !== strpos( do_shortcode( '[fairconsent_preferences text="Preferenze cookie"]' ), 'data-fairconsent-open>Preferenze cookie</a>' ) );
check( 'shortcode: HTML protetto', false !== strpos( fairconsent_review_link( array( 'text' => '<img src=x onerror=1>"' ) ), '>&lt;img src=x onerror=1&gt;&quot;</a>' ) );
delete_option( 'fairconsent_settings' );

// Casella privacy nei moduli.
$titles = function () {
	$out = array();
	foreach ( fairconsent_warnings() as $w ) {
		$out[] = "$w[0]: $w[1] $w[2]";
	}
	return implode( '|', $out );
};
delete_option( 'fairconsent_forms' );
fairconsent_remember_forms( '/contatti/', 2 );
fairconsent_remember_forms( '/caff%C3%A8/', 1 );
fairconsent_remember_forms( 'javascript:x', 1 );
check( 'moduli senza casella ricordati', array( '/contatti/' => 2, '/caff%C3%A8/' => 1 ) === get_option( 'fairconsent_forms' ) );
fairconsent_remember_forms( '/caff%C3%A8/', 0 );
check( 'modulo sistemato: dimenticato', array( '/contatti/' => 2 ) === get_option( 'fairconsent_forms' ) );
$privacy_id = get_option( 'wp_page_for_privacy_policy' );
update_option( 'wp_page_for_privacy_policy', 0 );
check( 'casella senza privacy policy: da completare', false !== strpos( $titles(), 'todo: Manca la casella privacy nei moduli' ) );
update_option( 'wp_page_for_privacy_policy', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privacy' ) ) );
check( 'casella aggiunta: solo nota', false !== strpos( $titles(), 'note: Casella privacy aggiunta ai moduli' ) && false !== strpos( $titles(), '/contatti/' ) );
check( 'casella attiva di default', false !== strpos( fairconsent_head_scripts(), '"box":true' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'privacy_box' => 'off' ) ) );
check( 'casella non aggiunta: da completare', false !== strpos( $titles(), 'todo: Manca la casella privacy nei moduli' ) && false !== strpos( fairconsent_head_scripts(), '"box":false' ) );
delete_option( 'fairconsent_forms' );
check( 'nessun modulo: nessun avviso', false === strpos( $titles(), 'casella privacy' ) );
$by_hand = function () use ( $titles ) {
	return false !== strpos( $titles(), 'La privacy policy non si aggiorna da sola' );
};
$builder_id = (int) get_option( 'wp_page_for_privacy_policy' );
check( 'privacy scritta a mano: avviso', $by_hand() );
update_post_meta( $builder_id, '_bricks_page_content_2', array( array( 'id' => 'a', 'name' => 'text', 'settings' => array( 'text' => '<p>Testo à mano</p>' ) ) ) );
check( 'privacy scritta a mano in Bricks: avviso', $by_hand() );
update_post_meta( $builder_id, '_bricks_page_content_2', array( array( 'id' => 'a', 'name' => 'text', 'settings' => array( 'text' => '<p>[fairconsent_privacy_policy]</p>' ) ) ) );
check( 'privacy con shortcode in Bricks: nessun avviso', ! $by_hand() );
delete_post_meta( $builder_id, '_bricks_page_content_2' );
update_post_meta( $builder_id, '_elementor_data', wp_slash( '[{"id":"a","elType":"widget","settings":{"shortcode":"[fairconsent_privacy_policy]"}}]' ) );
check( 'privacy con shortcode in Elementor: nessun avviso', ! $by_hand() );
delete_post_meta( $builder_id, '_elementor_data' );
wp_update_post( array( 'ID' => $builder_id, 'post_content' => '[fairconsent_privacy_policy]' ) );
check( 'privacy con shortcode nella pagina: nessun avviso', ! $by_hand() );
update_option( 'wp_page_for_privacy_policy', $privacy_id );

$auto = fairconsent_sanitize( array() );
update_option( 'fairconsent_site_colors', array( 'accent' => '#aa0000', 'bg' => '#ffffff', 'fg' => '#222222', 'corners' => '0px 20px 0px 20px' ) );
$privacy = fairconsent_privacy();
check( 'privacy: una tabella, una riga per trattamento', 1 === substr_count( $privacy, '<table' ) && substr_count( $privacy, '<tr' ) === 2 + count( fairconsent_activities() ) && substr_count( $privacy, '<td' ) === substr_count( $privacy, 'data-label="' ) );
check( 'tabelle: testo più piccolo della pagina, anche se il tema ne impone un altro', 2 === substr_count( $privacy . fairconsent_policy(), 'font-size:max(14px,.9em)!important' ) && 2 === substr_count( $privacy . fairconsent_policy(), 'font-size:inherit!important' ) );
check( 'tabelle: bordo e angoli del sito, non oltre 12px', false !== strpos( $privacy, 'border:1px solid rgba(170,0,0,.5);border-radius:0px 12px 0px 12px' ) );
check( 'angoli del sito', '0px 20px 0px 20px' === fairconsent_style( $auto )['corners'] );
$parts = fairconsent_sanitize( array( 'colors' => 'manual', 'c_ink' => '#FFFFFF', 'c_tab' => 'red;}' ) );
check( 'colori delle parti: ripuliti, vuoti se automatici', '#ffffff' === $parts['c_ink'] && '' === $parts['c_tab'] && '' === $auto['c_ink'] );
check( 'colori delle parti: solo quelli scelti', array( 'c_ink' ) === array_values( array_intersect( array_keys( fairconsent_style( $parts ) ), FAIRCONSENT_PARTS ) ) );
check( 'colori come il sito: le parti non contano', ! array_intersect( array_keys( fairconsent_style( array( 'colors' => 'auto' ) + $parts ) ), FAIRCONSENT_PARTS ) );
check( 'angoli scelti a mano', '9px' === fairconsent_style( array( 'corners' => 'manual', 'radius' => 9 ) + $auto )['corners'] );
update_option( 'fairconsent_site_colors', array( 'accent' => '#aa0000', 'bg' => '#ffffff', 'fg' => '#222222' ) );
check( 'dati della 2.0 senza angoli', '6px' === fairconsent_style( $auto )['corners'] );

// Annunci di Google con il suo messaggio.
$tcf  = array( 'id' => str_repeat( 'a', 32 ), 'choice' => 'google_custom', 'categories' => '', 'lang' => 'it', 'version' => '2.7.0', 'rev' => '1', 't' => '1700000000000', 'g' => 'y', 'tcf' => '1,2,7,v755' );
$keep = array( get_option( 'fairconsent_settings' ), get_option( 'fairconsent_detected' ) );
check( 'google: scelta registrata con gli scopi', '1,2,7,v755' === ( fairconsent_validate_choice( $tcf )['tcf'] ?? null ) );
check( 'google: rifiuto senza scopi', '' === ( fairconsent_validate_choice( array( 'choice' => 'google_reject', 'g' => 'n', 'tcf' => '' ) + $tcf )['tcf'] ?? null ) );
foreach ( array( array( 'g' => 'x' ), array( 'g' => array() ), array( 'tcf' => '1,' ), array( 'tcf' => "1\n" ), array( 'tcf' => 'CQwAAAAQwAAAA' ), array( 'tcf' => array() ), array( 'tcf' => str_repeat( '1,', 12 ) . '1' ) ) as $bad ) {
	check( 'google: dato non valido rifiutato ' . wp_json_encode( $bad ), null === fairconsent_validate_choice( $bad + $tcf ) );
}
check( 'google: scelta senza esito rifiutata', null === fairconsent_validate_choice( array_diff_key( $tcf, array( 'g' => 1 ) ) ) && null === fairconsent_validate_choice( array_diff_key( $tcf, array( 'tcf' => 1 ) ) ) );
check( 'pagine in cache della 2.6.0 ancora registrate', '' === ( fairconsent_validate_choice( array( 'choice' => 'custom' ) + array_diff_key( $tcf, array( 'g' => 1, 'tcf' => 1 ) ) )['tcf'] ?? null ) );
global $wpdb;
// Aggiornamento dalla 2.6.0: la tabella esistente riceve la colonna e conserva le righe.
$wpdb->query( 'ALTER TABLE ' . fairconsent_table() . ' DROP COLUMN tcf' );
$old = array_diff_key( fairconsent_validate_choice( array( 'choice' => 'custom' ) + $tcf ), array( 'tcf' => 1 ) );
$wpdb->insert( fairconsent_table(), $old );
$rows = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() );
update_option( 'fairconsent_db', '2' );
check( 'aggiornamento: prima la colonna manca', ! in_array( 'tcf', $wpdb->get_col( 'SHOW COLUMNS FROM ' . fairconsent_table() ), true ) );
fairconsent_setup();
check( 'aggiornamento: colonna aggiunta, righe conservate', $rows > 0 && in_array( 'tcf', $wpdb->get_col( 'SHOW COLUMNS FROM ' . fairconsent_table() ), true ) && $rows === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() ) );
check( 'aggiornamento: nuove scelte registrate', 1 === $wpdb->insert( fairconsent_table(), fairconsent_validate_choice( $tcf ) ) );
$wpdb->delete( fairconsent_table(), array( 'consent_id' => $tcf['id'] ) );
delete_option( 'fairconsent_settings' );
update_option( 'fairconsent_detected', array( 'ga4' ) );
$plain = fairconsent_head_scripts();
check( 'senza AdSense: nessuna traccia del messaggio di Google', false === strpos( $plain, '"ads"' ) && false === strpos( $plain, 'ads_text' ) && false === strpos( fairconsent_policy(), 'FCCDCF' ) );
$adsense = '<!doctype html><html><head></head><body><script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js" data-ad-client="ca-pub-1234567890123456"></script><script src="https://fundingchoicesmessages.google.com/i/pub-1234567890123456?ers=1"></script></body></html>';
$out     = fairconsent_filter_html( $adsense );
check( 'fundingchoicesmessages fa parte di AdSense', false !== strpos( $out, 'data-fairconsent-src="https://fundingchoicesmessages.google.com' ) && ! in_array( 'fundingchoicesmessages.google.com', (array) get_option( 'fairconsent_hosts' ), true ) );
check( 'codice editore riconosciuto', 'pub-1234567890123456' === fairconsent_publisher() );
check( 'messaggio di Google mai attivo da solo', false === strpos( $out, '"ads"' ) && false !== strpos( $titles(), 'AdSense richiede un altro banner' ) );
$before = fairconsent_sync_revision();
$dated  = fairconsent_privacy_date( array(), array(), fairconsent_settings() ) && ( $hash = get_option( 'fairconsent_privacy' )['hash'] );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'ads_consent' => 'google', 'ads_publisher' => '<x>' ) ) );
check( 'google: configurazione per il browser', false !== strpos( fairconsent_head_scripts(), '"ads":{"pub":"pub-1234567890123456"}' ) );
check( 'google: revisione del consenso invariata', fairconsent_sync_revision() === $before );
check( 'google: policy aggiornate', false !== strpos( fairconsent_policy(), 'fundingchoicesmessages.google.com' ) && 1 === substr_count( fairconsent_policy(), '>FCCDCF<' ) && false !== strpos( fairconsent_privacy(), 'fundingchoicesmessages.google.com' ) );
check( 'google: finché non è verificato l\'avviso resta', false !== strpos( $titles(), 'Il messaggio di Google non risulta funzionante Non ancora verificato' ) );
update_option( 'fairconsent_ads', array( 'state' => 'conflict', 'pub' => 'pub-1234567890123456' ) );
check( 'google: doppio Consent Mode segnalato', false !== strpos( $titles(), 'Disattiva la modalità di consenso' ) );
update_option( 'fairconsent_ads', array( 'state' => 'ok', 'pub' => 'pub-1234567890123456' ) );
check( 'google: manca la conferma del rifiuto', false === strpos( $titles(), 'non risulta funzionante' ) && false !== strpos( $titles(), 'serve un pulsante per rifiutare' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'ads_consent' => 'google', 'ads_reject' => '1' ) ) );
check( 'google: tutto a posto, nessun avviso', false === strpos( $titles(), 'Google non' ) && false === strpos( $titles(), 'AdSense' ) && false === strpos( $titles(), 'rifiutare' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'ads_consent' => 'google', 'ads_publisher' => 'ca-pub-9999999999999999', 'ads_reject' => '1' ) ) );
check( 'google: altro codice editore, da verificare di nuovo', 'pub-9999999999999999' === fairconsent_publisher() && false !== strpos( $titles(), 'Non ancora verificato' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'ads_consent' => 'google', 'categories' => array( 'adsense' => 'necessary' ) ) ) );
check( 'google: AdSense necessario non usa il messaggio e si segnala', false === strpos( fairconsent_head_scripts(), '"ads"' ) && false !== strpos( $titles(), 'AdSense parte senza consenso' ) );
update_option( 'fairconsent_settings', $keep[0] ?: array() );
update_option( 'fairconsent_detected', $keep[1] );

wp_set_current_user( 1 );
$_SERVER['REQUEST_URI'] = '/senza-testa/?x=1';
fairconsent_filter_html( '<p>x</p>' );
check( 'banner non inserito: segnalato con la pagina', false !== strpos( $titles(), 'todo: Pagine senza banner' ) && false !== strpos( $titles(), '/senza-testa/.' ) );
$_SERVER['HTTP_SEC_FETCH_DEST'] = 'empty';
$_SERVER['REQUEST_URI']         = '/frammento/';
fairconsent_filter_html( '<p>x</p>' );
check( 'frammento chiesto da JavaScript: non segnalato', false === strpos( $titles(), '/frammento/' ) );
unset( $_SERVER['HTTP_SEC_FETCH_DEST'] );
$_SERVER['REQUEST_URI'] = '/senza-testa/';
fairconsent_filter_html( '<html><p>x</p>' );
check( 'banner inserito: avviso sparito', false === strpos( $titles(), 'Pagine senza banner' ) );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'owner_name' => '<b>"X' ) ) );
update_option( 'fairconsent_hosts', array( 'js.y.it' ) );
update_option( 'fairconsent_detected', array( 'adsense' ) );
ob_start();
fairconsent_admin_page();
$panel = ob_get_clean();
preg_match_all( '/name=["\']fairconsent_settings\[(\w+)\]/', $panel, $names );
check( 'il pannello contiene ogni impostazione', ! array_diff( array_keys( fairconsent_settings() ), $names[1] ) );
check( 'un comando per ogni servizio', count( fairconsent_catalogue() ) === substr_count( $panel, 'fairconsent_settings[declared][]' ) );
check( 'il pannello mostra cosa manca', false !== strpos( $panel, 'Manca la cookie policy' ) && false === strpos( $panel, '<b>"X' ) );
// Un attributo alla volta: le versioni recenti di WordPress li riordinano.
foreach ( array( 'data-when="corners=manual"', 'min="6"', 'max="120"', 'form="fairconsent_export"', 'aria-label="Apri: ', 'background:#aa0000', 'rows="4"', 'value="&quot;X"', '<code>#fairconsent</code>' ) as $part ) {
	check( "il filtro del pannello conserva $part", false !== strpos( $panel, $part ) );
}
check( 'il filtro del pannello conserva la scelta attuale', 1 === preg_match( '/<option [^>]*selected[^>]*>Solo quando serve/', $panel ) );

$guide = substr( $panel, strpos( $panel, 'data-tab="guida"' ), strpos( $panel, 'data-tab="versioni"' ) - strpos( $panel, 'data-tab="guida"' ) );
check( 'guida: versione installata', false !== strpos( $guide, FAIRCONSENT_VERSION ) );
foreach ( array( 'it' => 'Primi passi', 'en' => 'First steps' ) as $lang => $title ) {
	$text = fairconsent_guide_html( file_get_contents( dirname( FAIRCONSENT_FILE ) . "/guide-$lang.txt" ) );
	check( "guida $lang: sezioni ed elenchi", 11 === substr_count( $text, '<details' ) && false !== strpos( $text, "<summary>$title</summary><ol><li>" ) && ! preg_match( '/`|\{services\}|##|^- /m', $text ) );
}
check( 'guida: tutti i servizi del catalogo', count( fairconsent_catalogue() ) === substr_count( $guide, '<th scope="row">' ) && false !== strpos( $guide, '__paypal_storage__' ) );
check( 'guida: codici ed elenchi resi, nessun segno rimasto', false !== strpos( $guide, '<code>[fairconsent_cookie_policy]</code>' ) && false !== strpos( $guide, '<ol><li>' ) && ! preg_match( '/`|\{services\}|##|>- /', $guide ) );

unload_textdomain( 'fairconsent', true );
ob_start();
fairconsent_admin_page();
$panel = wp_strip_all_tags( ob_get_clean() );
check( 'pannello in inglese', false !== strpos( $panel, 'First steps' ) && false !== strpos( $panel, 'Scan the site' ) && false !== strpos( $panel, 'The cookie policy is missing' ) );
preg_match_all( '/[^.\n]*(?:[àèéìòù«»]|\b(?:il|della|del|che|con|una|sito|senza)\b)[^.\n]*/u', $panel, $left );
check( 'pannello in inglese senza testi italiani: ' . implode( ' | ', array_map( 'trim', $left[0] ) ), ! $left[0] );

$head = get_plugin_data( FAIRCONSENT_FILE, true, false );
check( 'autore con link', false !== strpos( $head['Author'], 'href="https://www.giacomomazzoni.it/"' ) && 'Giacomo Mazzoni' === $head['AuthorName'] );
echo $fails ? "\n$fails test falliti\n" : "\nTutti i test superati\n";
exit( $fails ? 1 : 0 );
