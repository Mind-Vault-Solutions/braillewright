<?php
/**
 * Pictures: the right size for the screen, and their place held from the start.
 *
 * Built 2026-12-04 (2.0.24) after Google's test of the sites on this theme. On a phone, donnajodhan.com's
 * front page loaded a 689 KB logo and a 905 KB header picture to show them 366 and 412 pixels wide, and
 * every featured picture came at its full 1920 pixels. Three causes, all here in the theme:
 *
 * - The logo was printed with its address alone: one file for every screen, and no width and height, so the
 *   page had no place for it until it arrived, and jumped.
 * - The header picture was a background, which a browser finds late and which cannot offer smaller files.
 * - The featured picture did have smaller files to offer. The list of allowed HTML it goes through on its way
 *   out took them away again: WordPress does not count srcset and sizes among a post's own HTML.
 *
 * The fourth part is for pictures inside posts and widgets. Where the HTML says "as wide as there is room,
 * height automatic", nothing tells the browser how high that will be, and everything below moves when the
 * picture arrives. Many file names say it (sponsor-logo-960x360.jpg), so the shape is taken from there. It
 * only holds the place: once the picture is there, the browser uses the picture's own shape.
 *
 * @package Braillewright
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'braillewright_images_allowed_html' ) ) {
	/**
	 * A list of allowed HTML, with the attributes that let a browser choose a smaller file added to <img>.
	 *
	 * @param array|null $allowed A list for wp_kses(). Default: what WordPress allows in a post.
	 * @return array
	 */
	function braillewright_images_allowed_html( $allowed = null ) {
		$allowed        = is_array( $allowed ) ? $allowed : wp_kses_allowed_html( 'post' );
		$allowed['img'] = array_merge(
			isset( $allowed['img'] ) && is_array( $allowed['img'] ) ? $allowed['img'] : array(),
			array(
				'srcset'        => true,
				'sizes'         => true,
				'decoding'      => true,
				'fetchpriority' => true,
			)
		);
		return $allowed;
	}
}

if ( ! function_exists( 'braillewright_images_tag' ) ) {
	/**
	 * An <img> for a picture in the library, with its width, its height and every smaller file there is.
	 *
	 * Built here rather than by wp_get_attachment_image(), because plugins add their own attributes to that
	 * one: Jetpack's Carousel alone puts about a dozen on it, which no logo needs.
	 *
	 * @param int    $attachment_id The picture.
	 * @param string $css_class     Its class.
	 * @param string $alt           Its text. Empty for a picture that says nothing.
	 * @param string $sizes         How wide it is shown, for the sizes attribute.
	 * @return string The tag, or an empty string when the picture is not there.
	 */
	function braillewright_images_tag( $attachment_id, $css_class, $alt, $sizes ) {
		$source = $attachment_id ? wp_get_attachment_image_src( $attachment_id, 'full' ) : false;
		if ( ! is_array( $source ) || empty( $source[0] ) ) {
			return '';
		}
		$tag = '<img class="' . esc_attr( $css_class ) . '" src="' . esc_url( $source[0] ) . '"';
		// An SVG has no size of its own in the library (0, or 1 by 1): better none than a wrong one.
		if ( (int) $source[1] > 1 && (int) $source[2] > 1 ) {
			$tag .= ' width="' . (int) $source[1] . '" height="' . (int) $source[2] . '"';
		}
		$srcset = wp_get_attachment_image_srcset( $attachment_id, 'full' );
		if ( $srcset ) {
			$tag .= ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $sizes ) . '"';
		}
		return $tag . ' alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high" />';
	}
}

if ( ! function_exists( 'braillewright_images_column_sizes' ) ) {
	/**
	 * How wide a picture is that fills the main column, for the sizes attribute.
	 *
	 * From style.css: below 900px the column is the window less 5.5556% on each side. From 900px on it is
	 * 62.5005% of that beside a sidebar, and of 1300px at most. The wide layouts and the full-width
	 * templates use all of it. A list in two columns shows its pictures smaller than this says, which costs
	 * a somewhat larger file and never a blurred one.
	 *
	 * @return string
	 */
	function braillewright_images_column_sizes() {
		static $sizes = null;
		if ( null === $sizes ) {
			$whole = array( 'wide-layout', 'two-wide-layout', 'page-template-full-width', 'page-template-landing-page', 'page-template-landing-page-header' );
			$sizes = array_intersect( $whole, get_body_class() )
				? '(min-width: 1463px) 1300px, 89vw'
				: '(min-width: 1463px) 813px, (min-width: 900px) 56vw, 89vw';
		}
		return $sizes;
	}
}

if ( ! function_exists( 'braillewright_images_hold_place' ) ) {
	/**
	 * Give each picture that has no width and height, but says its shape in its file name, that shape.
	 *
	 * Only where the HTML sets the width and leaves the height to the browser ("width: 100%; height: auto"):
	 * there the shape decides nothing but the empty place. `auto` makes the browser drop it as soon as it
	 * knows the picture's own shape, so a file name that is wrong does no harm.
	 *
	 * @param string $html The content of a post, a page or a widget.
	 * @return string
	 */
	function braillewright_images_hold_place( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<img' ) || is_feed() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $html;
		}
		$held = preg_replace_callback(
			'/<img\b[^>]*>/i',
			function ( $m ) {
				$tag = $m[0];
				if ( preg_match( '/\s(?:width|height)\s*=/i', $tag ) || false !== stripos( $tag, 'aspect-ratio' ) ) {
					return $tag;
				}
				if ( ! preg_match( '/\sstyle\s*=\s*(["\'])(.*?)\1/is', $tag, $style ) || ! preg_match( '/(?:^|;)\s*width\s*:/i', $style[2] ) || ! preg_match( '/(?:^|;)\s*height\s*:\s*auto\b/i', $style[2] ) ) {
					return $tag;
				}
				if ( ! preg_match( '/\ssrc\s*=\s*(["\'])(.*?)\1/is', $tag, $src ) ) {
					return $tag;
				}
				$path = strtok( html_entity_decode( $src[2], ENT_QUOTES ), '?#' );
				$name = is_string( $path ) ? basename( $path ) : '';
				if ( ! preg_match_all( '/-(\d{2,4})x(\d{2,4})(?=[-.@])/', $name, $size, PREG_SET_ORDER ) ) {
					return $tag;
				}
				$last = end( $size );
				$new  = rtrim( $style[2], "; \t\n\r" ) . '; aspect-ratio: auto ' . (int) $last[1] . ' / ' . (int) $last[2] . ';';
				return str_replace( $style[0], str_replace( $style[2], $new, $style[0] ), $tag );
			},
			$html
		);
		return is_string( $held ) ? $held : $html;
	}
}
// After Jetpack's image service (999999), which rewrites the same tags.
add_filter( 'the_content', 'braillewright_images_hold_place', 1000000 );
add_filter( 'widget_text', 'braillewright_images_hold_place', 1000000 );
add_filter( 'widget_text_content', 'braillewright_images_hold_place', 1000000 );
add_filter( 'widget_custom_html_content', 'braillewright_images_hold_place', 1000000 );
add_filter( 'widget_block_content', 'braillewright_images_hold_place', 1000000 );
