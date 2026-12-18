<?php
/**
 * Tracking config for assets/js/main.js.
 *
 * GA4 and Microsoft Clarity load only when "Tracking on" is set and an ID is
 * saved, and only after the first interaction (or when the browser is idle),
 * so they never block rendering. On dev use a dev-only GA4 stream.
 *
 * Events (fired by main.js, never on a validation error):
 *  - cta_click            every "Book a call" / "Request a visibility audit"
 *                         CTA, with location = header, hero, inline,
 *                         pre-footer or faq.
 *  - audit_request_submit /visibility-audit/booked/ after a valid audit send.
 *  - contact_form_submit  /contact/ after a valid contact send (theme form or CF7).
 *  - booking_complete     Calendly's calendly.event_scheduled message.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	function () {
		$track  = (bool) rankinai_opt( 'tracking_enabled' );
		$config = array(
			'ga4'      => $track ? preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) rankinai_opt( 'ga4_id' ) ) ) : '',
			'clarity'  => $track ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) rankinai_opt( 'clarity_id' ) ) ) : '',
			'dev'      => rankinai_is_dev(),
			'event'    => is_singular() ? rankinai_success_event() : '',
			'path'     => rankinai_current_path(),
			'calendly' => (string) rankinai_opt( 'calendly_url' ),
			'sticky'   => (bool) rankinai_opt( 'sticky_cta' ),
			'home'     => home_url( '/' ),
		);
		echo '<script>document.documentElement.className=document.documentElement.className.replace("no-js","js");window.rkConfig=' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	1
);
