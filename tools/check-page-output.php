<?php
/**
 * Braillewright - check: what the theme prints around a page's words.
 *
 * WHY THIS EXISTS
 * ---------------
 * Six things the theme printed wrong, or not at all, until 2.0.24. None of them raises an error, none is
 * visible to pa11y, and each would come back without a sound:
 *
 *   1. Featured pictures came without srcset and sizes: the list of allowed HTML took them away, and a phone
 *      loaded the 1920-pixel file to show it 366 pixels wide.
 *   2. The logo was printed with one address for every screen and without width and height; the header
 *      picture was a background. donnajodhan.com's phones loaded 1.6 MB for the two.
 *   3. A picture in a post that says "width: 100%; height: auto" held no place until it arrived, though its
 *      file name says its shape.
 *   4. Emoji in the menu had no width of their own, so the menu broke anew when WordPress put pictures in
 *      their place (inc/emoji.php).
 *   5. "Comments closed" stood under every post of a list on a site without comments.
 *   6. A footer year had to be changed by hand every January, and Roboto was loaded twice when it was chosen
 *      by name.
 *   Also what came with GitHub issue 83: two search forms on one page shared one field id.
 *   And since 2.0.26, the dark mode switch: nothing while it is off, its parts when it is on (7); since 2.0.30 its
 *   Pictures for Dark Mode: nothing while empty, one rule per real pair, and only real pairs kept on save.
 *   And since 2.0.27, a post's own outline: headings that jump a level, and wordless picture links (8).
 *
 * Read-only on a real site: it uses a picture and a post that are there, and every setting is set in memory.
 * On a fresh wp-env, which has no picture, it adds a library entry without a file.
 *
 * Run it with WP-CLI against any install running the theme:
 *     wp eval-file tools/check-page-output.php
 * CI runs it in the Accessibility job, inside wp-env, where .wp-env.json maps tools/ to
 * wp-content/braillewright-tools/. It fails on 2.0.23 (shown on TTT staging, 2026-12-04).
 *
 * phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- every echo below is
 * CLI diagnostic text written to a terminal, never rendered as HTML.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$braillewright_results = array();
$braillewright_check   = function ( $name, $ok, $saw = '' ) use ( &$braillewright_results ) {
	$braillewright_results[] = (bool) $ok;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok || '' === $saw ? '' : "\n       saw: " . substr( preg_replace( '/\s+/', ' ', (string) $saw ), 0, 400 ) ) . "\n";
};
$braillewright_print   = function ( $callback ) {
	ob_start();
	$callback();
	return (string) ob_get_clean();
};
$braillewright_mod     = function ( $name, $value ) {
	add_filter(
		'theme_mod_' . $name,
		function () use ( $value ) {
			return $value;
		},
		999
	);
};

// A picture of at least 1200 pixels that has smaller files.
$braillewright_picture = 0;
foreach ( get_posts(
	array(
		'post_type'      => 'attachment',
		'post_mime_type' => 'image',
		'post_status'    => 'inherit',
		'numberposts'    => 100,
		'fields'         => 'ids',
	)
) as $braillewright_id ) {
	$braillewright_meta = wp_get_attachment_metadata( $braillewright_id );
	if ( is_array( $braillewright_meta ) && isset( $braillewright_meta['width'], $braillewright_meta['sizes'] ) && $braillewright_meta['width'] >= 1200 && count( $braillewright_meta['sizes'] ) >= 3 && wp_get_attachment_image_srcset( $braillewright_id, 'full' ) ) {
		$braillewright_picture = $braillewright_id;
		break;
	}
}
if ( ! $braillewright_picture && preg_match( '/^(localhost|127\.0\.0\.1)/', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
	$braillewright_picture = wp_insert_attachment(
		array(
			'post_title'     => 'braillewright check',
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
		),
		'2026/12/check-1920x1080.jpg'
	);
	$braillewright_sizes   = array();
	foreach ( array( 300, 768, 1024, 1536 ) as $braillewright_width ) {
		$braillewright_height = (int) round( $braillewright_width * 9 / 16 );

		$braillewright_sizes[ 'w' . $braillewright_width ] = array(
			'file'      => "check-1920x1080-{$braillewright_width}x{$braillewright_height}.jpg",
			'width'     => $braillewright_width,
			'height'    => $braillewright_height,
			'mime-type' => 'image/jpeg',
		);
	}
	wp_update_attachment_metadata(
		$braillewright_picture,
		array(
			'width'  => 1920,
			'height' => 1080,
			'file'   => '2026/12/check-1920x1080.jpg',
			'sizes'  => $braillewright_sizes,
		)
	);
	update_post_meta( $braillewright_picture, '_wp_attachment_image_alt', 'A check' );
}
$braillewright_found = get_posts( array( 'numberposts' => 1 ) );
if ( ! $braillewright_picture || ! $braillewright_found ) {
	echo "FAIL: no picture with smaller files, or no post, to test with\n";
	exit( 1 );
}
$braillewright_address = wp_get_attachment_url( $braillewright_picture );
$braillewright_before  = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
$GLOBALS['post']       = $braillewright_found[0]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the theme's functions read the current post; put back below.
setup_postdata( $GLOBALS['post'] );

// 1. Featured picture.
add_filter(
	'post_thumbnail_id',
	function () use ( $braillewright_picture ) {
		return $braillewright_picture;
	}
);
$braillewright_out = $braillewright_print( 'braillewright_featured_image' );
$braillewright_check( 'a featured picture offers smaller files', preg_match( '/\ssrcset="[^"]+\d+w,[^"]+\d+w/', $braillewright_out ), $braillewright_out );
$braillewright_check( 'and says how wide the column is', preg_match( '/\ssizes="(?:auto, )?\(min-width: 1463px\) (?:813|1300)px, /', $braillewright_out ), $braillewright_out );
$braillewright_check( 'and keeps its width and height', preg_match( '/\swidth="\d+"/', $braillewright_out ) && preg_match( '/\sheight="\d+"/', $braillewright_out ), $braillewright_out );

// 2. Logo and header picture.
$braillewright_mod( 'logo_upload', $braillewright_address );
$braillewright_mod( 'logo_size', 750 );
$braillewright_out = $braillewright_print(
	function () {
		get_template_part( 'logo' );
	}
);
// In any order: WordPress 7.2's wp_kses() prints attributes A to Z (height before width), and logo.php passes
// through wp_kses(). Until 2026-12-08 this check wanted width first and failed on 7.2 with both present.
$braillewright_check( 'the logo has its width and height', preg_match( '/<img\b[^>]*>/', $braillewright_out, $braillewright_img ) && preg_match( '/\swidth="\d{3,}"/', $braillewright_img[0] ) && preg_match( '/\sheight="\d{2,}"/', $braillewright_img[0] ), $braillewright_out );
$braillewright_check( 'and smaller files for the size the Customizer says', preg_match( '/\ssrcset="[^"]+\d+w,/', $braillewright_out ) && false !== strpos( $braillewright_out, 'sizes="(min-width: 844px) 750px, 89vw"' ), $braillewright_out );
$braillewright_check( 'and its class, its text and the link home', preg_match( '/<a [^>]*>.*<img[^>]*\balt="[^"]+"/s', $braillewright_out ) && preg_match( '/<img[^>]*\bclass=.logo./', $braillewright_out ), $braillewright_out );
$braillewright_mod( 'header_image_upload', $braillewright_address );
$braillewright_mod( 'header_image_type', 'image' );
$braillewright_mod( 'header_image_homepage', 'no' );
$braillewright_out = $braillewright_print( 'braillewright_features_output_header_image' );
$braillewright_check( 'the header picture is a picture with smaller files', preg_match( '/<span[^>]*id="header-image"[^>]*><img[^>]*\ssrcset="[^"]+\d+w,/', $braillewright_out ) && false === strpos( $braillewright_out, 'background-image' ), $braillewright_out );
$braillewright_mod( 'logo_upload', 'https://example.org/somewhere-else.png' );
$braillewright_out = $braillewright_print(
	function () {
		get_template_part( 'logo' );
	}
);
$braillewright_check( 'a logo from another site is still printed', false !== strpos( $braillewright_out, 'https://example.org/somewhere-else.png' ) && preg_match( '/<img[^>]*\balt="[^"]+"/', $braillewright_out ), $braillewright_out );

// 3. The place of a picture in a text.
$braillewright_place = function ( $html ) {
	return function_exists( 'braillewright_images_hold_place' ) ? braillewright_images_hold_place( $html ) : $html;
};
$braillewright_style = 'style="box-sizing: border-box; width: 100%; max-width: 960px; height: auto;"';
$braillewright_out   = $braillewright_place( '<p><img src="https://i0.wp.com/x.org/a/logo-1-960x360-at-60.jpg?ssl=1" alt="A" ' . $braillewright_style . '></p>' );
$braillewright_check( 'a picture whose name says its shape gets that shape', false !== strpos( $braillewright_out, 'height: auto; aspect-ratio: auto 960 / 360;"' ), $braillewright_out );
$braillewright_same = true;
foreach ( array(
	'<img src="/a/logo-960x360.jpg" width="960" height="360" ' . $braillewright_style . '>',
	'<img src="/a/logo.jpg" ' . $braillewright_style . '>',
	'<img src="/a/logo-960x360.jpg">',
	'<img src="/a/logo-960x360.jpg" style="width: 200px">',
	'<img src="/a/photo.jpg?resize=960x360" ' . $braillewright_style . '>',
	'no picture at all',
) as $braillewright_html ) {
	if ( $braillewright_place( $braillewright_html ) !== $braillewright_html ) {
		$braillewright_same = $braillewright_html;
	}
}
$braillewright_check( 'and six others are left exactly as they are', true === $braillewright_same, $braillewright_same );

// 4. Emoji in a menu label.
$braillewright_out = apply_filters( 'nav_menu_item_title', 'Newsletters ' . html_entity_decode( '&#x1f4f0;', ENT_QUOTES, 'UTF-8' ), null, null, 0 );
$braillewright_check( 'an emoji in a menu label is silent and has a place of its own', false !== strpos( $braillewright_out, '<span class="menu-emoji" aria-hidden="true">' ), $braillewright_out );
// How many places a label gets. PCRE's own count is wrong for two side by side before 10.43, so the theme counts.
$braillewright_bad_counts = array();
foreach ( array(
	'&#x1f4f0;'                                           => 1,
	'&#x1f4f0;&#x2753;'                                   => 2,
	'&#x1f4f0;&#x2753;&#x1f31f;'                          => 3,
	'&#x2764;&#xfe0f;'                                    => 1,
	'&#x2764;&#xfe0f;&#x1f4f0;'                           => 2,
	'&#x1f1e8;&#x1f1e6;'                                  => 1,
	'&#x1f1e8;&#x1f1e6;&#x1f1fa;&#x1f1f8;'                => 2,
	'&#x1f468;&#x200d;&#x1f469;&#x200d;&#x1f467;'         => 1,
	'&#x1f469;&#x1f3fd;&#x200d;&#x1f680;'                 => 1,
	'&#x1f468;&#x200d;&#x1f469;&#x200d;&#x1f467;&#x2753;' => 2,
) as $braillewright_emoji => $braillewright_places ) {
	$braillewright_out = apply_filters( 'nav_menu_item_title', 'A label ' . html_entity_decode( $braillewright_emoji, ENT_QUOTES, 'UTF-8' ), null, null, 0 );
	$braillewright_saw = preg_match( '/class="menu-emoji"/', $braillewright_out ) ? ( preg_match( '/--menu-emoji: (\d+)/', $braillewright_out, $braillewright_match ) ? (int) $braillewright_match[1] : 1 ) : 0;
	if ( $braillewright_saw !== $braillewright_places ) {
		$braillewright_bad_counts[] = "$braillewright_emoji: $braillewright_saw, not $braillewright_places";
	}
}
$braillewright_check( 'ten labels with one, two or three of them get as many places', ! $braillewright_bad_counts, implode( '; ', $braillewright_bad_counts ) );

// 5. Comments in a list.
$braillewright_link = function () {
	get_template_part( 'content/comments-link' );
};
foreach ( array(
	array( false, 0, true, 'closed and none: nothing' ),
	array( true, 0, false, 'open and none: the link to the first comment' ),
	array( false, 2, false, 'closed and two: the link to them' ),
) as $braillewright_case ) {
	$braillewright_open = function () use ( $braillewright_case ) {
		return $braillewright_case[0];
	};
	$braillewright_many = function () use ( $braillewright_case ) {
		return $braillewright_case[1];
	};
	add_filter( 'comments_open', $braillewright_open, 999 );
	add_filter( 'get_comments_number', $braillewright_many, 999 );
	$braillewright_out = $braillewright_print( $braillewright_link );
	remove_filter( 'comments_open', $braillewright_open, 999 );
	remove_filter( 'get_comments_number', $braillewright_many, 999 );
	$braillewright_check( 'comments in a list, ' . $braillewright_case[3], $braillewright_case[2] ? '' === trim( $braillewright_out ) : false !== strpos( $braillewright_out, '<a href=' ), $braillewright_out );
}

// 6. The footer's year, and Roboto once.
$braillewright_mod( 'footer_text', 'A Site | 2004 - {year} | All rights reserved.' );
$braillewright_out = apply_filters( 'braillewright_footer_text', '' );
$braillewright_check( 'the footer says this year', 'A Site | 2004 - ' . wp_date( 'Y' ) . ' | All rights reserved.' === $braillewright_out, $braillewright_out );
$braillewright_fonts = function ( $family ) use ( $braillewright_mod ) {
	$braillewright_mod( 'primary_font', $family );
	wp_dequeue_style( 'braillewright-features-primary-google-fonts' );
	braillewright_features_register_new_font();
	return wp_style_is( 'braillewright-features-primary-google-fonts', 'enqueued' );
};
$braillewright_check( 'Roboto chosen by name is not loaded a second time', false === $braillewright_fonts( 'Roboto' ) );
$braillewright_check( 'another font is loaded', true === $braillewright_fonts( 'Lato' ) );

// Issue 83: two search forms on one page.
$braillewright_out = get_search_form( array( 'echo' => false, 'aria_label' => 'Search again' ) ) . get_search_form( array( 'echo' => false ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- one line reads better here.
preg_match_all( '/<input id="([^"]+)" type="search"/', $braillewright_out, $braillewright_ids );
$braillewright_check( 'two search forms have two field ids, and one can be named', 2 === count( array_unique( $braillewright_ids[1] ) ) && 1 === substr_count( $braillewright_out, 'aria-label="Search again"' ), $braillewright_out );
$braillewright_out = apply_filters( 'jetpack_relatedposts_filter_headline', '<h3 class="jp-relatedposts-headline"><em>Related</em></h3>' );
$braillewright_check( 'Jetpack\'s "Related" is announced one level under the post\'s title', false !== strpos( $braillewright_out, '<h3 aria-level="2" class="jp-relatedposts-headline">' ), $braillewright_out );
$braillewright_out = apply_filters( 'jetpack_sharing_headline_html', '<h3 class="sd-title">%s</h3>', 'Share this:', 'sharing' );
$braillewright_check( 'and so are its "Share this" and "Like this"', '<h3 aria-level="2" class="sd-title">%s</h3>' === $braillewright_out, $braillewright_out );

// 7. Dark mode (2.0.26): nothing at all while it is off, the default; when a site switches it on, the button, the script that
// applies a reader's choice before the page is drawn, and dark colors that touch nothing outside html.braillewright-dark.
// Since 2.0.29 also the device's own setting when no choice is made, and the phone copy beside the menu button.
$braillewright_out = $braillewright_print( 'braillewright_dark_mode_button' ) . $braillewright_print( 'braillewright_dark_mode_early' );
$braillewright_check( 'dark mode off: no button and no script', '' === trim( $braillewright_out ), $braillewright_out );
$braillewright_mod( 'dark_mode_switch', 'yes' );
$braillewright_out = $braillewright_print( 'braillewright_dark_mode_button' );
$braillewright_check( 'dark mode on: a Dark Mode button that says whether it is pressed', false !== strpos( $braillewright_out, '<button type="button" id="dark-mode-toggle" class="dark-mode-toggle" aria-pressed="false">' ) && false !== strpos( $braillewright_out, 'Dark Mode</button>' ), $braillewright_out );
$braillewright_out = $braillewright_print( 'braillewright_dark_mode_early' );
$braillewright_check( 'and the script that applies a reader\'s choice before the page is drawn', false !== strpos( $braillewright_out, "s=localStorage.getItem('braillewright-dark')" ) && false !== strpos( $braillewright_out, "s==='on'" ), $braillewright_out );
// 2.0.29: with no choice made the device's dark setting decides; a stored "off" wins over it, and storage refused still follows the device.
$braillewright_check( 'and, with no choice made, the device\'s own dark setting', false !== strpos( $braillewright_out, "(s!=='off'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)" ) && false !== strpos( $braillewright_out, 'try{s=localStorage' ), $braillewright_out );
$braillewright_out = $braillewright_print(
	function () {
		braillewright_dark_mode_button( 'phone' );
	}
);
$braillewright_check( 'and a copy for phones, beside the menu button, with an id of its own', false !== strpos( $braillewright_out, '<button type="button" id="dark-mode-toggle-phone" class="dark-mode-toggle dark-mode-toggle-phone" aria-pressed="false">' ), $braillewright_out );
$braillewright_out = braillewright_dark_mode_css();
$braillewright_check( 'and only one of the two is shown at any width: the menu button\'s breakpoint and its exact complement', false !== strpos( $braillewright_out, '@media not all and (min-width: 56.25em) { .dark-mode-toggle:not(.dark-mode-toggle-phone) { display: none; } }' ) && false !== strpos( $braillewright_out, '@media all and (min-width: 56.25em) { .dark-mode-toggle-phone { display: none; } }' ), $braillewright_out );
// 2.0.30: Pictures for Dark Mode. Nothing while the box is empty; a pair becomes one rule under html.braillewright-dark that
// draws the dark version in the picture's own box; and the box keeps only real pairs (round 2026-12-05-dka-dark-signature-B q2).
$braillewright_check( 'no Pictures for Dark Mode, the default: no picture rule at all', false === strpos( braillewright_dark_mode_css(), 'img[src*=' ) && '' === braillewright_dark_mode_pictures_css( '' ), braillewright_dark_mode_pictures_css( '' ) );
$braillewright_pairs = "https://example.org/images/logo-300x169.png https://example.org/images/logo-dark-600x338.png\r\nhttps://example.org/images/book.jpg | https://example.org/images/book-dark.png";
$braillewright_out   = braillewright_dark_mode_pictures_css( $braillewright_pairs );
$braillewright_check( 'a pair becomes a rule that draws the dark version in the picture\'s own box, matched by its path', 'html.braillewright-dark img[src*="/images/logo-300x169.png"] { object-position: -10000px 0; background: url("https://example.org/images/logo-dark-600x338.png") center / contain no-repeat; }html.braillewright-dark img[src*="/images/book.jpg"] { object-position: -10000px 0; background: url("https://example.org/images/book-dark.png") center / contain no-repeat; }' === $braillewright_out, $braillewright_out );
$braillewright_junk = "just words\nhttps://example.org/a.png\njavascript:alert(1) https://example.org/b.png\nhttps://example.org/x\".png https://example.org/y.png\nhttps://example.org/c.png https://example.org/d.png\");}body{color:red\nhttps://example.org/no-extension https://example.org/e.png\nhttps://example.org/images/logo-300x169.png https://example.org/images/logo-dark-600x338.png";
$braillewright_out  = braillewright_dark_mode_pictures_sanitize( $braillewright_junk );
$braillewright_check( 'on save only real pairs are kept: one address, a script, quotes, a break-out and a path with no file are left out', 'https://example.org/images/logo-300x169.png https://example.org/images/logo-dark-600x338.png' === $braillewright_out, $braillewright_out );
// 2.0.35: a file name with a letter outside ASCII (Casey Mathews' logo on webfriendlyhelp.com, "Web-Friendly-Help-150-×-150-px-2.png",
// December 15, 2026) was dropped on save, and its encoded form never matched the "×" the page wrote. Kept encoded, matched both ways;
// a name whose decoded form holds a quote is matched only as encoded, so nothing can leave the CSS string.
$braillewright_out = braillewright_dark_mode_pictures_sanitize( "https://example.org/u/Logo-150-\u{00D7}-150-px-2.png https://example.org/u/Logo-dark.png" );
$braillewright_check( 'a picture whose name holds a letter outside ASCII is kept on save, written encoded', 'https://example.org/u/Logo-150-%C3%97-150-px-2.png https://example.org/u/Logo-dark.png' === $braillewright_out, $braillewright_out );
$braillewright_out = braillewright_dark_mode_pictures_css( $braillewright_out );
$braillewright_check( 'and it is matched as the page writes it, the letter itself or encoded', 'html.braillewright-dark img[src*="/u/Logo-150-%C3%97-150-px-2.png"], html.braillewright-dark img[src*="/u/Logo-150-' . "\u{00D7}" . '-150-px-2.png"] { object-position: -10000px 0; background: url("https://example.org/u/Logo-dark.png") center / contain no-repeat; }' === $braillewright_out, $braillewright_out );
$braillewright_out = braillewright_dark_mode_pictures_css( 'https://example.org/u/a%22b.png https://example.org/u/c.png' );
$braillewright_check( 'and a name that decodes to a quote is matched only as written', 'html.braillewright-dark img[src*="/u/a%22b.png"] { object-position: -10000px 0; background: url("https://example.org/u/c.png") center / contain no-repeat; }' === $braillewright_out, $braillewright_out );
$braillewright_mod( 'dark_mode_pictures', $braillewright_pairs );
$braillewright_check( 'and a site\'s pairs reach the dark colors', false !== strpos( braillewright_dark_mode_css(), 'html.braillewright-dark img[src*="/images/book.jpg"]' ), braillewright_dark_mode_css() );
$braillewright_out   = braillewright_dark_mode_css();
$braillewright_leaks = array();
preg_match_all( '/([^{}]+)\{[^{}]*\}/', $braillewright_out, $braillewright_rules );
foreach ( $braillewright_rules[1] as $braillewright_selectors ) {
	foreach ( explode( ',', $braillewright_selectors ) as $braillewright_selector ) {
		if ( ! preg_match( '/^\s*(html\.braillewright-dark\b|\.dark-mode-(toggle|icon)\b)/', $braillewright_selector ) ) {
			$braillewright_leaks[] = trim( $braillewright_selector );
		}
	}
}
$braillewright_check( 'and the dark colors, every rule under html.braillewright-dark', false !== strpos( $braillewright_out, 'html.braillewright-dark body' ) && ! $braillewright_leaks, implode( ' | ', $braillewright_leaks ) );
// 2.0.31 (Aaron, December 6, 2026, on toptechtidbits.com/directories/: "the numbers are underlined, and they shouldn't be"): only a
// link js/dark-mode.js marks as inside a sentence is underlined, never every link in a post; page fades are off while the theme
// measures; and Jetpack's Share buttons get dark colors of their own (their icon was #2c3338 on the dark page).
$braillewright_check( 'dark mode underlines only links inside a sentence, never every link in a post', false !== strpos( $braillewright_out, '.post-content a:not(.wp-block-button__link):not(.wp-element-button):not(.more-link).bw-dark-in-text' ) && ! preg_match( '/\.post-content a:not\(\.wp-block-button__link\):not\(\.wp-element-button\):not\(\.more-link\)(,| \{)/', $braillewright_out ), $braillewright_out );
$braillewright_check( 'and no page fades while it measures', false !== strpos( $braillewright_out, 'html.braillewright-dark-busy *, html.braillewright-dark-busy *::before, html.braillewright-dark-busy *::after { transition: none !important; }' ), $braillewright_out );
$braillewright_check( 'and Jetpack\'s Share buttons read on a dark page: light icon and words, a dark button with a light edge', false !== strpos( $braillewright_out, 'html.braillewright-dark .main .sharedaddy .sd-content ul li a.sd-button::before' ) && false !== strpos( $braillewright_out, 'box-shadow: 0 0 0 1px #8a8a8a !important;' ), $braillewright_out );
// 2.0.32 (Aaron, round 2026-12-06-ain-dark-mode-site-A q2: "Fix It in the Theme Now, Staging First"): Jetpack's infinite-scroll
// footer, near-white and outside the content area, is dark on a dark page, its words light.
$braillewright_check( 'and Jetpack\'s infinite-scroll footer is a dark bar with light words', false !== strpos( $braillewright_out, 'html.braillewright-dark #infinite-footer .container { background-color: rgba(30, 30, 30, 0.95);' ) && false !== strpos( $braillewright_out, 'html.braillewright-dark #infinite-footer .blog-credits a:visited' ), $braillewright_out );
// 2.0.32 (drkirkadams.com review, December 7, 2026): dividing lines plain to see, #8a8a8a, never the #3a3a3a that all but vanished
// (1.5 to 1 on the article box); js/dark-mode.js redraws a line a post paints itself (an inline black rule) in the same gray.
$braillewright_check( 'and dividing lines are drawn plain to see (#8a8a8a), not #3a3a3a', false !== strpos( $braillewright_out, 'html.braillewright-dark .sidebar-primary .wp-block-separator { border-color: #8a8a8a; background-color: #8a8a8a; }' ) && false === strpos( $braillewright_out, 'background-color: #3a3a3a' ), $braillewright_out );
// 2.0.33 (Aaron, round 2026-12-07-dka-dark-mode-A q5: "Make Them Dark in Dark Mode"): a dropdown that opens over the page (900 pixels
// and wider) is dark with light words, and only there: on a phone it opens inside the menu, which keeps the site's colors.
$braillewright_check( 'and a dropdown menu that opens over the page is dark, from 900 pixels only', false !== strpos( $braillewright_out, '@media all and (min-width: 56.25em) { html.braillewright-dark .menu-primary ul ul { background: #1e1e1e;' ) && false !== strpos( $braillewright_out, 'html.braillewright-dark .menu-primary ul ul a:focus { background: #3a3a3a; color: #ffffff; }' ) && 1 === substr_count( $braillewright_out, 'html.braillewright-dark .menu-primary ul ul {' ), $braillewright_out );
// 2.0.34 (webfriendlyhelp.com review, December 14, 2026): a tag button outranks the plain link colors, so under the mouse its words
// stay dark on its light fill (as '.post-tags a' they took the link hover color #c6dafc there, 1.07 to 1).
$braillewright_check( 'and a tag button under the mouse keeps dark words on its light fill', false !== strpos( $braillewright_out, 'html.braillewright-dark .main .post-tags a:not(.wp-block-button__link):not(.wp-element-button):not(.more-link):hover' ) && false === strpos( $braillewright_out, '.post-tags a:hover' ), $braillewright_out );
$braillewright_script = (string) file_get_contents( get_template_directory() . '/js/build/dark-mode.min.js' );
$braillewright_check( 'and the theme\'s script redraws the lines a post paints too faint', false !== strpos( $braillewright_script, 'hr, .wp-block-separator, [role="separator"]' ) && false !== strpos( $braillewright_script, '138' ), substr( $braillewright_script, 0, 200 ) );

// 8. A post's own outline (2.0.27): a heading that jumps a level gets its level in the outline as aria-level, and a wordless
// picture link with a worded twin is hidden from screen readers and the keyboard. Nothing else in the content changes.
$braillewright_list = '<h4 class="pt-cv-title"><a href="/a">A</a></h4><h4 class="pt-cv-title"><a href="/b">B</a></h4>';
$braillewright_out  = braillewright_content_levels( $braillewright_list );
$braillewright_check( 'a list of level 4 titles under the page title: every one is level 2, the tags stay', 2 === substr_count( $braillewright_out, '<h4 aria-level="2" class="pt-cv-title">' ) && str_replace( ' aria-level="2"', '', $braillewright_out ) === $braillewright_list, $braillewright_out );
$braillewright_out = braillewright_content_levels( '<h2>a</h2><h4>b</h4><h3>c</h3><h2>d</h2><h3>e</h3>' );
$braillewright_check( 'an h4 under an h2 is level 3; headings in order are left alone', '<h2>a</h2><h4 aria-level="3">b</h4><h3>c</h3><h2>d</h2><h3>e</h3>' === $braillewright_out, $braillewright_out );
$braillewright_out = braillewright_content_levels( '<h3 aria-level="2" class="sd-title">Share</h3><h1>T</h1><h3>x</h3>' );
$braillewright_check( 'a heading\'s own aria-level is kept, and an h1 starts the outline again', '<h3 aria-level="2" class="sd-title">Share</h3><h1>T</h1><h3 aria-level="2">x</h3>' === $braillewright_out, $braillewright_out );
$braillewright_list = '<a class="pt-cv-href-thumbnail" href="https://example.org/p"><img src="x.jpg" alt=""></a><h4><a href="https://example.org/p">Post</a></h4><a href="https://example.org/q"><img src="y.jpg" alt=""></a>';
$braillewright_out  = braillewright_content_quiet_picture_links( $braillewright_list );
$braillewright_check( 'a wordless picture link with a worded twin is hidden and skipped; one without a twin stays', 1 === substr_count( $braillewright_out, '<a aria-hidden="true" tabindex="-1" class="pt-cv-href-thumbnail" href="https://example.org/p">' ) && false !== strpos( $braillewright_out, '<a href="https://example.org/q"><img' ), $braillewright_out );
$braillewright_list = '<a href="https://example.org/p"><img src="x.jpg" alt="A picture"></a><a href="https://example.org/p">Post</a>';
$braillewright_check( 'and a picture link with a description is left as it is', braillewright_content_quiet_picture_links( $braillewright_list ) === $braillewright_list, braillewright_content_quiet_picture_links( $braillewright_list ) );
$braillewright_list = '<a href="https://example.org/p" class="pt-cv-href-thumbnail pt-cv-thumb-default" ></a><h4><a href="https://example.org/p">Post</a></h4><a name="form1" id="formAnchor1"></a>';
$braillewright_out  = braillewright_content_quiet_picture_links( $braillewright_list );
$braillewright_check( 'an empty link with a worded twin is hidden and skipped too (2.0.28); an anchor without an address stays', 0 === strpos( $braillewright_out, '<a aria-hidden="true" tabindex="-1" href="https://example.org/p"' ) && false !== strpos( $braillewright_out, '<a name="form1" id="formAnchor1"></a>' ), $braillewright_out );

wp_reset_postdata();
$GLOBALS['post'] = $braillewright_before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was.

$braillewright_bad = count( $braillewright_results ) - count( array_filter( $braillewright_results ) );
echo $braillewright_bad ? "FAILED: $braillewright_bad of " . count( $braillewright_results ) . " checks\n" : 'PASSED: ' . count( $braillewright_results ) . " checks\n";
exit( $braillewright_bad ? 1 : 0 );
