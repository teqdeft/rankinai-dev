<?php
/**
 * RankinAI v2 theme bootstrap.
 *
 * Content comes from ACF Pro fields when ACF is active and a page has been
 * filled, and from the bundled copy in content/ otherwise, so the theme never
 * breaks without ACF.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

define( 'RANKINAI_VERSION', '2.0.0-dev.1' );
define( 'RANKINAI_DIR', __DIR__ );

foreach ( array(
	'helpers',
	'content',
	'setup',
	'assets',
	'acf-fields',
	'seo',
	'schema',
	'breadcrumbs',
	'forms',
	'tracking',
	'llms',
	'redirects',
	'setup-helper',
) as $rankinai_file ) {
	require_once RANKINAI_DIR . '/inc/' . $rankinai_file . '.php';
}
