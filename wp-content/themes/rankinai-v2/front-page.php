<?php
/**
 * Home: same section renderer as every page.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

if ( 'posts' === get_option( 'show_on_front' ) ) {
	require __DIR__ . '/404.php';
	return;
}
require __DIR__ . '/page.php';
