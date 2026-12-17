<?php
/**
 * Visible breadcrumb "Home › Page" on inner pages (not Home, not booked).
 * The separator is an inline 16px SVG, aria-hidden.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumb markup for the current page, or ''.
 */
function rankinai_breadcrumb() {
	if ( ! is_singular() || is_front_page() ) {
		return '';
	}
	$s    = rankinai_settings();
	$path = rankinai_current_path();
	if ( empty( $s['show_breadcrumb'] ) || '/visibility-audit/booked/' === $path || '' === $s['breadcrumb_label'] ) {
		return '';
	}
	return sprintf(
		'<nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="%1$s">Home</a>%2$s</li><li><span aria-current="page">%3$s</span></li></ol></nav>',
		esc_url( home_url( '/' ) ),
		rankinai_icon( 'chevron' ),
		esc_html( rankinai_clean_text( $s['breadcrumb_label'] ) )
	);
}
