<?php
/**
 * Single post body, shown as a Markdown document.
 */

$nosferatu_links = nosferatu_get_post_links();
$nosferatu_newer = $nosferatu_links['newer'];
$nosferatu_older = $nosferatu_links['older'];
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Article', 'nosferatu' ); ?>">
	<div class="pane-tab"><?php echo esc_html( get_post_field( 'post_name' ) . '.md' ); ?></div>
	<article id="doc" <?php post_class( 'doc' ); ?>>
		<div class="entry-content">
			<?php
			the_content();
			wp_link_pages(
				[
					'before' => '<p class="pages">' . esc_html__( 'Pages:', 'nosferatu' ),
					'after'  => '</p>',
				]
			);
			?>
		</div>

		<nav class="foot" aria-label="<?php esc_attr_e( 'More posts', 'nosferatu' ); ?>">
			<div class="l"><span class="c cm">&lt;!-- <?php esc_html_e( 'keep reading', 'nosferatu' ); ?> --&gt;</span></div>
			<div class="l"><span class="c"><span class="p"><?php esc_html_e( 'newer', 'nosferatu' ); ?></span>: <?php if ( $nosferatu_newer ) : ?><a class="s" href="<?php echo esc_url( get_permalink( $nosferatu_newer ) ); ?>">"<?php echo esc_html( get_the_title( $nosferatu_newer ) ); ?>"</a><?php else : ?><span class="v">null</span><?php endif; ?></span></div>
			<div class="l"><span class="c"><span class="p"><?php esc_html_e( 'older', 'nosferatu' ); ?></span>: <?php if ( $nosferatu_older ) : ?><a class="s" href="<?php echo esc_url( get_permalink( $nosferatu_older ) ); ?>">"<?php echo esc_html( get_the_title( $nosferatu_older ) ); ?>"</a><?php else : ?><span class="v">null</span><?php endif; ?></span></div>
			<?php get_template_part( 'template-parts/related-posts', null, [ 'posts' => $nosferatu_links['related'] ] ); ?>
		</nav>
	</article>
</section>
