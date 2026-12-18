<?php
/**
 * Default page: renders the page's sections (ACF Flexible Content, or the
 * bundled copy when ACF is inactive or the page has not been filled yet).
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/sections' );
get_footer();
