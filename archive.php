<?php
/**
 * Date and author archives
 */

global $wp_query;

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

$nosferatu_found       = (int) $wp_query->found_posts;
$nosferatu_description = get_the_archive_description();

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'purple',
		'gradient'    => 'from-drac-purple to-drac-cyan',
		'eyebrow'     => is_author() ? __( '// author archive', 'nosferatu' ) : __( '// date archive', 'nosferatu' ),
		'title'       => wp_strip_all_tags( get_the_archive_title() ),
		'description' => '' !== $nosferatu_description ? $nosferatu_description : __( 'Every transmission, chronological and calm.', 'nosferatu' ),
		'icon'        => 'calendar',
		'stat'        => [ number_format_i18n( $nosferatu_found ), _n( 'post', 'posts', $nosferatu_found, 'nosferatu' ) ],
	]
);
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Archive', 'nosferatu' ); ?>">
	<div class="pane-tab">git log</div>
	<?php if ( have_posts() ) : ?>
		<div class="lg">
			<section class="box" aria-labelledby="log-title">
				<h2 id="log-title"><?php esc_html_e( 'Posts', 'nosferatu' ); ?></h2>
				<ol id="log">
					<?php
					$nosferatu_first      = true;
					$nosferatu_last_month = '';

					while ( have_posts() ) :
						the_post();

						$nosferatu_month = get_the_date( 'Y/m' );

						get_template_part(
							'template-parts/content',
							'archive',
							[
								'first'     => $nosferatu_first,
								'new_month' => $nosferatu_month !== $nosferatu_last_month,
							]
						);

						$nosferatu_last_month = $nosferatu_month;
						$nosferatu_first      = false;
					endwhile;
					?>
				</ol>
			</section>

			<section class="box show" aria-labelledby="show-title">
				<h2 id="show-title"><?php esc_html_e( 'Details', 'nosferatu' ); ?></h2>
				<div id="show" aria-live="polite"></div>
			</section>

			<?php nosferatu_pagination( 'terminal' ); ?>
		</div>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</section>
<?php
nosferatu_layout_close();
get_footer();
