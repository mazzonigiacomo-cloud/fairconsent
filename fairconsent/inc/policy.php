<?php
defined( 'ABSPATH' ) || exit;

add_shortcode( 'fairconsent_cookie_policy', 'fairconsent_policy' );
add_shortcode( 'fairconsent_preferences', 'fairconsent_review_link' );

function fairconsent_duration( $days, bool $it ): string {
	if ( null === $days ) {
		return $it ? 'vedi informativa del fornitore' : 'see the provider’s policy';
	}
	if ( 'tab' === $days ) {
		return $it ? 'fino alla chiusura della scheda' : 'until the tab is closed';
	}
	if ( 'local' === $days ) {
		return $it ? 'finché non viene cancellato dal browser' : 'until it is deleted from the browser';
	}
	if ( 0 === $days ) {
		return $it ? 'sessione' : 'session';
	}
	return $it ? ( 1 === $days ? 'fino a 1 giorno' : "circa $days giorni" ) : ( 1 === $days ? 'up to 1 day' : "about $days days" );
}

function fairconsent_h( string $text ): string {
	return '<h2>' . esc_html( $text ) . '</h2>';
}

function fairconsent_p( string $text ): string {
	return '<p>' . esc_html( $text ) . '</p>';
}

function fairconsent_owner_html( bool $it ): string {
	$s    = fairconsent_settings();
	$html = fairconsent_h( $it ? 'Titolare del trattamento' : 'Data controller' ) . fairconsent_p( implode( ', ', array_filter( array( $s['owner_name'], $s['owner_address'], $s['owner_email'] ) ) ) );
	return $html . ( $s['dpo'] ? fairconsent_p( ( $it ? 'Responsabile della protezione dei dati: ' : 'Data protection officer: ' ) . $s['dpo'] ) : '' );
}

function fairconsent_rights_html( bool $it ): string {
	return fairconsent_h( $it ? 'I tuoi diritti' : 'Your rights' ) . fairconsent_p( $it
		? 'Puoi chiedere al titolare l’accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione e la portabilità, opporti al trattamento e revocare il consenso in ogni momento, senza effetti sul trattamento già avvenuto (artt. 15-22 GDPR). Puoi anche presentare reclamo al Garante per la protezione dei dati personali (garanteprivacy.it).'
		: 'You can ask the controller for access to your data, rectification, erasure, restriction and portability, object to processing and withdraw consent at any time, without affecting prior processing (Arts. 15-22 GDPR). You can also lodge a complaint with your supervisory authority, which in Italy is the Garante per la protezione dei dati personali (garanteprivacy.it).' );
}

/**
 * Stile delle tabelle: bordi e angoli come i pulsanti del sito, testo con i colori della pagina.
 * Il testo è un po' più piccolo di quello della pagina; !important perché molti temi danno una misura alle celle.
 * Sul telefono ogni riga diventa una scheda; i ruoli nell'HTML la fanno restare una tabella per i lettori di schermo.
 */
function fairconsent_table_css(): string {
	$t     = '.fairconsent-policy .fairconsent-table';
	$style = fairconsent_style( fairconsent_settings() );
	$rgb   = implode( ',', sscanf( $style['accent'], '#%2x%2x%2x' ) );
	// I pulsanti a pillola darebbero angoli enormi alla tabella.
	$round = preg_replace_callback( '/\d+/', function ( $m ) {
		return min( 12, (int) $m[0] );
	}, $style['corners'] );
	$edge  = "1px solid rgba($rgb,.5);border-radius:$round";
	return "<style>$t{display:table;width:100%;table-layout:fixed;border-collapse:separate;border-spacing:0;overflow:hidden;border:$edge;margin:16px 0 28px;font-size:max(14px,.9em)!important;line-height:1.5!important}"
		. "$t tr{background:none;border:0}"
		. "$t th,$t td{box-sizing:border-box;padding:10px 14px;border:0;border-bottom:1px solid rgba(128,128,128,.35);background:none;color:inherit;font-size:inherit!important;line-height:inherit!important;text-align:left;vertical-align:top;white-space:normal;overflow-wrap:anywhere}"
		. "$t thead th{background:rgba($rgb,.1);border-bottom:2px solid rgb($rgb);font-weight:600}"
		. "$t tbody tr:last-child td{border-bottom:0}"
		. "$t td:first-child{font-weight:600}"
		. "$t th:first-child{width:36%}$t th:nth-child(2){width:26%}"
		. "$t th:first-child:nth-last-child(4){width:21%}$t th:nth-child(2):nth-last-child(3){width:25%}$t th:nth-child(3):nth-last-child(2){width:30%}"
		. "@media(max-width:600px){{$t},$t tbody,$t tr,$t td{display:block;width:auto}"
		. "{$t}{border:0;border-radius:0;overflow:visible}"
		. "$t thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}"
		. "$t tr{margin:0 0 12px;padding:10px 14px;border:$edge}"
		. "$t td{padding:3px 0;border:0}$t td::before{content:attr(data-label) ': ';font-weight:600}}</style>";
}

