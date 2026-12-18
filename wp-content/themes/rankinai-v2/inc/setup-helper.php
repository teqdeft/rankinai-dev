<?php
/**
 * Setup helper (Appearance > RankinAI Setup, or `wp rankinai setup`).
 *
 * Idempotent. It creates the 11 Phase 1 pages with the right slugs (parent
 * visibility-audit > child booked), sets the front page, sets permalinks to
 * "Post name", and fills the ACF fields from the bundled copy. It never
 * overwrites content: an existing page keeps its title and status, and an ACF
 * field that already has a value is left alone. It never changes "Discourage
 * search engines" and never writes .htaccess.
 *
 * Admin notices flag what still needs a person: ACF Pro inactive, Contact
 * Form 7 missing, no dev test inbox, search engines not discouraged on dev.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Run the setup. Returns a log of what was done.
 */
function rankinai_run_setup() {
	$log   = array();
	$pages = array_values( rankinai_bundled_pages() );
	usort( $pages, fn( $a, $b ) => substr_count( $a['path'], '/' ) <=> substr_count( $b['path'], '/' ) );
	$ids = array();

	foreach ( $pages as $page ) {
		$parent_id = 0;
		if ( $page['parent'] ) {
			$parent    = get_page_by_path( $page['parent'], OBJECT, 'page' );
			$parent_id = $parent ? (int) $parent->ID : 0;
		}
		$slug     = '' === $page['slug'] ? 'home' : $page['slug'];
		$lookup   = '/' === $page['path'] ? 'home' : trim( $page['path'], '/' );
		$existing = get_page_by_path( $lookup, OBJECT, 'page' );
		if ( '/' === $page['path'] && ! $existing && 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
			$existing = get_post( (int) get_option( 'page_on_front' ) );
		}
		if ( $existing && 'trash' !== $existing->post_status ) {
			$id    = (int) $existing->ID;
			$log[] = sprintf( 'Kept page %s (#%d).', $page['path'], $id );
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page['title'],
					'post_name'    => $slug,
					'post_parent'  => $parent_id,
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				$log[] = 'Could not create ' . $page['path'] . ': ' . $id->get_error_message();
				continue;
			}
			$log[] = sprintf( 'Created page %s (#%d).', $page['path'], $id );
		}
		$ids[ $page['path'] ] = $id;
		$log                  = array_merge( $log, rankinai_fill_fields( $id, $page ) );
	}

	if ( isset( $ids['/'] ) && ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== $ids['/'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['/'] );
		$log[] = 'Set the front page to Home.';
	}

	// Pretty permalinks need WordPress's rewrite rules in the server's
	// .htaccess. The theme never writes that file, so check it first.
	$want     = '/%postname%/';
	$htaccess = ABSPATH . '.htaccess';
	$rules_ok = ! got_mod_rewrite() || ( is_readable( $htaccess ) && false !== strpos( (string) file_get_contents( $htaccess ), 'RewriteRule . /' ) ) || ( isset( $_SERVER['SERVER_SOFTWARE'] ) && false !== stripos( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ), 'nginx' ) ); // phpcs:ignore
	if ( ! $rules_ok ) {
		$want  = '/index.php/%postname%/';
		$log[] = 'The server .htaccess has no WordPress rewrite rules, so permalinks were set to /index.php/%postname%/. Save Settings > Permalinks as "Post name" once the developer adds the rules.';
	}
	if ( get_option( 'permalink_structure' ) !== $want ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( $want );
		flush_rewrite_rules( false );
		$log[] = 'Permalinks set to ' . $want . '.';
	}
	update_option( 'rankinai_setup_ran', gmdate( 'c' ) );
	return $log;
}

/**
 * Fill empty ACF fields of one page from the bundled copy.
 *
 * @param int   $id   Post ID.
 * @param array $page Bundled page.
 */
