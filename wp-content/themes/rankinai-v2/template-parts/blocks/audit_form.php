<?php
/**
 * Audit form on its own (the audit hero normally renders it inline).
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$b = $args['block'];
echo rankinai_section_open( $args, 'audit-form-section' ); // phpcs:ignore
?>
<div class="form-card form-card--narrow" id="<?php echo esc_attr( ! empty( $b['anchor_id'] ) ? $b['anchor_id'] : 'audit-form' ); ?>">
	<?php echo rankinai_audit_form( $b ); // phpcs:ignore ?>
</div>
</div></section>
