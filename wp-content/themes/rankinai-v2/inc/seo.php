<?php
/**
 * Titles, meta, canonicals, Open Graph, robots, robots.txt and the sitemap.
 * Every URL is built from the WordPress site URL setting.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Self-referencing canonical with a trailing slash, from the site URL.
 */
function rankinai_canonical() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return trailingslashit( (string) get_permalink( get_queried_object_id() ) );
	}
	return '';
}

/**
 * Indexable Phase 1 pages, in sitemap order. Booked is noindex and left out.
 */
function rankinai_phase1_paths() {
	return array( '/', '/ai-visibility/', '/website-conversion/', '/visibility-audit/', '/how-we-work/', '/about/', '/questions/', '/contact/', '/privacy/', '/terms/' );
}

/**
 * Post ID for a site path, or 0.
 *
 * @param string $path Site path.
 */
function rankinai_page_id( $path ) {
	if ( '/' === $path ) {
		return 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	}
	$page = get_page_by_path( trim( $path, '/' ) );
	return ( $page && 'publish' === $page->post_status ) ? (int) $page->ID : 0;
}

// <title> from the page settings.
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( is_singular() ) {
			$meta = rankinai_settings()['meta_title'] ?? '';
			return $meta ? rankinai_clean_text( $meta ) : $title;
		}
		if ( is_404() ) {
			return 'Page not found | RankinAI';
		}
		return $title;
	}
);

// Description, canonical and Open Graph.
add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$s         = rankinai_settings();
		$canonical = rankinai_canonical();
		$title     = rankinai_clean_text( $s['og_title'] ? $s['og_title'] : $s['meta_title'] );
		$desc      = rankinai_clean_text( $s['meta_description'] );
		$og_desc   = rankinai_clean_text( $s['og_description'] ? $s['og_description'] : $desc );
		$image     = $s['og_image'] ? $s['og_image'] : get_theme_file_uri( 'assets/img/logo-512.png' );
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );
		printf( '<meta property="og:type" content="website">' . "\n" );
		printf( '<meta property="og:site_name" content="RankinAI">' . "\n" );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $og_desc ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $og_desc ) );
		}
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $canonical ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		printf( '<meta name="twitter:card" content="summary">' . "\n" );
	},
	4
);

// Meta robots: booked and any page set to noindex; search, archives and 404s.
add_filter(
	'wp_robots',
	function ( $robots ) {
		$noindex = false;
		if ( is_singular() && ! empty( rankinai_settings()['noindex'] ) ) {
			$noindex = true;
		}
		if ( is_search() || is_archive() || is_404() || is_paged() ) {
			$noindex = true;
		}
		if ( $noindex ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}
		if ( rankinai_is_dev() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['index'], $robots['follow'], $robots['max-image-preview'] );
		}
		return $robots;
	}
);

// Dev only: X-Robots-Tag on every response WordPress sends.
add_action(
	'send_headers',
	function () {
		if ( rankinai_is_dev() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}
);
add_action(
	'login_init',
	function () {
		if ( rankinai_is_dev() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}
);

/**
 * robots.txt. Dev: everything blocked for every bot, AI crawlers included.
 * Elsewhere: the master template §11.7 draft, without the GPTBot and CCBot
 * lines (those wait for Kulwant's yes).
 */
add_filter(
	'robots_txt',
	function () {
		if ( rankinai_is_dev() ) {
			$lines = array( '# Dev site: not for indexing or AI training.', 'User-agent: *', 'Disallow: /', '' );
			foreach ( array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'anthropic-ai', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider', 'Amazonbot', 'meta-externalagent', 'cohere-ai' ) as $bot ) {
				$lines[] = 'User-agent: ' . $bot;
				$lines[] = 'Disallow: /';
				$lines[] = '';
			}
			return implode( "\n", $lines );
		}
		$lines = array( 'User-agent: *', 'Disallow: /wp-admin/', 'Allow: /wp-admin/admin-ajax.php', '' );
		foreach ( array( 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'PerplexityBot' ) as $bot ) {
			$lines[] = 'User-agent: ' . $bot;
			$lines[] = 'Allow: /';
			$lines[] = '';
		}
		$lines[] = 'Sitemap: ' . home_url( '/wp-sitemap.xml' );
		$lines[] = '';
		$lines[] = '# For AI agents: site summary at ' . home_url( '/llms.txt' );
		return implode( "\n", $lines ) . "\n";
	},
	99
);

/*
 * Sitemap: only the 10 indexable Phase 1 pages, lastmod from "Last updated".
 * Users and taxonomy sitemaps are off. WordPress turns core sitemaps off while
 * "Discourage search engines" is on, so they are switched on here to review the
 * output on dev; dev stays blocked by robots.txt and X-Robots-Tag.
 */
add_filter( 'wp_sitemaps_enabled', '__return_true' );
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		return array_intersect_key( $types, array( 'page' => true ) );
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}
		$ids = array();
		foreach ( rankinai_phase1_paths() as $path ) {
			$id = rankinai_page_id( $path );
			if ( $id && empty( rankinai_settings( $id )['noindex'] ) ) {
				$ids[] = $id;
			}
		}
		$args['post__in'] = $ids ? $ids : array( 0 );
		$args['orderby']  = 'post__in';
		return $args;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_posts_entry',
	function ( $entry, $post ) {
		$date = rankinai_last_updated( $post->ID );
		if ( $date ) {
			$entry['lastmod'] = $date;
		} else {
			unset( $entry['lastmod'] );
		}
		return $entry;
	},
	10,
	2
);
