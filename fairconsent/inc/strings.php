<?php
defined( 'ABSPATH' ) || exit;

function fairconsent_lang(): string {
	return 0 === strpos( determine_locale(), 'it' ) ? 'it' : 'en';
}

function fairconsent_strings( string $lang ): array {
	$all = array(
		'it' => array(
			'title'      => 'La tua privacy',
			'text'       => 'Usiamo cookie e strumenti tecnici, necessari al funzionamento e alla sicurezza del sito. Solo con il tuo consenso usiamo altri cookie e strumenti di tracciamento, nostri e di terze parti, per contenuti esterni, statistiche e marketing. Se chiudi questo avviso con la X o scegli «Rifiuta» restano attivi solo quelli tecnici.',
			'change'     => 'Puoi cambiare idea quando vuoi dal link «Rivedi le tue scelte sui cookie» in fondo a ogni pagina.',
			'change_off' => 'Puoi cambiare idea quando vuoi dal pulsante con il biscotto sul bordo di ogni pagina.',
			'accept'     => 'Accetta',
			'reject'     => 'Rifiuta',
			'customize'  => 'Personalizza',
			'close'      => 'Chiudi e rifiuta',
			'back'       => 'Chiudi senza modificare',
			'prefs'      => 'Preferenze sui cookie',
			'prefs_text' => 'Scegli quali categorie autorizzare. Quelle facoltative sono disattivate finché non le attivi tu.',
			'save'       => 'Salva le scelte',
			'accept_all' => 'Accetta tutto',
			'reject_all' => 'Rifiuta tutto',
			'review'     => 'Rivedi le tue scelte sui cookie',
			'policy'     => 'Cookie policy',
			'privacy'    => 'Privacy policy',
			'always'     => 'Sempre attivi',
			'status'     => 'Attualmente autorizzate:',
			'none'       => 'nessuna categoria facoltativa',
			'blocked'    => 'Questo contenuto è fornito da %s e può usare cookie. Per vederlo serve il consenso alla categoria «%c», che vale per tutto il sito.',
			'show'       => 'Consenti e mostra',
			'read'       => 'Ho letto la %s',
			'cats'       => array(
				'necessary'  => array( 'Necessari', 'Servono al funzionamento e alla sicurezza del sito e a ricordare le tue scelte. Non richiedono consenso.' ),
				'external'   => array( 'Contenuti esterni', 'Video, mappe e social forniti da terze parti, che possono usare i dati anche per profilazione.' ),
				'statistics' => array( 'Statistiche', 'Misurano come viene usato il sito.' ),
				'marketing'  => array( 'Marketing', 'Misurano la pubblicità e mostrano annunci personalizzati, anche su altri siti.' ),
			),
		),
		'en' => array(
			'title'      => 'Your privacy',
			'text'       => 'We use technical cookies and tools that are necessary for this site to work and stay secure. Only with your consent, we also use other first- and third-party cookies and other tracking tools for external content, statistics and marketing. If you close this notice with the X or choose “Reject”, only technical cookies stay active.',
			'change'     => 'You can change your mind at any time from the “Review your cookie choices” link at the bottom of every page.',
			'change_off' => 'You can change your mind at any time from the cookie icon button on the edge of every page.',
			'accept'     => 'Accept',
			'reject'     => 'Reject',
			'customize'  => 'Customise',
			'close'      => 'Close and reject',
			'back'       => 'Close without changes',
			'prefs'      => 'Cookie preferences',
			'prefs_text' => 'Choose which categories to allow. Optional ones stay off until you turn them on.',
			'save'       => 'Save choices',
			'accept_all' => 'Accept all',
			'reject_all' => 'Reject all',
			'review'     => 'Review your cookie choices',
			'policy'     => 'Cookie policy',
			'privacy'    => 'Privacy policy',
			'always'     => 'Always active',
			'status'     => 'Currently allowed:',
			'none'       => 'no optional category',
			'blocked'    => 'This content is provided by %s and may use cookies. To see it, allow the “%c” category, which applies to the whole site.',
			'show'       => 'Allow and show',
			'read'       => 'I have read the %s',
			'cats'       => array(
				'necessary'  => array( 'Necessary', 'Needed for the site to work, to keep it secure and to remember your choices. They do not require consent.' ),
				'external'   => array( 'External content', 'Videos, maps and social media from third parties, which may also use the data for profiling.' ),
				'statistics' => array( 'Statistics', 'Measure how the site is used.' ),
				'marketing'  => array( 'Marketing', 'Measure advertising and show personalised ads, including on other sites.' ),
			),
		),
	);
	return $all[ $lang ];
}
