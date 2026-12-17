<?php
/**
 * Process timeline: a semantic <ol>, one <h3> per step. Visible numbers are
 * aria-hidden (the <ol> carries the order). Accordion style uses native
 * <details> with step 01 open; every step body is in the HTML on load.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$style = in_array( $b['style'] ?? '', array( 'accordion', 'grid', 'cards', 'rows' ), true ) ? $b['style'] : 'grid';
$steps = rankinai_rows( $b['steps'] ?? array() );
echo rankinai_section_open( $args, 'process process--' . $style ); // phpcs:ignore

if ( 'accordion' === $style ) :
	?>
	<div class="split-2">
		<div class="split-2__aside">
			<?php echo rankinai_section_head( $b ); // phpcs:ignore ?>
			<?php if ( ! empty( $b['link_label'] ) ) : ?>
				<p class="aside-link"><?php echo rankinai_text_link( $b['link_label'], $b['link_url'] ); // phpcs:ignore ?></p>
			<?php endif; ?>
		</div>
		<ol class="accordion" role="list">
			<?php foreach ( $steps as $n => $step ) : ?>
				<li>
					<details class="acc-item"<?php echo 0 === $n ? ' open' : ''; ?>>
						<summary>
							<span class="step-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span>
							<h3 class="h3"><?php echo rankinai_heading_html( $step['title'] ); // phpcs:ignore ?></h3>
							<span class="acc-icon" aria-hidden="true"><?php echo rankinai_icon( 'plus' ) . rankinai_icon( 'minus' ); // phpcs:ignore ?></span>
						</summary>
						<div class="acc-body"><p><?php rankinai_e( $step['body'] ); ?></p></div>
					</details>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
	<?php
else :
	echo rankinai_section_head( $b ); // phpcs:ignore
	?>
	<ol class="steps steps--<?php echo esc_attr( $style ); ?> steps--n<?php echo count( $steps ); ?>" role="list">
		<?php foreach ( $steps as $n => $step ) : ?>
			<li class="step">
				<div class="step__head">
					<span class="step-num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span>
					<h3 class="h3"><?php echo rankinai_heading_html( $step['title'] ); // phpcs:ignore ?></h3>
				</div>
				<p class="step__body"><?php rankinai_e( $step['body'] ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php if ( ! empty( $b['link_label'] ) ) : ?>
		<p class="aside-link"><?php echo rankinai_text_link( $b['link_label'], $b['link_url'] ); // phpcs:ignore ?></p>
	<?php endif; ?>
	<?php
endif;
?>
</div></section>
