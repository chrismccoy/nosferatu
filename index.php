<?php
/**
 * Blog index
 */

global $wp_query;

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'purple',
		'gradient'    => 'from-drac-purple to-drac-pink',
		'eyebrow'     => __( '// newest first', 'nosferatu' ),
		'title'       => nosferatu_get_home_title(),
		'description' => nosferatu_get_home_tagline(),
		'icon'        => 'list',
	]
);
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Posts', 'nosferatu' ); ?>">
	<div class="pane-tab">posts.ts</div>
	<div class="buffer" id="buffer">
		<?php if ( have_posts() ) : ?>
			<div class="l" data-n="1"><p class="c cm">// <?php
				printf( esc_html__( '%s: latest posts, newest first', 'nosferatu' ), esc_html( get_bloginfo( 'name' ) ) );
			?></p></div>
			<div class="l" data-n="2"><span class="c"><span class="k">import</span> { <?php
				$nosferatu_author_links = [];

				foreach ( nosferatu_get_page_authors() as $nosferatu_author ) {
					$nosferatu_author_links[] = '<a class="v" href="' . esc_url( $nosferatu_author['url'] ) . '">' . esc_html( $nosferatu_author['name'] ) . '</a>';
				}

				echo implode( ', ', $nosferatu_author_links );
			?> } <span class="k">from</span> <span class="s">"./authors"</span>;</span></div>
			<div class="l" data-n="3"><span class="c"></span></div>
			<div class="l" data-n="4"><span class="c"><span class="k">export const</span> posts: <span class="t">Post[]</span> = [</span></div>

			<?php
			$nosferatu_line  = 5;
			$nosferatu_first = true;

			while ( have_posts() ) :
				the_post();

				get_template_part(
					'template-parts/content',
					null,
					[
						'line'  => $nosferatu_line,
						'first' => $nosferatu_first,
					]
				);

				$nosferatu_line += nosferatu_get_post_line_count( get_the_ID() );
				$nosferatu_first = false;
			endwhile;
			?>

			<div class="l" data-n="<?php echo absint( $nosferatu_line ); ?>"><span class="c">];</span></div>
			<?php if ( (int) $wp_query->max_num_pages > 1 ) : ?>
				<div class="l" data-n="<?php echo absint( $nosferatu_line + 1 ); ?>"><span class="c"></span></div>
				<div class="l" data-n="<?php echo absint( $nosferatu_line + 2 ); ?>"><span class="c cm">// <?php
					printf( esc_html__( 'page %1$d of %2$d', 'nosferatu' ), absint( max( 1, (int) get_query_var( 'paged' ) ) ), absint( $wp_query->max_num_pages ) );
				?></span></div>
				<?php nosferatu_pagination( 'code', $nosferatu_line + 3 ); ?>
			<?php endif; ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
nosferatu_layout_close();
get_footer();