/** Le celle sono testo semplice: un a capo resta un a capo. */
function fairconsent_table_html( array $head, array $rows ): string {
	$cell = '<th scope="col" role="columnheader">';
	$html = '<table class="fairconsent-table" role="table"><thead role="rowgroup"><tr role="row">' . $cell . implode( "</th>$cell", $head ) . '</th></tr></thead><tbody role="rowgroup">';
	foreach ( $rows as $row ) {
		$html .= '<tr role="row">';
		foreach ( $row as $i => $text ) {
			$html .= '<td role="cell" data-label="' . esc_attr( $head[ $i ] ) . '">' . nl2br( esc_html( $text ) ) . '</td>';
		}
		$html .= '</tr>';
	}
	return $html . '</tbody></table>';
}

function fairconsent_policy(): string {
	$it       = 'it' === fairconsent_lang();
	$str      = fairconsent_strings( fairconsent_lang() );
	$settings = fairconsent_settings();
	$head     = $it ? array( 'Cookie o altro dato', 'Durata indicativa', 'Finalità' ) : array( 'Cookie or other data', 'Indicative duration', 'Purpose' );

	$html  = fairconsent_owner_html( $it );
	$html .= fairconsent_h( $it ? 'Cosa sono i cookie e come li classifichiamo' : 'What cookies are and how we classify them' );
	$html .= fairconsent_p( $it
		? 'I cookie sono piccoli file che il sito salva sul tuo dispositivo. Altri strumenti di tracciamento, come i pixel, ottengono risultati simili. Li distinguiamo per finalità: sono tecnici quelli indispensabili al servizio che chiedi; statistici quelli che misurano l’uso del sito; di marketing quelli usati per profilare o misurare la pubblicità; esterni quelli legati a contenuti di terze parti.'
		: 'Cookies are small files the site saves on your device. Other tracking tools, such as pixels, achieve similar results. We classify them by purpose: technical ones are essential to the service you request; statistics ones measure site usage; marketing ones are used for profiling or measuring advertising; external ones come with third-party content.' );
	$html .= fairconsent_p( $it
		? 'I cookie tecnici si basano sulla necessità di fornire il servizio. Tutti gli altri si attivano solo con il tuo consenso (art. 6, par. 1, lett. a GDPR e art. 122 del Codice privacy).'
		: 'Technical cookies are based on the need to provide the service. All others are activated only with your consent (Art. 6(1)(a) GDPR and Art. 122 of the Italian Privacy Code).' );

	$active = fairconsent_active_services();
	// Google chiede un link ben visibile a questa pagina: https://www.google.com/about/company/user-consent-policy-help/
	if ( array_intersect_key( $active, array_flip( array( 'gtm', 'google_ads', 'adsense', 'ga4' ) ) ) ) {
		$html .= fairconsent_h( $it ? 'Come Google usa i dati' : 'How Google uses data' );
		$html .= fairconsent_p( $it
			? 'Questo sito usa servizi di Google. Quando servono alla pubblicità, Google può usare i dati ricevuti, compreso l’indirizzo IP, per misurare e personalizzare gli annunci.'
			: 'This site uses Google services. When they are used for advertising, Google may use the data it receives, including the IP address, to measure and personalise ads.' );
		$html .= '<p><a href="https://business.safety.google/privacy/" rel="noopener">' . esc_html( $it ? 'Come Google tratta i dati personali' : 'How Google processes personal data' ) . '</a></p>';
	}

	$technical = array(
		array( FAIRCONSENT_COOKIE . ', fairconsent_choice', fairconsent_duration( FAIRCONSENT_DAYS, $it ), $it ? 'Ricorda le tue scelte sui cookie' : 'Remembers your cookie choices' ),
		array( 'fairconsent_pending', $it ? 'fino alla registrazione della scelta' : 'until your choice is recorded', $it ? 'Riprova a registrare la scelta se il primo invio non riesce' : 'Retries recording your choice if the first attempt fails' ),
		array( 'wordpress_*, wp-*', fairconsent_duration( 14, $it ), $it ? 'Accesso degli utenti registrati e preferenze' : 'Login of registered users and preferences' ),
	);
	$google = fairconsent_google_message();
	if ( $google ) {
		$technical[] = array( 'FCCDCF', fairconsent_duration( 390, $it ), $it ? 'Ricorda la scelta sugli annunci fatta nel messaggio di Google' : 'Remembers the choice on ads made in Google’s message' );
	}
	if ( class_exists( 'WooCommerce' ) ) {
		$technical[] = array( 'woocommerce_*, wp_woocommerce_session_*', fairconsent_duration( 2, $it ), $it ? 'Carrello e acquisto' : 'Cart and checkout' );
	}
	$html .= fairconsent_h( $str['cats']['necessary'][0] ) . fairconsent_p( $str['cats']['necessary'][1] ) . fairconsent_table_html( $head, $technical );

	foreach ( array_merge( array( 'necessary' ), FAIRCONSENT_CATEGORIES ) as $category ) {
		$group = array_filter(
			$active,
			function ( $s ) use ( $category ) {
				return in_array( $category, explode( ' ', $s['category'] ), true );
			}
		);
		if ( ! $group ) {
			continue;
		}
		if ( 'necessary' !== $category ) {
			$html .= fairconsent_h( $str['cats'][ $category ][0] ) . fairconsent_p( $str['cats'][ $category ][1] );
		}
		foreach ( $group as $key => $s ) {
			$html .= '<h3>' . esc_html( $s['name'] ) . '</h3><p>' . esc_html( ( $it ? 'Fornitore: ' : 'Provider: ' ) . $s['provider'] );
			if ( $s['privacy'] ) {
				$html .= ' &middot; <a href="' . esc_url( $s['privacy'] ) . '" rel="noopener">' . esc_html( $it ? 'Informativa del fornitore' : 'Provider’s privacy policy' ) . '</a>';
			}
			$html .= '</p>';
			if ( $google && 'adsense' === $key ) {
				$html .= fairconsent_p( fairconsent_ads_text( $it ) );
				unset( $s['cookies']['FCCDCF'] ); // È già tra i tecnici.
			}
			$rows  = array();
			foreach ( $s['cookies'] as $name => $days ) {
				$rows[] = array( (string) $name, fairconsent_duration( $days, $it ), $str['cats'][ $category ][0] );
			}
			$html .= $rows ? fairconsent_table_html( $head, $rows ) : '';
		}
	}

	$html .= fairconsent_h( $it ? 'Destinatari e trasferimenti fuori dall’UE' : 'Recipients and transfers outside the EU' );
	$html .= fairconsent_p( $it
		? 'I dati raccolti con i servizi elencati sono ricevuti dai rispettivi fornitori. Alcuni possono trattarli fuori dallo Spazio economico europeo: le garanzie adottate sono descritte nelle loro informative.'
		: 'Data collected through the services listed is received by their providers. Some may process it outside the European Economic Area: the safeguards they adopt are described in their policies.' );

	$html .= fairconsent_h( $it ? 'Come cambiare le tue scelte' : 'How to change your choices' );
	$html .= '<p>' . fairconsent_review_link() . '</p>';
	$html .= fairconsent_p( sprintf( $it
		? 'Per dimostrare il consenso conserviamo per %d mesi un codice casuale, la data, le scelte fatte e la versione dell’avviso. Non registriamo il tuo indirizzo IP in questo registro.'
		: 'To demonstrate consent, we keep a random code, the date, the choices made and the notice version for %d months. We do not store your IP address in this log.', (int) $settings['retention'] ) );

	if ( $google ) {
		$html .= fairconsent_p( $it ? 'Per gli annunci di Google conserviamo, per lo stesso tempo, anche gli scopi accettati nel suo messaggio.' : 'For Google ads we also keep, for the same period, the purposes accepted in its message.' );
	}

	$html .= fairconsent_rights_html( $it );

	$revisions = fairconsent_revisions();
	return '<div class="fairconsent-policy">' . fairconsent_table_css() . $html . fairconsent_p( ( $it ? 'Ultimo aggiornamento dei servizi: ' : 'Services last updated: ' ) . substr( end( $revisions )['date'], 0, 10 ) ) . '</div>';
}
