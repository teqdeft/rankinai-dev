<?php
/**
 * Fallback template. Phase 1 has no blog, so anything that lands here renders
 * like a page or as a 404.
 *
 * @package RankinAI
 */

if ( is_singular() ) {
	require __DIR__ . '/page.php';
	return;
}
require __DIR__ . '/404.php';
