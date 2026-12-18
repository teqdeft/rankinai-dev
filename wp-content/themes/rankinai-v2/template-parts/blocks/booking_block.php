<?php
/**
 * Pre-footer booking_block: a contained green card on a cream band.
 * The title is a <p>, not a heading. Copy from RankinAI Settings (chrome.md),
 * unless the block overrides it.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$title = ! empty( $b['title'] ) ? $b['title'] : rankinai_opt( 'booking_title' );
$body  = ! empty( $b['body'] ) ? $b['body'] : rankinai_opt( 'booking_body' );
?>
<section class="section band band--cream prefooter"<?php echo ! empty( $b['anchor_id'] ) ? ' id="' . esc_attr( $b['anchor_id'] ) . '"' : ''; ?>>
	<div class="container">
		<div class="booking-card">
			<div class="booking-card__text">
				<p class="booking-card__title"><?php rankinai_e( $title ); ?></p>
				<p class="booking-card__body"><?php rankinai_e( $body ); ?></p>
			</div>
			<div class="btn-row">
				<?php echo rankinai_cta_book( 'pre-footer', 'btn btn--cream' ) . rankinai_cta_audit( 'pre-footer', 'btn btn--outline-cream' ); // phpcs:ignore ?>
			</div>
		</div>
	</div>
</section>
