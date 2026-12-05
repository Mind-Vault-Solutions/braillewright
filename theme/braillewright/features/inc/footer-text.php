<?php
defined( 'ABSPATH' ) || exit;

function braillewright_features_filter_footer_text( $footer_text ) {

	$custom_text = get_theme_mod( 'footer_text' );

	if ( $custom_text ) {
		// {year} is the year it is, so a copyright line is never last year's (2.0.24). The Customizer's live
		// preview does the same in features/js/postMessage.js.
		$footer_text = str_replace( '{year}', wp_date( 'Y' ), $custom_text );
	}

	return $footer_text;
}
add_filter( 'braillewright_footer_text', 'braillewright_features_filter_footer_text', 99 );
