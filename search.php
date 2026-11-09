<?php
/**
 * Search results
 */

global $wp_query;

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

$nosferatu_found = (int) $wp_query->found_posts;
$nosferatu_term  = get_search_query( false );

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'cyan',
		'gradient'    => 'from-drac-cyan to-drac-purple',
		'eyebrow'     => __( '// search results', 'nosferatu' ),
		'title'       => __( 'Search posts', 'nosferatu' ),
		'description' => sprintf(
			_n( '%s post found.', '%s posts found.', $nosferatu_found, 'nosferatu' ),
			number_format_i18n( $nosferatu_found )
		),
		'icon'        => 'search',
		'finder'      => true,
	]
);
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Results', 'nosferatu' ); ?>">
	<div class="pane-tab">rg</div>
	<div class="results">
		<p class="cmdline" aria-hidden="true">$ rg -i "<?php echo esc_html( $nosferatu_term ); ?>" posts/</p>
		<?php if ( have_posts() ) : ?>
			<?php
			$nosferatu_first = true;

			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'search', [ 'first' => $nosferatu_first ] );
				$nosferatu_first = false;
			endwhile;

			nosferatu_pagination( 'terminal' );
			?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
nosferatu_layout_close();
get_footer();
