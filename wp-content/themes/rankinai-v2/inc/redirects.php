<?php
/**
 * Locked single-hop 301 map (master template §4.2, with the brief's change:
 * /pricing/ and /new-v1/pricing/ land on /how-we-work/#scoped).
 *
 * SWITCHED OFF by default ("301 map enabled" in RankinAI Settings). It is
 * switched on only at launch, with Kulwant's yes.
 *
 * Each source also matches without its trailing slash and in any letter case.
 * Targets are absolute URLs from the site URL, so a retired URL lands on its
 * final https, non-www, trailing-slash page in one hop.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Source path => array( target path, status ).
 */
function rankinai_redirect_map() {
	return array(
		'/growth-audit/'                   => array( '/visibility-audit/', 301 ),
		'/new-v1/growth-audit/'            => array( '/visibility-audit/', 301 ),
		'/pricing/'                        => array( '/how-we-work/#scoped', 301 ),
		'/new-v1/pricing/'                 => array( '/how-we-work/#scoped', 301 ),
		'/reputation/'                     => array( '/ai-visibility/', 301 ),
		'/content/'                        => array( '/ai-visibility/', 301 ),
		'/crm/'                            => array( '/website-conversion/', 301 ),
		'/paid-advertising/'               => array( '/website-conversion/', 301 ),
		'/accounting/'                     => array( '/', 301 ),
		'/consulting/'                     => array( '/', 301 ),
		'/hr-and-recruitment/'             => array( '/', 301 ),
		'/hr-outsourcing/'                 => array( '/', 301 ),
		'/it-consulting/'                  => array( '/', 301 ),
		'/law-firms/'                      => array( '/', 301 ),
		'/professional-services/'          => array( '/', 301 ),
		'/recruitment-agencies/'           => array( '/', 301 ),
		'/architecture/'                   => array( '/ai-visibility/', 301 ),
		'/build-and-design/'               => array( '/ai-visibility/', 301 ),
		'/construction/'                   => array( '/ai-visibility/', 301 ),
		'/interior-design/'                => array( '/ai-visibility/', 301 ),
		'/new-v1/'                         => array( '/', 301 ),
		'/new-v1/about/'                   => array( '/about/', 301 ),
		'/author/rankinai/'                => array( '/about/', 301 ),
		'/success-stories/pine-tree-lane/' => array( '/about/', 301 ),
		'/success-stories/sweetrush/'      => array( '/about/', 301 ),
		'/success-stories/studio-ubique/'  => array( '/about/', 301 ),
		'/success-stories/dotado/'         => array( '/about/', 301 ),
		'/success-stories/'                => array( '/about/', 301 ),
		// Temporary 302 at Phase 1 launch; becomes a 301 to /guides/ later.
		'/blog/'                           => array( '/', 302 ),
		'/new-v1/blog/'                    => array( '/', 302 ),
		// Existing legacy redirects, kept.
		'/ai/'                             => array( '/ai-visibility/', 301 ),
		'/new-v1/questions/'               => array( '/questions/', 301 ),
		'/new-v1/contact/'                 => array( '/contact/', 301 ),
	);
}

/**
 * Redirect target for a request path, or null.
 *
 * @param string $path Request path.
 * @return array|null array( url, status )
 */
function rankinai_redirect_for( $path ) {
	$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	if ( $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path = '/' . trim( strtolower( $path ), '/' ) . '/';
	$path = '//' === $path ? '/' : $path;
	$map  = rankinai_redirect_map();
	if ( ! isset( $map[ $path ] ) ) {
		return null;
	}
	return array( home_url( $map[ $path ][0] ), $map[ $path ][1] );
}

add_action(
	'template_redirect',
	function () {
		if ( ! rankinai_opt( 'redirects_enabled' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path   = (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		$target = rankinai_redirect_for( $path );
		if ( $target ) {
			wp_redirect( $target[0], $target[1], 'RankinAI' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}
	},
	0
);
