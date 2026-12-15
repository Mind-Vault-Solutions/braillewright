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
 * - Since 2.0.30 (Aaron, round 2026-12-05-dka-dark-signature-B q2: "Move Them Into Braillewright, Template-First"): Pictures for
 *   Dark Mode (theme mod dark_mode_pictures), one picture per line, its address and then the address of a version made for a dark
 *   page. On a dark page each such picture shows that version in its own box, so its size, link and description stay the same;
 *   light pages are not touched, and nothing is printed while the box is empty, the default. Made for drkirkadams.com's signature
 *   (a photo ring, logos with dark lettering, a book on a white box), whose rules had lived in that site's Additional CSS.
 * - Since 2.0.31 (Aaron, December 6, 2026, on toptechtidbits.com/directories/: "the numbers are underlined, and they shouldn't be";
 *   found across that site by a whole-site review, Braillewright ops/dark_site_scan.mjs): only a link inside a sentence is
 *   underlined, never a button, a bar or a link standing alone; page fades are off while js/dark-mode.js measures, so words on a
 *   box fading to dark are no longer painted near-black; a dark focus ring is drawn white while its control has keyboard focus;
 *   and Jetpack's Share buttons get dark colors of their own.
 * - Since 2.0.32 (Aaron, round 2026-12-06-ain-dark-mode-site-A q2: "Fix It in the Theme Now, Staging First"): Jetpack's
 *   infinite-scroll footer, the bar fixed to the bottom of list pages (front page, categories, search, authors), is dark on a dark
 *   page, with its words as they read in light mode. It had stayed near-white (rgba(255, 255, 255, 0.8)), outside the content
 *   area js/dark-mode.js works in (found by the Access Information News review, December 6, 2026).
 * - Also in 2.0.32 (found by the drkirkadams.com review, December 7, 2026): dividing lines stay plain to see on a dark page. The
 *   theme's own lines are drawn #8a8a8a (they were #3a3a3a, 1.5 to 1 on the article box), and a line a post paints itself for a
 *   white page (an <hr> with an inline black fill: 177 of them on 32 drkirkadams.com pages) is redrawn in that gray by
 *   js/dark-mode.js when it measures under 3 to 1, so a page's sections no longer run together.
 * - Since 2.0.33 (Aaron, round 2026-12-07-dka-dark-mode-A q5: "Make Them Dark in Dark Mode"): a dropdown menu that opens as a box
 *   over the page, 900 pixels and wider, is dark on a dark page with light words; it had stayed the site's white box. The menu bar
 *   itself, and a dropdown inside the folded phone menu, keep the site's own colors.
 * - Since 2.0.35 (found writing to Casey Mathews of webfriendlyhelp.com, December 15, 2026, on Aaron's answer to round
 *   2026-12-14-wordpress-eleven-A q3): Pictures for Dark Mode takes a picture whose file name holds a letter outside plain ASCII
 *   (his logo, "Web-Friendly-Help-150-×-150-px-2.png"), written as the page writes it or percent-encoded, and matches it both ways.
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

if ( ! function_exists( 'braillewright_dark_mode_encode_letters' ) ) {
	/**
	 * An address with its letters outside plain ASCII percent-encoded, as a browser sends it: "Help-150-×-150" becomes
	 * "Help-150-%C3%97-150". Everything else is left as it is.
	 *
	 * @param string $address An address.
	 * @return string
	 */
	function braillewright_dark_mode_encode_letters( $address ) {
		return (string) preg_replace_callback(
			'/[^\x00-\x7F]+/',
			function ( $m ) {
				return rawurlencode( $m[0] );
			},
			(string) $address
		);
	}
}

