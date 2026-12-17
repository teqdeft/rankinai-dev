<?php
/**
 * FAQ: native <details>/<summary>; every answer is in the HTML on load.
 * Optional inline "Book a call" strip after every N questions, "See all"
 * link and "Related" row. FAQPage JSON-LD is built from the same fields in
 * inc/schema.php when "Output FAQPage schema" is on.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$items = rankinai_rows( $b['items'] ?? array() );
$every = max( 0, (int) ( $b['cta_every_n'] ?? 0 ) );
$open  = ! isset( $b['first_open'] ) || ! empty( $b['first_open'] );
echo rankinai_section_open( $args, 'faq' ); // phpcs:ignore
?>
<div class="split-2">
	<div class="split-2__aside">
		<?php echo rankinai_section_head( $b ); // phpcs:ignore ?>
		<?php if ( ! empty( $b['link_label'] ) ) : ?>
			<p class="aside-link"><?php echo rankinai_text_link( $b['link_label'], $b['link_url'] ); // phpcs:ignore ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $b['related'] ) ) : ?>
			<div class="related">
				<p class="related__label"><?php rankinai_e( $b['related_label'] ); ?></p>
				<ul>
					<?php foreach ( rankinai_rows( $b['related'] ) as $link ) : ?>
						<li><?php echo rankinai_text_link( $link['label'], $link['url'] ); // phpcs:ignore ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
	<div class="faq-list">
		<?php foreach ( $items as $n => $item ) : ?>
			<details class="faq-item"<?php echo 0 === $n && $open ? ' open' : ''; ?>>
				<summary><span class="faq-q"><?php rankinai_e( $item['question'] ); ?></span><span class="acc-icon" aria-hidden="true"><?php echo rankinai_icon( 'plus' ) . rankinai_icon( 'minus' ); // phpcs:ignore ?></span></summary>
				<div class="faq-a"><p><?php rankinai_e( $item['answer'] ); ?></p></div>
			</details>
			<?php if ( $every && 0 === ( $n + 1 ) % $every && ! empty( $b['cta_text'] ) ) : ?>
				<div class="inline-cta inline-cta--faq">
					<p class="inline-cta__text"><?php rankinai_e( $b['cta_text'] ); ?></p>
					<div class="inline-cta__actions"><?php echo rankinai_cta_book( 'faq' ); // phpcs:ignore ?></div>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
</div>
</div></section>
