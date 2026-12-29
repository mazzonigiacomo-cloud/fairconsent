<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'FairConsent', 'FairConsent', 'manage_options', 'fairconsent', 'fairconsent_admin_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'fairconsent', 'fairconsent_settings', array( 'type' => 'array', 'sanitize_callback' => 'fairconsent_sanitize' ) );
} );
add_filter( 'plugin_action_links_' . plugin_basename( FAIRCONSENT_FILE ), function ( $links ) {
	return array_merge( array( '<a href="' . esc_url( admin_url( 'options-general.php?page=fairconsent' ) ) . '">Impostazioni</a>' ), $links );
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
	$color      = function ( $name, $default ) use ( $in ) {
		return is_string( $in[ $name ] ?? null ) && preg_match( '/^#[0-9a-f]{6}\z/i', $in[ $name ] ) ? strtolower( $in[ $name ] ) : $default;
	};
	return array(
		'owner_name'    => $text( 'owner_name' ),
		'owner_address' => $text( 'owner_address' ),
		'owner_email'   => sanitize_email( $in['owner_email'] ?? '' ),
		'dpo'           => $text( 'dpo' ),
		'hosting'       => $text( 'hosting' ),
		'activities'    => array_intersect_key( array_intersect( (array) ( $in['activities'] ?? array() ), array( 'yes', 'no' ) ), FAIRCONSENT_ACTIVITIES ),
		'forms_retention' => min( 120, max( 1, absint( $in['forms_retention'] ?? 12 ) ) ),
		'privacy_extra' => sanitize_textarea_field( $in['privacy_extra'] ?? '' ),
		'show'          => 'always' === ( $in['show'] ?? '' ) ? 'always' : 'auto',
		'colors'        => 'manual' === ( $in['colors'] ?? '' ) ? 'manual' : 'auto',
		'accent'        => $color( 'accent', '#1f2937' ),
		'bg'            => $color( 'bg', '#ffffff' ),
		'fg'            => $color( 'fg', '#1a1a1a' ),
		'radius'        => min( 30, absint( $in['radius'] ?? 6 ) ),
		'layout'        => in_array( $in['layout'] ?? '', array( 'box', 'bar', 'corner', 'center' ), true ) ? $in['layout'] : 'box',
		'font'          => empty( $in['font'] ) ? 0 : 1,
		'position'      => 'right' === ( $in['position'] ?? '' ) ? 'right' : 'left',
		'policy_page'   => absint( $in['policy_page'] ?? 0 ),
		'retention'     => min( 120, max( 6, absint( $in['retention'] ?? 24 ) ) ),
		'declared'      => array_values( array_intersect( (array) ( $in['declared'] ?? array() ), array_keys( $catalogue ) ) ),
		'categories'    => $categories,
		'custom'        => sanitize_textarea_field( $in['custom'] ?? '' ),
		'purge'         => empty( $in['purge'] ) ? 0 : 1,
	);
}

function fairconsent_admin_guard( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Non autorizzato.', 403 );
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
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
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
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
	exit;
}

function fairconsent_reset_detected(): void {
	fairconsent_admin_guard( 'fairconsent_reset_detected' );
	delete_option( 'fairconsent_detected' );
	wp_safe_redirect( admin_url( 'options-general.php?page=fairconsent' ) );
	exit;
}

function fairconsent_admin_action( string $action, string $label ): void {
	printf(
		'<form method="post" action="%s" style="display:inline-block;margin-right:8px"><input type="hidden" name="action" value="%s">%s<button class="button">%s</button></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		esc_attr( $action ),
		wp_nonce_field( $action, '_wpnonce', true, false ),
		esc_html( $label )
	);
}

/** Vero se il banner resta nascosto perché nessun servizio presente richiede un consenso. */
function fairconsent_banner_hidden(): bool {
	return 'auto' === fairconsent_settings()['show'] && ! array_diff( wp_list_pluck( fairconsent_active_services(), 'category' ), array( 'necessary' ) );
}

/** Cosa manca o richiede attenzione su questo sito. */
function fairconsent_warnings(): array {
	$s      = fairconsent_settings();
	$active = fairconsent_active_services();
	$out    = array();
	if ( ! fairconsent_policy_url() ) {
		$out[] = 'Manca la pagina della cookie policy: creala o selezionala.';
	}
	if ( ! get_privacy_policy_url() ) {
		$out[] = 'Manca la privacy policy: creala qui sotto o impostala in Impostazioni > Privacy.';
	} elseif ( ! has_shortcode( (string) get_post_field( 'post_content', (int) get_option( 'wp_page_for_privacy_policy' ) ), 'fairconsent_privacy_policy' ) ) {
		$out[] = 'La privacy policy attuale non si aggiorna da sola. Per renderla automatica inserisci [fairconsent_privacy_policy] nella pagina al posto del testo.';
	}
	if ( ! $s['owner_name'] || ! $s['owner_address'] || ! $s['owner_email'] ) {
		$out[] = 'Completa i dati del titolare: compaiono nella cookie policy e nella privacy policy.';
	}
	if ( isset( $active['adsense'] ) ) {
		$out[] = 'Il sito usa AdSense: Google richiede un banner certificato (TCF) e questo plugin non lo è.';
	}
	if ( isset( $active['recaptcha'] ) && 'necessary' !== $active['recaptcha']['category'] ) {
		$out[] = 'Hai scelto di bloccare reCAPTCHA fino al consenso: chi rifiuta potrebbe non riuscire a inviare i moduli.';
	}
	if ( isset( $active['gtm'] ) ) {
		$out[] = 'Il sito usa Google Tag Manager: segna qui sotto i servizi che contiene, perché non si possono rilevare da soli.';
	}
	if ( isset( $active['recaptcha'] ) && 'necessary' === $active['recaptcha']['category'] ) {
		$out[] = 'reCAPTCHA parte senza consenso, così i moduli funzionano per tutti. È una scelta contestabile, perché invia dati a Google: se vuoi la massima prudenza passa a un honeypot, oppure sposta reCAPTCHA in «Contenuti esterni».';
	}
	foreach ( $active as $key => $service ) {
		if ( 'recaptcha' !== $key && 'necessary' === $service['category'] ) {
			$out[] = $service['name'] . ' è impostato come necessario e parte senza consenso: assicurati di poterlo giustificare.';
		}
	}
	return $out;
}

function fairconsent_admin_page(): void {
	global $wpdb;
	$s        = fairconsent_settings();
	$labels   = array_map( 'current', fairconsent_strings( 'it' )['cats'] ) + array( 'statistics marketing' => 'Statistiche + Marketing' );
	$detected = (array) get_option( 'fairconsent_detected', array() );
	$count    = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . fairconsent_table() );
	$field    = function ( $name, $label, $type = 'text', $attrs = '' ) use ( $s ) {
		printf( '<tr><th scope="row"><label for="cc-%1$s">%2$s</label></th><td><input id="cc-%1$s" name="fairconsent_settings[%1$s]" type="%3$s" value="%4$s" %5$s></td></tr>', esc_attr( $name ), esc_html( $label ), esc_attr( $type ), esc_attr( $s[ $name ] ), $attrs );
	};
	$choose     = function ( $name, $label, $options ) use ( $s ) {
		printf( '<tr><th scope="row"><label for="cc-%1$s">%2$s</label></th><td><select id="cc-%1$s" name="fairconsent_settings[%1$s]">', esc_attr( $name ), esc_html( $label ) );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $s[ $name ], $value, false ), esc_html( $text ) );
		}
		echo '</select></td></tr>';
	};
	$activities = fairconsent_activities();
	$unknown    = array_diff( fairconsent_active_plugin_folders(), array_keys( fairconsent_known_plugins() ) );
	?>
	<div class="wrap">
		<h1>FairConsent <?php echo esc_html( FAIRCONSENT_VERSION ); ?></h1>
		<p>Norme verificate per questa versione il <strong><?php echo esc_html( wp_date( 'j F Y', strtotime( FAIRCONSENT_LAW_CHECKED ) ) ); ?></strong>.
			Revisione del consenso: <strong><?php echo (int) fairconsent_sync_revision(); ?></strong>. Consensi registrati: <strong><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>.</p>
		<?php if ( fairconsent_banner_hidden() ) : ?>
			<div class="notice notice-info inline"><p><strong>Il banner è nascosto ai visitatori:</strong> finora non è stato rilevato nessun servizio che richieda il consenso. Non è un errore. Se il sito è nuovo, visita da amministratore le pagine principali; per mostrarlo comunque scegli «Sempre» in «Mostra il banner».</p></div>
		<?php endif; ?>
		<?php foreach ( fairconsent_warnings() as $warning ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $warning ); ?></p></div>
		<?php endforeach; ?>
		<p>
			<?php
			fairconsent_admin_action( 'fairconsent_export', 'Esporta registro (CSV)' );
			fairconsent_admin_action( 'fairconsent_reset_detected', 'Azzera servizi rilevati' );
			if ( ! fairconsent_policy_url() ) {
				fairconsent_admin_action( 'fairconsent_create_policy', 'Crea e pubblica la cookie policy' );
			}
			if ( ! get_privacy_policy_url() ) {
				fairconsent_admin_action( 'fairconsent_create_privacy', 'Crea e pubblica la privacy policy' );
			}
			?>
		</p>
		<form id="fairconsent-form" method="post" action="options.php">
			<?php settings_fields( 'fairconsent' ); ?>
			<h2>Titolare del trattamento</h2>
			<table class="form-table">
				<?php
				$field( 'owner_name', 'Nome o ragione sociale', 'text', 'class="regular-text"' );
				$field( 'owner_address', 'Indirizzo', 'text', 'class="regular-text"' );
				$field( 'owner_email', 'Email', 'email', 'class="regular-text"' );
				$field( 'dpo', 'DPO (se nominato)', 'text', 'class="regular-text"' );
				?>
			</table>
			<h2>Aspetto del banner</h2>
			<p>Accetta, Rifiuta, Personalizza e la X hanno sempre lo stesso stile e il testo resta leggibile con qualunque colore: lo chiede il Garante.</p>
			<table class="form-table">
				<?php
				$choose( 'show', 'Mostra il banner', array( 'auto' => 'Solo quando serve un consenso', 'always' => 'Sempre, alla prima visita' ) );
				$choose( 'colors', 'Colori', array( 'auto' => 'Automatici, presi dal sito', 'manual' => 'Scelti da me' ) );
				$field( 'accent', 'Pulsanti', 'color', 'data-cc-color' );
				$field( 'bg', 'Sfondo', 'color', 'data-cc-color' );
				$field( 'fg', 'Testo', 'color', 'data-cc-color' );
				$choose( 'layout', 'Posizione', array( 'box' => 'Riquadro in basso al centro', 'bar' => 'Barra a tutta larghezza', 'corner' => 'Riquadro nell\'angolo', 'center' => 'Al centro dello schermo' ) );
				$choose( 'position', 'Lato dell\'angolo e del pulsante «Cookie»', array( 'left' => 'Sinistra', 'right' => 'Destra' ) );
				$field( 'radius', 'Angoli arrotondati (px)', 'number', 'min="0" max="30"' );
				?>
				<tr><th scope="row">Carattere</th><td><label><input type="checkbox" name="fairconsent_settings[font]" value="1" <?php checked( $s['font'] ); ?>> Usa il carattere del sito</label></td></tr>
			</table>
			<h3>Anteprima sulla home, prima di salvare</h3>
			<iframe id="cc-preview" title="Anteprima del banner" style="width:100%;max-width:1100px;height:560px;border:1px solid #767676;background:#fff"></iframe>
			<script>
			( function () {
				var form = document.getElementById( 'fairconsent-form' ), frame = document.getElementById( 'cc-preview' ), timer;
				var names = [ 'colors', 'accent', 'bg', 'fg', 'layout', 'position', 'radius', 'font' ];
				function field( name ) { return form.elements[ 'fairconsent_settings[' + name + ']' ]; }
				function show() {
					var url = new URL( <?php echo wp_json_encode( home_url( '/' ) ); ?> );
					url.searchParams.set( 'fairconsent_preview', '1' );
					names.forEach( function ( n ) {
						url.searchParams.set( 'fairconsent_settings[' + n + ']', field( n ).type === 'checkbox' ? + field( n ).checked : field( n ).value );
					} );
					frame.src = url;
				}
				function toggle() {
					form.querySelectorAll( '[data-cc-color]' ).forEach( function ( i ) { i.closest( 'tr' ).hidden = field( 'colors' ).value === 'auto'; } );
				}
				form.addEventListener( 'input', function ( e ) {
					if ( ! names.some( function ( n ) { return field( n ) === e.target; } ) ) return;
					toggle();
					clearTimeout( timer );
					timer = setTimeout( show, 500 );
				} );
				toggle();
				show();
			} )();
			</script>
			<h2>Privacy policy</h2>
			<p>Si compone da sola in base ai plugin attivi e ai servizi rilevati. Correggi qui ciò che non si può rilevare, per esempio un modulo creato con il tema. I tempi indicati devono corrispondere a quelli che applichi davvero.</p>
			<table class="form-table">
				<?php
				foreach ( FAIRCONSENT_ACTIVITIES as $key => $label ) {
					$choice = $s['activities'][ $key ] ?? '';
					printf( '<tr><th scope="row"><label for="cc-act-%1$s">%2$s</label></th><td><select id="cc-act-%1$s" name="fairconsent_settings[activities][%1$s]"><option value="">Automatico</option><option value="yes" %3$s>Presente</option><option value="no" %4$s>Assente</option></select> %5$s</td></tr>', esc_attr( $key ), esc_html( $label ), selected( $choice, 'yes', false ), selected( $choice, 'no', false ), isset( $activities[ $key ] ) ? esc_html( 'Inclusa. ' . implode( ', ', $activities[ $key ]['tools'] ) ) : 'Non inclusa' );
				}
				$field( 'hosting', 'Fornitore di hosting', 'text', 'class="regular-text"' );
				$field( 'forms_retention', 'Conserva le richieste per (mesi)', 'number', 'min="1" max="120"' );
				?>
				<tr><th scope="row"><label for="cc-extra">Altri trattamenti</label></th><td><textarea id="cc-extra" name="fairconsent_settings[privacy_extra]" rows="4" class="large-text"><?php echo esc_textarea( $s['privacy_extra'] ); ?></textarea>
					<p class="description">Testo libero, uguale in tutte le lingue.</p></td></tr>
			</table>
			<?php if ( $unknown ) : ?>
				<p>Plugin attivi che non riconosco: <strong><?php echo esc_html( implode( ', ', $unknown ) ); ?></strong>. Se raccolgono dati personali, descrivili in «Altri trattamenti». La <a href="<?php echo esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ); ?>">guida di WordPress</a> raccoglie i testi suggeriti da alcuni di loro.</p>
			<?php endif; ?>
			<h2>Pagine e registro</h2>
			<table class="form-table">
				<tr><th scope="row"><label for="cc-policy">Pagina cookie policy</label></th><td>
					<?php wp_dropdown_pages( array( 'name' => 'fairconsent_settings[policy_page]', 'id' => 'cc-policy', 'selected' => (int) $s['policy_page'], 'show_option_none' => 'Nessuna', 'option_none_value' => 0 ) ); ?>
					<p class="description">La pagina deve contenere <code>[fairconsent_cookie_policy]</code>.</p></td></tr>
				<?php $field( 'retention', 'Conserva i consensi per (mesi)', 'number', 'min="6" max="120"' ); ?>
				<tr><th scope="row">Disinstallazione</th><td><label><input type="checkbox" name="fairconsent_settings[purge]" value="1" <?php checked( $s['purge'] ); ?>> Elimina anche registro e impostazioni (perdi la prova dei consensi)</label></td></tr>
			</table>
			<h2>Servizi</h2>
			<p>I servizi si rilevano da soli quando una pagina viene visitata. Dopo l'installazione visita da amministratore le pagine principali: così si trovano anche video e mappe caricati dai page builder. Segna «Presente» per quelli che non risultano, per esempio dentro Tag Manager. Un servizio nuovo fa ricomparire il banner a tutti.</p>
			<table class="widefat striped" style="max-width:900px"><thead><tr><th scope="col">Servizio</th><th scope="col">Rilevato</th><th scope="col">Presente</th><th scope="col">Categoria</th></tr></thead><tbody>
			<?php foreach ( fairconsent_catalogue() as $key => $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row[0] ); ?></td>
					<td><?php echo in_array( $key, $detected, true ) ? 'Sì' : '—'; ?></td>
					<td><input type="checkbox" name="fairconsent_settings[declared][]" value="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $row[0] . ' presente' ); ?>" <?php checked( in_array( $key, $s['declared'], true ) ); ?>></td>
					<td><select name="fairconsent_settings[categories][<?php echo esc_attr( $key ); ?>]" aria-label="<?php echo esc_attr( 'Categoria di ' . $row[0] ); ?>">
						<?php foreach ( $labels as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['categories'][ $key ] ?? $row[2], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
			<h3><label for="cc-custom">Altri servizi da bloccare</label></h3>
			<p>Uno per riga: <code>parte dell'indirizzo | nome | external, statistics o marketing | link privacy | cookie separati da virgola</code></p>
			<textarea id="cc-custom" name="fairconsent_settings[custom]" rows="4" class="large-text code"><?php echo esc_textarea( $s['custom'] ); ?></textarea>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<h2>Storico delle versioni</h2>
		<pre style="white-space:pre-wrap;background:#fff;padding:12px;max-width:900px"><?php echo esc_html( file_get_contents( dirname( FAIRCONSENT_FILE ) . '/CHANGELOG.md' ) ); ?></pre>
	</div>
	<?php
}
