<?php
defined( 'ABSPATH' ) || exit;

/*
 * Annunci di Google: se scelto nel pannello, il loro consenso si chiede con il messaggio di Google, che è certificato TCF.
 * FairConsent lo carica, ne legge la scelta con __tcfapi e tiene fermo AdSense fino a un sì. Non crea né modifica stringhe TCF.
 */

add_action( 'wp_ajax_fairconsent_ads', 'fairconsent_receive_ads' );

/** Codice editore senza «ca-»: quello scritto nel pannello oppure quello trovato nelle pagine. */
function fairconsent_publisher(): string {
	return fairconsent_settings()['ads_publisher'] ?: (string) get_option( 'fairconsent_publisher', '' );
}

function fairconsent_remember_publisher( string $html, string $code ): void {
	$tag = '~<(?:script|ins|meta)\b[^>]*\bca-(pub-\d{10,20})\b~i';
	if ( false === strpos( $html, 'ca-pub-' ) || ! ( preg_match( $tag, $html, $m ) || preg_match( '~\bca-(pub-\d{10,20})\b~', $code, $m ) ) ) {
		return;
	}
	$known = (string) get_option( 'fairconsent_publisher', '' );
	if ( '' === $known || false === strpos( $html, "ca-$known" ) ) {
		update_option( 'fairconsent_publisher', $m[1] );
	}
}

/** Vero se il consenso per gli annunci si chiede con il messaggio di Google. */
function fairconsent_google_message(): bool {
	$adsense = fairconsent_active_services()['adsense'] ?? null;
	return 'google' === fairconsent_settings()['ads_consent'] && $adsense && 'necessary' !== $adsense['category'] && fairconsent_publisher();
}

/** Esito dell'ultima visita di un amministratore: ok, missing, outside, conflict. Vuoto se non c'è o riguarda un altro codice editore. */
function fairconsent_ads_state(): string {
	$last = (array) get_option( 'fairconsent_ads', array() );
	return ( $last['pub'] ?? '' ) === fairconsent_publisher() ? (string) ( $last['state'] ?? '' ) : '';
}

