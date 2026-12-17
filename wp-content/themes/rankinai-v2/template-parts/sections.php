<?php
/**
 * Loops the page's Flexible Content rows into template-parts/blocks/{layout}.php.
 * Bands alternate cream and sand; the booking_block always sits on cream.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$rankinai_rows     = rankinai_sections();
$rankinai_settings = rankinai_settings();
$rankinai_band     = 0;
$rankinai_skip     = array();
$rankinai_count    = count( $rankinai_rows );

foreach ( $rankinai_rows as $rankinai_i => $rankinai_row ) {
	$rankinai_layout = sanitize_key( $rankinai_row['acf_fc_layout'] ?? '' );
	if ( in_array( $rankinai_i, $rankinai_skip, true ) || ! $rankinai_layout ) {
		continue;
	}
	if ( 'booking_block' === $rankinai_layout ) {
		if ( empty( $rankinai_settings['show_prefooter'] ) ) {
			continue;
		}
		$rankinai_tone = 'cream';
	} elseif ( 'rich_text' === $rankinai_layout && 0 < $rankinai_i ) {
		$rankinai_tone = 'cream';
	} else {
		$rankinai_tone = 0 === $rankinai_band % 2 ? 'cream' : 'sand';
		++$rankinai_band;
	}
	$rankinai_args = array(
		'block'    => $rankinai_row,
		'tone'     => $rankinai_tone,
		'index'    => $rankinai_i,
		'first'    => 0 === $rankinai_i,
		'settings' => $rankinai_settings,
		'form'     => null,
	);
	// The audit hero carries the audit form in the middle of its DOM order.
	if ( 'hero' === $rankinai_layout && 'audit' === ( $rankinai_row['variant'] ?? '' ) ) {
		for ( $rankinai_j = $rankinai_i + 1; $rankinai_j < $rankinai_count; $rankinai_j++ ) {
			if ( 'audit_form' === ( $rankinai_rows[ $rankinai_j ]['acf_fc_layout'] ?? '' ) ) {
				$rankinai_args['form'] = $rankinai_rows[ $rankinai_j ];
				$rankinai_skip[]       = $rankinai_j;
				break;
			}
		}
	}
	if ( locate_template( 'template-parts/blocks/' . $rankinai_layout . '.php' ) ) {
		get_template_part( 'template-parts/blocks/' . $rankinai_layout, null, $rankinai_args );
	}
}
