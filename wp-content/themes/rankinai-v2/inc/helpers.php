<?php
/**
 * Shared helpers: options, URLs, icons, CTAs.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * True when ACF (Pro or a compatible fork) is loaded.
 */
function rankinai_acf_active() {
	return function_exists( 'get_field' ) && function_exists( 'acf_add_local_field_group' );
}

/**
 * True on the dev site. Dev protection (X-Robots-Tag, Disallow: /, dev-only
 * form inbox) switches on only here.
 */
function rankinai_is_dev() {
	if ( defined( 'RANKINAI_FORCE_DEV' ) && RANKINAI_FORCE_DEV ) {
		return true;
	}
	$hosts = array( wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
		$hosts[] = strtolower( preg_replace( '/:\d+$/', '', sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) );
	}
	return in_array( 'dev.rankinai.com', array_map( 'strtolower', array_filter( $hosts ) ), true );
}

/**
 * Read a bundled JSON file from content/.
 *
 * @param string $name File name.
 * @return array
 */
function rankinai_bundle( $name ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$file           = RANKINAI_DIR . '/content/' . $name;
		$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$cache[ $name ] = is_array( $data ) ? $data : array();
	}
	return $cache[ $name ];
}

/**
 * Defaults for every RankinAI Settings option. Copy comes from chrome.md via
 * content/options.json; the rest are technical defaults.
 */
function rankinai_option_defaults() {
	$copy = rankinai_bundle( 'options.json' );
	return array_merge(
		array(
			'cta_primary_label'      => 'Book a call',
			'cta_secondary_label'    => 'Request a visibility audit',
			'calendly_url'           => 'https://calendly.com/kulwant-saini/rankinai',
			'audit_url'              => '/visibility-audit/',
			'booking_title'          => '',
			'booking_body'           => '',
			'address'                => '',
			'email'                  => '',
			'phone'                  => '',
			'phone_href'             => '',
			'linkedin_url'           => '',
			'footer_brand_line'      => '',
			'tracking_enabled'       => false,
			'ga4_id'                 => '',
			'clarity_id'             => '',
			'dev_test_inbox'         => '',
			'form_recipient'         => '',
			'send_copy_to_submitter' => false,
			'cf7_audit_form_id'      => '',
			'cf7_contact_form_id'    => '',
			'sticky_cta'             => false,
			'redirects_enabled'      => false,
			// Not in the step 3 copy: needed for inline errors on the contact
			// form. Flagged for Content & PR sign-off; editable in Settings.
			'contact_error_name'     => 'Please enter your name.',
			'contact_error_message'  => 'Please enter a message.',
		),
		$copy
	);
}

/**
 * Get a RankinAI Settings value: ACF option when saved, else the default.
 *
 * @param string $key Option name.
 * @return mixed
 */
function rankinai_opt( $key ) {
	$defaults = rankinai_option_defaults();
	$default  = $defaults[ $key ] ?? '';
	if ( rankinai_acf_active() && null !== get_option( 'options_' . $key, null ) ) {
		$value = get_field( $key, 'option' );
		if ( is_bool( $default ) ) {
			return (bool) $value;
		}
		if ( null !== $value && '' !== $value && false !== $value ) {
			return $value;
		}
	}
	return $default;
}

/**
 * Turn a stored link target into a URL built from the WordPress site URL.
 * "{calendly}" is the Calendly URL from Settings; "/path/" is a site path.
 *
 * @param string $target Stored target.
 * @return string
 */
function rankinai_url( $target ) {
	$target = trim( (string) $target );
	if ( '' === $target ) {
		return '';
	}
	if ( '{calendly}' === $target ) {
		return (string) rankinai_opt( 'calendly_url' );
	}
	if ( '{audit}' === $target ) {
		$target = (string) rankinai_opt( 'audit_url' );
	}
	if ( '#' === $target[0] || preg_match( '#^(https?:|mailto:|tel:)#i', $target ) ) {
		return $target;
	}
	if ( '/' === $target[0] ) {
		return home_url( $target );
	}
	return $target;
}

/**
 * Normalised request path of the current page, with leading and trailing slash.
 */
function rankinai_current_path() {
	if ( is_front_page() ) {
		return '/';
	}
	if ( is_singular() ) {
		return rankinai_post_path( get_queried_object_id() );
	}
	return '';
}

/**
 * Site path of a page, e.g. "/visibility-audit/booked/".
 *
 * @param int $post_id Post ID.
 */
function rankinai_post_path( $post_id ) {
	if ( (int) get_option( 'page_on_front' ) === (int) $post_id && 'page' === get_option( 'show_on_front' ) ) {
		return '/';
	}
	$uri = get_page_uri( $post_id );
	return $uri ? '/' . trim( $uri, '/' ) . '/' : '';
}

/**
 * Inline 16px SVG icons (aria-hidden). Never Unicode arrows as icons.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 */
