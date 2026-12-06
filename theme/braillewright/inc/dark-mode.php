<?php
/**
 * Dark mode: a switch readers can press to read the site on a dark background.
 *
 * Asked for by Aaron, round 2026-12-04-websites-health-A: "Many people with low vision read better on a dark page. It's off until
 * you turn it on for a site, and you see it on the test site first."
 *
 * - Off by default, and nothing at all is printed while it is off. Customizer > Dark Mode > "Show a Dark Mode Switch for Readers?"
 *   (theme mod dark_mode_switch = yes) adds a "Dark Mode" button beside the icons in the header.
 * - A reader's choice stays in their own browser (localStorage, key braillewright-dark), so every page opens the way they left it.
 *   A small script in the head applies it before the page is drawn, so a dark page never flashes light first.
 * - The dark colors cover the reading areas: the page, the article and widget boxes, links, forms, tables and code. The header, the
 *   menu, the breadcrumbs and the footer keep the site's own colors, so logos and labels made for them stay as they are.
 * - Boxes a post paints white or light gray itself (a newsletter's sections, a table's cells) turn dark as well, and words a post
 *   colors itself (an inline color, a yellow label) are checked against what is behind them once the page is dark: any under 4.5
 *   to 1 (3 to 1 for large text) get the dark page's own color where that reads well, otherwise white or near-black. Links in a
 *   post keep an underline, since a dark label around a link no longer stands out on a dark page. All of it goes back as it was
 *   when the reader switches dark mode off (js/dark-mode.js).
 * - ?braillewright_dark=1 shows one page dark without remembering it, for previews and tests. It does nothing while the switch is off.
 * - Since 2.0.29 (Aaron, round 2026-12-05-websites-health-B q3: "Follow Each Reader's Device Setting" and "Put the Button Beside the
 *   Menu Button on Phones"): a reader whose phone or computer is set to dark gets dark pages without pressing anything, and pages
 *   follow the device when it changes, until the reader presses the switch; from then on their own choice wins. On a phone (below
 *   900 pixels, where the menu is folded away) a copy of the button stands beside the menu button, in view at the top, and the one
 *   inside the menu is hidden; on a computer it is the other way round. Only one of the two is ever shown, and both say the same.
 *
 * @package Braillewright
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'braillewright_dark_mode_enabled' ) ) {
	/**
	 * Whether the site shows the switch.
	 *
	 * @return bool
	 */
	function braillewright_dark_mode_enabled() {
		return 'yes' === get_theme_mod( 'dark_mode_switch', 'no' );
	}
}

if ( ! function_exists( 'braillewright_dark_mode_sanitize' ) ) {
	/**
	 * Yes or no, nothing else.
	 *
	 * @param string $value The value chosen.
	 * @return string
	 */
	function braillewright_dark_mode_sanitize( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}
}

if ( ! function_exists( 'braillewright_dark_mode_customize_register' ) ) {
	/**
	 * Customizer > Dark Mode. Its place in the list comes from its title (inc/customizer-order.php).
	 *
	 * @param WP_Customize_Manager $wp_customize The Customizer.
	 */
	function braillewright_dark_mode_customize_register( $wp_customize ) {
		$wp_customize->add_section(
			'braillewright_dark_mode',
			array(
				'title'    => __( 'Dark Mode', 'braillewright' ),
				'priority' => 58,
			)
		);
		$wp_customize->add_setting(
			'dark_mode_switch',
			array(
				'default'           => 'no',
				'sanitize_callback' => 'braillewright_dark_mode_sanitize',
			)
		);
		$wp_customize->add_control(
			'dark_mode_switch',
			array(
				'label'       => __( 'Show a Dark Mode Switch for Readers?', 'braillewright' ),
				'description' => __( 'Adds a Dark Mode button beside the icons in the header; on a phone it stands beside the menu button. A reader whose phone or computer is set to dark gets dark pages without pressing anything. A reader who presses the button reads every page of this site the way they chose until they press it again, and their browser remembers the choice. The header, the menu, the breadcrumbs and the footer keep their own colors.', 'braillewright' ),
				'section'     => 'braillewright_dark_mode',
				'type'        => 'radio',
				'choices'     => array(
					'no'  => __( 'No', 'braillewright' ),
					'yes' => __( 'Yes', 'braillewright' ),
				),
			)
		);
	}
}
add_action( 'customize_register', 'braillewright_dark_mode_customize_register' );

