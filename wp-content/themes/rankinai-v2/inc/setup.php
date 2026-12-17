<?php
/**
 * Theme supports, head clean-up and archive switches.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'script', 'style', 'search-form', 'gallery', 'caption' ) );
		add_theme_support( 'responsive-embeds' );
		remove_theme_support( 'core-block-patterns' );
	}
);

// Pages are built from ACF sections, not the post editor.
add_action(
	'init',
	function () {
		remove_post_type_support( 'page', 'editor' );
		remove_post_type_support( 'page', 'comments' );
	}
);

// Copy is published word for word: no smart-quote or dash rewriting.
add_filter( 'run_wptexturize', '__return_false' );
remove_filter( 'acf_the_content', 'wptexturize' );
remove_filter( 'acf_the_content', 'convert_smilies', 20 );

// Head clean-up: nothing the pages do not use.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
remove_action( 'wp_head', 'rel_canonical' );
remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );
remove_action( 'wp_head', 'wp_resource_hints', 2 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Author, date, tag, category and attachment archives are off: they 404.
 * Feeds are off too (no blog in Phase 1). Search results are noindex (seo.php).
 */
add_action(
	'template_redirect',
	function () {
		if ( is_author() || is_date() || is_tag() || is_category() || is_attachment() || is_feed() || ( is_home() && ! is_front_page() ) || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	5
);
add_filter( 'redirect_canonical', function ( $url ) {
	// Never redirect ?author=N to an author archive.
	return isset( $_GET['author'] ) ? false : $url; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
} );
