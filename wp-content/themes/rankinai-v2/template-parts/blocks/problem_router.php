<?php
/**
 * Problem router: cards with a top rule, plus the "unsure" row.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$cards = rankinai_rows( $b['cards'] ?? array() );
echo rankinai_section_open( $args, 'problem-router' ); // phpcs:ignore
echo rankinai_section_head( $b ); // phpcs:ignore
?>
<ul class="card-grid card-grid--<?php echo count( $cards ) > 2 ? '3' : '2'; ?>" role="list">
	<?php foreach ( $cards as $card ) : ?>
		<li class="card card--rule">
			<h3 class="h3"><?php echo rankinai_heading_html( $card['title'] ); // phpcs:ignore ?></h3>
			<p><?php rankinai_e( $card['body'] ); ?></p>
			<?php if ( ! empty( $card['link_label'] ) ) : ?>
				<p class="card-link"><?php echo rankinai_text_link( $card['link_label'], $card['link_url'] ); // phpcs:ignore ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
<?php if ( ! empty( $b['unsure_text'] ) ) : ?>
	<p class="unsure-row"><span><?php rankinai_e( $b['unsure_text'] ); ?></span> <?php echo rankinai_text_link( $b['unsure_link_label'], $b['unsure_link_url'], array( 'class' => 'link-arrow link-underline' ) ); // phpcs:ignore ?></p>
<?php endif; ?>
</div></section>
