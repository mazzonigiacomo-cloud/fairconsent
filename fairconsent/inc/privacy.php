<?php
defined( 'ABSPATH' ) || exit;

add_shortcode( 'fairconsent_privacy_policy', 'fairconsent_privacy' );

/** Plugin noti: cartella => attività, nome, fornitore che riceve i dati ('' se restano sul sito). */
function fairconsent_known_plugins(): array {
	return array(
		'contact-form-7'                   => array( 'forms', 'Contact Form 7', '' ),
		'fluentform'                       => array( 'forms', 'Fluent Forms', '' ),
		'wpforms-lite'                     => array( 'forms', 'WPForms', '' ),
		'wpforms'                          => array( 'forms', 'WPForms', '' ),
		'gravityforms'                     => array( 'forms', 'Gravity Forms', '' ),
		'ninja-forms'                      => array( 'forms', 'Ninja Forms', '' ),
		'formidable'                       => array( 'forms', 'Formidable Forms', '' ),
		'forminator'                       => array( 'forms', 'Forminator', '' ),
		'elementor-pro'                    => array( 'forms', 'Elementor Pro', '' ),
		'woocommerce'                      => array( 'shop', 'WooCommerce', '' ),
		'easy-digital-downloads'           => array( 'shop', 'Easy Digital Downloads', '' ),
		'woocommerce-gateway-stripe'       => array( 'shop', 'Stripe', 'Stripe' ),
		'woocommerce-payments'             => array( 'shop', 'WooPayments', 'Automattic, Stripe' ),
		'woocommerce-paypal-payments'      => array( 'shop', 'PayPal', 'PayPal' ),
		'mailpoet'                         => array( 'newsletter', 'MailPoet', 'Automattic' ),
		'mailchimp-for-wp'                 => array( 'newsletter', 'Mailchimp', 'Intuit Mailchimp' ),
		'mailchimp-for-woocommerce'        => array( 'newsletter', 'Mailchimp', 'Intuit Mailchimp' ),
		'mailin'                           => array( 'newsletter', 'Brevo', 'Brevo' ),
		'newsletter'                       => array( 'newsletter', 'Newsletter', '' ),
		'official-mailerlite-sign-up-forms' => array( 'newsletter', 'MailerLite', 'MailerLite' ),
		'ameliabooking'                    => array( 'booking', 'Amelia', '' ),
		'bookly-responsive-appointment-booking-tool' => array( 'booking', 'Bookly', '' ),
		'latepoint'                        => array( 'booking', 'LatePoint', '' ),
		'woocommerce-bookings'             => array( 'booking', 'WooCommerce Bookings', '' ),
		'motopress-hotel-booking'          => array( 'booking', 'Hotel Booking', '' ),
		'tawkto-live-chat'                 => array( 'chat', 'tawk.to', 'tawk.to' ),
		'tidio-live-chat'                  => array( 'chat', 'Tidio', 'Tidio' ),
		'crisp'                            => array( 'chat', 'Crisp', 'Crisp' ),
		'leadin'                           => array( 'chat', 'HubSpot', 'HubSpot' ),
		'creame-whatsapp-me'               => array( 'chat', 'WhatsApp (Joinchat)', 'WhatsApp (Meta)' ),
		'wordfence'                        => array( 'security', 'Wordfence', 'Defiant' ),
		'better-wp-security'               => array( 'security', 'Solid Security', '' ),
		'all-in-one-wp-security-and-firewall' => array( 'security', 'All-In-One Security', '' ),
		'sucuri-scanner'                   => array( 'security', 'Sucuri', 'Sucuri' ),
		'limit-login-attempts-reloaded'    => array( 'security', 'Limit Login Attempts', '' ),
		'akismet'                          => array( 'security', 'Akismet', 'Automattic' ),
		'cleantalk-spam-protect'           => array( 'security', 'CleanTalk', 'CleanTalk' ),
		'simple-cloudflare-turnstile'      => array( 'security', 'Cloudflare Turnstile', 'Cloudflare' ),
		'cloudflare'                       => array( 'security', 'Cloudflare', 'Cloudflare' ),
	);
}

function fairconsent_active_plugin_folders(): array {
	$files = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	return array_values( array_unique( array_diff( array_map( 'dirname', $files ), array( '.', dirname( plugin_basename( FAIRCONSENT_FILE ) ) ) ) ) );
}

