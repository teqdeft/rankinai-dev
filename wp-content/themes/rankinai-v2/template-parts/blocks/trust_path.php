<?php
/**
 * Trust path: 4 stops ending with parent company Teqdeft (or RankinAI on About).
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b     = $args['block'];
$steps = rankinai_rows( $b['steps'] ?? array() );
echo rankinai_section_open( $args, 'trust-path' ); // phpcs:ignore
echo rankinai_section_head( $b ); // phpcs:ignore
?>
<ol class="trust" role="list">
	<?php foreach ( $steps as $n => $step ) : ?>
		<li class="trust__stop<?php echo count( $steps ) - 1 === $n ? ' is-last' : ''; ?>">
			<span class="trust__dot" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span>
			<h3 class="h3"><?php echo rankinai_heading_html( $step['title'] ); // phpcs:ignore ?></h3>
			<p><?php rankinai_e( $step['body'] ); ?></p>
		</li>
	<?php endforeach; ?>
</ol>
</div></section>