function rankinai_icon( $name, $size = 16 ) {
	$paths = array(
		'arrow'    => '<path d="M3 8h9.5M8.5 3.5 13 8l-4.5 4.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron'  => '<path d="m6 3.5 4.5 4.5L6 12.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
		'down'     => '<path d="m3.5 6 4.5 4.5L12.5 6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
		'check'    => '<path d="m3 8.5 3.2 3L13 4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
		'plus'     => '<path d="M8 4v8M4 8h8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'minus'    => '<path d="M4 8h8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'menu'     => '<path d="M2.5 4.5h11M2.5 8h11M2.5 11.5h11" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'close'    => '<path d="m4 4 8 8M12 4l-8 8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'chat'     => '<path d="M3 3.5h10v7H7l-3 2.5v-2.5H3z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>',
		'cursor'   => '<path d="M4 3l8 4-3.4 1.2L7.4 12z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>',
		'calendar' => '<path d="M3 4h10v9H3zM3 7h10M6 2.5V5M10 2.5V5" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>',
		'alert'    => '<circle cx="8" cy="8" r="6" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v3.5M8 10.8v.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="icon icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 16 16" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * Primary "Book a call" button or link.
 *
 * @param string $location cta_click location: header, hero, inline, pre-footer or faq.
 * @param string $class    Extra classes.
 */
function rankinai_cta_book( $location, $class = 'btn btn--primary' ) {
	$label = (string) rankinai_opt( 'cta_primary_label' );
	return sprintf(
		'<a class="%1$s" href="%2$s" data-calendly data-cta="book_a_call" data-cta-location="%3$s">%4$s</a>',
		esc_attr( $class ),
		esc_url( rankinai_url( '{calendly}' ) ),
		esc_attr( $location ),
		esc_html( $label )
	);
}

/**
 * Secondary "Request a visibility audit" button or link.
 *
 * @param string $location cta_click location.
 * @param string $class    Extra classes.
 * @param string $label    Optional label override (copy-specific link text).
 */
function rankinai_cta_audit( $location, $class = 'btn btn--secondary', $label = '' ) {
	$label = '' !== $label ? $label : (string) rankinai_opt( 'cta_secondary_label' );
	return sprintf(
		'<a class="%1$s" href="%2$s" data-cta="request_visibility_audit" data-cta-location="%3$s">%4$s</a>',
		esc_attr( $class ),
		esc_url( rankinai_url( '{audit}' ) ),
		esc_attr( $location ),
		esc_html( $label )
	);
}

/**
 * Text link with the inline arrow icon.
 *
 * @param string $label  Link text.
 * @param string $target Stored target.
 * @param array  $attrs  Extra attributes.
 */
function rankinai_text_link( $label, $target, $attrs = array() ) {
	if ( '' === (string) $label ) {
		return '';
	}
	$url = rankinai_url( $target );
	if ( '{calendly}' === $target ) {
		$attrs += array(
			'data-calendly'      => '',
			'data-cta'           => 'book_a_call',
			'data-cta-location'  => 'inline',
		);
	} elseif ( '/visibility-audit/' === $target || '{audit}' === $target ) {
		$attrs += array(
			'data-cta'          => 'request_visibility_audit',
			'data-cta-location' => 'inline',
		);
	}
	$attr = '';
	foreach ( $attrs as $k => $v ) {
		$attr .= '' === $v ? ' ' . esc_attr( $k ) : sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( $v ) );
	}
	$class = isset( $attrs['class'] ) ? '' : ' class="link-arrow"';
	return sprintf( '<a%1$s href="%2$s"%3$s><span>%4$s</span>%5$s</a>', $class, esc_url( $url ), $attr, esc_html( $label ), rankinai_icon( 'arrow' ) );
}

/**
 * Escape a heading and keep parenthesised parts such as "(AEO/GEO)" on one line.
 *
 * @param string $text Heading text.
 */
function rankinai_heading_html( $text ) {
	$text = rankinai_clean_text( $text );
	return preg_replace( '/(\([^)]{1,24}\))/', '<span class="nowrap">$1</span>', esc_html( $text ) );
}

/**
 * Strip invisible characters that must never reach the HTML (U+2060, U+200B,
 * U+FEFF) and turn no-break spaces into normal spaces.
 *
 * @param string $text Text.
 */
function rankinai_clean_text( $text ) {
	return str_replace( array( "\u{2060}", "\u{200B}", "\u{FEFF}", "\u{00A0}" ), array( '', '', '', ' ' ), (string) $text );
}

/**
 * Escape plain copy for HTML output.
 *
 * @param string $text Text.
 */
function rankinai_e( $text ) {
	echo esc_html( rankinai_clean_text( $text ) );
}

/**
 * Wrap visible placeholders such as "[Last updated date]" so reviewers spot them.
 *
 * @param string $html Escaped HTML.
 */
function rankinai_mark_placeholders( $html ) {
	return preg_replace( '/\[[^\]<>]{3,160}\]/', '<span class="ph">$0</span>', $html );
}

/**
 * Repeater rows as an array, whatever ACF returned.
 *
 * @param mixed $rows Rows.
 */
function rankinai_rows( $rows ) {
	return is_array( $rows ) ? array_values( $rows ) : array();
}

/**
 * Section H2 with its optional anchor id, and the intro paragraph.
 *
 * @param array  $b     Block.
 * @param string $class Wrapper class.
 */
function rankinai_section_head( $b, $class = 'section-head' ) {
	$html = '';
	if ( ! empty( $b['heading'] ) ) {
		$id    = ! empty( $b['anchor_id'] ) ? ' id="' . esc_attr( $b['anchor_id'] ) . '"' : '';
		$html .= '<h2 class="h2"' . $id . '>' . rankinai_heading_html( $b['heading'] ) . '</h2>';
	}
	if ( ! empty( $b['intro'] ) ) {
		$html .= '<p class="section-intro">' . esc_html( rankinai_clean_text( $b['intro'] ) ) . '</p>';
	}
	return $html ? '<div class="' . esc_attr( $class ) . '">' . $html . '</div>' : '';
}

/**
 * Opening tag of a banded section.
 *
 * @param array  $args  Template args.
 * @param string $class Section class.
 */
function rankinai_section_open( $args, $class ) {
	$b  = $args['block'];
	$id = empty( $b['heading'] ) && ! empty( $b['anchor_id'] ) ? ' id="' . esc_attr( $b['anchor_id'] ) . '"' : '';
	return sprintf( '<section class="section band band--%1$s %2$s"%3$s><div class="container">', esc_attr( $args['tone'] ), esc_attr( $class ), $id );
}
