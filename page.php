<?php
/**
 * Static page
 */

get_header();
nosferatu_layout_open( false );

while ( have_posts() ) :
	the_post();

	nosferatu_breadcrumbs();

	ob_start();
	nosferatu_reading_time();
	$nosferatu_reading = ob_get_clean();

	get_template_part(
		'template-parts/hero',
		null,
		[
			'accent'      => 'green',
			'gradient'    => 'from-drac-green to-drac-cyan',
			'eyebrow'     => __( '// static page', 'nosferatu' ),
			'title'       => get_the_title(),
			'description' => has_excerpt() ? get_the_excerpt() : '',
			'icon'        => 'star',
			'front'       => [
				[ __( 'author', 'nosferatu' ), '<a class="v" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a>' ],
				[ __( 'reading', 'nosferatu' ), '<span class="s">"' . esc_html( $nosferatu_reading ) . '"</span>' ],
			],
		]
	);

	nosferatu_widget_outline( 'outline-row' );

	get_template_part( 'template-parts/content', 'page' );

	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

nosferatu_layout_close( false );
get_footer();