if ( ! function_exists( 'braillewright_dark_mode_early' ) ) {
	/**
	 * Before anything is drawn: the reader's own choice ("on" or "off"); with no choice made, their device's setting (2.0.29); or one
	 * page shown dark by ?braillewright_dark=1. A browser that refuses storage (a private window in some) still follows the device.
	 */
	function braillewright_dark_mode_early() {
		if ( ! braillewright_dark_mode_enabled() ) {
			return;
		}
		echo "<script id=\"braillewright-dark-mode-early\">(function(){var s=null;try{s=localStorage.getItem('braillewright-dark');}catch(e){}if(/[?&]braillewright_dark=1(&|$)/.test(location.search)||s==='on'||(s!=='off'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('braillewright-dark');}}());</script>\n";
	}
}
add_action( 'wp_head', 'braillewright_dark_mode_early', 1 );

if ( ! function_exists( 'braillewright_dark_mode_button' ) ) {
	/**
	 * The switch, beside the header's icons (header.php). Its words stay "Dark Mode"; aria-pressed says whether it is on.
	 * With 'phone' (2.0.29): the copy header.php prints beside the menu button, shown only where the menu is folded away.
	 *
	 * @param string $where '' for the header's icons, 'phone' for the copy beside the menu button.
	 */
	function braillewright_dark_mode_button( $where = '' ) {
		if ( ! braillewright_dark_mode_enabled() ) {
			return;
		}
		$id    = 'phone' === $where ? 'dark-mode-toggle-phone' : 'dark-mode-toggle';
		$class = 'phone' === $where ? 'dark-mode-toggle dark-mode-toggle-phone' : 'dark-mode-toggle';
		echo '<button type="button" id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" aria-pressed="false"><span class="dark-mode-icon" aria-hidden="true"></span>' . esc_html__( 'Dark Mode', 'braillewright' ) . '</button>';
	}
}

