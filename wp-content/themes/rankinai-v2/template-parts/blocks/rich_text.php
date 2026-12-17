<?php
/**
 * Rich text (legal pages): H2/H3 body in a 720px column, an "On this page"
 * contents list built from the H2s, and "Last updated" at the bottom.
 * H2 ids are generated from the heading text with sanitize_title() and
 * de-duplicated, so editors never set ids by hand. The contents list is a
 * sidebar on desktop and a collapsed <details> on mobile.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b       = $args['block'];
$content = (string) ( $b['content'] ?? '' );
$toc     = array();
$used    = array();
$content = preg_replace_callback(
	'#<h2([^>]*)>(.*?)</h2>#is',
	function ( $m ) use ( &$toc, &$used ) {
		$text = trim( wp_strip_all_tags( $m[2] ) );
		if ( preg_match( '/\sid=["\']([^"\']+)["\']/', $m[1], $idm ) ) {
			$id = $idm[1];
		} else {
			$base = sanitize_title( $text );
			$id   = $base ? $base : 'section';
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$m[1] .= ' id="' . esc_attr( $id ) . '"';
		}
		$used[ $id ] = true;
		$toc[]       = array( $id, $text );
		return '<h2' . $m[1] . '>' . $m[2] . '</h2>';
	},
	$content
);
$content = rankinai_mark_placeholders( rankinai_clean_text( $content ) );
$show    = ! empty( $b['toc'] ) && $toc;
$label   = ! empty( $b['toc_label'] ) ? $b['toc_label'] : '';
$list    = '';
foreach ( $toc as $entry ) {
	$list .= '<li><a href="#' . esc_attr( $entry[0] ) . '">' . esc_html( $entry[1] ) . '</a></li>';
}
?>
<section class="section band band--<?php echo esc_attr( $args['tone'] ); ?> legal"<?php echo ! empty( $b['anchor_id'] ) ? ' id="' . esc_attr( $b['anchor_id'] ) . '"' : ''; ?>>
	<div class="container legal__grid<?php echo $show ? '' : ' legal__grid--single'; ?>">
		<?php if ( $show ) : ?>
			<nav class="toc toc--desktop" aria-label="<?php echo esc_attr( $label ); ?>">
				<p class="toc__label"><?php rankinai_e( $label ); ?></p>
				<ul><?php echo $list; // phpcs:ignore ?></ul>
			</nav>
			<details class="toc toc--mobile">
				<summary><span><?php rankinai_e( $label ); ?></span><?php echo rankinai_icon( 'down' ); // phpcs:ignore ?></summary>
				<ul><?php echo $list; // phpcs:ignore ?></ul>
			</details>
		<?php endif; ?>
		<div class="prose">
			<?php echo wp_kses_post( $content ); ?>
			<?php if ( 'bottom' === ( $args['settings']['last_updated_position'] ?? '' ) ) : ?>
				<div class="prose__updated"><?php echo rankinai_last_updated_html(); // phpcs:ignore ?></div>
			<?php endif; ?>
		</div>
	</div>
</section>
