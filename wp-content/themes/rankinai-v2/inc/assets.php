<?php
/**
 * Assets: inlined CSS, self-hosted fonts, one deferred vanilla JS file.
 * WordPress front-end CSS that the theme does not use is removed.
 * Contact Form 7 (if installed) loads only on /visibility-audit/ and /contact/.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme file URL with a cache-busting version.
 *
 * @param string $path Path inside the theme.
 */
function rankinai_asset( $path ) {
	$file = RANKINAI_DIR . '/' . ltrim( $path, '/' );
	$ver  = is_readable( $file ) ? substr( md5_file( $file ), 0, 8 ) : RANKINAI_VERSION;
	return add_query_arg( 'v', $ver, get_theme_file_uri( $path ) );
}

/**
 * True on the two pages that carry a form.
 */
function rankinai_is_form_page() {
	return in_array( rankinai_current_path(), array( '/visibility-audit/', '/contact/' ), true );
}

// Fonts first, then the inlined stylesheet, as early as possible in <head>.
add_action(
	'wp_head',
	function () {
		$fonts = array( 'newsreader-500', 'public-sans-400', 'public-sans-600' );
		foreach ( $fonts as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( 'assets/fonts/' . $font . '.woff2' ) ) );
		}
		$css  = (string) file_get_contents( RANKINAI_DIR . '/assets/css/main.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$base = get_theme_file_uri( 'assets/fonts/' );
		$css  = str_replace( 'url(../fonts/', 'url(' . $base, $css );
		$css  = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css  = preg_replace( '/\s+/', ' ', $css );
		$css  = str_replace( array( ' {', '{ ', ' }', '; ', ': ', ', ' ), array( '{', '{', '}', ';', ':', ',' ), $css );
		echo '<style id="rankinai-css">' . trim( $css ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script( 'rankinai', rankinai_asset( 'assets/js/main.js' ), array(), null, array( 'strategy' => 'defer', 'in_footer' => false ) );
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports', 'core-block-supports-duotone' ) as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
		wp_dequeue_script( 'wp-embed' );
	},
	100
);

// Block-library styles printed on demand, SVG duotone filters and stored block CSS.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
add_filter( 'should_load_block_assets_on_demand', '__return_true' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
remove_action( 'wp_head', 'wp_enqueue_stored_styles', 1 );
remove_action( 'wp_footer', 'wp_enqueue_stored_styles', 1 );

// Contact Form 7: scripts and styles only on the two form pages.
add_filter( 'wpcf7_load_js', fn( $load ) => $load && rankinai_is_form_page() );
add_filter( 'wpcf7_load_css', fn( $load ) => $load && rankinai_is_form_page() );
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( rankinai_is_form_page() ) {
			return;
		}
		foreach ( array( 'contact-form-7', 'wpcf7-recaptcha', 'google-recaptcha' ) as $handle ) {
			wp_dequeue_script( $handle );
			wp_dequeue_style( $handle );
		}
	},
	101
);

// Favicon and touch icon.
add_action(
	'wp_head',
	function () {
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/img/logo/icon-terracotta-bg-green-R.svg' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/img/logo-512.png' ) ) );
		echo '<meta name="theme-color" content="#F7F4EE">' . "\n";
	},
	3
);
remove_action( 'wp_head', 'wp_site_icon', 99 );
