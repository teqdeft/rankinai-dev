<?php
/**
 * 404: keeps the 404 status and links to Home, both services and the two CTAs.
 * The heading is not in the step 3 copy (flagged for Content & PR).
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

status_header( 404 );
get_header();
?>
<section class="hero hero--page band band--cream">
	<div class="container">
		<div class="hero__text">
			<h1 class="h1">Page not found</h1>
			<div class="btn-row">
				<?php echo rankinai_cta_book( 'hero' ) . rankinai_cta_audit( 'hero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<ul class="link-list">
				<li><?php echo rankinai_text_link( 'Back to the homepage', '/' ); // phpcs:ignore ?></li>
				<li><?php echo rankinai_text_link( 'AI Visibility (AEO/GEO)', '/ai-visibility/' ); // phpcs:ignore ?></li>
				<li><?php echo rankinai_text_link( 'Website Conversion (CRO)', '/website-conversion/' ); // phpcs:ignore ?></li>
			</ul>
		</div>
	</div>
</section>
<?php
get_footer();
