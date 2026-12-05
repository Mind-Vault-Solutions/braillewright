<?php
defined( 'ABSPATH' ) || exit;

function braillewright_features_get_fonts() {

	// ⛔ DO NOT 'fix' the file_get_contents() below to wp_remote_get(). It returns WP_Error for a
	// filesystem path, so is_string() below fails, $fonts_object becomes '', and
	// braillewright_features_prepare_fonts() returns an EMPTY array. That array is the whitelist
	// inside braillewright_features_sanitize_font_family(), which is the registered
	// sanitize_callback on FOURTEEN font settings and ends
	// `array_key_exists( $input, $fonts ) ? $input : ''`. One Customizer save would blank all
	// fourteen on six live sites, with nothing to revert to.
	//
	// ⚠️ The suppression is INLINE on the statement, not on a line of its own above this block:
	// phpcs:ignore applies to the NEXT line only, so a directive placed at the top of these
	// comments would suppress the comment beneath it and leave the code still flagged. Measured -
	// that is exactly what happened on the first attempt.
	$fonts_dir = BRAILLEWRIGHT_FEATURES_PATH . 'assets/fonts.json';
	$fonts     = file_get_contents( $fonts_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The theme's OWN bundled asset, read from a local path; wp_remote_get is for URLs. See the block above.

	if ( is_string( $fonts ) && ! empty( $fonts ) ) {
		$fonts_object = json_decode( $fonts, true );
	} else {
		$fonts_object = '';
	}

	return $fonts_object;
}

// return the available fonts in a format the customizer can use
function braillewright_features_prepare_fonts() {

	// get fonts array from fonts.json file
	$fonts = braillewright_features_get_fonts();

	$font_families = array();

	if ( is_array( $fonts ) && ! empty( $fonts ) ) {

		// for each item in the file (which holds data for one font)
		foreach ( $fonts['items'] as $key => $value ) {

			// store current font family
			$item_family = $fonts['items'][ $key ]['family'];

			// store available weights
			$item_weights = $fonts['items'][ $key ]['variants'];

			// add current font family to font list with available weights
			$font_families[ $item_family ] = $item_weights;
		}
	}

	return $font_families;
}

function braillewright_features_font_css() {

	$fonts = braillewright_features_user_fonts();
	$css   = '';

	// Loop through all the Customizer font options
	foreach ( $fonts as $element => $font ) {
		if ( $element == 'primary' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= "body, 
								input[type='text'],
								input[type='email'],
								input[type='password'],
								input[type='number'],
								input[type='search'],
								input[type='tel'],
								input[type='url'],
								input[type='submit'], 
								textarea,
								h1, h2, h3, h4, h5, h6 {";
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
								$css .= ' }';
				if ( $custom_weight ) {
					// don't affect icons
					$css .= 'body i { font-weight: initial; }s';
				}
			}
		} elseif ( $element == 'heading' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= 'h1, h2, h3, h4, h5, h6 {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
					$css .= ' }';
			}
		} elseif ( $element == 'input' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= "input[type='text'],
					input[type='email'],
					input[type='password'],
					input[type='number'],
					input[type='search'],
					input[type='tel'],
					input[type='url'],
					input[type='submit'], 
					textarea {";
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
					$css .= ' }';
			}
		} elseif ( $element == 'site-title' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.site-title {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'tagline' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.tagline {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'primary-menu' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.menu-primary {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'secondary-menu' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.menu-secondary {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'post-titles' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.post-title {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'post-byline' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.post-byline {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'post-text' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.post-content, .post-meta {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'comments' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.comments {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'widget-titles' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.widget .widget-title {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'widget-text' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.widget {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		} elseif ( $element == 'footer-text' ) {
			$custom_family = ( $font['font'] != 'default' && ! empty( $font['font'] ) ) ? true : false;
			$custom_weight = ( $font['weight'] != 'default' && ! empty( $font['weight'] ) ) ? true : false;
			if ( $custom_family || $custom_weight ) {
				$css .= '.design-credit {';
				if ( $custom_family ) {
					$css .= "font-family: '" . $font['font'] . "';";
				}
				if ( $custom_weight ) {
					$css .= 'font-weight: ' . $font['weight'] . ';';
				}
				$css .= ' }';
			}
		}
	}

	if ( ! empty( $css ) ) {

		$css = braillewright_features_sanitize_css( $css );

		wp_add_inline_style( braillewright_customizer_style_handle(), $css );
	}
}
add_action( 'wp_enqueue_scripts', 'braillewright_features_font_css', 99 );

function braillewright_features_register_new_font() {

	// Get the fonts saved in the Customizer
	$fonts    = braillewright_features_user_fonts();
	$language = get_theme_mod( 'font_language' ) ? get_theme_mod( 'font_language' ) : 'latin-ext';

	// Loop through all the Customizer font options
	foreach ( $fonts as $element => $font ) {
		// Roboto at the weights the theme uses is loaded already (braillewright-google-fonts, inc/scripts.php).
		// Choosing it by name loaded a second copy of it until 2.0.24.
		if ( 'Roboto' === $font['font'] && in_array( (string) $font['weight'], array( '', 'default', '300', '300italic', 'regular', '400', '700' ), true ) ) {
			continue;
		}
		// If user set a new font
		if ( $font['font'] != 'default' && ! empty( $font['font'] ) ) {
			if ( $font['weight'] == 'default' || empty( $font['weight'] ) ) {
				$font_weight = '';
			} else {
				$font_weight = ':' . $font['weight'];
			}
			// Setup the arguments for the GF request
			$font_args = array(
				'family' => urlencode( $font['font'] . $font_weight ),
				'subset' => urlencode( $language ),
			);
			// Format the GF request URL
			$font_url = add_query_arg( $font_args, '//fonts.googleapis.com/css' );
			// Register and enqueue the new stylesheet
			// Google Fonts. Self-versioning via its own query string, but WPCS counts
			// null as 'version not set', so the theme version is passed as well.
			wp_register_style( 'braillewright-features-' . $element . '-google-fonts', $font_url, array(), BRAILLEWRIGHT_VERSION );
			wp_enqueue_style( 'braillewright-features-' . $element . '-google-fonts' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'braillewright_features_register_new_font', 30 );

// Get user's fonts saved in Customizer
function braillewright_features_user_fonts() {

	$fonts = array(
		'primary'        => array(
			'font'   => get_theme_mod( 'primary_font' ),
			'weight' => get_theme_mod( 'primary_font_weight' ),
		),
		'heading'        => array(
			'font'   => get_theme_mod( 'heading_font' ),
			'weight' => get_theme_mod( 'heading_font_weight' ),
		),
		'input'          => array(
			'font'   => get_theme_mod( 'input_font' ),
			'weight' => get_theme_mod( 'input_font_weight' ),
		),
		'site-title'     => array(
			'font'   => get_theme_mod( 'site_title_font' ),
			'weight' => get_theme_mod( 'site_title_font_weight' ),
		),
		'tagline'        => array(
			'font'   => get_theme_mod( 'tagline_font' ),
			'weight' => get_theme_mod( 'tagline_font_weight' ),
		),
		'primary-menu'   => array(
			'font'   => get_theme_mod( 'primary_menu_font' ),
			'weight' => get_theme_mod( 'primary_menu_font_weight' ),
		),
		'secondary-menu' => array(
			'font'   => get_theme_mod( 'secondary_menu_font' ),
			'weight' => get_theme_mod( 'secondary_menu_font_weight' ),
		),
		'post-titles'    => array(
			'font'   => get_theme_mod( 'post_titles_font' ),
			'weight' => get_theme_mod( 'post_titles_font_weight' ),
		),
		'post-byline'    => array(
			'font'   => get_theme_mod( 'post_byline_font' ),
			'weight' => get_theme_mod( 'post_byline_font_weight' ),
		),
		'post-text'      => array(
			'font'   => get_theme_mod( 'post_text_font' ),
			'weight' => get_theme_mod( 'post_text_font_weight' ),
		),
		'comments'       => array(
			'font'   => get_theme_mod( 'comments_font' ),
			'weight' => get_theme_mod( 'comments_font_weight' ),
		),
		'widget-titles'  => array(
			'font'   => get_theme_mod( 'ct_widget_titles_font' ),
			'weight' => get_theme_mod( 'ct_widget_titles_font_weight' ),
		),
		'widget-text'    => array(
			'font'   => get_theme_mod( 'ct_widget_text_font' ),
			'weight' => get_theme_mod( 'ct_widget_text_font_weight' ),
		),
		'footer-text'    => array(
			'font'   => get_theme_mod( 'footer_text_font' ),
			'weight' => get_theme_mod( 'footer_text_font_weight' ),
		),
	);

	return $fonts;
}
