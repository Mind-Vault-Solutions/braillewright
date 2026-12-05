<?php
// Nothing at all where comments are closed and nobody wrote one. Until 2.0.24 every post in a list said
// "Comments closed", which tells a reader nothing and a screen reader says it once per post.
if ( ! comments_open() && get_comments_number() < 1 ) {
	return;
}
?>
<span class="comments-link">
	<i class="fas fa-comment" aria-hidden="true" title="<?php esc_attr_e( 'comment icon', 'braillewright' ); ?>"></i>
	<?php
	echo '<a href="' . esc_url( get_comments_link() ) . '">';
	comments_number( esc_html__( 'Leave a Comment', 'braillewright' ), esc_html__( '1 Comment', 'braillewright' ), esc_html_x( '% Comments', 'noun: 5 comments', 'braillewright' ) );
	echo '</a>';
	?>
</span>