function fairconsent_receive_ads(): void {
	check_ajax_referer( 'fairconsent_seen' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$state = sanitize_key( wp_unslash( $_POST['state'] ?? '' ) );
	$pub   = sanitize_key( wp_unslash( $_POST['pub'] ?? '' ) );
	if ( ! in_array( $state, array( 'ok', 'missing', 'outside', 'conflict' ), true ) || $pub !== fairconsent_publisher() ) {
		wp_send_json_error( null, 400 );
	}
	update_option( 'fairconsent_ads', array( 'state' => $state, 'pub' => $pub ) );
	wp_send_json_success();
}

/** Cosa manca perché gli annunci abbiano un consenso valido: titolo e spiegazione. Vuoto solo se l'integrazione funziona. */
function fairconsent_ads_problems(): array {
	$s = fairconsent_settings();
	if ( 'google' !== $s['ads_consent'] ) {
		return array( array( __( 'AdSense needs another banner', 'fairconsent' ), __( 'Google requires a certified (TCF) banner on sites that show its ads, and this plugin is not certified. Google’s own message is: you can connect it in the Services tab, under “Consent for ads”.', 'fairconsent' ) ) );
	}
	if ( ! fairconsent_publisher() ) {
		return array( array( __( 'The AdSense publisher ID is missing', 'fairconsent' ), __( 'Without it Google’s message cannot be loaded. Write it in the Services tab, under “Consent for ads”.', 'fairconsent' ) ) );
	}
	if ( ! fairconsent_google_message() ) {
		return array( array( __( 'AdSense runs without consent', 'fairconsent' ), __( 'It is set as necessary, so Google’s message is not used. Move it back to Marketing.', 'fairconsent' ) ) );
	}
	$state = array(
		''         => __( 'Not checked yet: visit the site as an administrator, without an ad blocker. If you had already rejected cookies, open the preferences and press “Review the choice on ads”.', 'fairconsent' ),
		'missing'  => __( 'On the last check it did not arrive, so ads stay off and visitors see the FairConsent banner. Check that the message is published for this site in AdSense, and that your browser is not blocking ads. Then visit the site again.', 'fairconsent' ),
		'outside'  => __( 'Google considers your connection outside the countries where the message is needed. Repeat the check from Italy, without a VPN.', 'fairconsent' ),
		'conflict' => __( 'Google’s message also sends Consent Mode signals, which would contradict those of FairConsent. Turn off consent mode in the message settings in AdSense, then visit the site again.', 'fairconsent' ),
	)[ fairconsent_ads_state() ] ?? '';
	$out   = $state ? array( array( __( 'Google’s message is not confirmed to work', 'fairconsent' ), $state ) ) : array();
	if ( ! $s['ads_reject'] ) {
		$out[] = array( __( 'Google’s message needs a button to reject', 'fairconsent' ), __( 'FairConsent cannot see which buttons it has. Turn on “Do not consent” in AdSense, as visible as the button to accept, then confirm it in the Services tab.', 'fairconsent' ) );
	}
	return $out;
}

/** Per cookie policy e privacy policy. */
function fairconsent_ads_text( bool $it ): string {
	return $it
		? 'Gli annunci di Google si attivano solo con la scelta fatta nel messaggio di Google, che segue il Transparency & Consent Framework di IAB Europe ed elenca i partner coinvolti. Per mostrarlo, all’apertura del sito il browser contatta Google (fundingchoicesmessages.google.com e Google Fonts), che riceve l’indirizzo IP. La scelta si può rivedere dalle preferenze sui cookie.'
		: 'Google ads start only with the choice made in Google’s message, which follows the IAB Europe Transparency & Consent Framework and lists the partners involved. To show it, when the site opens the browser contacts Google (fundingchoicesmessages.google.com and Google Fonts), which receives the IP address. You can review the choice in the cookie preferences.';
}

/** Nella scheda Servizi, solo se c'è AdSense o la scelta è già stata fatta. */
function fairconsent_ads_fields(): void {
	$s = fairconsent_settings();
	if ( ! isset( fairconsent_active_services()['adsense'] ) && 'google' !== $s['ads_consent'] ) {
		return;
	}
	echo '<h3>' . esc_html__( 'Consent for ads', 'fairconsent' ) . '</h3><p>' . esc_html__( 'Google shows personalised ads in Europe only with a certified (TCF) banner. FairConsent is not certified, but it can let Google’s message ask for that consent and keep AdSense off until the visitor accepts there. Visitors see that message only; the other services stay off until they turn them on in the cookie preferences.', 'fairconsent' ) . '</p>';
	fairconsent_choose( 'ads_consent', __( 'Consent for ads', 'fairconsent' ), array( 'own' => __( 'FairConsent banner', 'fairconsent' ), 'google' => __( 'Google’s message', 'fairconsent' ) ) );
	fairconsent_field( 'ads_publisher', __( 'AdSense publisher ID', 'fairconsent' ), 'text', '', get_option( 'fairconsent_publisher' ) ? sprintf( /* translators: %s: publisher ID */ __( 'Found on the site: <code>%s</code>. Fill in only to use another one.', 'fairconsent' ), esc_html( get_option( 'fairconsent_publisher' ) ) ) : __( 'Not found on the site. It looks like <code>pub-1234567890123456</code>.', 'fairconsent' ), 'data-when="ads_consent=google"' );
	?>
	<div class="fc-row" data-when="ads_consent=google"><span><?php esc_html_e( 'In AdSense, under Privacy & messaging', 'fairconsent' ); ?></span><div>
		<ol>
			<li><?php esc_html_e( 'Create the message for European regulations and choose this site.', 'fairconsent' ); ?></li>
			<li><?php esc_html_e( 'Among the user choices turn on “Do not consent” for all countries, with the same style as the button to accept: the Italian data protection authority asks for a refusal as easy as the consent.', 'fairconsent' ); ?></li>
			<li><?php esc_html_e( 'Leave consent mode off in the message settings: FairConsent already sends those signals.', 'fairconsent' ); ?></li>
			<li><?php esc_html_e( 'Publish the message, save here, then visit the site without an ad blocker. The notice in the Overview disappears when the message has really worked.', 'fairconsent' ); ?></li>
		</ol>
		<p><a href="https://support.google.com/adsense/answer/10960768"><?php esc_html_e( 'Google’s guide', 'fairconsent' ); ?></a></p>
		<label class="fc-check"><input type="checkbox" name="fairconsent_settings[ads_reject]" value="1" <?php checked( $s['ads_reject'] ); ?>> <?php esc_html_e( 'The published message has “Do not consent”, as visible as the button to accept', 'fairconsent' ); ?></label>
	</div></div>
	<?php
}