function fairconsent_activity_labels(): array {
	return array(
		'forms'      => __( 'Contact forms', 'fairconsent' ),
		'comments'   => __( 'Comments', 'fairconsent' ),
		'accounts'   => __( 'User accounts', 'fairconsent' ),
		'shop'       => __( 'Purchases and payments', 'fairconsent' ),
		'booking'    => __( 'Bookings', 'fairconsent' ),
		'newsletter' => __( 'Newsletter', 'fairconsent' ),
		'chat'       => __( 'Chat and messages', 'fairconsent' ),
		'security'   => __( 'Security and antispam', 'fairconsent' ),
	);
}

/** Tipi di campo riconosciuti nei moduli; gli altri si citano con la loro etichetta. */
const FAIRCONSENT_FIELDS = array( '@name', '@surname', '@email', '@phone', '@message', '@url', '@file', '@other', '@newsletter' );

/** Dati chiesti dai moduli di tutte le pagine: tipi noti ed etichette divise per lingua. */
function fairconsent_form_data(): array {
	$pages = (array) get_option( 'fairconsent_fields', array() );
	$data  = array( 'types' => array(), 'labels' => array() );
	foreach ( $pages as $page ) {
		foreach ( $page['items'] as $item ) {
			if ( '@' === $item[0] ) {
				$data['types'][] = $item;
			} else {
				$data['labels'][ $page['lang'] ][] = $item;
			}
		}
	}
	// In ordine fisso: la data della policy cambia solo se cambiano i dati.
	$data['types'] = array_values( array_intersect( FAIRCONSENT_FIELDS, $data['types'] ) );
	foreach ( $data['labels'] as $lang => $labels ) {
		$labels = array_unique( $labels );
		sort( $labels );
		$data['labels'][ $lang ] = $labels;
	}
	ksort( $data['labels'] );
	return $data;
}

function fairconsent_fields_text( array $data, bool $it ): string {
	$names = array_combine( FAIRCONSENT_FIELDS, $it
		? array( 'nome', 'cognome', 'email', 'telefono', 'contenuto del messaggio', 'indirizzo del sito web', 'file allegati', 'altre informazioni chieste nel modulo', '' )
		: array( 'name', 'surname', 'email', 'phone', 'content of your message', 'website address', 'attached files', 'other information requested in the form', '' ) );
	$labels = $data['labels'][ $it ? 'it' : 'en' ] ?? array();
	$types  = $data['types'];
	// Etichette solo nell'altra lingua: si dice che ci sono, senza citarle.
	if ( ! $labels && $data['labels'] && ! in_array( '@other', $types, true ) ) {
		$types[] = '@other';
	}
	$text = ucfirst( implode( ', ', array_filter( array_intersect_key( $names, array_flip( $types ) ) ) ) );
	$text = $text ? "$text." : '';
	if ( $labels ) {
		$quoted = implode( ', ', array_map( function ( $label ) use ( $it ) {
			return $it ? "«{$label}»" : "“{$label}”";
		}, $labels ) );
		$text  .= $it
			? ( $text ? ' Inoltre le' : 'Le' ) . " informazioni che indichi in: $quoted."
			: ( $text ? ' Also the' : 'The' ) . " information you enter in: $quoted.";
	}
	return $text;
}

/**
 * Attività di trattamento presenti sul sito: attività => array( strumenti, destinatari ).
 * La scelta nel pannello (yes/no) prevale sul rilevamento.
 */
