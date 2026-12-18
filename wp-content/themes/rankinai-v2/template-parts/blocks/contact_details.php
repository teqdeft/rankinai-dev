<?php
/**
 * Contact: details card + message form. Mobile order: Book a call, form,
 * details. Desktop: details card left, form right.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b = $args['block'];
echo rankinai_section_open( $args, 'contact' ); // phpcs:ignore
?>
<div class="contact-grid">
	<div class="contact-grid__book"><?php echo rankinai_cta_book( 'inline', 'btn btn--primary btn--block' ); // phpcs:ignore ?></div>
	<div class="contact-grid__form form-card" id="<?php echo esc_attr( ! empty( $b['anchor_id'] ) ? $b['anchor_id'] : 'contact-form' ); ?>">
		<p class="card-title"><?php rankinai_e( $b['form_title'] ); ?></p>
		<?php echo rankinai_contact_form( $b ); // phpcs:ignore ?>
	</div>
	<div class="contact-grid__details card">
		<p class="card-title"><?php rankinai_e( $b['details_title'] ); ?></p>
		<p><?php rankinai_e( $b['address'] ); ?></p>
		<ul class="contact-links">
			<li><a href="mailto:<?php echo esc_attr( $b['email'] ); ?>"><?php rankinai_e( $b['email'] ); ?></a></li>
			<li><a href="<?php echo esc_attr( $b['phone_href'] ); ?>"><?php rankinai_e( $b['phone'] ); ?></a></li>
			<li><a href="<?php echo esc_url( $b['linkedin_url'] ); ?>"><?php rankinai_e( $b['linkedin_label'] ); ?></a></li>
		</ul>
		<p class="contact-teqdeft"><?php rankinai_e( $b['teqdeft_line'] ); ?></p>
		<div class="contact-book"><?php echo rankinai_cta_book( 'inline' ); // phpcs:ignore ?></div>
	</div>
</div>
</div></section>
