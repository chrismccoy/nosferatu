<?php
/**
 * Static page body, shown as a Markdown document.
 */

$nosferatu_links    = nosferatu_get_page_links();
$nosferatu_previous = $nosferatu_links['previous'];
$nosferatu_next     = $nosferatu_links['next'];
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Page', 'nosferatu' ); ?>">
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

		<?php if ( $nosferatu_previous || $nosferatu_next ) : ?>
			<nav class="foot" aria-label="<?php esc_attr_e( 'More pages', 'nosferatu' ); ?>">
				<div class="l"><span class="c cm">&lt;!-- <?php esc_html_e( 'more', 'nosferatu' ); ?> --&gt;</span></div>
				<?php if ( $nosferatu_previous ) : ?>
					<div class="l"><span class="c"><span class="p"><?php esc_html_e( 'previous', 'nosferatu' ); ?></span>: <a class="s" href="<?php echo esc_url( get_permalink( $nosferatu_previous ) ); ?>">"<?php echo esc_html( get_the_title( $nosferatu_previous ) ); ?>"</a></span></div>
				<?php endif; ?>
				<?php if ( $nosferatu_next ) : ?>
					<div class="l"><span class="c"><span class="p"><?php esc_html_e( 'next', 'nosferatu' ); ?></span>: <a class="s" href="<?php echo esc_url( get_permalink( $nosferatu_next ) ); ?>">"<?php echo esc_html( get_the_title( $nosferatu_next ) ); ?>"</a></span></div>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	</article>
</section>
