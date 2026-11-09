<?php
/**
 * Comments
 */

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title"><?php echo esc_html( nosferatu_get_comments_title( get_the_ID() ) ); ?></h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				[
					'style'       => 'ol',
					'format'      => 'html5',
					'avatar_size' => 48,
				]
			);
			?>
		</ol>

		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="comments-closed"><?php esc_html_e( 'Comments are closed.', 'nosferatu' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</div>
