<?php
/**
 * Deliverables: numbered cards (32px numbers, aria-hidden) or top-rule cards,
 * with the optional inline CTA strip.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$style = ( $b['style'] ?? 'numbered' ) === 'rule' ? 'rule' : 'numbered';
$cols  = (string) ( $b['columns'] ?? '3' ) === '4' ? '4' : '3';
$side  = 'numbered' === $style && ! empty( $b['intro'] );
echo rankinai_section_open( $args, 'deliverables' ); // phpcs:ignore
echo rankinai_section_head( $b, $side ? 'section-head section-head--side' : 'section-head' ); // phpcs:ignore
?>
<ul class="card-grid card-grid--<?php echo esc_attr( $cols ); ?>" role="list">
	<?php foreach ( rankinai_rows( $b['cards'] ?? array() ) as $n => $card ) : ?>
		<li class="card card--<?php echo esc_attr( $style ); ?>">
			<?php if ( 'numbered' === $style ) : ?>
				<span class="card-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span>
			<?php endif; ?>
			<h3 class="h3"><?php echo rankinai_heading_html( $card['title'] ); // phpcs:ignore ?></h3>
			<p><?php rankinai_e( $card['body'] ); ?></p>
		</li>
	<?php endforeach; ?>
</ul>
<?php if ( ! empty( $b['inline_cta'] ) ) : ?>
	<div class="inline-cta">
		<p class="inline-cta__text"><?php rankinai_e( $b['inline_cta_text'] ); ?></p>
		<div class="inline-cta__actions">
			<?php echo rankinai_cta_book( 'inline' ); // phpcs:ignore ?>
			<?php echo rankinai_text_link( $b['inline_cta_link_label'], '/visibility-audit/' ); // phpcs:ignore ?>
		</div>
	</div>
<?php endif; ?>
</div></section>