function fairconsent_activities(): array {
	$found = array();
	$known = fairconsent_known_plugins();
	foreach ( fairconsent_active_plugin_folders() as $folder ) {
		if ( isset( $known[ $folder ] ) ) {
			list( $activity, $name, $provider ) = $known[ $folder ];
			$found[ $activity ]['tools'][]      = $name;
			$found[ $activity ]['providers'][]  = $provider;
		}
	}
	if ( 'open' === get_option( 'default_comment_status' ) ) {
		$found['comments'] = array( 'tools' => array( 'WordPress' ), 'providers' => array( get_option( 'show_avatars' ) ? 'Automattic (Gravatar)' : '' ) );
	}
	if ( get_option( 'users_can_register' ) || isset( $found['shop'] ) ) {
		$found['accounts'] = array( 'tools' => array( 'WordPress' ), 'providers' => array() );
	}
	$data = fairconsent_form_data();
	if ( $data['labels'] || array_diff( $data['types'], array( '@newsletter' ) ) ) {
		$found['forms'] = ( $found['forms'] ?? array() ) + array( 'tools' => array(), 'providers' => array(), 'data' => $data );
	}
	if ( in_array( '@newsletter', $data['types'], true ) ) {
		$found['newsletter'] = ( $found['newsletter'] ?? array() ) + array( 'tools' => array(), 'providers' => array() );
	}
	$choices = fairconsent_settings()['activities'];
	$out     = array();
	foreach ( array_keys( fairconsent_activity_labels() ) as $key ) {
		$choice = $choices[ $key ] ?? '';
		if ( 'no' === $choice || ( 'yes' !== $choice && ! isset( $found[ $key ] ) ) ) {
			continue;
		}
		$out[ $key ] = array(
			'tools'     => array_values( array_unique( $found[ $key ]['tools'] ?? array() ) ),
			'providers' => array_values( array_unique( array_filter( $found[ $key ]['providers'] ?? array() ) ) ),
		) + array_intersect_key( $found[ $key ] ?? array(), array( 'data' => 1 ) );
	}
	return $out;
}

/** Testi di ogni attività: titolo, dati, finalità, base giuridica, conservazione. */
function fairconsent_activity_texts( bool $it ): array {
	$months = (int) fairconsent_settings()['forms_retention'];
	return $it ? array(
		'browsing'   => array( 'Navigazione', 'Indirizzo IP, data e ora, pagine richieste, tipo di browser e dispositivo, raccolti dai server.', 'Far funzionare il sito e proteggerlo da abusi.', 'Legittimo interesse alla sicurezza e al funzionamento del sito (art. 6, par. 1, lett. f GDPR).', 'Per il tempo previsto dal fornitore di hosting, salvo necessità di accertare reati.' ),
		'forms'      => array( 'Richieste dai moduli di contatto', 'Nome, recapiti e contenuto del messaggio che scrivi.', 'Rispondere alla tua richiesta.', 'Esecuzione di misure precontrattuali su tua richiesta (art. 6, par. 1, lett. b GDPR).', "Fino a $months mesi dall’ultima comunicazione, salvo che nasca un rapporto contrattuale." ),
		'comments'   => array( 'Commenti', 'Nome, email, testo del commento, indirizzo IP e tipo di browser.', 'Pubblicare i commenti e bloccare lo spam.', 'Legittimo interesse a gestire le discussioni ed evitare abusi (art. 6, par. 1, lett. f GDPR).', 'Finché il commento resta pubblicato o ne chiedi la rimozione.' ),
		'accounts'   => array( 'Account utente', 'Nome utente, email, password in forma cifrata e dati del profilo.', 'Creare e gestire il tuo account.', 'Esecuzione del contratto (art. 6, par. 1, lett. b GDPR).', 'Fino alla cancellazione dell’account.' ),
		'shop'       => array( 'Acquisti e pagamenti', 'Dati anagrafici, indirizzi, recapiti, ordini e dati di fatturazione. I dati delle carte sono trattati dal fornitore del pagamento.', 'Gestire ordini, pagamenti, consegne, assistenza e obblighi fiscali.', 'Esecuzione del contratto e obblighi di legge (art. 6, par. 1, lett. b e c GDPR).', '10 anni per i documenti contabili (art. 2220 del Codice civile).' ),
		'booking'    => array( 'Prenotazioni', 'Nome, recapiti, data, servizio richiesto ed eventuali note.', 'Gestire la prenotazione e comunicare con te.', 'Esecuzione del contratto o di misure precontrattuali (art. 6, par. 1, lett. b GDPR).', 'Per la durata del servizio e, per i documenti contabili, 10 anni.' ),
		'newsletter' => array( 'Newsletter', 'Email, eventuale nome e, se previsti, dati su aperture e clic.', 'Inviarti comunicazioni e novità.', 'Il tuo consenso (art. 6, par. 1, lett. a GDPR), che puoi revocare con il link in ogni email.', 'Fino alla revoca del consenso.' ),
		'chat'       => array( 'Chat e messaggi', 'Contenuto della conversazione, recapiti che fornisci e dati tecnici del dispositivo.', 'Rispondere alle tue domande.', 'Esecuzione di misure precontrattuali su tua richiesta (art. 6, par. 1, lett. b GDPR).', "Fino a $months mesi dall’ultima comunicazione." ),
		'security'   => array( 'Sicurezza e antispam', 'Indirizzo IP, tentativi di accesso, richieste sospette e contenuti inviati da controllare.', 'Proteggere il sito da attacchi e spam.', 'Legittimo interesse alla sicurezza del sito (art. 6, par. 1, lett. f GDPR).', 'Per il tempo strettamente necessario a rilevare e gestire le minacce.' ),
	) : array(
		'browsing'   => array( 'Browsing', 'IP address, date and time, pages requested, browser and device type, collected by the servers.', 'Running the site and protecting it from abuse.', 'Legitimate interest in the security and operation of the site (Art. 6(1)(f) GDPR).', 'For the period set by the hosting provider, unless needed to investigate offences.' ),
		'forms'      => array( 'Contact form requests', 'Name, contact details and the content of your message.', 'Answering your request.', 'Pre-contractual steps at your request (Art. 6(1)(b) GDPR).', "Up to $months months after the last communication, unless a contract follows." ),
		'comments'   => array( 'Comments', 'Name, email, comment text, IP address and browser type.', 'Publishing comments and blocking spam.', 'Legitimate interest in managing discussions and preventing abuse (Art. 6(1)(f) GDPR).', 'As long as the comment is published or until you ask for its removal.' ),
		'accounts'   => array( 'User accounts', 'Username, email, encrypted password and profile data.', 'Creating and managing your account.', 'Performance of a contract (Art. 6(1)(b) GDPR).', 'Until the account is deleted.' ),
		'shop'       => array( 'Purchases and payments', 'Personal details, addresses, contact details, orders and billing data. Card data is processed by the payment provider.', 'Managing orders, payments, delivery, support and tax obligations.', 'Performance of a contract and legal obligations (Art. 6(1)(b) and (c) GDPR).', '10 years for accounting records (Art. 2220 of the Italian Civil Code).' ),
		'booking'    => array( 'Bookings', 'Name, contact details, date, requested service and any notes.', 'Managing the booking and communicating with you.', 'Performance of a contract or pre-contractual steps (Art. 6(1)(b) GDPR).', 'For the duration of the service and, for accounting records, 10 years.' ),
		'newsletter' => array( 'Newsletter', 'Email, name if given and, where used, data on opens and clicks.', 'Sending you updates and news.', 'Your consent (Art. 6(1)(a) GDPR), which you can withdraw through the link in every email.', 'Until consent is withdrawn.' ),
		'chat'       => array( 'Chat and messages', 'Conversation content, contact details you provide and technical device data.', 'Answering your questions.', 'Pre-contractual steps at your request (Art. 6(1)(b) GDPR).', "Up to $months months after the last communication." ),
		'security'   => array( 'Security and antispam', 'IP address, login attempts, suspicious requests and submitted content to be checked.', 'Protecting the site from attacks and spam.', 'Legitimate interest in site security (Art. 6(1)(f) GDPR).', 'For the time strictly needed to detect and handle threats.' ),
	);
}

