<?php
/**
 * Empty state for any post list.
 */

?>
<div class="px-6 py-4">
	<p class="empty mb-4">
		<?php
		if ( is_search() ) {
			esc_html_e( 'No posts match that search. Check the spelling or try fewer words.', 'nosferatu' );
		} else {
			esc_html_e( 'No posts here yet. Try searching instead.', 'nosferatu' );
		}
		?>
	</p>
	<?php if ( ! is_search() ) : ?>
		<?php get_search_form( [ 'nosferatu_variant' => 'terminal' ] ); ?>
	<?php endif; ?>
</div>
