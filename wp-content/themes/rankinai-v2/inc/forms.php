<?php
/**
 * Audit and contact forms.
 *
 * Contact Form 7 is not part of the repo. When CF7 is active and a CF7 form ID
 * is set in RankinAI Settings, that form is rendered instead; otherwise the
 * theme renders the same fields itself and handles the send here:
 *  - URL fields are type="text" inputmode="url", normalised to https://.
 *  - Inline errors directly under the field, in #9E2A2B, never border-only.
 *  - Hidden UTM, gclid and landing-page fields (filled from a first-visit
 *    cookie) and a CSS-hidden honeypot, all in the HTML source.
 *  - On dev.rankinai.com mail goes only to the dev test inbox, never to
 *    sales or hello@, and no copy is ever sent to the submitter.
 *  - GA4 events fire only after a valid send (see tracking.php).
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attribution fields stored by the first-visit cookie.
 */
function rankinai_attr_keys() {
	return array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'landing_page' );
}

/**
 * Hidden attribution fields, the time trap and the honeypot.
 *
 * @param string $form Form name.
 */
function rankinai_hidden_fields( $form ) {
	$cookie = array();
	if ( ! empty( $_COOKIE['rk_attr'] ) ) {
		$decoded = json_decode( rawurldecode( wp_unslash( $_COOKIE['rk_attr'] ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$cookie  = is_array( $decoded ) ? $decoded : array();
	}
	$out = sprintf( '<input type="hidden" name="action" value="rankinai_%s">', esc_attr( $form ) );
	foreach ( rankinai_attr_keys() as $key ) {
		$value = isset( $cookie[ $key ] ) ? sanitize_text_field( (string) $cookie[ $key ] ) : '';
		$out  .= sprintf( '<input type="hidden" name="%1$s" value="%2$s" data-attr="%1$s">', esc_attr( $key ), esc_attr( $value ) );
	}
	$out .= sprintf( '<input type="hidden" name="form_ts" value="%d">', time() );
	$out .= sprintf( '<input type="hidden" name="return_to" value="%s">', esc_attr( rankinai_current_path() ) );
	$out .= '<div class="hp" aria-hidden="true"><label for="' . esc_attr( $form ) . '-company-site">Leave this field empty</label><input type="text" id="' . esc_attr( $form ) . '-company-site" name="company_site" value="" tabindex="-1" autocomplete="off"></div>';
	return $out;
}

/**
 * Error/old-input state handed back after a failed server-side validation.
 *
 * @param string $form Form name.
 */
function rankinai_form_state( $form ) {
	static $state = array();
	if ( isset( $state[ $form ] ) ) {
		return $state[ $form ];
	}
	$state[ $form ] = array(
		'errors' => array(),
		'old'    => array(),
	);
	$key = isset( $_GET['fe'] ) ? sanitize_key( wp_unslash( $_GET['fe'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $key ) {
		$data = get_transient( 'rk_fe_' . $key );
		if ( is_array( $data ) && ( $data['form'] ?? '' ) === $form ) {
			$state[ $form ] = $data;
		}
	}
	return $state[ $form ];
}

/**
 * One labelled field with its inline error slot.
 *
 * @param array $f Field spec.
 */
function rankinai_field( $f ) {
	$f      += array(
		'type'         => 'text',
		'required'     => false,
		'placeholder'  => '',
		'autocomplete' => '',
		'inputmode'    => '',
		'error'        => '',
		'value'        => '',
		'current'      => '',
	);
	$id      = $f['form'] . '-' . $f['name'];
	$err_id  = $id . '-error';
	$invalid = '' !== $f['current'];
	$attrs   = sprintf( ' id="%1$s" name="%2$s"', esc_attr( $id ), esc_attr( $f['name'] ) );
	if ( $f['required'] ) {
		$attrs .= ' required aria-required="true"';
	}
	if ( $f['placeholder'] ) {
		$attrs .= sprintf( ' placeholder="%s"', esc_attr( $f['placeholder'] ) );
	}
	if ( $f['autocomplete'] ) {
		$attrs .= sprintf( ' autocomplete="%s"', esc_attr( $f['autocomplete'] ) );
	}
	if ( $f['inputmode'] ) {
		$attrs .= sprintf( ' inputmode="%s"', esc_attr( $f['inputmode'] ) );
	}
	if ( $f['error'] ) {
		$attrs .= sprintf( ' data-error="%1$s" aria-describedby="%2$s"', esc_attr( $f['error'] ), esc_attr( $err_id ) );
	}
	if ( $invalid ) {
		$attrs .= ' aria-invalid="true"';
	}
	$html  = '<div class="field' . ( $invalid ? ' is-invalid' : '' ) . '">';
	$html .= sprintf( '<label for="%1$s">%2$s</label>', esc_attr( $id ), esc_html( $f['label'] ) );
	if ( 'textarea' === $f['type'] ) {
		$html .= sprintf( '<textarea%1$s rows="4">%2$s</textarea>', $attrs, esc_textarea( $f['value'] ) );
	} else {
		$html .= sprintf( '<input type="%1$s"%2$s value="%3$s">', esc_attr( $f['type'] ), $attrs, esc_attr( $f['value'] ) );
	}
	if ( $f['error'] ) {
		$html .= sprintf(
			'<p class="field-error" id="%1$s"%2$s>%3$s<span>%4$s</span></p>',
			esc_attr( $err_id ),
			$invalid ? '' : ' hidden',
			rankinai_icon( 'alert' ),
			esc_html( $invalid ? $f['current'] : $f['error'] )
		);
	}
	return $html . '</div>';
}

/**
 * CF7 form for a theme form, when CF7 is active and an ID is set.
 *
 * @param string $form audit|contact.
 */
function rankinai_cf7_form( $form ) {
	$id = trim( (string) rankinai_opt( 'cf7_' . $form . '_form_id' ) );
	if ( '' === $id || ! function_exists( 'wpcf7_contact_form' ) || ! shortcode_exists( 'contact-form-7' ) ) {
		return '';
	}
	return '<div class="cf7-wrap" data-cf7-form="' . esc_attr( $form ) . '" data-clarity-mask="true">' . do_shortcode( '[contact-form-7 id="' . esc_attr( $id ) . '"]' ) . '</div>';
}

/**
 * The line under Submit: "We reply within one business day · Privacy".
 *
 * @param array $b Block.
 */
function rankinai_form_note( $b ) {
	return sprintf(
		'<p class="form-note">%1$s · <a href="%2$s">%3$s</a></p>',
		esc_html( $b['note_text'] ?? '' ),
		esc_url( home_url( '/privacy/' ) ),
		esc_html( $b['note_link_label'] ?? '' )
	);
}

/**
 * Audit form markup.
 *
 * @param array $b audit_form block.
 */
function rankinai_audit_form( $b ) {
	$cf7 = rankinai_cf7_form( 'audit' );
	if ( $cf7 ) {
		return $cf7;
	}
	$st   = rankinai_form_state( 'audit' );
	$old  = $st['old'];
	$err  = $st['errors'];
	$open = ! empty( $old['name'] ) || ! empty( $old['question'] );
	$html = sprintf(
		'<form class="form form--audit" method="post" action="%s" novalidate data-form="audit" data-clarity-mask="true">',
		esc_url( admin_url( 'admin-post.php' ) )
	);
	$html .= rankinai_field(
		array(
			'form'         => 'audit',
			'name'         => 'website_url',
			'label'        => $b['url_label'],
			'required'     => true,
			'placeholder'  => $b['url_placeholder'],
			'autocomplete' => 'url',
			'inputmode'    => 'url',
			'error'        => $b['error_url'],
			'value'        => $old['website_url'] ?? '',
			'current'      => isset( $err['website_url'] ) ? $b['error_url'] : '',
		)
	);
	$html .= rankinai_field(
		array(
			'form'         => 'audit',
			'name'         => 'email',
			'type'         => 'email',
			'label'        => $b['email_label'],
			'required'     => true,
			'placeholder'  => $b['email_placeholder'],
			'autocomplete' => 'email',
			'error'        => $b['error_email'],
			'value'        => $old['email'] ?? '',
			'current'      => isset( $err['email'] ) ? $b['error_email'] : '',
		)
	);
	$html .= '<details class="form-optional"' . ( $open ? ' open' : '' ) . '><summary><span>' . esc_html( $b['details_summary'] ) . '</span>' . rankinai_icon( 'plus' ) . rankinai_icon( 'minus' ) . '</summary><div class="form-optional__body">';
	$html .= rankinai_field(
		array(
			'form'         => 'audit',
			'name'         => 'name',
			'label'        => $b['name_label'],
			'autocomplete' => 'name',
			'value'        => $old['name'] ?? '',
		)
	);
	$html .= rankinai_field(
		array(
			'form'  => 'audit',
			'name'  => 'question',
			'type'  => 'textarea',
			'label' => $b['question_label'],
			'value' => $old['question'] ?? '',
		)
	);
	$html .= '</div></details>';
	$html .= rankinai_hidden_fields( 'audit' );
	$html .= '<button class="btn btn--primary btn--block" type="submit">' . esc_html( $b['submit_label'] ) . '</button>';
	$html .= rankinai_form_note( $b );
	return $html . '</form>';
}

/**
 * Contact form markup, or the confirmation after a valid send.
 *
 * @param array $b contact_details block.
 */
function rankinai_contact_form( $b ) {
	if ( rankinai_contact_sent() ) {
		return '<div class="form-success" role="status" tabindex="-1" id="contact-sent">' . rankinai_icon( 'check', 20 ) . '<p>' . esc_html( $b['confirmation'] ) . '</p></div>';
	}
	$cf7 = rankinai_cf7_form( 'contact' );
	if ( $cf7 ) {
		return $cf7;
	}
	$st     = rankinai_form_state( 'contact' );
	$old    = $st['old'];
	$err    = $st['errors'];
	$e_name = (string) rankinai_opt( 'contact_error_name' );
	$e_mail = (string) ( rankinai_bundled_pages()['/visibility-audit/']['sections'][1]['error_email'] ?? 'Please enter a valid email address.' );
	$e_msg  = (string) rankinai_opt( 'contact_error_message' );
	$html   = sprintf( '<form class="form form--contact" method="post" action="%s" novalidate data-form="contact" data-clarity-mask="true">', esc_url( admin_url( 'admin-post.php' ) ) );
	$html  .= rankinai_field(
		array(
			'form'         => 'contact',
			'name'         => 'name',
			'label'        => $b['name_label'],
			'required'     => true,
			'autocomplete' => 'name',
			'error'        => $e_name,
			'value'        => $old['name'] ?? '',
			'current'      => isset( $err['name'] ) ? $e_name : '',
		)
	);
	$html  .= rankinai_field(
		array(
			'form'         => 'contact',
			'name'         => 'email',
			'type'         => 'email',
			'label'        => $b['email_label'],
			'required'     => true,
			'autocomplete' => 'email',
			'error'        => $e_mail,
			'value'        => $old['email'] ?? '',
			'current'      => isset( $err['email'] ) ? $e_mail : '',
		)
	);
	$html  .= rankinai_field(
		array(
			'form'         => 'contact',
			'name'         => 'website_url',
			'label'        => $b['website_label'],
			'autocomplete' => 'url',
			'inputmode'    => 'url',
			'value'        => $old['website_url'] ?? '',
		)
	);
	$html  .= rankinai_field(
		array(
			'form'        => 'contact',
			'name'        => 'message',
			'type'        => 'textarea',
			'label'       => $b['message_label'],
			'required'    => true,
			'placeholder' => $b['message_placeholder'],
			'error'       => $e_msg,
			'value'       => $old['message'] ?? '',
			'current'     => isset( $err['message'] ) ? $e_msg : '',
		)
	);
	$html  .= rankinai_hidden_fields( 'contact' );
	$html  .= '<button class="btn btn--primary btn--block" type="submit">' . esc_html( $b['submit_label'] ) . '</button>';
	$html  .= rankinai_form_note( $b );
	return $html . '</form>';
}

/**
 * Normalise a website address to https://. Returns '' when it is not a URL.
 *
 * @param string $raw Raw input.
 */
function rankinai_normalise_url( $raw ) {
	$url = trim( preg_replace( '/\s+/', '', (string) $raw ) );
	if ( '' === $url ) {
		return '';
	}
	$url  = preg_replace( '#^(https?:)?//#i', '', $url );
	$url  = 'https://' . ltrim( $url, '/' );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || false === strpos( $host, '.' ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
		return '';
	}
	return esc_url_raw( $url, array( 'https' ) );
}

/**
 * Where form mail goes. On dev: the dev test inbox only, never sales or hello@.
 */
function rankinai_form_recipient() {
	if ( rankinai_is_dev() ) {
		$to = sanitize_email( (string) rankinai_opt( 'dev_test_inbox' ) );
		$public = strtolower( (string) rankinai_opt( 'email' ) );
		if ( ! $to || preg_match( '/^(hello|sales)[@+.]/i', $to ) || strtolower( $to ) === $public ) {
			return '';
		}
		return $to;
	}
	return sanitize_email( (string) rankinai_opt( 'form_recipient' ) );
}

/**
 * Validate a submission. Returns array( clean, errors ).
 *
 * @param string $form audit|contact.
 */
function rankinai_validate( $form ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$in     = wp_unslash( $_POST );
	$errors = array();
	$clean  = array();
	$clean['email'] = sanitize_email( (string) ( $in['email'] ?? '' ) );
	if ( ! $clean['email'] || ! is_email( $clean['email'] ) ) {
		$errors['email'] = true;
	}
	$clean['website_url'] = rankinai_normalise_url( $in['website_url'] ?? '' );
	if ( 'audit' === $form ) {
		if ( '' === $clean['website_url'] ) {
			$errors['website_url'] = true;
		}
		$clean['name']     = sanitize_text_field( (string) ( $in['name'] ?? '' ) );
		$clean['question'] = sanitize_textarea_field( (string) ( $in['question'] ?? '' ) );
	} else {
		$clean['name']    = sanitize_text_field( (string) ( $in['name'] ?? '' ) );
		$clean['message'] = sanitize_textarea_field( (string) ( $in['message'] ?? '' ) );
		if ( '' === $clean['name'] ) {
			$errors['name'] = true;
		}
		if ( '' === trim( $clean['message'] ) ) {
			$errors['message'] = true;
		}
	}
	foreach ( rankinai_attr_keys() as $key ) {
		$clean[ $key ] = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
	}
	return array( $clean, $errors );
	// phpcs:enable
}

/**
 * Handle a POST from either form.
 *
 * @param string $form audit|contact.
 */
function rankinai_handle_form( $form ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$return = isset( $_POST['return_to'] ) ? sanitize_text_field( wp_unslash( $_POST['return_to'] ) ) : ( 'audit' === $form ? '/visibility-audit/' : '/contact/' );
	$return = in_array( $return, array( '/visibility-audit/', '/contact/' ), true ) ? $return : ( 'audit' === $form ? '/visibility-audit/' : '/contact/' );
	$anchor = 'audit' === $form ? '#audit-form' : '#contact-form';
	$spam   = ! empty( $_POST['company_site'] ) || ( time() - (int) ( $_POST['form_ts'] ?? 0 ) ) < 2;
	// phpcs:enable

	list( $clean, $errors ) = rankinai_validate( $form );

	if ( $errors && ! $spam ) {
		$key = strtolower( wp_generate_password( 12, false ) );
		set_transient(
			'rk_fe_' . $key,
			array(
				'form'   => $form,
				'errors' => $errors,
				'old'    => $clean,
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'fe', $key, home_url( $return ) ) . $anchor, 303 );
		exit;
	}

	$token     = strtolower( wp_generate_password( 16, false ) );
	$sent      = false;
	$copy_sent = false;
	if ( ! $spam && ! $errors ) {
		$to = rankinai_form_recipient();
		if ( $to ) {
			$prefix  = rankinai_is_dev() ? '[DEV] ' : '';
			$subject = 'audit' === $form ? $prefix . 'Visibility audit request: ' . $clean['website_url'] : $prefix . 'Contact message from ' . $clean['name'];
			$lines   = array();
			foreach ( $clean as $k => $v ) {
				$lines[] = $k . ': ' . $v;
			}
			$lines[] = 'site: ' . home_url( '/' );
			$sent    = wp_mail( $to, $subject, implode( "\n", $lines ), array( 'Reply-To: ' . $clean['email'] ) );
		}
		if ( 'audit' === $form && ! rankinai_is_dev() && rankinai_opt( 'send_copy_to_submitter' ) ) {
			$copy_sent = wp_mail( $clean['email'], 'Your visibility audit request', 'website: ' . $clean['website_url'] . "\nemail: " . $clean['email'] );
		}
	}
	set_transient(
		'rk_ok_' . $token,
		array(
			'form'      => $form,
			'valid'     => ! $spam && ! $errors,
			'url'       => $clean['website_url'] ?? '',
			'email'     => $clean['email'] ?? '',
			'copy_sent' => (bool) $copy_sent,
			'mailed'    => (bool) $sent,
			'fired'     => false,
		),
		30 * MINUTE_IN_SECONDS
	);
	if ( 'audit' === $form ) {
		wp_safe_redirect( add_query_arg( 'r', $token, home_url( '/visibility-audit/booked/' ) ), 303 );
	} else {
		wp_safe_redirect( add_query_arg( 'sent', $token, home_url( '/contact/' ) ) . '#contact-sent', 303 );
	}
	exit;
}

foreach ( array( 'audit', 'contact' ) as $rankinai_form ) {
	add_action( 'admin_post_nopriv_rankinai_' . $rankinai_form, fn() => rankinai_handle_form( $rankinai_form ) );
	add_action( 'admin_post_rankinai_' . $rankinai_form, fn() => rankinai_handle_form( $rankinai_form ) );
}

/**
 * The success record behind ?r= (audit) or ?sent= (contact), or null.
 *
 * @param string $param Query parameter.
 * @param string $form  Form name.
 */
function rankinai_success_record( $param, $form ) {
	static $cache = array();
	if ( array_key_exists( $param, $cache ) ) {
		return $cache[ $param ];
	}
	$cache[ $param ] = null;
	$token           = isset( $_GET[ $param ] ) ? sanitize_key( wp_unslash( $_GET[ $param ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $token ) {
		$data = get_transient( 'rk_ok_' . $token );
		if ( is_array( $data ) && $form === $data['form'] ) {
			$data['token']   = $token;
			$cache[ $param ] = $data;
		}
	}
	return $cache[ $param ];
}

/**
 * True after a valid contact send (shows the confirmation).
 */
function rankinai_contact_sent() {
	$rec = rankinai_success_record( 'sent', 'contact' );
	return (bool) $rec;
}

/**
 * GA4 success event for this page view, fired once per valid send.
 *
 * @return string Event name or ''.
 */
function rankinai_success_event() {
	$path = rankinai_current_path();
	$map  = array(
		'/visibility-audit/booked/' => array( 'r', 'audit', 'audit_request_submit' ),
		'/contact/'                 => array( 'sent', 'contact', 'contact_form_submit' ),
	);
	if ( ! isset( $map[ $path ] ) ) {
		return '';
	}
	list( $param, $form, $event ) = $map[ $path ];
	$rec = rankinai_success_record( $param, $form );
	if ( ! $rec || empty( $rec['valid'] ) || ! empty( $rec['fired'] ) ) {
		return '';
	}
	$rec['fired'] = true;
	$token        = $rec['token'];
	unset( $rec['token'] );
	set_transient( 'rk_ok_' . $token, $rec, 30 * MINUTE_IN_SECONDS );
	return $event;
}
