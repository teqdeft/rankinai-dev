<?php
/**
 * Services grid: two service cards with check lists and plain-text links.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b = $args['block'];
echo rankinai_section_open( $args, 'services-grid' ); // phpcs:ignore
echo rankinai_section_head( $b ); // phpcs:ignore
?>
<ul class="card-grid card-grid--2" role="list">
	<?php foreach ( rankinai_rows( $b['cards'] ?? array() ) as $card ) : ?>
		<li class="card card--service">
			<h3 class="h3"><?php echo rankinai_heading_html( $card['title'] ); // phpcs:ignore ?></h3>
			<p><?php rankinai_e( $card['body'] ); ?></p>
			<?php if ( ! empty( $card['items'] ) ) : ?>
				<ul class="ticks ticks--list">
					<?php foreach ( rankinai_rows( $card['items'] ) as $item ) : ?>
						<li><?php echo rankinai_icon( 'check' ); // phpcs:ignore ?><span><?php rankinai_e( $item['text'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $card['link_label'] ) ) : ?>
				<p class="card-link card-link--rule"><?php echo rankinai_text_link( $card['link_label'], $card['link_url'] ); // phpcs:ignore ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
</div></section>
