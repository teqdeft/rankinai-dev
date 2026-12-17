<?php
/**
 * About: founder bio with headshot (65%) and the entity facts card (35%).
 * Headshot: <picture> with 400w/800w WebP and the JPG fallback, not lazy,
 * 180px desktop / 160px mobile.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b   = $args['block'];
$img = get_theme_file_uri( 'assets/img/' );
echo rankinai_section_open( $args, 'founder' ); // phpcs:ignore
?>
<div class="founder-grid">
	<div class="founder-grid__main">
		<?php echo rankinai_section_head( $b ); // phpcs:ignore ?>
		<div class="founder-bio">
			<picture class="headshot">
				<source type="image/webp" srcset="<?php echo esc_url( $img . 'kulwant-singh-headshot-400.webp' ); ?> 400w, <?php echo esc_url( $img . 'kulwant-singh-headshot-800.webp' ); ?> 800w" sizes="(max-width: 640px) 160px, 180px">
				<img src="<?php echo esc_url( $img . 'kulwant-singh-headshot-800.jpg' ); ?>" width="400" height="400" alt="<?php echo esc_attr( rankinai_clean_text( $b['headshot_alt'] ) ); ?>" decoding="async">
			</picture>
			<p><?php rankinai_e( $b['bio'] ); ?></p>
		</div>
	</div>
	<dl class="facts card">
		<?php foreach ( rankinai_rows( $b['facts'] ?? array() ) as $fact ) : ?>
			<div class="facts__row">
				<dt><?php rankinai_e( $fact['label'] ); ?></dt>
				<dd>
					<?php if ( ! empty( $fact['url'] ) ) : ?>
						<a href="<?php echo esc_url( $fact['url'], array( 'http', 'https', 'mailto', 'tel' ) ); ?>"><?php rankinai_e( $fact['value'] ); ?></a>
					<?php else : ?>
						<?php rankinai_e( $fact['value'] ); ?>
					<?php endif; ?>
				</dd>
			</div>
		<?php endforeach; ?>
	</dl>
</div>
</div></section>