function fairconsent_privacy(): string {
	$it         = 'it' === fairconsent_lang();
	$settings   = fairconsent_settings();
	$activities = array( 'browsing' => array( 'tools' => array(), 'providers' => array_filter( array( $settings['hosting'] ) ) ) ) + fairconsent_activities();
	$services   = fairconsent_active_services();
	$texts      = fairconsent_activity_texts( $it );
	$labels     = $it ? array( 'Dati', 'Finalità', 'Base giuridica', 'Conservazione' ) : array( 'Data', 'Purpose', 'Legal basis', 'Retention' );

	$html  = fairconsent_owner_html( $it );
	$html .= fairconsent_h( $it ? 'Quali dati trattiamo e perché' : 'What data we process and why' );
	foreach ( $activities as $key => $activity ) {
		$text  = $texts[ $key ];
		if ( isset( $activity['data'] ) ) {
			$text[1] = fairconsent_fields_text( $activity['data'], $it );
		}
		$html .= '<h3>' . esc_html( array_shift( $text ) ) . '</h3><ul>';
		foreach ( $text as $i => $line ) {
			$html .= '<li><strong>' . esc_html( $labels[ $i ] ) . ':</strong> ' . esc_html( $line ) . '</li>';
		}
		if ( $activity['tools'] ) {
			$html .= '<li><strong>' . ( $it ? 'Strumenti' : 'Tools' ) . ':</strong> ' . esc_html( implode( ', ', $activity['tools'] ) ) . '</li>';
		}
		$html .= '</ul>';
	}
	if ( $settings['privacy_extra'] ) {
		$html .= fairconsent_h( $it ? 'Altri trattamenti' : 'Other processing' ) . wpautop( esc_html( $settings['privacy_extra'] ) );
	}
	$html .= fairconsent_p( $it
		? 'I dati richiesti nei moduli come obbligatori servono a fornire il servizio: senza non possiamo dare seguito alla richiesta. Gli altri sono facoltativi.'
		: 'Data marked as mandatory in the forms is needed to provide the service: without it we cannot act on the request. Other data is optional.' );

	$html .= fairconsent_h( $it ? 'Cookie e servizi di terze parti' : 'Cookies and third-party services' );
	if ( $services ) {
		$html .= fairconsent_p( ( $it
			? 'Con il tuo consenso, salvo quelli necessari, il sito usa questi servizi: '
			: 'With your consent, except for necessary ones, the site uses these services: ' ) . implode( ', ', wp_list_pluck( $services, 'name' ) ) . '.' );
	} else {
		$html .= fairconsent_p( $it ? 'Il sito usa solo cookie tecnici.' : 'The site uses technical cookies only.' );
	}
	if ( fairconsent_google_message() ) {
		$html .= fairconsent_p( fairconsent_ads_text( $it ) );
	}
	$links = array( fairconsent_review_link() );
	if ( fairconsent_policy_url() ) {
		array_unshift( $links, '<a href="' . esc_url( fairconsent_policy_url() ) . '">Cookie policy</a>' );
	}
	$html .= '<p>' . implode( ' &middot; ', $links ) . '</p>';

	$recipients = $activities ? array_merge( ...array_values( array_map( 'array_values', array_column( $activities, 'providers' ) ) ) ) : array();
	$recipients = array_unique( array_merge( $recipients, array_diff( wp_list_pluck( $services, 'provider' ), array( 'Titolare del sito' ) ) ) );
	$html      .= fairconsent_h( $it ? 'Chi riceve i dati' : 'Who receives the data' );
	$html      .= fairconsent_p( $it
		? 'I dati sono trattati da personale autorizzato e da fornitori di servizi tecnici, come hosting, email e assistenza, e possono essere comunicati alle autorità quando la legge lo richiede. Non vengono diffusi.'
		: 'Data is processed by authorised staff and by technical service providers, such as hosting, email and support, and may be disclosed to authorities where the law requires it. It is not made public.' );
	if ( $recipients ) {
		$html .= fairconsent_p( ( $it ? 'Fornitori coinvolti: ' : 'Providers involved: ' ) . implode( ', ', $recipients ) . '.' );
	}
	$html .= fairconsent_p( $it
		? 'Alcuni fornitori possono trattare dati fuori dallo Spazio economico europeo. In quel caso il trasferimento avviene in base a una decisione di adeguatezza della Commissione europea o a clausole contrattuali standard (artt. 45 e 46 GDPR). Puoi chiederne una copia al titolare.'
		: 'Some providers may process data outside the European Economic Area. In that case the transfer is based on an adequacy decision of the European Commission or on standard contractual clauses (Arts. 45 and 46 GDPR). You can ask the controller for a copy.' );

	$html .= fairconsent_rights_html( $it );
	$html .= fairconsent_p( ( $it ? 'Ultimo aggiornamento: ' : 'Last updated: ' ) . fairconsent_privacy_date( $activities, $services, $settings ) );
	return '<div class="fairconsent-policy">' . $html . '</div>';
}

/** Data dell'ultimo cambiamento reale del contenuto, non della visita. */
function fairconsent_privacy_date( array $activities, array $services, array $settings ): string {
	$parts  = array( $activities, wp_list_pluck( $services, 'category' ) );
	foreach ( array( 'owner_name', 'owner_address', 'owner_email', 'dpo', 'privacy_extra', 'forms_retention' ) as $name ) {
		$parts[] = $settings[ $name ];
	}
	if ( fairconsent_google_message() ) {
		$parts[] = 'google';
	}
	$hash   = md5( wp_json_encode( $parts ) );
	$stored = get_option( 'fairconsent_privacy', array() );
	if ( ( $stored['hash'] ?? '' ) !== $hash ) {
		$stored = array( 'hash' => $hash, 'date' => gmdate( 'Y-m-d' ) );
		update_option( 'fairconsent_privacy', $stored );
	}
	return $stored['date'];
}
