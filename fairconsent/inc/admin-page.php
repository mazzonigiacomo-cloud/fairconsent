<?php
defined( 'ABSPATH' ) || exit;

/** HTML ammesso nei pezzi del pannello composti da altre funzioni: un attributo nuovo va aggiunto qui, altrimenti sparisce. */
const FAIRCONSENT_PANEL_HTML = array(
	'a'        => array( 'class' => true, 'href' => true, 'aria-label' => true ),
	'button'   => array( 'type' => true, 'class' => true, 'form' => true ),
	'code'     => array(),
	'div'      => array( 'class' => true, 'data-*' => true ),
	'i'        => array( 'style' => true ),
	'input'    => array( 'id' => true, 'name' => true, 'type' => true, 'value' => true, 'min' => true, 'max' => true, 'checked' => true, 'disabled' => true, 'aria-label' => true, 'data-*' => true ),
	'label'    => array( 'for' => true, 'class' => true ),
	'option'   => array( 'class' => true, 'value' => true, 'selected' => true ),
	'p'        => array( 'class' => true ),
	'select'   => array( 'id' => true, 'name' => true, 'class' => true ),
	'strong'   => array(),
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

/** Colore di una parte del banner. In automatico il campo è spento, quindi non viene inviato e resta vuoto. */
function fairconsent_part( string $name, string $label ): void {
	$value = fairconsent_settings()[ $name ];
	fairconsent_row(
		"cc-$name",
		$label,
		sprintf(
			'<input id="cc-%1$s" name="fairconsent_settings[%1$s]" type="color" value="%2$s" %3$s> <label class="fc-check"><input type="checkbox" data-auto="%1$s" aria-label="%4$s" %5$s> %6$s</label>',
			esc_attr( $name ),
			esc_attr( $value ? $value : '#000000' ),
			disabled( $value, '', false ),
			esc_attr( sprintf( /* translators: %s: part of the banner */ __( '%s: automatic', 'fairconsent' ), $label ) ),
			checked( $value, '', false ),
			esc_html__( 'Automatic', 'fairconsent' )
		),
		'',
		'data-when="colors=manual"'
	);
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
		'panoramica' => array( __( 'Overview', 'fairconsent' ), 'dashicons-dashboard' ),
		'banner'     => array( 'Banner', 'dashicons-welcome-widgets-menus' ),
		'servizi'    => array( __( 'Services', 'fairconsent' ), 'dashicons-admin-plugins' ),
		'documenti'  => array( __( 'Documents', 'fairconsent' ), 'dashicons-media-text' ),
		'registro'   => array( __( 'Consent log', 'fairconsent' ), 'dashicons-list-view' ),
		'guida'      => array( __( 'Guide', 'fairconsent' ), 'dashicons-book' ),
		'versioni'   => array( __( 'Versions', 'fairconsent' ), 'dashicons-backup' ),
	);
	?>
	<div class="wrap fc">
		<h1><img src="<?php echo esc_url( plugins_url( 'assets/icon.svg', FAIRCONSENT_FILE ) ); ?>" alt="" width="32" height="32"> FairConsent</h1>
		<hr class="wp-header-end">
		<?php settings_errors(); // Fuori da Impostazioni WordPress non mostra da solo l'esito del salvataggio. ?>
		<div class="fc-shell">
			<nav class="fc-nav" aria-label="<?php esc_attr_e( 'FairConsent sections', 'fairconsent' ); ?>">
				<?php foreach ( $tabs as $id => $tab ) : ?>
					<a href="#fc-<?php echo esc_attr( $id ); ?>"><span class="dashicons <?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[0] ); ?>
						<?php if ( 'panoramica' === $id && $todo ) : ?>
							<span class="fc-count" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of things to do */ __( '%d to complete', 'fairconsent' ), count( $todo ) ) ); ?>"><?php echo count( $todo ); ?></span>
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
					<div class="fc-save"><button class="button button-primary button-large"><?php esc_html_e( 'Save changes', 'fairconsent' ); ?></button><span role="status"></span></div>
				</form>
				<?php
				fairconsent_tab_guide();
				fairconsent_tab_versions();
				?>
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

