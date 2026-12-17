<?php
/**
 * Page content: ACF fields with the bundled copy as fallback.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bundled pages keyed by site path ("/", "/about/", ...).
 */
function rankinai_bundled_pages() {
	static $pages = null;
	if ( null === $pages ) {
		$pages = array();
		foreach ( rankinai_bundle( 'pages.json' ) as $page ) {
			$pages[ $page['path'] ] = $page;
		}
	}
	return $pages;
}

/**
 * The bundled entry for a post, matched on its site path.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function rankinai_bundled_page( $post_id ) {
	$pages = rankinai_bundled_pages();
	$path  = rankinai_post_path( $post_id );
	return $pages[ $path ] ?? null;
}

/**
 * Page settings field names and their empty values.
 */
function rankinai_setting_keys() {
	return array(
		'meta_title'            => '',
		'meta_description'      => '',
		'og_title'              => '',
		'og_description'        => '',
		'og_image'              => '',
		'noindex'               => false,
		'breadcrumb_label'      => '',
		'show_breadcrumb'       => true,
		'show_prefooter'        => true,
		'schema_type'           => 'webpage',
		'last_updated'          => '',
		'last_updated_position' => 'none',
	);
}

/**
 * Page settings for a post: ACF values where saved, bundled copy otherwise.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function rankinai_settings( $post_id = 0 ) {
	static $cache = array();
	$post_id = $post_id ? (int) $post_id : (int) get_queried_object_id();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$bundled  = rankinai_bundled_page( $post_id );
	$settings = array_merge( rankinai_setting_keys(), $bundled['settings'] ?? array() );
	if ( rankinai_acf_active() && $post_id ) {
		foreach ( array_keys( rankinai_setting_keys() ) as $key ) {
			if ( ! metadata_exists( 'post', $post_id, $key ) ) {
				continue;
			}
			$value = get_field( $key, $post_id );
			if ( is_bool( $settings[ $key ] ) ) {
				$settings[ $key ] = (bool) $value;
			} elseif ( 'og_image' === $key ) {
				$settings[ $key ] = is_array( $value ) ? ( $value['url'] ?? '' ) : ( is_numeric( $value ) ? (string) wp_get_attachment_url( (int) $value ) : (string) $value );
			} elseif ( null !== $value && '' !== $value && false !== $value ) {
				$settings[ $key ] = $value;
			} elseif ( 'last_updated' === $key ) {
				$settings[ $key ] = '';
			}
		}
	}
	if ( ! $bundled && ! $settings['meta_title'] && $post_id ) {
		$settings['meta_title'] = get_the_title( $post_id ) . ' | RankinAI';
	}
	if ( ! $settings['breadcrumb_label'] && $post_id ) {
		$settings['breadcrumb_label'] = get_the_title( $post_id );
	}
	$cache[ $post_id ] = $settings;
	return $settings;
}

/**
 * Flexible Content rows for a post: ACF rows when filled, bundled copy otherwise.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function rankinai_sections( $post_id = 0 ) {
	static $cache = array();
	$post_id = $post_id ? (int) $post_id : (int) get_queried_object_id();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$rows = array();
	if ( rankinai_acf_active() && $post_id ) {
		$acf = get_field( 'sections', $post_id );
		if ( is_array( $acf ) && $acf ) {
			$rows = $acf;
		}
	}
	if ( ! $rows ) {
		$bundled = rankinai_bundled_page( $post_id );
		$rows    = $bundled['sections'] ?? array();
	}
	$cache[ $post_id ] = $rows;
	return $rows;
}

/**
 * The "Last updated" date as Y-m-d, or '' while it is still a placeholder.
 *
 * @param int $post_id Post ID.
 */
function rankinai_last_updated( $post_id = 0 ) {
	$raw = (string) ( rankinai_settings( $post_id )['last_updated'] ?? '' );
	if ( '' === $raw ) {
		return '';
	}
	foreach ( array( 'Y-m-d', 'Ymd', 'd/m/Y', 'F j, Y' ) as $format ) {
		$date = DateTime::createFromFormat( '!' . $format, $raw );
		if ( $date ) {
			return $date->format( 'Y-m-d' );
		}
	}
	return '';
}

/**
 * Visible "Last updated" line: a <time> once the date is set, the approved
 * placeholder until then.
 *
 * @param int $post_id Post ID.
 */
function rankinai_last_updated_html( $post_id = 0 ) {
	$date = rankinai_last_updated( $post_id );
	if ( $date ) {
		$label = wp_date( 'F j, Y', strtotime( $date . ' 12:00:00' ) );
		return sprintf( '<p class="last-updated">Last updated: <time datetime="%1$s">%2$s</time></p>', esc_attr( $date ), esc_html( $label ) );
	}
	return '<p class="last-updated">Last updated: <span class="ph">[Last updated date]</span></p>';
}

/**
 * Collect every FAQ item that belongs in FAQPage markup, in page order.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function rankinai_faq_schema_items( $post_id = 0 ) {
	$items = array();
	foreach ( rankinai_sections( $post_id ) as $row ) {
		if ( 'faq' !== ( $row['acf_fc_layout'] ?? '' ) || empty( $row['faq_schema'] ) ) {
			continue;
		}
		foreach ( rankinai_rows( $row['items'] ?? array() ) as $item ) {
			if ( ! empty( $item['skip_in_schema'] ) || '' === trim( (string) ( $item['question'] ?? '' ) ) ) {
				continue;
			}
			$items[] = array(
				'question' => rankinai_clean_text( $item['question'] ),
				'answer'   => rankinai_clean_text( $item['answer'] ?? '' ),
			);
		}
	}
	return $items;
}
