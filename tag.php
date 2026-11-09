<?php
/**
 * Tag archive
 */

global $wp_query, $post;

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

$nosferatu_term  = get_queried_object();
$nosferatu_found = (int) $wp_query->found_posts;
$nosferatu_about = wp_strip_all_tags( (string) tag_description() );
$nosferatu_about = '' !== trim( $nosferatu_about ) ? trim( $nosferatu_about ) : $nosferatu_term->name;

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'pink',
		'gradient'    => 'from-drac-pink to-drac-purple',
		'eyebrow'     => __( '// hashtag / tag', 'nosferatu' ),
		'title'       => '#' . single_tag_title( '', false ),
		'description' => tag_description(),
		'icon'        => 'hash',
		'stat'        => [ number_format_i18n( $nosferatu_found ), _n( 'post', 'posts', $nosferatu_found, 'nosferatu' ) ],
	]
);
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Posts with this tag', 'nosferatu' ); ?>">
	<div class="pane-tab">tags.ts</div>
	<div class="refs-buffer">
		<div class="l" data-n="1"><span class="c cm">// <?php
			printf( esc_html__( 'tags.ts: every tag on %s', 'nosferatu' ), esc_html( get_bloginfo( 'name' ) ) );
		?></span></div>
		<div class="l" data-n="2"><span class="c"></span></div>
		<div class="l" data-n="3"><span class="c"><span class="k">export const</span> <span class="sym"><?php echo esc_html( $nosferatu_term->slug ); ?></span> = <span class="f">tag</span>(<span class="s">"<?php echo esc_html( $nosferatu_about ); ?>"</span>);</span></div>

		<?php if ( have_posts() ) : ?>
			<?php
			nosferatu_prime_page_authors();

			$nosferatu_groups = nosferatu_get_tag_reference_groups();
			$nosferatu_shown  = (int) $wp_query->post_count;
			$nosferatu_index  = 0;
			?>
			<section class="peek" aria-labelledby="peek-title">
				<div class="peek-head">
					<h2 id="peek-title">
						<?php
						printf( esc_html__( 'References to %s', 'nosferatu' ), esc_html( $nosferatu_term->name ) );
						?>
					</h2>
					<span>
						<?php
						printf( esc_html( _n( '%1$s post uses this tag, %2$d on this page', '%1$s posts use this tag, %2$d on this page', $nosferatu_found, 'nosferatu' ) ), esc_html( number_format_i18n( $nosferatu_found ) ), absint( $nosferatu_shown ) );
						?>
					</span>
				</div>
				<div class="peek-body">
					<div class="previews">
						<?php
						foreach ( $nosferatu_groups as $nosferatu_group ) {
							foreach ( $nosferatu_group['posts'] as $nosferatu_post ) {
								$post = $nosferatu_post;
								setup_postdata( $post );

								get_template_part(
									'template-parts/content',
									'tag-preview',
									[
										'index' => $nosferatu_index,
										'mark'  => (int) $nosferatu_term->term_id,
									]
								);

								++$nosferatu_index;
							}
						}

						wp_reset_postdata();
						?>
					</div>
					<ul class="ref-list">
						<?php $nosferatu_index = 0; ?>
						<?php foreach ( $nosferatu_groups as $nosferatu_group ) : ?>
							<li>
								<h3><?php echo esc_html( $nosferatu_group['name'] ); ?>/</h3>
								<?php foreach ( $nosferatu_group['posts'] as $nosferatu_post ) : ?>
									<button type="button" data-ref="<?php echo absint( $nosferatu_index ); ?>" aria-pressed="<?php echo 0 === $nosferatu_index ? 'true' : 'false'; ?>"><?php echo esc_html( get_the_title( $nosferatu_post ) ); ?><small><?php echo esc_html( get_the_date( 'Y-m-d', $nosferatu_post ) ); ?>, <?php echo esc_html( get_the_author_meta( 'display_name', (int) $nosferatu_post->post_author ) ); ?></small></button>
									<?php ++$nosferatu_index; ?>
								<?php endforeach; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>

			<?php $nosferatu_related = nosferatu_get_page_related_tags( (int) $nosferatu_term->term_id ); ?>
			<div class="l" data-n="4"><span class="c"></span></div>
			<?php if ( $nosferatu_related ) : ?>
				<div class="l" data-n="5"><span class="c"><span class="k">export const</span> related = [<?php
					$nosferatu_links = [];

					foreach ( $nosferatu_related as $nosferatu_tag ) {
						$nosferatu_links[] = '<a class="s" href="' . esc_url( get_tag_link( $nosferatu_tag ) ) . '">"' . esc_html( $nosferatu_tag->name ) . '"</a>';
					}

					echo implode( ', ', $nosferatu_links );
				?>];</span></div>
			<?php endif; ?>
			<?php nosferatu_pagination( 'code', 6 ); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
nosferatu_layout_close();
get_footer();
