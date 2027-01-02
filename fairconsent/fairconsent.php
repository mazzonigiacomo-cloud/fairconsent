<?php
/**
 * Plugin Name: FairConsent
 * Description: Cookie banner, services blocked until consent, consent log, and cookie and privacy policy drafts that stay up to date.
 * Version: 2.13.0
 * Author: Giacomo Mazzoni
 * Author URI: https://www.giacomomazzoni.it/
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: https://github.com/mazzonigiacomo-cloud/fairconsent
 * Text Domain: fairconsent
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

const FAIRCONSENT_VERSION     = '2.13.0';
const FAIRCONSENT_LAW_CHECKED = '2026-12-29'; // Data dell'ultima verifica delle norme inclusa in questa versione.
const FAIRCONSENT_REPO        = 'https://github.com/mazzonigiacomo-cloud/fairconsent';
const FAIRCONSENT_COOKIE      = 'fairconsent_consent';
const FAIRCONSENT_DAYS        = 184; // Almeno 6 mesi: Linee guida del Garante 2021, par. 6.2.
const FAIRCONSENT_FILE        = __FILE__;
// Colori facoltativi delle parti del banner: vuoti, li calcola banner.js da pulsanti, sfondo e testo.
const FAIRCONSENT_PARTS       = array( 'c_title', 'c_link', 'c_line', 'c_ink', 'c_edge', 'c_tab', 'c_icon', 'c_check' );

foreach ( array( 'services', 'strings', 'cache', 'ads', 'frontend', 'log', 'policy', 'privacy', 'admin', 'admin-page', 'updater' ) as $fairconsent_part ) {
	require __DIR__ . "/inc/$fairconsent_part.php";
}

// Serve a WordPress prima della 6.8, che non trova da solo le traduzioni incluse.
add_action( 'init', function () {
	load_plugin_textdomain( 'fairconsent', false, dirname( plugin_basename( FAIRCONSENT_FILE ) ) . '/languages' );
}, 0 );

function fairconsent_settings(): array {
	$settings = wp_parse_args(
		get_option( 'fairconsent_settings', array() ),
		array(
			'owner_name'    => get_bloginfo( 'name' ),
			'owner_address' => '',
			'owner_email'   => '',
			'dpo'           => '',
			'hosting'       => '',
			'activities'    => array(),
			'forms_retention' => 12,
			'privacy_extra' => '',
			'privacy_box'   => 'auto',
			'footer_links'  => 'all',
			'show'          => 'auto',
			'colors'        => 'auto',
			'accent'        => '#1f2937',
			'bg'            => '#ffffff',
			'fg'            => '#1a1a1a',
			'corners'       => 'auto',
			'radius'        => 6,
			'layout'        => 'box',
			'font'          => 1,
			'position'      => 'left',
			'policy_page'   => 0,
			'retention'     => 24,
			'declared'      => array(),
			'categories'    => array(),
			'hosts'         => array(),
			'custom'        => '',
			'ads_consent'   => 'own',
			'ads_publisher' => '',
			'ads_reject'    => 0,
			'purge'         => 0,
		) + array_fill_keys( FAIRCONSENT_PARTS, '' )
	);
	$settings['categories'] += fairconsent_host_choices( $settings['hosts'] );
	return $settings;
}
