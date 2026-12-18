<?php
/**
 * Hero (one H1 per page). Variants: split, page, audit, centred.
 * Decorative cards are aria-hidden, have no headings and are hidden on mobile.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b        = $args['block'];
$s        = $args['settings'];
$variant  = $b['variant'] ?? 'page';
$variant  = in_array( $variant, array( 'split', 'page', 'audit', 'centred' ), true ) ? $variant : 'page';
$anchor   = ! empty( $b['anchor_id'] ) ? ' id="' . esc_attr( $b['anchor_id'] ) . '"' : '';
$crumb    = rankinai_breadcrumb();
$updated  = 'hero' === ( $s['last_updated_position'] ?? '' ) ? rankinai_last_updated_html() : '';
$ctas     = '';
if ( ! empty( $b['primary_cta'] ) || ! empty( $b['secondary_cta'] ) ) {
	$ctas = '<div class="btn-row">' . ( ! empty( $b['primary_cta'] ) ? rankinai_cta_book( 'hero' ) : '' ) . ( ! empty( $b['secondary_cta'] ) ? rankinai_cta_audit( 'hero' ) : '' ) . '</div>';
}
$legal = 'bottom' === ( $s['last_updated_position'] ?? '' );

if ( 'centred' === $variant ) :
	$rec = rankinai_success_record( 'r', 'audit' );
	?>
<section class="hero hero--centred band band--cream"<?php echo $anchor; // phpcs:ignore ?>>
	<div class="container">
		<div class="confirm-card">
			<span class="confirm-icon" aria-hidden="true"><?php echo rankinai_icon( 'check', 20 ); // phpcs:ignore ?></span>
			<h1 class="h2"><?php echo rankinai_heading_html( $b['heading'] ); // phpcs:ignore ?></h1>
			<?php
			if ( $rec && ! empty( $rec['valid'] ) && ! empty( $b['receipt'] ) ) :
				$tokens = array(
					'{submitted website URL}' => '<strong class="token">' . esc_html( $rec['url'] ) . '</strong>',
					'{submitted email}'       => '<strong class="token">' . esc_html( $rec['email'] ) . '</strong>',
				);
				$line   = esc_html( $b['receipt'] );
				if ( ! empty( $rec['copy_sent'] ) && ! empty( $b['receipt_copy'] ) ) {
					$line .= ' ' . esc_html( $b['receipt_copy'] );
				}
				?>
				<p class="receipt"><?php echo strtr( $line, $tokens ); // phpcs:ignore ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $b['steps'] ) ) : ?>
				<div class="next-steps">
					<p class="next-steps__intro"><?php rankinai_e( $b['list_intro'] ); ?></p>
					<ol role="list">
						<?php foreach ( rankinai_rows( $b['steps'] ) as $n => $step ) : ?>
							<li><span class="num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span><span><?php rankinai_e( $step['text'] ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $b['outro'] ) ) : ?>
				<p class="confirm-outro"><?php rankinai_e( $b['outro'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $b['primary_cta'] ) ) : ?>
				<?php echo rankinai_cta_book( 'hero', 'btn btn--primary btn--block' ); // phpcs:ignore ?>
			<?php endif; ?>
			<?php if ( ! empty( $b['links'] ) ) : ?>
				<ul class="link-row">
					<?php foreach ( rankinai_rows( $b['links'] ) as $link ) : ?>
						<li><?php echo rankinai_text_link( $link['label'], $link['url'] ); // phpcs:ignore ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
	<?php
	return;
endif;

if ( 'audit' === $variant ) :
	?>
<section class="hero hero--audit band band--cream"<?php echo $anchor; // phpcs:ignore ?>>
	<div class="container">
		<?php echo $crumb; // phpcs:ignore ?>
		<div class="audit-grid">
			<h1 class="h1 audit-grid__h1"><?php echo rankinai_heading_html( $b['heading'] ); // phpcs:ignore ?></h1>
			<?php if ( ! empty( $b['lead'] ) ) : ?>
				<p class="lead audit-grid__lead"><?php rankinai_e( $b['lead'] ); ?></p>
			<?php endif; ?>
			<?php if ( $args['form'] ) : ?>
				<div class="audit-grid__form form-card" id="<?php echo esc_attr( $args['form']['anchor_id'] ? $args['form']['anchor_id'] : 'audit-form' ); ?>">
					<?php echo rankinai_audit_form( $args['form'] ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<div class="audit-grid__body">
				<?php if ( ! empty( $b['body'] ) ) : ?>
					<p class="answer-first"><?php rankinai_e( $b['body'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $b['bullets'] ) ) : ?>
					<p class="bullets-intro"><?php rankinai_e( $b['bullets_intro'] ); ?></p>
					<ul class="ticks ticks--list">
						<?php foreach ( rankinai_rows( $b['bullets'] ) as $item ) : ?>
							<li><?php echo rankinai_icon( 'check' ); // phpcs:ignore ?><span><?php rankinai_e( $item['text'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $b['text_link_label'] ) ) : ?>
					<p class="hero-link"><?php echo rankinai_text_link( $b['text_link_label'], $b['text_link_url'] ); // phpcs:ignore ?></p>
				<?php endif; ?>
				<?php echo $updated; // phpcs:ignore ?>
			</div>
		</div>
	</div>
</section>
	<?php
	return;
endif;
?>
<section class="hero hero--<?php echo esc_attr( $variant ); ?> band band--cream<?php echo $legal ? ' hero--legal' : ''; ?>"<?php echo $anchor; // phpcs:ignore ?>>
	<div class="container">
		<?php echo $crumb; // phpcs:ignore ?>
		<div class="hero__grid">
			<div class="hero__text">
				<?php if ( ! empty( $b['eyebrow'] ) ) : ?>
					<p class="eyebrow"><?php rankinai_e( $b['eyebrow'] ); ?></p>
				<?php endif; ?>
				<h1 class="h1"><?php echo rankinai_heading_html( $b['heading'] ); // phpcs:ignore ?></h1>
				<?php if ( ! empty( $b['lead'] ) ) : ?>
					<p class="lead"><?php rankinai_e( $b['lead'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $b['body'] ) ) : ?>
					<p class="hero__body answer-first"><?php rankinai_e( $b['body'] ); ?></p>
				<?php endif; ?>
				<?php echo $ctas; // phpcs:ignore ?>
				<?php if ( ! empty( $b['ticks'] ) ) : ?>
					<ul class="ticks">
						<?php foreach ( rankinai_rows( $b['ticks'] ) as $tick ) : ?>
							<li><?php echo rankinai_icon( 'check' ); // phpcs:ignore ?><span><?php rankinai_e( $tick['text'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $b['pills'] ) ) : ?>
					<ul class="pills">
						<?php foreach ( rankinai_rows( $b['pills'] ) as $pill ) : ?>
							<li><a class="pill" href="#<?php echo esc_attr( $pill['anchor'] ); ?>"><span><?php rankinai_e( $pill['label'] ); ?></span><?php echo rankinai_icon( 'down' ); // phpcs:ignore ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php echo $updated; // phpcs:ignore ?>
			</div>
			<?php if ( 'split' === $variant && 'none' !== ( $b['visual'] ?? 'none' ) && ! empty( $b['visual_items'] ) ) : ?>
				<div class="hero__visual" aria-hidden="true">
					<div class="visual-card visual-card--<?php echo esc_attr( $b['visual'] ); ?>">
						<span class="visual-dots"><i></i><i></i><i></i></span>
						<div class="visual-panel">
							<?php if ( ! empty( $b['visual_title'] ) ) : ?>
								<span class="visual-title"><?php rankinai_e( $b['visual_title'] ); ?></span>
							<?php endif; ?>
							<?php
							$icons = array( 'chat', 'check', 'cursor', 'calendar' );
							$items = rankinai_rows( $b['visual_items'] );
							foreach ( $items as $n => $item ) :
								$icon = 'journey' === $b['visual'] ? ( $icons[ $n ] ?? 'check' ) : 'check';
								$last = 'journey' === $b['visual'] && count( $items ) - 1 === $n;
								?>
								<span class="visual-row<?php echo $last ? ' is-final' : ''; ?>"><span class="visual-icon"><?php echo rankinai_icon( $icon ); // phpcs:ignore ?></span><span><?php rankinai_e( $item['text'] ); ?></span></span>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
