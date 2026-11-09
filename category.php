<?php
/**
 * Category archive
 */

global $wp_query;

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

$nosferatu_term  = get_queried_object();
$nosferatu_found = (int) $wp_query->found_posts;
$nosferatu_path  = '~/categories/' . $nosferatu_term->slug;

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'yellow',
		'gradient'    => 'from-drac-yellow to-drac-orange',
		'eyebrow'     => __( '// folder / category', 'nosferatu' ),
		'title'       => single_cat_title( '', false ),
		'description' => category_description(),
		'icon'        => 'folder',
		'stat'        => [ number_format_i18n( $nosferatu_found ), _n( 'post', 'posts', $nosferatu_found, 'nosferatu' ) ],
	]
);
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Posts in this category', 'nosferatu' ); ?>">
	<div class="pane-tab"><?php echo esc_html( 'categories/' . $nosferatu_term->slug . '/' ); ?></div>
	<div class="term">
		<?php nosferatu_shell_prompt( $nosferatu_path, 'ls ..' ); ?>
		<nav aria-label="<?php esc_attr_e( 'Categories', 'nosferatu' ); ?>">
			<ul class="dirs">
				<?php foreach ( nosferatu_get_sidebar_categories() as $nosferatu_item ) : ?>
					<li><a href="<?php echo esc_url( $nosferatu_item['url'] ); ?>"<?php echo (int) $nosferatu_item['id'] === (int) $nosferatu_term->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $nosferatu_item['name'] ); ?>/ <small><?php echo esc_html( number_format_i18n( $nosferatu_item['count'] ) ); ?></small></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<?php nosferatu_shell_prompt( $nosferatu_path, 'ls -lt' ); ?>
		<?php if ( have_posts() ) : ?>
			<p class="total">
				<?php
				printf( esc_html( _n( 'total %s post, newest first', 'total %s posts, newest first', $nosferatu_found, 'nosferatu' ) ), esc_html( number_format_i18n( $nosferatu_found ) ) );
				?>
			</p>
			<ol>
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'category' );
				endwhile;
				?>
			</ol>

			<?php if ( (int) $wp_query->max_num_pages > 1 ) : ?>
				<?php nosferatu_shell_prompt( $nosferatu_path, 'ls -lt --page' ); ?>
				<?php nosferatu_pagination( 'terminal' ); ?>
			<?php endif; ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>

		<?php nosferatu_shell_prompt( $nosferatu_path ); ?>
	</div>
</section>
<?php
nosferatu_layout_close();
get_footer();
