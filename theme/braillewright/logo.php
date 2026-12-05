<?php

$image = get_theme_mod( 'logo_upload' );

if ( $image ) {
	$image_id  = attachment_url_to_postid( $image );
	$image_alt = $image_id ? get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';
	if ( empty( $image_alt ) ) {
		$image_alt = get_bloginfo( 'name' );
	}
	// As wide as Customizer > Logo says (style.css has 168px when it says nothing), and never wider than the
	// header, which is the window less 5.5556% on each side.
	$image_width = absint( get_theme_mod( 'logo_size', 168 ) );
	$image_width = $image_width ? $image_width : 168;
	$image_tag   = braillewright_images_tag( $image_id, 'logo', $image_alt, sprintf( '(min-width: %1$dpx) %2$dpx, 89vw', (int) ceil( $image_width / 0.8889 ), $image_width ) );
	if ( '' === $image_tag ) {
		// Not in this site's library: the address is all there is.
		$image_tag = '<img class="logo" src="' . esc_url( $image ) . '" alt="' . esc_attr( $image_alt ) . '" />';
	}
	$logo = '<span class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>' . $image_tag;
} else {
	$logo = esc_html( get_bloginfo( 'name' ) );
}

$output  = "<div id='site-title' class='site-title'>";
$output .= "<a href='" . esc_url( home_url() ) . "'>";
$output .= $logo;
$output .= '</a>';
$output .= '</div>';

echo wp_kses( $output, braillewright_images_allowed_html() );