if ( ! function_exists( 'braillewright_dark_mode_picture_pair' ) ) {
	/**
	 * One line of Pictures for Dark Mode, read: a picture's address and its dark version's, separated by spaces (a "|", "=>" or
	 * "→" between them is allowed too). Both must be http or https addresses; the first one's path is what a picture on the page
	 * is matched by, so it may hold only the characters a file path needs, and the second may hold nothing that could end a CSS
	 * url() or a style element. Anything else is not a pair.
	 *
	 * Since 2.0.35, a file name with a letter outside plain ASCII is accepted as a page writes it or percent-encoded (Casey
	 * Mathews' logo on webfriendlyhelp.com, "Web-Friendly-Help-150-×-150-px-2.png", December 15, 2026: the line was dropped on
	 * save, and its encoded form never matched). A page writes such a name either way (the "×" itself in a picture that loads
	 * late, "%C3%97" in the copy WordPress.com's image server draws), and a selector matches the src as written, so the path
	 * comes back decoded too when that differs.
	 *
	 * @param string $line One line.
	 * @return array|null array( picture address, dark version's address, picture's path, the path decoded or '' ), or null.
	 */
	function braillewright_dark_mode_picture_pair( $line ) {
		$parts = preg_split( '/(?:\s|\||=>|\x{2192})+/u', trim( (string) $line ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $parts ) || 2 !== count( $parts ) ) {
			return null;
		}
		$parts = array_map( 'braillewright_dark_mode_encode_letters', $parts );
		foreach ( $parts as $part ) {
			if ( ! preg_match( '#^https?://[^\s"\'()\\\\<>{};]+$#i', $part ) || esc_url_raw( $part, array( 'http', 'https' ) ) !== $part ) {
				return null;
			}
		}
		$path = wp_parse_url( $parts[0], PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '#^/[A-Za-z0-9._~%/-]*[A-Za-z0-9_~%-]\.[A-Za-z0-9]+$#', $path ) ) {
			return null;
		}
		// Decoded, it may hold only what the path above allows plus letters outside ASCII (never a quote, a bracket, a space or a
		// control character), and it must be whole UTF-8: preg_match with /u refuses anything else.
		$plain = '';
		if ( false !== strpos( $path, '%' ) ) {
			$decoded = rawurldecode( $path );
			if ( $decoded !== $path && preg_match( '#^/[A-Za-z0-9._~/\x{A0}-\x{10FFFF}-]+$#u', $decoded ) ) {
				$plain = $decoded;
			}
		}
		return array( $parts[0], $parts[1], $path, $plain );
	}
}

if ( ! function_exists( 'braillewright_dark_mode_pictures_sanitize' ) ) {
	/**
	 * Keeps the lines that are pairs, one per line, each once; everything else is left out on save.
	 *
	 * @param string $value What was typed.
	 * @return string
	 */
	function braillewright_dark_mode_pictures_sanitize( $value ) {
		$out = array();
		foreach ( (array) preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
			$pair = braillewright_dark_mode_picture_pair( $line );
			if ( $pair ) {
				$out[ $pair[2] ] = $pair[0] . ' ' . $pair[1];
			}
		}
		return implode( "\n", $out );
	}
}

