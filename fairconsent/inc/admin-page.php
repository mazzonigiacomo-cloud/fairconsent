<?php
defined( 'ABSPATH' ) || exit;

/** HTML ammesso nei pezzi del pannello composti da altre funzioni: un attributo nuovo va aggiunto qui, altrimenti sparisce. */
const FAIRCONSENT_PANEL_HTML = array(
	'a'        => array( 'class' => true, 'href' => true, 'aria-label' => true ),
	'button'   => array( 'type' => true, 'class' => true, 'form' => true ),
	'code'     => array(),
	'div'      => array( 'class' => true, 'data-*' => true ),
	'i'        => array( 'style' => true ),
	'input'    => array( 'id' => true, 'name' => true, 'type' => true, 'value' => true, 'min' => true, 'max' => true ),
	'label'    => array( 'for' => true ),
	'option'   => array( 'class' => true, 'value' => true, 'selected' => true ),
	'p'        => array( 'class' => true ),
	'select'   => array( 'id' => true, 'name' => true, 'class' => true ),
	'span'     => array( 'class' => true ),
	'textarea' => array( 'id' => true, 'name' => true, 'rows' => true, 'class' => true ),
);

/** Riga di un modulo: etichetta, controllo, spiegazione. Il controllo è HTML già pronto. */
function fairconsent_row( string $id, string $label, string $control, string $help = '', string $attrs = '' ): void {
	$html = sprintf(
		'<div class="fc-row" %s><label for="%s">%s</label><div>%s%s</div></div>',
		$attrs,
		esc_attr( $id ),
		esc_html( $label ),
		$control,
		$help ? '<p class="fc-help">' . wp_kses( $help, array( 'code' => array(), 'a' => array( 'href' => array() ) ) ) . '</p>' : ''
	);
	echo wp_kses( $html, FAIRCONSENT_PANEL_HTML );
}

function fairconsent_field( string $name, string $label, string $type = 'text', string $attrs = '', string $help = '', string $row = '' ): void {
	fairconsent_row( "cc-$name", $label, sprintf( '<input id="cc-%1$s" name="fairconsent_settings[%1$s]" type="%2$s" value="%3$s" %4$s>', esc_attr( $name ), esc_attr( $type ), esc_attr( fairconsent_settings()[ $name ] ), $attrs ), $help, $row );
}

function fairconsent_options( array $options, string $selected ): string {
	$html = '';
	foreach ( $options as $value => $text ) {
		$html .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $selected, (string) $value, false ), esc_html( $text ) );
	}
	return $html;
}

function fairconsent_choose( string $name, string $label, array $options, string $help = '' ): void {
	fairconsent_row( "cc-$name", $label, sprintf( '<select id="cc-%1$s" name="fairconsent_settings[%1$s]">%2$s</select>', esc_attr( $name ), fairconsent_options( $options, (string) fairconsent_settings()[ $name ] ) ), $help );
}

/** Pulsante che invia uno dei moduli in fondo alla pagina: dentro il modulo principale non se ne può annidare un altro. */
function fairconsent_action_button( string $action, string $label, string $class = 'button' ): string {
	return sprintf( '<button type="submit" class="%s" form="%s">%s</button>', esc_attr( $class ), esc_attr( $action ), esc_html( $label ) );
}

