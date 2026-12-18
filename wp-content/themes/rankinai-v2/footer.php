<?php
/**
 * Footer: green, 4 columns on desktop, stacked on mobile. Copy from chrome.md.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$rankinai_links = array(
	'AI Visibility'      => '/ai-visibility/',
	'Website Conversion' => '/website-conversion/',
	'Visibility Audit'   => '/visibility-audit/',
	'Book a call'        => '{calendly}',
	'About'              => '/about/',
	'How we work'        => '/how-we-work/',
	'Questions'          => '/questions/',
	'Contact'            => '/contact/',
	'Privacy'            => '/privacy/',
	'Terms'              => '/terms/',
);
$rankinai_cols  = (array) rankinai_opt( 'footer_columns' );
?>
</main>
<footer class="site-footer">
	<div class="container">
		<div class="footer-grid">
			<div class="footer-brand">
				<a class="footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/logo/wordmark-cream-terracotta-transparent.svg' ) ); ?>" alt="<?php echo esc_attr( rankinai_opt( 'logo_alt' ) ); ?>" width="135" height="28" loading="lazy" decoding="async"></a>
				<p class="footer-line"><?php rankinai_e( rankinai_opt( 'footer_brand_line' ) ); ?></p>
				<p><?php rankinai_e( rankinai_opt( 'address' ) ); ?></p>
				<p><a href="mailto:<?php echo esc_attr( rankinai_opt( 'email' ) ); ?>"><?php rankinai_e( rankinai_opt( 'email' ) ); ?></a><br><a href="<?php echo esc_attr( rankinai_opt( 'phone_href' ) ); ?>"><?php rankinai_e( rankinai_opt( 'phone' ) ); ?></a></p>
				<p><a class="footer-linkedin" href="<?php echo esc_url( rankinai_opt( 'linkedin_url' ) ); ?>" aria-label="<?php echo esc_attr( rankinai_opt( 'linkedin_aria' ) ); ?>"><?php rankinai_e( rankinai_opt( 'linkedin_label' ) ); ?></a></p>
			</div>
			<?php foreach ( $rankinai_cols as $rankinai_title => $rankinai_items ) : ?>
				<div class="footer-col">
					<p class="footer-title"><?php rankinai_e( $rankinai_title ); ?></p>
					<ul>
						<?php foreach ( (array) $rankinai_items as $rankinai_label ) : ?>
							<?php $rankinai_target = $rankinai_links[ $rankinai_label ] ?? ''; ?>
							<li><a href="<?php echo esc_url( rankinai_url( $rankinai_target ) ); ?>"<?php echo '{calendly}' === $rankinai_target ? ' data-calendly' : ''; ?>><?php rankinai_e( $rankinai_label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="footer-bottom">
			<p><?php echo esc_html( str_replace( '{current year}', wp_date( 'Y' ), (string) rankinai_opt( 'copyright' ) ) ); ?></p>
		</div>
	</div>
</footer>
<?php if ( rankinai_opt( 'sticky_cta' ) && '/visibility-audit/booked/' !== rankinai_current_path() ) : ?>
<div class="sticky-cta" hidden>
	<?php echo rankinai_cta_book( 'inline', 'btn btn--primary' ) . rankinai_cta_audit( 'inline', 'btn btn--secondary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