/** Avviso se WordPress ha già trovato una versione più nuova: nessuna richiesta in più a GitHub. */
function fairconsent_update_notice(): string {
	$file    = plugin_basename( FAIRCONSENT_FILE );
	$version = get_site_transient( 'update_plugins' )->response[ $file ]->new_version ?? '';
	if ( ! version_compare( $version, FAIRCONSENT_VERSION, '>' ) ) {
		return '';
	}
	$html = '<strong>' . esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s is available', 'fairconsent' ), $version ) ) . '</strong>';
	if ( current_user_can( 'update_plugins' ) ) {
		$url   = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ), 'upgrade-plugin_' . $file );
		$html .= '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Update now', 'fairconsent' ) . '</a>';
	}
	return '<span class="fc-update">' . $html . '</span>';
}

function fairconsent_tab_overview( array $warnings, int $todo ): void {
	$services = fairconsent_active_services();
	$forms    = (array) get_option( 'fairconsent_fields', array() );
	$date     = wp_date( 'j F Y', strtotime( FAIRCONSENT_LAW_CHECKED ) );
	$link     = function ( $url ) {
		return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Published', 'fairconsent' ) . '</a>' : __( 'To be created', 'fairconsent' );
	};
	$facts    = array(
		__( 'Banner', 'fairconsent' ) => fairconsent_banner_hidden() ? __( 'Hidden, no consent to ask for', 'fairconsent' ) : __( 'Shown on the first visit', 'fairconsent' ),
		__( 'Services in use', 'fairconsent' ) => $services ? esc_html( implode( ', ', wp_list_pluck( $services, 'name' ) ) ) : __( 'None detected', 'fairconsent' ),
		__( 'Forms found', 'fairconsent' ) => $forms ? esc_html( fairconsent_page_list( array_keys( $forms ) ) ) : __( 'None found', 'fairconsent' ),
		'Cookie policy'           => $link( fairconsent_policy_url() ),
		'Privacy policy'          => $link( get_privacy_policy_url() ),
		__( 'Consent revision', 'fairconsent' ) => (string) fairconsent_sync_revision(),
		'Cache'                   => __( 'Cleared automatically with WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache and WP Fastest Cache. Clear hosting or CDN caches yourself.', 'fairconsent' ),
		__( 'Rules last checked on', 'fairconsent' ) => esc_html( $date ),
		__( 'Plugin version', 'fairconsent' ) => esc_html( FAIRCONSENT_VERSION ) . fairconsent_update_notice(),
	);
	?>
	<section data-tab="panoramica" class="fc-overview">
		<div>
			<div class="fc-scan" data-urls="<?php echo esc_attr( wp_json_encode( fairconsent_scan_urls() ) ); ?>">
				<button type="button" class="button button-primary" disabled><?php esc_html_e( 'Scan the site', 'fairconsent' ); ?></button>
				<p class="fc-help"><?php esc_html_e( 'Opens the home page, the pages and the latest content by itself, looking for services, external domains and forms to describe in the policies. It does not submit forms. Keep this tab open until it finishes.', 'fairconsent' ); ?></p>
				<p role="status"></p>
			</div>
			<h2><?php echo esc_html( $todo ? ( sprintf( /* translators: %d: number of things to do */ _n( '%d thing to complete', '%d things to complete', $todo, 'fairconsent' ), $todo ) ) : __( 'Setup is complete', 'fairconsent' ) ); ?></h2>
			<?php if ( ! $warnings ) : ?>
				<p><?php esc_html_e( 'Nothing to report. Check here again when you add a new service to the site.', 'fairconsent' ); ?></p>
			<?php endif; ?>
			<ul class="fc-list">
				<?php foreach ( $warnings as list( $type, $title, $text, $tab, $action ) ) : ?>
					<li class="fc-<?php echo esc_attr( $type ); ?>">
						<span class="dashicons <?php echo 'todo' === $type ? 'dashicons-warning' : 'dashicons-info-outline'; ?>" aria-hidden="true"></span>
						<div><strong><?php echo esc_html( $title ); ?></strong><p><span class="screen-reader-text"><?php echo 'todo' === $type ? esc_html__( 'To do.', 'fairconsent' ) : esc_html__( 'To review.', 'fairconsent' ); ?></span> <?php echo esc_html( $text ); ?></p></div>
						<?php echo wp_kses( $action ? fairconsent_action_button( $action, __( 'Create and publish', 'fairconsent' ) ) : '<a class="button" href="#fc-' . esc_attr( $tab ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: title of the notice */ __( 'Open: %s', 'fairconsent' ), $title ) ) . '">' . esc_html__( 'Open', 'fairconsent' ) . '</a>', FAIRCONSENT_PANEL_HTML ); ?>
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
	foreach ( array( 'accent' => __( 'buttons', 'fairconsent' ), 'bg' => __( 'background', 'fairconsent' ), 'fg' => __( 'text', 'fairconsent' ) ) as $key => $label ) {
		if ( isset( $site[ $key ] ) ) {
			$found .= sprintf( '<span class="fc-swatch"><i style="background:%s"></i>%s</span>', esc_attr( $site[ $key ] ), esc_html( $label ) );
		}
	}
	?>
	<section data-tab="banner">
		<h2>Banner</h2>
		<p><?php esc_html_e( 'Accept, Reject, Customise and the X always share the same style, as the Italian data protection authority asks. If a colour you choose makes something hard to read, a notice tells you.', 'fairconsent' ); ?></p>
		<div class="fc-design">
			<div>
				<?php
				fairconsent_choose( 'show', __( 'Show the banner', 'fairconsent' ), array( 'auto' => __( 'Only when needed', 'fairconsent' ), 'always' => __( 'Always, on the first visit', 'fairconsent' ) ) );
				fairconsent_choose( 'layout', __( 'Position', 'fairconsent' ), array( 'box' => __( 'Box, bottom centre', 'fairconsent' ), 'bar' => __( 'Full-width bar', 'fairconsent' ), 'corner' => __( 'Box in the corner', 'fairconsent' ), 'center' => __( 'Centre of the screen', 'fairconsent' ) ) );
				fairconsent_choose( 'position', __( 'Side', 'fairconsent' ), array( 'left' => __( 'Left', 'fairconsent' ), 'right' => __( 'Right', 'fairconsent' ) ), __( 'Applies to the cookie tab shown after a choice, and to the box in the corner.', 'fairconsent' ) );
				fairconsent_choose( 'colors', __( 'Colours', 'fairconsent' ), array( 'auto' => __( 'Same as the site', 'fairconsent' ), 'manual' => __( 'Chosen by me', 'fairconsent' ) ) );
				?>
				<div class="fc-row" data-when="colors=auto"><span><?php esc_html_e( 'Colours read from the site', 'fairconsent' ); ?></span><div><?php echo wp_kses( $found ? $found : __( 'They are read when you visit the home page as an administrator.', 'fairconsent' ), FAIRCONSENT_PANEL_HTML ); ?></div></div>
				<?php
				fairconsent_field( 'accent', __( 'Buttons', 'fairconsent' ), 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_field( 'bg', __( 'Background', 'fairconsent' ), 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_field( 'fg', __( 'Text', 'fairconsent' ), 'color', '', '', 'data-when="colors=manual"' );
				fairconsent_part( 'c_title', __( 'Title', 'fairconsent' ) );
				fairconsent_part( 'c_link', __( 'Links', 'fairconsent' ) );
				fairconsent_part( 'c_line', __( 'Border and lines', 'fairconsent' ) );
				fairconsent_part( 'c_ink', __( 'Button text', 'fairconsent' ) );
				fairconsent_part( 'c_edge', __( 'Button border', 'fairconsent' ) );
				fairconsent_part( 'c_tab', __( 'Cookie tab', 'fairconsent' ) );
				fairconsent_part( 'c_icon', __( 'Cookie icon', 'fairconsent' ) );
				fairconsent_part( 'c_check', __( 'Preference checkboxes', 'fairconsent' ) );
				fairconsent_choose( 'corners', __( 'Button corners', 'fairconsent' ), array( 'auto' => __( 'Same as the site buttons', 'fairconsent' ), 'manual' => __( 'Chosen by me', 'fairconsent' ) ) );
				fairconsent_field( 'radius', __( 'Rounding (px)', 'fairconsent' ), 'number', 'min="0" max="50"', '', 'data-when="corners=manual"' );
				?>
				<div class="fc-row"><span><?php esc_html_e( 'Font', 'fairconsent' ); ?></span><div><label class="fc-check"><input type="checkbox" name="fairconsent_settings[font]" value="1" <?php checked( $s['font'] ); ?>> <?php esc_html_e( 'Use the site font', 'fairconsent' ); ?></label></div></div>
			</div>
			<div class="fc-preview" data-home="<?php echo esc_url( home_url( '/' ) ); ?>" data-site="<?php echo esc_attr( wp_json_encode( $site ) ); ?>">
				<div class="fc-preview-bar"><strong><?php esc_html_e( 'Preview, before saving', 'fairconsent' ); ?></strong>
					<span class="button-group"><button type="button" class="button active" data-width="1200" aria-pressed="true"><?php esc_html_e( 'Desktop', 'fairconsent' ); ?></button><button type="button" class="button" data-width="375" aria-pressed="false"><?php esc_html_e( 'Phone', 'fairconsent' ); ?></button></span></div>
				<div class="fc-stage"><iframe title="<?php esc_attr_e( 'Banner preview on the home page', 'fairconsent' ); ?>"></iframe></div>
				<p class="fc-colors" role="status"></p>
			</div>
		</div>
	</section>
	<?php
}

function fairconsent_services_table( array $rows, string $caption ): void {
	$s        = fairconsent_settings();
	$detected = (array) get_option( 'fairconsent_detected', array() );
	$labels   = array_map( 'current', fairconsent_strings( fairconsent_lang() )['cats'] ) + array( 'statistics marketing' => __( 'Statistics + Marketing', 'fairconsent' ) );
	echo '<table class="widefat striped fc-table"><caption class="screen-reader-text">' . esc_html( $caption ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Service', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Detected', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Marked by hand', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Category', 'fairconsent' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $key => $row ) {
		printf(
			'<tr><th scope="row">%1$s<small>%2$s</small></th><td>%3$s</td><td><input type="checkbox" name="fairconsent_settings[declared][]" value="%4$s" aria-label="%5$s" %6$s></td><td><select name="fairconsent_settings[categories][%4$s]" aria-label="%7$s">%8$s</select></td></tr>',
			esc_html( $row[0] ),
			esc_html( 'Titolare del sito' === $row[1] ? __( 'Site owner', 'fairconsent' ) : $row[1] ),
			in_array( $key, $detected, true ) ? esc_html__( 'Yes', 'fairconsent' ) : esc_html__( 'No', 'fairconsent' ),
			esc_attr( $key ),
			esc_attr( sprintf( /* translators: %s: service name */ __( '%s marked by hand', 'fairconsent' ), $row[0] ) ),
			checked( in_array( $key, $s['declared'], true ), true, false ),
			esc_attr( sprintf( /* translators: %s: service name */ __( 'Category of %s', 'fairconsent' ), $row[0] ) ),
			wp_kses( fairconsent_options( $labels, $s['categories'][ $key ] ?? $row[2] ), FAIRCONSENT_PANEL_HTML )
		);
	}
	echo '</tbody></table>';
}

function fairconsent_hosts_table(): void {
	$hosts = fairconsent_listed_hosts();
	if ( ! $hosts ) {
		echo '<p class="fc-empty">' . esc_html__( 'No unknown domain so far.', 'fairconsent' ) . '</p>';
		return;
	}
	$chosen  = fairconsent_settings()['hosts'];
	$options = array( '' => __( 'To review', 'fairconsent' ), 'necessary' => __( 'It is necessary', 'fairconsent' ), 'external' => __( 'Block: External content', 'fairconsent' ), 'statistics' => __( 'Block: Statistics', 'fairconsent' ), 'marketing' => __( 'Block: Marketing', 'fairconsent' ) );
	echo '<p>' . esc_html__( 'The site loads scripts, frames, style sheets or data from these domains, which FairConsent does not recognise. Until you choose, they run without consent. “It is necessary” is only for what the service requested by the visitor needs, such as payment.', 'fairconsent' ) . '</p>';
	echo '<table class="widefat striped fc-table"><caption class="screen-reader-text">' . esc_html__( 'External domains', 'fairconsent' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Domain', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Choice', 'fairconsent' ) . '</th></tr></thead><tbody>';
	foreach ( $hosts as $host ) {
		printf( '<tr><th scope="row">%1$s</th><td><select name="fairconsent_settings[hosts][%1$s]" aria-label="%2$s">%3$s</select></td></tr>', esc_attr( $host ), esc_attr( sprintf( /* translators: %s: domain name */ __( 'Choice for %s', 'fairconsent' ), $host ) ), wp_kses( fairconsent_options( $options, $chosen[ $host ] ?? '' ), FAIRCONSENT_PANEL_HTML ) );
	}
	echo '</tbody></table>';
}

function fairconsent_tab_services(): void {
	$catalogue = fairconsent_catalogue();
	$present   = array_intersect_key( $catalogue, fairconsent_active_services() );
	?>
	<section data-tab="servizi">
		<h2><?php esc_html_e( 'Services', 'fairconsent' ); ?></h2>
		<p><?php esc_html_e( 'Services are detected when a page is visited. After installing, press “Scan the site” in the Overview to also find videos and maps loaded by page builders.', 'fairconsent' ); ?></p>
		<h3><?php esc_html_e( 'On this site', 'fairconsent' ); ?></h3>
		<?php
		if ( $present ) {
			fairconsent_services_table( $present, __( 'Services on the site', 'fairconsent' ) );
		} else {
			echo '<p class="fc-empty">' . esc_html__( 'No service detected so far.', 'fairconsent' ) . '</p>';
		}
		?>
		<p><?php echo wp_kses( fairconsent_action_button( 'fairconsent_reset_detected', __( 'Reset detected services', 'fairconsent' ) ), FAIRCONSENT_PANEL_HTML ); ?></p>
		<details>
			<summary><?php esc_html_e( 'Other recognised services', 'fairconsent' ); ?> (<?php echo count( $catalogue ) - count( $present ); ?>)</summary>
			<p><?php esc_html_e( 'Tick “Marked by hand” for the ones you use that are not listed as detected, for example inside Tag Manager. A new service that needs consent shows the banner again to everyone.', 'fairconsent' ); ?></p>
			<p class="fc-search">
				<label for="fc-search"><?php esc_html_e( 'Search for a service', 'fairconsent' ); ?></label>
				<input type="search" id="fc-search" autocomplete="off">
				<span role="status" data-none="<?php esc_attr_e( 'No service found here. Check “On this site” too, or add it under “Services not in the list”.', 'fairconsent' ); ?>"></span>
			</p>
			<?php fairconsent_services_table( array_diff_key( $catalogue, $present ), __( 'Other recognised services', 'fairconsent' ) ); ?>
		</details>
		<?php fairconsent_ads_fields(); ?>
		<h3><?php esc_html_e( 'External domains', 'fairconsent' ); ?></h3>
		<?php fairconsent_hosts_table(); ?>
		<h3><label for="cc-custom"><?php esc_html_e( 'Services not in the list', 'fairconsent' ); ?></label></h3>
		<p><?php echo wp_kses( __( 'One per line: <code>part of the address | name | external, statistics or marketing | privacy link | cookies separated by commas</code>', 'fairconsent' ), FAIRCONSENT_PANEL_HTML ); ?></p>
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
		<h2><?php esc_html_e( 'Documents', 'fairconsent' ); ?></h2>
		<p><?php esc_html_e( 'The cookie policy and the privacy policy are drafted from these details, the active plugins and the detected services. Review them before relying on them.', 'fairconsent' ); ?></p>
		<h3><?php esc_html_e( 'Data controller', 'fairconsent' ); ?></h3>
		<?php
		fairconsent_field( 'owner_name', __( 'Name or company name', 'fairconsent' ) );
		fairconsent_field( 'owner_address', __( 'Address', 'fairconsent' ) );
		fairconsent_field( 'owner_email', 'Email', 'email' );
		fairconsent_field( 'dpo', __( 'DPO, if appointed', 'fairconsent' ) );
		echo '<h3>' . esc_html__( 'Pages', 'fairconsent' ) . '</h3>';
		$pages  = wp_dropdown_pages( array( 'echo' => 0, 'name' => 'fairconsent_settings[policy_page]', 'id' => 'cc-policy', 'selected' => (int) $s['policy_page'], 'show_option_none' => esc_html__( 'None', 'fairconsent' ), 'option_none_value' => 0 ) );
		$create = fairconsent_policy_url() ? '' : ' ' . fairconsent_action_button( 'fairconsent_create_policy', __( 'Create and publish', 'fairconsent' ) );
		fairconsent_row( 'cc-policy', 'Cookie policy', $pages . $create, __( 'The page must contain <code>[fairconsent_cookie_policy]</code>.', 'fairconsent' ) );
		$privacy = get_privacy_policy_url();
		?>
		<div class="fc-row"><span>Privacy policy</span><div>
			<?php echo wp_kses( $privacy ? '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Open the page', 'fairconsent' ) . '</a>' : fairconsent_action_button( 'fairconsent_create_privacy', __( 'Create and publish', 'fairconsent' ) ), FAIRCONSENT_PANEL_HTML ); ?>
			<p class="fc-help"><?php echo wp_kses( sprintf( /* translators: %s: address of the privacy settings */ __( 'It updates itself if it contains <code>[fairconsent_privacy_policy]</code>. Choose the page in <a href="%s">Settings &gt; Privacy</a>.', 'fairconsent' ), esc_url( admin_url( 'options-privacy.php' ) ) ), FAIRCONSENT_PANEL_HTML ); ?></p></div></div>
		<?php fairconsent_choose( 'footer_links', __( 'Row of links at the bottom of the page', 'fairconsent' ), array( 'all' => __( 'Policies and preferences', 'fairconsent' ), 'review' => __( 'Preferences only', 'fairconsent' ), 'site' => __( 'In the site footer', 'fairconsent' ), 'off' => __( 'No row', 'fairconsent' ) ), __( 'With “Preferences only” or “No row” the site footer must already link to the policies. Add the preferences link with <code>[fairconsent_preferences text="Cookie preferences"]</code> or with a normal link to <code>#fairconsent</code>.', 'fairconsent' ) ); ?>
		<div class="fc-row" data-when="footer_links=site"><span><?php esc_html_e( 'Site footer', 'fairconsent' ); ?></span><div><p class="fc-help"><?php esc_html_e( 'The missing links are added next to the policy links already in the footer, with the same look, and the row disappears. If the footer does not link to these policies the row stays.', 'fairconsent' ); ?></p><p class="fc-help"><strong><?php
			$states = array(
				'added'    => __( 'On the last visit the links were added to the footer: check how they look.', 'fairconsent' ),
				'complete' => __( 'On the last visit the footer already had all the links.', 'fairconsent' ),
				'missing'  => __( 'On the last visit the footer had no visible link to these policies, so the row stays.', 'fairconsent' ),
			);
			echo esc_html( $states[ get_option( 'fairconsent_footer', '' ) ] ?? __( 'Not checked yet: save, then visit the home page as an administrator.', 'fairconsent' ) );
		?></strong></p></div></div>
		<h3><?php esc_html_e( 'Forms on the site', 'fairconsent' ); ?></h3>
		<?php fairconsent_choose( 'privacy_box', __( '“I have read the privacy policy” checkbox', 'fairconsent' ), array( 'auto' => __( 'Add where missing', 'fairconsent' ), 'off' => __( 'Only report it', 'fairconsent' ) ), __( 'Required to submit. Covers forms with an email, phone or message field, except comments, login and checkout. It confirms the policy was read and is not consent: newsletters and marketing need a separate checkbox.', 'fairconsent' ) ); ?>
		<h3><?php esc_html_e( 'Activities described in the privacy policy', 'fairconsent' ); ?></h3>
		<p><?php esc_html_e( 'Forms and the data they ask for are recognised with “Scan the site”, in the Overview, or when you visit their pages as an administrator. Only field labels are read, never what people type. Correct here what cannot be detected.', 'fairconsent' ); ?></p>
		<?php
		foreach ( fairconsent_activity_labels() as $key => $label ) {
			$status = isset( $activities[ $key ] ) ? trim( __( 'Included.', 'fairconsent' ) . ' ' . implode( ', ', $activities[ $key ]['tools'] ) ) : __( 'Not included.', 'fairconsent' );
			if ( isset( $activities[ $key ]['data'] ) ) {
				$status .= ' ' . __( 'Data found:', 'fairconsent' ) . ' ' . fairconsent_fields_text( $activities[ $key ]['data'], 'it' === fairconsent_lang() );
			}
			fairconsent_row( "cc-act-$key", $label, sprintf( '<select id="cc-act-%1$s" name="fairconsent_settings[activities][%1$s]">%2$s</select> <span class="fc-status">%3$s</span>', esc_attr( $key ), fairconsent_options( array( '' => __( 'Automatic', 'fairconsent' ), 'yes' => __( 'Present', 'fairconsent' ), 'no' => __( 'Absent', 'fairconsent' ) ), $s['activities'][ $key ] ?? '' ), esc_html( $status ) ) );
		}
		fairconsent_field( 'hosting', __( 'Hosting provider', 'fairconsent' ) );
		fairconsent_field( 'forms_retention', __( 'Keep requests for (months)', 'fairconsent' ), 'number', 'min="1" max="120"', __( 'It must match what you actually do.', 'fairconsent' ) );
		fairconsent_row( 'cc-extra', __( 'Other processing', 'fairconsent' ), '<textarea id="cc-extra" name="fairconsent_settings[privacy_extra]" rows="4" class="large-text">' . esc_textarea( $s['privacy_extra'] ) . '</textarea>', __( 'Free text, the same in every language.', 'fairconsent' ) );
		if ( $unknown ) :
			?>
			<p class="fc-empty"><?php echo wp_kses( sprintf( /* translators: 1: plugin names, 2: address of the guide */ __( 'Active plugins not recognised: <strong>%1$s</strong>. If they collect personal data, describe it in “Other processing”. The <a href="%2$s">WordPress guide</a> gathers the texts suggested by some of them.', 'fairconsent' ), esc_html( implode( ', ', $unknown ) ), esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ) ), FAIRCONSENT_PANEL_HTML ); ?></p>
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
		<h2><?php esc_html_e( 'Consent log', 'fairconsent' ); ?></h2>
		<p><?php esc_html_e( 'It is the record of visitors’ choices. It holds a random code, the date and the choice made, never the IP address.', 'fairconsent' ); ?></p>
		<h3><?php esc_html_e( 'Choices in the last 30 days', 'fairconsent' ); ?></h3>
		<dl class="fc-numbers">
			<div><dt><?php esc_html_e( 'Accept all', 'fairconsent' ); ?></dt><dd><?php echo esc_html( $n( 'accept_all' ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Reject or close', 'fairconsent' ); ?></dt><dd><?php echo esc_html( $n( 'reject_all', 'close' ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Choose in part', 'fairconsent' ); ?></dt><dd><?php echo esc_html( $n( 'custom', 'embed' ) ); ?></dd></div>
			<?php if ( 'google' === fairconsent_settings()['ads_consent'] ) : ?>
				<div><dt><?php esc_html_e( 'Google message: accept', 'fairconsent' ); ?></dt><dd><?php echo esc_html( $n( 'google_accept' ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Google message: reject or choose in part', 'fairconsent' ); ?></dt><dd><?php echo esc_html( $n( 'google_reject', 'google_custom' ) ); ?></dd></div>
			<?php endif; ?>
			<div><dt><?php esc_html_e( 'Total in the log', 'fairconsent' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $total ) ); ?></dd></div>
		</dl>
		<p><?php echo wp_kses( fairconsent_action_button( 'fairconsent_export', __( 'Export log (CSV)', 'fairconsent' ) ), FAIRCONSENT_PANEL_HTML ); ?></p>
		<h3><?php esc_html_e( 'Retention', 'fairconsent' ); ?></h3>
		<?php fairconsent_field( 'retention', __( 'Keep consents for (months)', 'fairconsent' ), 'number', 'min="6" max="120"', __( 'Older ones are deleted automatically every day.', 'fairconsent' ) ); ?>
		<div class="fc-row"><span><?php esc_html_e( 'Uninstall', 'fairconsent' ); ?></span><div><label class="fc-check"><input type="checkbox" name="fairconsent_settings[purge]" value="1" <?php checked( fairconsent_settings()['purge'] ); ?>> <?php esc_html_e( 'Also delete the log and the settings', 'fairconsent' ); ?></label><p class="fc-help"><?php esc_html_e( 'You would lose the record of consents: export the log first.', 'fairconsent' ); ?></p></div></div>
	</section>
	<?php
}

/** I servizi del catalogo con categoria iniziale e cookie: la guida li mostra senza doverli riscrivere. */
function fairconsent_guide_services(): string {
	$cats = array_map( 'current', fairconsent_strings( fairconsent_lang() )['cats'] ) + array( 'statistics marketing' => __( 'Statistics + Marketing', 'fairconsent' ) );
	$html = '<table class="widefat striped fc-table"><caption class="screen-reader-text">' . esc_html__( 'Recognised services', 'fairconsent' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Service', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Starting category', 'fairconsent' ) . '</th><th scope="col">' . esc_html__( 'Cookies or other data', 'fairconsent' ) . '</th></tr></thead><tbody>';
	foreach ( fairconsent_catalogue() as $row ) {
		$html .= '<tr><th scope="row">' . esc_html( $row[0] ) . '</th><td>' . esc_html( $cats[ $row[2] ] ) . '</td><td>' . esc_html( implode( ', ', array_keys( $row[5] ) ) ?: '–' ) . '</td></tr>';
	}
	return $html . '</tbody></table>';
}

/** La guida in HTML: una sezione apribile per ogni «##». Conosce solo ###, elenchi, `codice` e {services}. */
function fairconsent_guide_html( string $text ): string {
	$html = '';
	foreach ( array_slice( preg_split( '/^## /m', str_replace( "\r", '', $text ) ), 1 ) as $i => $section ) {
		$blocks = preg_split( '/\n{2,}/', trim( $section ) );
		$html  .= '<details' . ( $i ? '' : ' open' ) . '><summary>' . esc_html( array_shift( $blocks ) ) . '</summary>';
		foreach ( $blocks as $block ) {
			$safe = preg_replace( '/`([^`]+)`/', '<code>$1</code>', esc_html( $block ) );
			if ( '{services}' === $block ) {
				$html .= fairconsent_guide_services();
			} elseif ( 0 === strpos( $block, '### ' ) ) {
				$html .= '<h3>' . substr( $safe, 4 ) . '</h3>';
			} elseif ( preg_match( '/^(-|\d+\.) /', $block, $m ) ) {
				$tag   = '-' === $m[1] ? 'ul' : 'ol';
				$html .= "<$tag>" . preg_replace( '/^(?:-|\d+\.) (.+)$/m', '<li>$1</li>', $safe ) . "</$tag>";
			} else {
				$html .= "<p>$safe</p>";
			}
		}
		$html .= '</details>';
	}
	return $html;
}

function fairconsent_tab_guide(): void {
	$intro = sprintf( /* translators: 1: version number, 2: address of the Versions tab */ __( 'This guide describes version %1$s, the one installed on this site. The latest changes are in <a href="%2$s">Versions</a>.', 'fairconsent' ), FAIRCONSENT_VERSION, '#fc-versioni' );
	echo '<section data-tab="guida"><h2>' . esc_html__( 'Guide', 'fairconsent' ) . '</h2><p>' . wp_kses( $intro, FAIRCONSENT_PANEL_HTML ) . '</p>' . wp_kses_post( fairconsent_guide_html( file_get_contents( dirname( FAIRCONSENT_FILE ) . '/guide-' . fairconsent_lang() . '.txt' ) ) ) . '</section>';
}

/** Il changelog in HTML: un titolo per versione e un elenco delle novità. Il titolo generale si salta. */
function fairconsent_changelog_html( string $markdown ): string {
	$html = '';
	foreach ( array_slice( preg_split( '/^## /m', $markdown ), 1 ) as $release ) {
		$lines = array_filter( array_map( 'trim', explode( "\n", $release ) ) );
		$html .= '<h3>' . esc_html( array_shift( $lines ) ) . '</h3><ul>';
		foreach ( $lines as $line ) {
			$html .= '<li>' . esc_html( ltrim( $line, '- ' ) ) . '</li>';
		}
		$html .= '</ul>';
	}
	return $html;
}

function fairconsent_tab_versions(): void {
	$file = 'it' === fairconsent_lang() ? 'CHANGELOG.md' : 'changelog-en.txt';
	echo '<section data-tab="versioni"><h2>' . esc_html__( 'Versions', 'fairconsent' ) . '</h2>' . wp_kses_post( fairconsent_changelog_html( file_get_contents( dirname( FAIRCONSENT_FILE ) . "/$file" ) ) ) . '</section>';
}