if ( ! function_exists( 'braillewright_dark_mode_css' ) ) {
	/**
	 * The switch's own look (in the header's icon color) and the dark colors, every one of them only under html.braillewright-dark.
	 *
	 * @return string
	 */
	function braillewright_dark_mode_css() {
		$icon   = sanitize_hex_color( (string) get_theme_mod( 'colors_header_social_icons' ) );
		$hover  = sanitize_hex_color( (string) get_theme_mod( 'colors_header_social_icons_hover' ) );
		$icon   = $icon ? $icon : '#ffffff';
		$hover  = $hover ? $hover : '#d4d4d4';
		$d      = 'html.braillewright-dark ';
		$text   = '#e6e6e6';
		$link   = '#8ab4f8';
		$boxes  = array( '.entry > article', '.comments-number', 'li.comment > article', 'li.pingback > article', '.comment-respond', '.comments-closed', '.comment-pagination', '.pagination', '.search-bottom', '.sidebar-primary .widget', '.main .sidebar-before-main-content', '.bw-search-empty', '#breadcrumbs' );
		$areas  = array( '.main', '.sidebar-primary' );
		$every  = function ( $parts, $suffix = '' ) use ( $d ) {
			return implode(
				', ',
				array_map(
					function ( $part ) use ( $d, $suffix ) {
						return $d . $part . $suffix;
					},
					$parts
				)
			);
		};
		$within = function ( $selectors ) use ( $areas, $every ) {
			$out = array();
			foreach ( $areas as $area ) {
				foreach ( (array) $selectors as $selector ) {
					$out[] = $area . ' ' . $selector;
				}
			}
			return $every( $out );
		};
		$field  = 'input:not([type="submit"]):not([type="button"]):not([type="checkbox"]):not([type="radio"]):not([type="image"])';
		$plain  = 'a:not(.wp-block-button__link):not(.wp-element-button):not(.more-link)';

		$css  = '.dark-mode-toggle { display: inline-flex; align-items: center; gap: 0.4em; min-height: 24px; margin: 0; margin-inline-start: 0.75em; padding: 0.2em 0.6em; font: inherit; font-size: 0.8125em; line-height: 1.2; color: ' . $icon . '; background: transparent; border: 1px solid currentColor; border-radius: 3px; cursor: pointer; vertical-align: middle; }';
		$css .= '.dark-mode-toggle:hover, .dark-mode-toggle:focus { color: ' . $hover . '; }';
		$css .= '.dark-mode-toggle:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }';
		$css .= '.dark-mode-toggle[aria-pressed="true"] { border-width: 2px; font-weight: 700; }';
		$css .= '.dark-mode-icon { display: inline-block; width: 0.85em; height: 0.85em; border-radius: 50%; box-shadow: inset -0.28em -0.12em 0 0 currentColor; }';
		$css .= '.dark-mode-toggle[aria-pressed="true"] .dark-mode-icon { box-shadow: inset 0 0 0 0.5em currentColor; }';
		// 2.0.29: on a phone the copy beside the menu button shows and the one in the folded menu does not; on a computer the reverse.
		// The menu button's own breakpoint (style.css: min-width 56.25em), and its complement, so no width shows both or neither.
		// Its top lines up with the menu button's: that button's 1.5em top margin, at this button's own text size (0.8125em).
		$css .= '.dark-mode-toggle-phone { vertical-align: top; margin-top: 1.846em; }';
		$css .= '@media not all and (min-width: 56.25em) { .dark-mode-toggle:not(.dark-mode-toggle-phone) { display: none; } }';
		$css .= '@media all and (min-width: 56.25em) { .dark-mode-toggle-phone { display: none; } }';

		$css .= $d . '{ color-scheme: dark; }';
		$css .= $every( array( 'body', '#overflow-container' ) ) . ' { background: #121212; color: ' . $text . '; }';
		$css .= $every( $boxes ) . ' { background: #1e1e1e; color: ' . $text . '; box-shadow: 0 0 0 1px #3a3a3a; }';
		$css .= $every( array( '.entry > article', '.widget', 'li.comment', 'li.pingback', '.bw-search-empty-title', '.post-byline', '.post-meta' ) ) . ' { color: ' . $text . '; }';
		$css .= $within( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', '.post-title', '.post-title a', '.post-title a:link', '.post-title a:visited' ) ) . ' { color: #ffffff; }';
		$css .= $within( array( $plain, $plain . ':link', $plain . ':visited' ) ) . ' { color: ' . $link . '; }';
		$css .= $within( array( $plain . ':hover', $plain . ':active', $plain . ':focus', '.post-title a:hover', '.post-title a:focus' ) ) . ' { color: #c6dafc; }';
		$css .= $every( array( '.post-content ' . $plain, '.comment-content ' . $plain ) ) . ' { text-decoration-line: underline !important; }';
		$css .= $within( array( $field, 'textarea', 'select' ) ) . ' { background: #2a2a2a !important; color: ' . $text . ' !important; border-color: #8a8a8a !important; }';
		$css .= $within( array( $field . ':focus', 'textarea:focus', 'select:focus' ) ) . ' { background: #333333 !important; outline: 2px solid ' . $link . '; }';
		$css .= $within( array( '::placeholder' ) ) . ' { color: #b8b8b8; opacity: 1; }';
		$css .= $within( array( 'input[type="submit"]', '.more-link', '.more-link:link', '.more-link:visited', '.post-tags a' ) ) . ' { color: ' . $text . '; background: transparent; border-color: ' . $text . '; }';
		$css .= $within( array( 'input[type="submit"]:hover', 'input[type="submit"]:focus', '.more-link:hover', '.more-link:focus', '.post-tags a:hover', '.post-tags a:focus' ) ) . ' { color: #121212; background: ' . $text . '; border-color: ' . $text . '; }';
		$css .= $within( array( 'pre', 'code' ) ) . ' { background: #2a2a2a; color: ' . $text . '; border-color: #3a3a3a; }';
		$css .= $within( array( 'blockquote' ) ) . ' { border-left-color: #9a9a9a; border-inline-start-color: #9a9a9a; }';
		$css .= $within( array( 'td', 'th', '.wp-block-table td', '.wp-block-table th', '.widget_calendar th', '.widget_calendar td' ) ) . ' { border-color: #5a5a5a; }';
		$css .= $within( array( '.wp-block-table thead', '.widget_calendar thead', '.wp-block-table.is-style-stripes tbody tr:nth-child(odd)' ) ) . ' { background: #2a2a2a; }';
		$css .= $within( array( 'hr', '.wp-block-separator' ) ) . ' { border-color: #3a3a3a; background-color: #3a3a3a; }';
		$css .= $within( array( '.pagination a.current', '.pagination span.current', '.sticky-status' ) ) . ' { background: #3a3a3a; color: #ffffff; }';
		$css .= $within( array( '.widget_calendar #today' ) ) . ' { background: ' . $text . '; color: #121212; }';
		$css .= $within( array( '#jp-relatedposts .jp-relatedposts-items .jp-relatedposts-post .jp-relatedposts-post-date', '#jp-relatedposts .jp-relatedposts-items .jp-relatedposts-post .jp-relatedposts-post-context', '.wp-caption-text', 'figcaption' ) ) . ' { color: #c8c8c8; opacity: 1; }';
		return $css;
	}
}

if ( ! function_exists( 'braillewright_dark_mode_assets' ) ) {
	/**
	 * The switch's script and the colors, after the Customizer's own colors (features/inc/colors.php, priority 99).
	 */
	function braillewright_dark_mode_assets() {
		if ( ! braillewright_dark_mode_enabled() ) {
			return;
		}
		$file = get_template_directory() . '/js/build/dark-mode.min.js';
		wp_enqueue_script( 'braillewright-dark-mode', get_template_directory_uri() . '/js/build/dark-mode.min.js', array(), braillewright_asset_version( $file ), true );
		wp_add_inline_style( braillewright_customizer_style_handle(), braillewright_dark_mode_css() );
	}
}
add_action( 'wp_enqueue_scripts', 'braillewright_dark_mode_assets', 100 );