function rankinai_fill_fields( $id, $page ) {
	if ( ! rankinai_acf_active() ) {
		return array( 'ACF is not active: fields not filled for ' . $page['path'] . ' (the page renders the bundled copy).' );
	}
	$log    = array();
	$filled = 0;
	foreach ( $page['settings'] as $key => $value ) {
		if ( metadata_exists( 'post', $id, $key ) ) {
			continue;
		}
		update_field( 'field_rk_page_' . $key, is_bool( $value ) ? (int) $value : $value, $id );
		++$filled;
	}
	$current = get_post_meta( $id, 'sections', true );
	if ( empty( $current ) ) {
		update_field( 'field_rk_sections', $page['sections'], $id );
		$log[] = sprintf( 'Filled %d sections on %s.', count( $page['sections'] ), $page['path'] );
	} else {
		$log[] = sprintf( 'Sections on %s already edited: left alone.', $page['path'] );
	}
	if ( $filled ) {
		$log[] = sprintf( 'Filled %d page settings on %s.', $filled, $page['path'] );
	}
	return $log;
}

add_action(
	'admin_menu',
	function () {
		add_theme_page( 'RankinAI Setup', 'RankinAI Setup', 'manage_options', 'rankinai-setup', 'rankinai_setup_screen' );
	}
);

/**
 * Admin screen.
 */
function rankinai_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$log = array();
	if ( isset( $_POST['rankinai_setup'] ) && check_admin_referer( 'rankinai_setup' ) ) {
		$log = rankinai_run_setup();
	}
	echo '<div class="wrap"><h1>RankinAI Setup</h1>';
	echo '<p>Creates the 11 Phase 1 pages, sets the front page and "Post name" permalinks, and fills empty ACF fields from the bundled copy. Safe to run again: it never overwrites edited content.</p>';
	if ( $log ) {
		echo '<div class="notice notice-success"><ul>';
		foreach ( $log as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Page</th><th>Status</th><th>ACF sections</th></tr></thead><tbody>';
	foreach ( rankinai_bundled_pages() as $path => $page ) {
		$id     = '/' === $path ? rankinai_page_id( '/' ) : ( get_page_by_path( trim( $path, '/' ) )->ID ?? 0 );
		$status = $id ? get_post_status( $id ) : 'missing';
		$acf    = $id && get_post_meta( $id, 'sections', true ) ? 'filled' : 'bundled copy';
		printf( '<tr><td>%s</td><td>%s</td><td>%s</td></tr>', $id ? '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $path ) . '</a>' : esc_html( $path ), esc_html( $status ), esc_html( $acf ) );
	}
	echo '</tbody></table><form method="post" style="margin-top:16px">';
	wp_nonce_field( 'rankinai_setup' );
	echo '<input type="hidden" name="rankinai_setup" value="1">';
	submit_button( 'Run setup', 'primary', 'submit', false );
	echo '</form></div>';
}

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$notes = array();
		if ( ! rankinai_acf_active() ) {
			$notes[] = array( 'warning', 'RankinAI v2: ACF Pro is not active. Pages render the bundled copy from the theme and cannot be edited until ACF Pro is activated.' );
		}
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			$notes[] = array( 'info', 'RankinAI v2: Contact Form 7 is not installed or active. The audit and contact forms use the theme\'s own markup and handler (same fields and rules).' );
		}
		if ( rankinai_is_dev() && ! rankinai_form_recipient() ) {
			$notes[] = array( 'warning', 'RankinAI v2: no dev form test inbox is set (RankinAI Settings > Forms). Dev form sends are validated but not emailed.' );
		}
		if ( rankinai_is_dev() && get_option( 'blog_public' ) ) {
			$notes[] = array( 'error', 'RankinAI v2: this is the dev site and "Discourage search engines" is off. Turn it back on in Settings > Reading.' );
		}
		if ( ! get_option( 'rankinai_setup_ran' ) ) {
			$notes[] = array( 'info', 'RankinAI v2: run Appearance > RankinAI Setup to create the Phase 1 pages.' );
		}
		foreach ( $notes as $note ) {
			printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $note[0] ), esc_html( $note[1] ) );
		}
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'rankinai setup',
		function () {
			foreach ( rankinai_run_setup() as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'RankinAI setup done.' );
		}
	);
}
