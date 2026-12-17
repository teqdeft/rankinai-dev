<?php
/**
 * Options compared: a real <table> on desktop and <dl> cards on mobile, with
 * the same rows. Both are in the HTML; CSS shows one and display:none hides
 * the other from assistive tech. No price column.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b       = $args['block'];
$cols    = array_map( fn( $c ) => (string) ( $c['label'] ?? '' ), rankinai_rows( $b['columns'] ?? array() ) );
$rows    = rankinai_rows( $b['rows'] ?? array() );
$keys    = array( 'diy', 'general', 'rankinai' );
$head_id = ! empty( $b['anchor_id'] ) ? $b['anchor_id'] : 'compare-' . (int) $args['index'];
$b2      = $b;

$b2['anchor_id'] = $head_id;
echo rankinai_section_open( $args, 'compare' ); // phpcs:ignore
echo rankinai_section_head( $b2, 'section-head section-head--narrow' ); // phpcs:ignore
?>
<div class="cmp-table-wrap">
	<table class="cmp-table" aria-labelledby="<?php echo esc_attr( $head_id ); ?>">
		<thead>
			<tr>
				<?php foreach ( $cols as $n => $label ) : ?>
					<th scope="col"<?php echo 3 === $n ? ' class="is-us"' : ''; ?>><?php rankinai_e( $label ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<th scope="row"><?php rankinai_e( $row['criterion'] ); ?></th>
					<?php foreach ( $keys as $n => $key ) : ?>
						<td<?php echo 2 === $n ? ' class="is-us"' : ''; ?>><?php rankinai_e( $row[ $key ] ?? '' ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
<div class="cmp-cards">
	<?php foreach ( $rows as $row ) : ?>
		<dl class="cmp-card">
			<dt><?php rankinai_e( $row['criterion'] ); ?></dt>
			<?php foreach ( $keys as $n => $key ) : ?>
				<dd<?php echo 2 === $n ? ' class="is-us"' : ''; ?>><span class="cmp-label"><?php rankinai_e( $cols[ $n + 1 ] ?? '' ); ?></span><span class="cmp-value"><?php rankinai_e( $row[ $key ] ?? '' ); ?></span></dd>
			<?php endforeach; ?>
		</dl>
	<?php endforeach; ?>
</div>
</div></section>
