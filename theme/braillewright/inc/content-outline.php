<?php
/**
 * A post's own outline, repaired for screen readers without changing how anything looks (2.0.27).
 *
 * Measured 2026-12-05 with Google's accessibility test on every published page of Aaron's sites: 44 pages lost a point
 * because a list made by Content Views gives each item's title a level 4 heading straight under the page's title (level 1),
 * and 3 more because its picture links have no words (a picture without a description beside the same post's title link).
 * Aaron, round 2026-12-04-websites-health-A: "I would like for you to bring them all up to 100 if that's possible."
 *
 * - A heading that jumps more than one level keeps its tag and its look, and gets an aria-level with the level it really has
 *   in the page's outline: what screen readers announce and what the test reads. Levels come from the outline itself (a stack
 *   of the open headings), so ten level 4 titles under the page title all become level 2, never 2, 3, 4. A heading that already
 *   has an aria-level is read as that level and left alone, and an h1 in the content starts the outline again. The theme does
 *   the same for Jetpack's "Related" and "Share this" headings (braillewright_related_posts_heading_level in functions.php).
 * - A link with no words of its own (a picture without a description, or nothing at all, as Content Views prints for a post
 *   with no featured picture) whose address also has a link with words in the same content is hidden from screen readers and
 *   skipped by the keyboard: the title link beside it goes to the same place. A wordless link with no such twin is left
 *   alone, since hiding it would hide the way there. (Empty links since 2.0.28: barrierfreecanada.org's lists, 3 pages.)
 * - Only on a single post or page, in the main content, after shortcodes and blocks have printed their lists (priority 999).
 *
 * @package Braillewright
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'braillewright_content_levels' ) ) {
	/**
	 * Gives each heading that jumps a level its level in the outline, as aria-level. The page's title is the level 1 above it all.
	 *
	 * @param string $html The content.
	 * @return string
	 */
	function braillewright_content_levels( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<h' ) ) {
			return $html;
		}
		$stack = array( 1 );
		$out   = preg_replace_callback(
			'/<h([1-6])\b[^>]*>/i',
			function ( $m ) use ( &$stack ) {
				$tag   = $m[0];
				$own   = preg_match( '/\baria-level\s*=\s*["\']?([1-9])/i', $tag, $a ) ? (int) $a[1] : 0;
				$level = $own ? $own : (int) $m[1];
				if ( 1 === $level ) {
					$stack = array( 1 );
					return $tag;
				}
				$depth = count( $stack );
				while ( $depth > 1 && end( $stack ) >= $level ) {
					array_pop( $stack );
					--$depth;
				}
				$stack[] = $level;
				$real    = $depth + 1;
				if ( $real === $level || $own ) {
					return $tag;
				}
				return substr( $tag, 0, 3 ) . ' aria-level="' . $real . '"' . substr( $tag, 3 );
			},
			$html
		);
		return is_string( $out ) ? $out : $html;
	}
}

if ( ! function_exists( 'braillewright_content_quiet_picture_links' ) ) {
	/**
	 * Hides a wordless link from screen readers and the keyboard when a link with words in the same content goes to the same address.
	 *
	 * @param string $html The content.
	 * @return string
	 */
	function braillewright_content_quiet_picture_links( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<a' ) ) {
			return $html;
		}
		if ( ! preg_match_all( '/<a\b([^>]*)>(.*?)<\/a>/is', $html, $links, PREG_SET_ORDER ) ) {
			return $html;
		}
		$named = array();
		$quiet = array();
		foreach ( $links as $link ) {
			if ( ! preg_match( '/\bhref\s*=\s*(["\'])(.*?)\1/i', $link[1], $h ) ) {
				continue;
			}
			$words = trim( html_entity_decode( wp_strip_all_tags( $link[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$alts  = preg_match_all( '/\balt\s*=\s*(["\'])(.*?)\1/is', $link[2], $alt ) ? trim( implode( '', $alt[2] ) ) : '';
			$label = preg_match( '/\baria-(label|labelledby)\s*=\s*(["\'])\s*\S/i', $link[1] );
			$hide  = preg_match( '/\b(aria-hidden|tabindex)\s*=/i', $link[1] );
			if ( '' !== $words || '' !== $alts || $label ) {
				$named[ $h[2] ] = true;
			} elseif ( ! $hide ) {
				$quiet[] = $link[0];
			}
		}
		foreach ( array_unique( $quiet ) as $link ) {
			if ( preg_match( '/\bhref\s*=\s*(["\'])(.*?)\1/i', $link, $h ) && isset( $named[ $h[2] ] ) ) {
				$html = str_replace( $link, '<a aria-hidden="true" tabindex="-1"' . substr( $link, 2 ), $html );
			}
		}
		return $html;
	}
}

if ( ! function_exists( 'braillewright_content_outline' ) ) {
	/**
	 * Both repairs, on the main content of a single post or page.
	 *
	 * @param string $html The content, with its shortcodes and blocks already printed.
	 * @return string
	 */
	function braillewright_content_outline( $html ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $html;
		}
		return braillewright_content_quiet_picture_links( braillewright_content_levels( $html ) );
	}
}
add_filter( 'the_content', 'braillewright_content_outline', 999 );