if ( ! function_exists( 'braillewright_dark_mode_pictures_css' ) ) {
	/**
	 * For each pair, a rule under html.braillewright-dark: the picture's own drawing is moved out of its box and the dark version
	 * is drawn in its place, the size of the box, so the picture keeps its size, link and alt text. Empty when there are none.
	 *
	 * @param string|null $value The pairs; null reads Pictures for Dark Mode.
	 * @return string
	 */
	function braillewright_dark_mode_pictures_css( $value = null ) {
		if ( null === $value ) {
			$value = (string) get_theme_mod( 'dark_mode_pictures', '' );
		}
		$css = '';
		foreach ( (array) preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
			$pair = braillewright_dark_mode_picture_pair( $line );
			if ( $pair ) {
				$selector = 'html.braillewright-dark img[src*="' . $pair[2] . '"]';
				if ( '' !== $pair[3] ) {
					$selector .= ', html.braillewright-dark img[src*="' . $pair[3] . '"]'; // 2.0.35: the name as a page writes it.
				}
				$css .= $selector . ' { object-position: -10000px 0; background: url("' . $pair[1] . '") center / contain no-repeat; }';
			}
		}
		return $css;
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
				'description' => __( 'Adds a Dark Mode button beside the icons in the header; on a phone it stands beside the menu button. A reader whose phone or computer is set to dark gets dark pages without pressing anything. A reader who presses the button reads every page of this site the way they chose until they press it again, and their browser remembers the choice. The header, the menu bar, the breadcrumbs and the footer keep their own colors; a dropdown menu that opens over the page turns dark.', 'braillewright' ),
				'section'     => 'braillewright_dark_mode',
				'type'        => 'radio',
				'choices'     => array(
					'no'  => __( 'No', 'braillewright' ),
					'yes' => __( 'Yes', 'braillewright' ),
				),
			)
		);
		$wp_customize->add_setting(
			'dark_mode_pictures',
			array(
				'default'           => '',
				'sanitize_callback' => 'braillewright_dark_mode_pictures_sanitize',
			)
		);
		$wp_customize->add_control(
			'dark_mode_pictures',
			array(
				'label'       => __( 'Pictures for Dark Mode', 'braillewright' ),
				'description' => __( 'For a picture made for a light page, such as a logo with dark lettering or a photo on a white box, give a version made for a dark page. One picture per line: its address as it appears on your pages, a space, then the address of its dark version. On a dark page the picture shows that version and keeps its size, link and description; light pages are not changed. Lines that are not two picture addresses are left out when you save.', 'braillewright' ),
				'section'     => 'braillewright_dark_mode',
				'type'        => 'textarea',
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
		$tags   = '.post-tags ' . $plain;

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
		// 2.0.31: only a link inside a sentence is underlined (js/dark-mode.js marks it bw-dark-in-text); a button, a bar or a link with
		// nothing written beside it keeps its light-page look. Before, every link in a post was underlined, buttons and bars included.
		$css .= $every( array( '.post-content ' . $plain . '.bw-dark-in-text', '.comment-content ' . $plain . '.bw-dark-in-text' ) ) . ' { text-decoration-line: underline !important; }';
		// 2.0.31: no page fades while the theme measures (js/dark-mode.js, braillewright-dark-busy), so a box's new color is the one it reads.
		$css .= 'html.braillewright-dark-busy *, html.braillewright-dark-busy *::before, html.braillewright-dark-busy *::after { transition: none !important; }';
		$css .= $within( array( $field, 'textarea', 'select' ) ) . ' { background: #2a2a2a !important; color: ' . $text . ' !important; border-color: #8a8a8a !important; }';
		$css .= $within( array( $field . ':focus', 'textarea:focus', 'select:focus' ) ) . ' { background: #333333 !important; outline: 2px solid ' . $link . '; }';
		$css .= $within( array( '::placeholder' ) ) . ' { color: #b8b8b8; opacity: 1; }';
		// 2.0.34: a tag button is written $tags ('.post-tags ' . $plain), so it outranks the plain link colors above. As
		// '.post-tags a' it lost to them: under the mouse its words took the link hover color #c6dafc on this rule's light fill,
		// 1.07 to 1 (webfriendlyhelp.com, its posts' tag buttons, December 14, 2026).
		$css .= $within( array( 'input[type="submit"]', '.more-link', '.more-link:link', '.more-link:visited', $tags, $tags . ':link', $tags . ':visited' ) ) . ' { color: ' . $text . '; background: transparent; border-color: ' . $text . '; }';
		$css .= $within( array( 'input[type="submit"]:hover', 'input[type="submit"]:focus', '.more-link:hover', '.more-link:focus', $tags . ':hover', $tags . ':focus' ) ) . ' { color: #121212; background: ' . $text . '; border-color: ' . $text . '; }';
		// 2.0.31: Jetpack's Share buttons paint their icon and words #2c3338 and their edge a faint shadow, both made for a white page;
		// on a dark one the icon vanished and the buttons lost their edge (every post on toptechtidbits.com, December 6, 2026).
		$css .= $within( array( '.sharedaddy .sd-content ul li a.sd-button', '.sharedaddy .sd-content ul li a.sd-button::before' ) ) . ' { color: ' . $text . ' !important; }';
		$css .= $within( array( '.sharedaddy .sd-content ul li a.sd-button' ) ) . ' { background: #2a2a2a !important; box-shadow: 0 0 0 1px #8a8a8a !important; }';
		$css .= $within( array( '.sharedaddy .sd-content ul li a.sd-button:hover', '.sharedaddy .sd-content ul li a.sd-button:focus' ) ) . ' { background: #3a3a3a !important; box-shadow: 0 0 0 1px ' . $text . ' !important; }';
		// 2.0.32: Jetpack's infinite-scroll footer, a bar fixed to the bottom of list pages and outside the content area, is near-white
		// (rgba(255, 255, 255, 0.8)) with near-black words; on a dark page it stayed a white bar (accessinformationnews.com and
		// toptechtidbits.com, December 6, 2026). Dark here, see-through as Jetpack draws it, its words as they read in light mode.
		$css .= $every( array( '#infinite-footer .container' ) ) . ' { background-color: rgba(30, 30, 30, 0.95); border-top-color: #3a3a3a; }';
		$css .= $every( array( '#infinite-footer .blog-info a', '#infinite-footer .blog-info a:link', '#infinite-footer .blog-info a:visited', '#infinite-footer .blog-info a:hover', '#infinite-footer .blog-info a:focus' ) ) . ' { color: #ffffff; }';
		$css .= $every( array( '#infinite-footer .blog-credits', '#infinite-footer .blog-credits a', '#infinite-footer .blog-credits a:link', '#infinite-footer .blog-credits a:visited', '#infinite-footer .blog-credits a:hover', '#infinite-footer .blog-credits a:focus' ) ) . ' { color: ' . $text . '; }';
		// 2.0.33 (Aaron, round 2026-12-07-dka-dark-mode-A q5: "Make Them Dark in Dark Mode"): a dropdown menu that opens as a box over
		// the page (900 pixels and wider, the menu's own breakpoint) is dark on a dark page, its words light, the item under the mouse a
		// step lighter; it had stayed the site's white box (drkirkadams.com's Calendar, Services and Webinars, December 7, 2026). On a
		// phone a dropdown opens inside the folded menu, which keeps the site's own colors like the header. These outrank the Customizer's
		// dropdown colors (features/inc/colors.php) and the Dropdown Menus settings (inc/dropdown-menu.php) by one class.
		$css .= '@media all and (min-width: 56.25em) { ';
		$css .= $every( array( '.menu-primary ul ul' ) ) . ' { background: #1e1e1e; border-color: #5a5a5a; box-shadow: 0 0 0 1px #3a3a3a, 0 4px 12px rgba(0, 0, 0, 0.5); }';
		$css .= $every( array( '.menu-primary ul ul a', '.menu-primary ul ul a:link', '.menu-primary ul ul a:visited' ) ) . ' { color: ' . $text . '; }';
		$css .= $every( array( '.menu-primary ul ul li:hover > a', '.menu-primary ul ul a:hover', '.menu-primary ul ul a:active', '.menu-primary ul ul a:focus' ) ) . ' { background: #3a3a3a; color: #ffffff; }';
		$css .= $every( array( '.menu-primary ul ul li.current-menu-item:not(:hover) > a:not(:focus)', '.menu-primary ul ul li.current_page_item:not(:hover) > a:not(:focus)' ) ) . ' { color: #ffffff; }';
		$css .= ' }';
		$css .= $within( array( 'pre', 'code' ) ) . ' { background: #2a2a2a; color: ' . $text . '; border-color: #3a3a3a; }';
		$css .= $within( array( 'blockquote' ) ) . ' { border-left-color: #9a9a9a; border-inline-start-color: #9a9a9a; }';
		$css .= $within( array( 'td', 'th', '.wp-block-table td', '.wp-block-table th', '.widget_calendar th', '.widget_calendar td' ) ) . ' { border-color: #5a5a5a; }';
		$css .= $within( array( '.wp-block-table thead', '.widget_calendar thead', '.wp-block-table.is-style-stripes tbody tr:nth-child(odd)' ) ) . ' { background: #2a2a2a; }';
		// 2.0.32 (December 7): lines in #8a8a8a (4.8 to 1 on the article box), as plain to see as the gray line of a light page (3.9 to 1); until then
		// #3a3a3a, 1.5 to 1, all but invisible. A line a post paints itself (an inline black rule) is redrawn by js/dark-mode.js.
		$css .= $within( array( 'hr', '.wp-block-separator' ) ) . ' { border-color: #8a8a8a; background-color: #8a8a8a; }';
		$css .= $within( array( '.pagination a.current', '.pagination span.current', '.sticky-status' ) ) . ' { background: #3a3a3a; color: #ffffff; }';
		$css .= $within( array( '.widget_calendar #today' ) ) . ' { background: ' . $text . '; color: #121212; }';
		$css .= $within( array( '#jp-relatedposts .jp-relatedposts-items .jp-relatedposts-post .jp-relatedposts-post-date', '#jp-relatedposts .jp-relatedposts-items .jp-relatedposts-post .jp-relatedposts-post-context', '.wp-caption-text', 'figcaption' ) ) . ' { color: #c8c8c8; opacity: 1; }';
		$css .= braillewright_dark_mode_pictures_css(); // 2.0.30: empty unless the site lists Pictures for Dark Mode.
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
