<?php
/**
 * Plugin Name: Consenso Chiaro
 * Description: Banner cookie, blocco preventivo, registro dei consensi, cookie policy e privacy policy automatiche secondo GDPR e Linee guida del Garante.
 * Version: 1.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/mazzonigiacomo-cloud/consenso-chiaro
 * Text Domain: consenso-chiaro
 */

defined( 'ABSPATH' ) || exit;

const CCHIARO_VERSION     = '1.1.0';
const CCHIARO_LAW_CHECKED = '2026-12-29'; // Data dell'ultima verifica delle norme inclusa in questa versione.
const CCHIARO_REPO        = 'https://github.com/mazzonigiacomo-cloud/consenso-chiaro';
const CCHIARO_COOKIE      = 'cchiaro_consent';
const CCHIARO_DAYS        = 184; // Almeno 6 mesi: Linee guida del Garante 2021, par. 6.2.
const CCHIARO_FILE        = __FILE__;

foreach ( array( 'services', 'strings', 'frontend', 'log', 'policy', 'privacy', 'admin', 'updater' ) as $cchiaro_part ) {
	require __DIR__ . "/inc/$cchiaro_part.php";
}

function cchiaro_settings(): array {
	return wp_parse_args(
		get_option( 'cchiaro_settings', array() ),
		array(
			'owner_name'    => get_bloginfo( 'name' ),
			'owner_address' => '',
			'owner_email'   => '',
			'dpo'           => '',
			'hosting'       => '',
			'activities'    => array(),
			'forms_retention' => 12,
			'privacy_extra' => '',
			'colors'        => 'auto',
			'accent'        => '#1f2937',
			'bg'            => '#ffffff',
			'fg'            => '#1a1a1a',
			'radius'        => 6,
			'layout'        => 'box',
			'font'          => 1,
			'position'      => 'left',
			'policy_page'   => 0,
			'retention'     => 24,
			'declared'      => array(),
			'categories'    => array(),
			'custom'        => '',
			'purge'         => 0,
		)
	);
}
