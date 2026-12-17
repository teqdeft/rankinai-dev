<?php
/**
 * /llms.txt: the bundled llms.txt, word for word, with its links built from
 * the WordPress site URL instead of https://rankinai.com.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	function () {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$home    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( untrailingslashit( $home ) . '/llms.txt' !== $request ) {
			return;
		}
		$file = RANKINAI_DIR . '/content/llms.txt';
		if ( ! is_readable( $file ) ) {
			return;
		}
		global $wp_query;
		$wp_query->is_404 = false;
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		if ( rankinai_is_dev() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
		echo str_replace( 'https://rankinai.com', untrailingslashit( home_url() ), (string) file_get_contents( $file ) ); // phpcs:ignore
		exit;
	},
	-10
);
