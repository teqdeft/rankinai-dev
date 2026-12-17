<?php
/**
 * JSON-LD. The bundled drafts are used exactly; only their origin
 * (https://rankinai.com) is replaced with the WordPress site URL at render time.
 *
 *  - Organization (organization-schema.jsonld): every page.
 *  - WebSite + WebPage: Home.
 *  - AboutPage + Person (about-person-schema.jsonld): /about/.
 *  - Service (no areaServed): /ai-visibility/ and /website-conversion/.
 *  - ContactPage: /contact/.
 *  - WebPage: other pages.
 *  - BreadcrumbList: inner pages except /visibility-audit/booked/.
 *  - FAQPage: generated from the page's FAQ fields where the FAQ block has
 *    "Output FAQPage schema" on (Home, both services, audit, questions). The
 *    output matches the bundled drafts word for word.
 *  No Review, AggregateRating, HowTo, Offer or price.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site origin used in place of https://rankinai.com.
 */
function rankinai_origin() {
	return untrailingslashit( home_url() );
}

/**
 * Load a bundled draft with the origin replaced.
 *
 * @param string $file File in content/schema/.
 * @return array|null
 */
function rankinai_schema_draft( $file ) {
	$path = RANKINAI_DIR . '/content/schema/' . $file;
	if ( ! is_readable( $path ) ) {
		return null;
	}
	$json = str_replace( 'https://rankinai.com', rankinai_origin(), (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data = json_decode( $json, true );
	return is_array( $data ) ? $data : null;
}

/**
 * Print one JSON-LD block.
 *
 * @param array $data Data.
 */
function rankinai_print_jsonld( $data ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * First hero heading on the page (the H1).
 *
 * @param int $post_id Post ID.
 */
function rankinai_page_h1( $post_id ) {
	foreach ( rankinai_sections( $post_id ) as $row ) {
		if ( 'hero' === ( $row['acf_fc_layout'] ?? '' ) && ! empty( $row['heading'] ) ) {
			return rankinai_clean_text( $row['heading'] );
		}
	}
	return get_the_title( $post_id );
}

add_action(
	'wp_head',
	function () {
		$org = rankinai_schema_draft( 'organization-schema.jsonld' );
		if ( $org ) {
			rankinai_print_jsonld( $org );
		}
		if ( ! is_singular() ) {
			return;
		}
		$id      = get_queried_object_id();
		$s       = rankinai_settings( $id );
		$url     = rankinai_canonical();
		$path    = rankinai_post_path( $id );
		$type    = $s['schema_type'] ? $s['schema_type'] : 'webpage';
		$org_ref = array( '@id' => rankinai_origin() . '/#organization' );
		$site    = array( '@id' => rankinai_origin() . '/#website' );
		$date    = rankinai_last_updated( $id );
		$graph   = array();

		$webpage = array(
			'@type'    => 'WebPage',
			'@id'      => $url . '#webpage',
			'url'      => $url,
			'name'     => rankinai_clean_text( $s['meta_title'] ),
			'isPartOf' => $site,
			'about'    => $org_ref,
		);
		if ( $s['meta_description'] ) {
			$webpage['description'] = rankinai_clean_text( $s['meta_description'] );
		}
		if ( $date ) {
			$webpage['dateModified'] = $date;
		}

		if ( 'home' === $type ) {
			$graph[] = array(
				'@type'     => 'WebSite',
				'@id'       => $site['@id'],
				'url'       => home_url( '/' ),
				'name'      => 'RankinAI',
				'publisher' => $org_ref,
			);
			$graph[] = $webpage;
		} elseif ( 'about' === $type ) {
			$about = rankinai_schema_draft( 'about-person-schema.jsonld' );
			if ( $about ) {
				rankinai_print_jsonld( $about );
			}
		} elseif ( 'contact' === $type ) {
			$webpage['@type']      = 'ContactPage';
			$webpage['mainEntity'] = $org_ref;
			$graph[]               = $webpage;
		} elseif ( 'service' === $type ) {
			$graph[] = $webpage;
			$graph[] = array(
				'@type'            => 'Service',
				'@id'              => $url . '#service',
				'name'             => rankinai_page_h1( $id ),
				'url'              => $url,
				'description'      => rankinai_clean_text( $s['meta_description'] ),
				'provider'         => $org_ref,
				'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			);
		} else {
			$graph[] = $webpage;
		}

		if ( '/' !== $path && '/visibility-audit/booked/' !== $path && ! empty( $s['show_breadcrumb'] ) ) {
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $url . '#breadcrumb',
				'itemListElement' => array(
					array(
						'@type'    => 'ListItem',
						'position' => 1,
						'name'     => 'Home',
						'item'     => home_url( '/' ),
					),
					array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => rankinai_clean_text( $s['breadcrumb_label'] ),
						'item'     => $url,
					),
				),
			);
		}
		if ( $graph ) {
			rankinai_print_jsonld(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graph,
				)
			);
		}

		$faq = rankinai_faq_schema_items( $id );
		if ( $faq ) {
			$entities = array();
			foreach ( $faq as $item ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => $item['question'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $item['answer'],
					),
				);
			}
			rankinai_print_jsonld(
				array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'@id'        => $url . '#faq',
					'url'        => $url,
					'mainEntity' => $entities,
				)
			);
		}
	},
	20
);
