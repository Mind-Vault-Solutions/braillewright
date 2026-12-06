<!DOCTYPE html>

<html <?php language_attributes(); ?>>

<head>
	<?php wp_head(); ?>
</head>

<body id="<?php echo esc_attr( get_stylesheet() ); ?>" <?php body_class(); ?>>
<?php do_action( 'body_top' ); ?>
<?php
if ( function_exists( 'wp_body_open' ) ) {
			wp_body_open();
} else {
		do_action( 'wp_body_open' );
}
?>
<a class="skip-content" href="#main"><?php esc_html_e( 'Press "Enter" to skip to content', 'braillewright' ); ?></a>
<div id="overflow-container" class="overflow-container">
	<?php do_action( 'before_header' ); ?>
	<?php
	// Elementor `header` location
	if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'header' ) ) :
		?>
	<header class="site-header" id="site-header" role="banner">
		<div class="max-width">
			<div id="title-container" class="<?php echo esc_attr( get_theme_mod( 'logo_upload' ) ? 'title-container has-logo' : 'title-container' ); ?>">
				<?php get_template_part( 'logo' ); ?>
				<?php
				if ( get_bloginfo( 'description' ) ) {
					echo '<p class="tagline">' . esc_html( get_bloginfo( 'description' ) ) . '</p>';
				}
				?>
			</div>
			<button id="toggle-navigation" class="toggle-navigation" name="toggle-navigation" aria-expanded="false">
				<span class="screen-reader-text"><?php echo esc_html_x( 'open menu', 'verb: open the menu', 'braillewright' ); ?></span>
				<?php echo braillewright_svg_output( 'toggle-navigation' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns a hardcoded literal SVG; no user data. ?>
			</button>
			<?php braillewright_dark_mode_button( 'phone' ); // 2.0.29: on a phone the Dark Mode button stands here, in view, not inside the folded menu. ?>
			<div id="menu-primary-container" class="menu-primary-container">
				<div class="icon-container">
					<?php braillewright_social_icons_output(); ?>
					<?php get_template_part( 'content/search-bar' ); ?>
					<?php braillewright_dark_mode_button(); ?>
				</div>
				<?php get_template_part( 'menu', 'primary' ); ?>
			</div>
		</div>
	</header>
	<?php endif; ?>
	<?php do_action( 'after_header' ); ?>
	<div id="primary-container" class="primary-container">
		<div class="max-width">
			<?php
			// The theme's own breadcrumbs hook in here (inc/breadcrumbs.php): inside the content
			// area but before the main landmark, so "skip to content" moves past them.
			do_action( 'before_main' );
			?>
			<section id="main" class="main" role="main">
				<?php
				do_action( 'main_top' );
				// Yoast SEO's breadcrumbs, kept for sites that switched them on in Yoast before the
				// theme had its own. Never both: the theme's replace them once switched on.
				if ( function_exists( 'yoast_breadcrumb' ) && ! braillewright_breadcrumbs_enabled() ) {
					yoast_breadcrumb( '<p id="breadcrumbs">', '</p>' );
				}
