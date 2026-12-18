<?php
/**
 * Header: skip link, sticky bar, desktop nav, mobile bar and drawer.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

$rankinai_path = rankinai_current_path();
$rankinai_nav  = rankinai_opt( 'nav' );
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php rankinai_e( rankinai_opt( 'skip_link' ) ); ?></a>
<header class="site-header">
	<div class="container header-bar">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/logo/wordmark-green-terracotta-transparent.svg' ) ); ?>" alt="<?php echo esc_attr( rankinai_opt( 'logo_alt' ) ); ?>" width="135" height="28"></a>
		<nav class="nav-desktop">
			<ul>
				<?php foreach ( (array) $rankinai_nav as $rankinai_item ) : ?>
					<li><a href="<?php echo esc_url( rankinai_url( $rankinai_item['url'] ) ); ?>"<?php echo $rankinai_item['url'] === $rankinai_path ? ' aria-current="page"' : ''; ?>><?php rankinai_e( $rankinai_item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div class="header-actions">
			<?php echo rankinai_cta_book( 'header', 'btn btn--primary btn--compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="drawer" aria-label="<?php echo esc_attr( rankinai_opt( 'menu_open_label' ) ); ?>" data-label-open="<?php echo esc_attr( rankinai_opt( 'menu_open_label' ) ); ?>" data-label-close="<?php echo esc_attr( rankinai_opt( 'menu_close_label' ) ); ?>">
				<?php echo rankinai_icon( 'menu', 20 ) . rankinai_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>
	<div class="drawer" id="drawer" hidden>
		<nav class="drawer-nav">
			<ul>
				<?php foreach ( (array) $rankinai_nav as $rankinai_item ) : ?>
					<li><a href="<?php echo esc_url( rankinai_url( $rankinai_item['url'] ) ); ?>"<?php echo $rankinai_item['url'] === $rankinai_path ? ' aria-current="page"' : ''; ?>><span><?php rankinai_e( $rankinai_item['label'] ); ?></span><?php echo rankinai_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div class="drawer-cta"><?php echo rankinai_cta_audit( 'header', 'btn btn--secondary btn--block' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	</div>
</header>
<main id="main" tabindex="-1">