function fairconsent_admin_page(): void {
	$warnings = fairconsent_warnings();
	$todo     = array_filter( $warnings, function ( $w ) {
		return 'todo' === $w[0];
	} );
	$tabs = array(
		'panoramica' => array( 'Panoramica', 'dashicons-dashboard' ),
		'banner'     => array( 'Banner', 'dashicons-welcome-widgets-menus' ),
		'servizi'    => array( 'Servizi', 'dashicons-admin-plugins' ),
		'documenti'  => array( 'Documenti', 'dashicons-media-text' ),
		'registro'   => array( 'Registro consensi', 'dashicons-list-view' ),
		'versioni'   => array( 'Versioni', 'dashicons-backup' ),
	);
	?>
	<div class="wrap fc">
		<h1><img src="<?php echo esc_url( plugins_url( 'assets/icon.svg', FAIRCONSENT_FILE ) ); ?>" alt="" width="32" height="32"> FairConsent</h1>
		<hr class="wp-header-end">
		<div class="fc-shell">
			<nav class="fc-nav" aria-label="Sezioni di FairConsent">
				<?php foreach ( $tabs as $id => $tab ) : ?>
					<a href="#fc-<?php echo esc_attr( $id ); ?>"><span class="dashicons <?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[0] ); ?>
						<?php if ( 'panoramica' === $id && $todo ) : ?>
							<span class="fc-count" aria-label="<?php echo esc_attr( count( $todo ) . ' da completare' ); ?>"><?php echo count( $todo ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="fc-main">
				<?php fairconsent_tab_overview( $warnings, count( $todo ) ); ?>
				<form id="fairconsent-form" method="post" action="options.php">
					<?php
					settings_fields( 'fairconsent' );
					fairconsent_tab_banner();
					fairconsent_tab_services();
					fairconsent_tab_documents();
					fairconsent_tab_log();
					?>
					<div class="fc-save"><button class="button button-primary button-large">Salva modifiche</button><span role="status"></span></div>
				</form>
				<?php fairconsent_tab_versions(); ?>
			</div>
		</div>
		<?php
		foreach ( array( 'fairconsent_export', 'fairconsent_reset_detected', 'fairconsent_create_policy', 'fairconsent_create_privacy' ) as $action ) {
			printf( '<form class="fc-action" id="%1$s" method="post" action="%2$s"><input type="hidden" name="action" value="%1$s">', esc_attr( $action ), esc_url( admin_url( 'admin-post.php' ) ) );
			wp_nonce_field( $action, '_wpnonce', false );
			echo '</form>';
		}
		?>
	</div>
	<?php
}

function fairconsent_tab_overview( array $warnings, int $todo ): void {
	$services = fairconsent_active_services();
	$forms    = (array) get_option( 'fairconsent_fields', array() );
	$date     = wp_date( 'j F Y', strtotime( FAIRCONSENT_LAW_CHECKED ) );
	$link     = function ( $url ) {
		return $url ? '<a href="' . esc_url( $url ) . '">Pubblicata</a>' : 'Da creare';
	};
	$facts    = array(
		'Banner'                  => fairconsent_banner_hidden() ? 'Nascosto, nessun consenso da chiedere' : 'Visibile alla prima visita',
		'Servizi sul sito'        => $services ? esc_html( implode( ', ', wp_list_pluck( $services, 'name' ) ) ) : 'Nessuno rilevato',
		'Moduli sul sito'         => $forms ? esc_html( fairconsent_page_list( array_keys( $forms ) ) ) : 'Nessuno trovato',
		'Cookie policy'           => $link( fairconsent_policy_url() ),
		'Privacy policy'          => $link( get_privacy_policy_url() ),
		'Revisione del consenso'  => (string) fairconsent_sync_revision(),
		'Cache'                   => 'Si svuota da sola con WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache e WP Fastest Cache. Quella di hosting o CDN va svuotata a mano.',
		'Norme verificate il'     => esc_html( $date ),
		'Versione del plugin'     => esc_html( FAIRCONSENT_VERSION ),
	);
	?>
	<section data-tab="panoramica" class="fc-overview">
		<div>
			<div class="fc-scan" data-urls="<?php echo esc_attr( wp_json_encode( fairconsent_scan_urls() ) ); ?>">
				<button type="button" class="button button-primary" disabled>Scansiona il sito</button>
				<p class="fc-help">Apre da sola la home, le pagine e gli ultimi contenuti, e cerca servizi, domini esterni e moduli da descrivere nelle policy. Non invia moduli. Tieni aperta questa scheda fino alla fine.</p>
				<p role="status"></p>
			</div>
			<h2><?php echo esc_html( $todo ? ( 1 === $todo ? 'Una cosa da completare' : "$todo cose da completare" ) : 'La configurazione è completa' ); ?></h2>
			<?php if ( ! $warnings ) : ?>
				<p>Non c'è nulla da segnalare. Ricontrolla qui quando aggiungi al sito un nuovo servizio.</p>
			<?php endif; ?>
			<ul class="fc-list">
				<?php foreach ( $warnings as list( $type, $title, $text, $tab, $action ) ) : ?>
					<li class="fc-<?php echo esc_attr( $type ); ?>">
						<span class="dashicons <?php echo 'todo' === $type ? 'dashicons-warning' : 'dashicons-info-outline'; ?>" aria-hidden="true"></span>
						<div><strong><?php echo esc_html( $title ); ?></strong><p><span class="screen-reader-text"><?php echo 'todo' === $type ? 'Da completare.' : 'Da valutare.'; ?></span> <?php echo esc_html( $text ); ?></p></div>
						<?php echo wp_kses( $action ? fairconsent_action_button( $action, 'Crea e pubblica' ) : '<a class="button" href="#fc-' . esc_attr( $tab ) . '" aria-label="' . esc_attr( "Apri: $title" ) . '">Apri</a>', FAIRCONSENT_PANEL_HTML ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<dl class="fc-facts">
			<?php foreach ( $facts as $name => $value ) : ?>
				<div><dt><?php echo esc_html( $name ); ?></dt><dd><?php echo wp_kses( $value, FAIRCONSENT_PANEL_HTML ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php
}

function fairconsent_tab_banner(): void {
	$s     = fairconsent_settings();
	$site  = (array) get_option( 'fairconsent_site_colors', array() );
	$found = '';
	foreach ( array( 'accent' => 'pulsanti', 'bg' => 'sfondo', 'fg' => 'testo' ) as $key => $label ) {
		if ( isset( $site[ $key ] ) ) {
			$found .= sprintf( '<span class="fc-swatch"><i style="background:%s"></i>%s</span>', esc_attr( $site[ $key ] ), esc_html( $label ) );
		}
	}
	?>
	<section data-tab="banner">
		<h2>Banner</h2>
		<p>Accetta, Rifiuta, Personalizza e la X hanno sempre lo stesso stile, e il testo resta leggibile con qualunque colore: lo chiede il Garante.</p>
		<div class="fc-design">
			<div>
				<?php
				fairconsent_choose( 'show', 'Mostra il banner', array( 'auto' => 'Solo quando serve', 'always' => 'Sempre, alla prima visita' ) );
				fairconsent_choose( 'layout', 'Posizione', array( 'box' => 'Riquadro in basso al centro', 'bar' => 'Barra a tutta larghezza', 'corner' => 'Riquadro nell\'angolo', 'center' => 'Al centro dello schermo' ) );
				fairconsent_choose( 'position', 'Lato', array( 'left' => 'Sinistra', 'right' => 'Destra' ), 'Vale per la linguetta con il biscotto, che compare dopo la scelta, e per il riquadro nell\'angolo.' );
				fairconsent_choose( 'colors', 'Colori', array( 'auto' => 'Come il sito', 'manual' => 'Scelti da me' ) );
				?>
				<div class="fc-row" data-when="colors=auto"><span>Colori letti dal sito</span><div><?php echo wp_kses( $found ? $found : 'Si leggono quando visiti la home da amministratore.', FAIRCONSENT_PANEL_HTML ); ?></div></div>
				<?php
				fairconsent_field( 'accent', 'Pulsanti', 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_field( 'bg', 'Sfondo', 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_field( 'fg', 'Testo', 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_choose( 'corners', 'Angoli dei pulsanti', array( 'auto' => 'Come i pulsanti del sito', 'manual' => 'Scelti da me' ) );
				fairconsent_field( 'radius', 'Arrotondamento (px)', 'number', 'min="0" max="50"', '', 'data-when="corners=manual"' );
				?>
				<div class="fc-row"><span>Carattere</span><div><label class="fc-check"><input type="checkbox" name="fairconsent_settings[font]" value="1" <?php checked( $s['font'] ); ?>> Usa il carattere del sito</label></div></div>
			</div>
			<div class="fc-preview" data-home="<?php echo esc_url( home_url( '/' ) ); ?>">
				<div class="fc-preview-bar"><strong>Anteprima, prima di salvare</strong>
					<span class="button-group"><button type="button" class="button active" data-width="1200" aria-pressed="true">Computer</button><button type="button" class="button" data-width="375" aria-pressed="false">Telefono</button></span></div>
				<div class="fc-stage"><iframe title="Anteprima del banner sulla home"></iframe></div>
			</div>
		</div>
	</section>
	<?php
}

function fairconsent_services_table( array $rows, string $caption ): void {
	$s        = fairconsent_settings();
	$detected = (array) get_option( 'fairconsent_detected', array() );
	$labels   = array_map( 'current', fairconsent_strings( 'it' )['cats'] ) + array( 'statistics marketing' => 'Statistiche + Marketing' );
	echo '<table class="widefat striped fc-table"><caption class="screen-reader-text">' . esc_html( $caption ) . '</caption><thead><tr><th scope="col">Servizio</th><th scope="col">Rilevato</th><th scope="col">Segnato a mano</th><th scope="col">Categoria</th></tr></thead><tbody>';
	foreach ( $rows as $key => $row ) {
		printf(
			'<tr><th scope="row">%1$s<small>%2$s</small></th><td>%3$s</td><td><input type="checkbox" name="fairconsent_settings[declared][]" value="%4$s" aria-label="%5$s" %6$s></td><td><select name="fairconsent_settings[categories][%4$s]" aria-label="%7$s">%8$s</select></td></tr>',
			esc_html( $row[0] ),
			esc_html( $row[1] ),
			in_array( $key, $detected, true ) ? 'Sì' : 'No',
			esc_attr( $key ),
			esc_attr( $row[0] . ' segnato a mano' ),
			checked( in_array( $key, $s['declared'], true ), true, false ),
			esc_attr( 'Categoria di ' . $row[0] ),
			wp_kses( fairconsent_options( $labels, $s['categories'][ $key ] ?? $row[2] ), FAIRCONSENT_PANEL_HTML )
		);
	}
	echo '</tbody></table>';
}

function fairconsent_hosts_table(): void {
	$hosts = fairconsent_listed_hosts();
	if ( ! $hosts ) {
		echo '<p class="fc-empty">Nessun dominio sconosciuto finora.</p>';
		return;
	}
	$chosen  = fairconsent_settings()['hosts'];
	$options = array( '' => 'Da valutare', 'necessary' => 'È necessario', 'external' => 'Blocca: Contenuti esterni', 'statistics' => 'Blocca: Statistiche', 'marketing' => 'Blocca: Marketing' );
	echo '<p>Il sito carica script, riquadri o fogli di stile da questi domini, che FairConsent non riconosce. Finché non scegli, partono senza consenso. «È necessario» vale solo per ciò che serve al servizio chiesto dal visitatore, per esempio il pagamento.</p>';
	echo '<table class="widefat striped fc-table"><caption class="screen-reader-text">Domini esterni</caption><thead><tr><th scope="col">Dominio</th><th scope="col">Scelta</th></tr></thead><tbody>';
	foreach ( $hosts as $host ) {
		printf( '<tr><th scope="row">%1$s</th><td><select name="fairconsent_settings[hosts][%1$s]" aria-label="%2$s">%3$s</select></td></tr>', esc_attr( $host ), esc_attr( "Scelta per $host" ), wp_kses( fairconsent_options( $options, $chosen[ $host ] ?? '' ), FAIRCONSENT_PANEL_HTML ) );
	}
	echo '</tbody></table>';
}

function fairconsent_tab_services(): void {
	$catalogue = fairconsent_catalogue();
	$present   = array_intersect_key( $catalogue, fairconsent_active_services() );
	?>
	<section data-tab="servizi">
		<h2>Servizi</h2>
		<p>I servizi si rilevano da soli quando una pagina viene visitata. Dopo l'installazione premi «Scansiona il sito» nella Panoramica: così si trovano anche video e mappe caricati dai page builder.</p>
		<h3>Presenti sul sito</h3>
		<?php
		if ( $present ) {
			fairconsent_services_table( $present, 'Servizi presenti sul sito' );
		} else {
			echo '<p class="fc-empty">Nessun servizio rilevato finora.</p>';
		}
		?>
		<p><?php echo wp_kses( fairconsent_action_button( 'fairconsent_reset_detected', 'Azzera servizi rilevati' ), FAIRCONSENT_PANEL_HTML ); ?></p>
		<details>
			<summary>Altri servizi riconosciuti (<?php echo count( $catalogue ) - count( $present ); ?>)</summary>
			<p>Spunta «Segnato a mano» per quelli che usi ma non risultano, per esempio dentro Tag Manager. Un servizio nuovo che richiede il consenso fa ricomparire il banner a tutti.</p>
			<?php fairconsent_services_table( array_diff_key( $catalogue, $present ), 'Altri servizi riconosciuti' ); ?>
		</details>
		<h3>Domini esterni</h3>
		<?php fairconsent_hosts_table(); ?>
		<h3><label for="cc-custom">Servizi non in elenco</label></h3>
		<p>Uno per riga: <code>parte dell'indirizzo | nome | external, statistics o marketing | link privacy | cookie separati da virgola</code></p>
		<textarea id="cc-custom" name="fairconsent_settings[custom]" rows="4" class="large-text code"><?php echo esc_textarea( fairconsent_settings()['custom'] ); ?></textarea>
	</section>
	<?php
}

function fairconsent_tab_documents(): void {
	$s          = fairconsent_settings();
	$activities = fairconsent_activities();
	$unknown    = array_diff( fairconsent_active_plugin_folders(), array_keys( fairconsent_known_plugins() ) );
	?>
	<section data-tab="documenti">
		<h2>Documenti</h2>
		<p>Cookie policy e privacy policy si compongono da sole con questi dati, i plugin attivi e i servizi rilevati.</p>
		<h3>Titolare del trattamento</h3>
		<?php
		fairconsent_field( 'owner_name', 'Nome o ragione sociale' );
		fairconsent_field( 'owner_address', 'Indirizzo' );
		fairconsent_field( 'owner_email', 'Email', 'email' );
		fairconsent_field( 'dpo', 'DPO, se nominato' );
		echo '<h3>Pagine</h3>';
		$pages  = wp_dropdown_pages( array( 'echo' => 0, 'name' => 'fairconsent_settings[policy_page]', 'id' => 'cc-policy', 'selected' => (int) $s['policy_page'], 'show_option_none' => 'Nessuna', 'option_none_value' => 0 ) );
		$create = fairconsent_policy_url() ? '' : ' ' . fairconsent_action_button( 'fairconsent_create_policy', 'Crea e pubblica' );
		fairconsent_row( 'cc-policy', 'Cookie policy', $pages . $create, 'La pagina deve contenere <code>[fairconsent_cookie_policy]</code>.' );
		$privacy = get_privacy_policy_url();
		?>
		<div class="fc-row"><span>Privacy policy</span><div>
			<?php echo wp_kses( $privacy ? '<a href="' . esc_url( $privacy ) . '">Apri la pagina</a>' : fairconsent_action_button( 'fairconsent_create_privacy', 'Crea e pubblica' ), FAIRCONSENT_PANEL_HTML ); ?>
			<p class="fc-help">Si aggiorna da sola se contiene <code>[fairconsent_privacy_policy]</code>. La pagina si sceglie in <a href="<?php echo esc_url( admin_url( 'options-privacy.php' ) ); ?>">Impostazioni &gt; Privacy</a>.</p></div></div>
		<?php fairconsent_choose( 'footer_links', 'Riga di link in fondo alla pagina', array( 'all' => 'Policy e preferenze', 'review' => 'Solo le preferenze', 'off' => 'Nessuna riga' ), 'Con «Solo le preferenze» o «Nessuna riga» i link alle policy devono essere già nel footer del sito; il link alle preferenze si aggiunge con <code>[fairconsent_preferences text="Preferenze cookie"]</code> o con un link normale all\'indirizzo <code>#fairconsent</code>.' ); ?>
		<h3>Moduli del sito</h3>
		<?php fairconsent_choose( 'privacy_box', 'Casella «Ho letto la privacy policy»', array( 'auto' => 'Aggiungi dove manca', 'off' => 'Segnala soltanto' ), 'Obbligatoria per inviare. Riguarda i moduli con email, telefono o messaggio, esclusi commenti, accesso e acquisto. È una presa visione, non un consenso: per newsletter e marketing serve una casella a parte.' ); ?>
		<h3>Attività descritte nella privacy policy</h3>
		<p>I moduli e i dati che chiedono si riconoscono con «Scansiona il sito», nella Panoramica, o quando visiti da amministratore le pagine che li contengono: si leggono le etichette dei campi, mai ciò che viene scritto. Correggi qui ciò che non si può rilevare.</p>
		<?php
		foreach ( FAIRCONSENT_ACTIVITIES as $key => $label ) {
			$status = isset( $activities[ $key ] ) ? trim( 'Inclusa. ' . implode( ', ', $activities[ $key ]['tools'] ) ) : 'Non inclusa.';
			if ( isset( $activities[ $key ]['data'] ) ) {
				$status .= ' Dati trovati: ' . fairconsent_fields_text( $activities[ $key ]['data'], true );
			}
			fairconsent_row( "cc-act-$key", $label, sprintf( '<select id="cc-act-%1$s" name="fairconsent_settings[activities][%1$s]">%2$s</select> <span class="fc-status">%3$s</span>', esc_attr( $key ), fairconsent_options( array( '' => 'Automatico', 'yes' => 'Presente', 'no' => 'Assente' ), $s['activities'][ $key ] ?? '' ), esc_html( $status ) ) );
		}
		fairconsent_field( 'hosting', 'Fornitore di hosting' );
		fairconsent_field( 'forms_retention', 'Conserva le richieste per (mesi)', 'number', 'min="1" max="120"', 'Deve corrispondere a ciò che fai davvero.' );
		fairconsent_row( 'cc-extra', 'Altri trattamenti', '<textarea id="cc-extra" name="fairconsent_settings[privacy_extra]" rows="4" class="large-text">' . esc_textarea( $s['privacy_extra'] ) . '</textarea>', 'Testo libero, uguale in tutte le lingue.' );
		if ( $unknown ) :
			?>
			<p class="fc-empty">Plugin attivi non riconosciuti: <strong><?php echo esc_html( implode( ', ', $unknown ) ); ?></strong>. Se raccolgono dati personali, descrivili in «Altri trattamenti». La <a href="<?php echo esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ); ?>">guida di WordPress</a> raccoglie i testi suggeriti da alcuni di loro.</p>
		<?php endif; ?>
	</section>
	<?php
}

function fairconsent_tab_log(): void {
	global $wpdb;
	$total  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', fairconsent_table() ) );
	$recent = $wpdb->get_results( $wpdb->prepare( 'SELECT choice, COUNT(*) AS n FROM %i WHERE created_at >= %s GROUP BY choice', fairconsent_table(), gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ), OBJECT_K );
	$n      = function ( ...$choices ) use ( $recent ) {
		return number_format_i18n( array_sum( array_map( function ( $c ) use ( $recent ) {
			return isset( $recent[ $c ] ) ? (int) $recent[ $c ]->n : 0;
		}, $choices ) ) );
	};
	?>
	<section data-tab="registro">
		<h2>Registro consensi</h2>
		<p>È la prova delle scelte dei visitatori. Contiene un codice casuale, la data e la scelta fatta, mai l'indirizzo IP.</p>
		<h3>Scelte degli ultimi 30 giorni</h3>
		<dl class="fc-numbers">
			<div><dt>Accettano tutto</dt><dd><?php echo esc_html( $n( 'accept_all' ) ); ?></dd></div>
			<div><dt>Rifiutano o chiudono</dt><dd><?php echo esc_html( $n( 'reject_all', 'close' ) ); ?></dd></div>
			<div><dt>Scelgono in parte</dt><dd><?php echo esc_html( $n( 'custom', 'embed' ) ); ?></dd></div>
			<div><dt>Totale nel registro</dt><dd><?php echo esc_html( number_format_i18n( $total ) ); ?></dd></div>
		</dl>
		<p><?php echo wp_kses( fairconsent_action_button( 'fairconsent_export', 'Esporta registro (CSV)' ), FAIRCONSENT_PANEL_HTML ); ?></p>
		<h3>Conservazione</h3>
		<?php fairconsent_field( 'retention', 'Conserva i consensi per (mesi)', 'number', 'min="6" max="120"', 'I più vecchi si eliminano da soli ogni giorno.' ); ?>
		<div class="fc-row"><span>Disinstallazione</span><div><label class="fc-check"><input type="checkbox" name="fairconsent_settings[purge]" value="1" <?php checked( fairconsent_settings()['purge'] ); ?>> Elimina anche registro e impostazioni</label><p class="fc-help">Perderesti la prova dei consensi: esporta prima il registro.</p></div></div>
	</section>
	<?php
}

function fairconsent_tab_versions(): void {
	echo '<section data-tab="versioni"><h2>Versioni</h2>' . wp_kses_post( fairconsent_changelog_html( file_get_contents( dirname( FAIRCONSENT_FILE ) . '/CHANGELOG.md' ) ) ) . '</section>';
}
