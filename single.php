<?php
/**
 * Single post.
 */

get_header();
nosferatu_layout_open();

while ( have_posts() ) :
	the_post();

	nosferatu_breadcrumbs();

	$nosferatu_category = nosferatu_get_primary_category();
	$nosferatu_author   = get_the_author_meta( 'ID' );

	ob_start();
	nosferatu_code_tags( get_the_ID() );
	$nosferatu_tags = ob_get_clean();

	ob_start();
	nosferatu_reading_time();
	$nosferatu_reading = ob_get_clean();

	$nosferatu_front = [
		[ __( 'author', 'nosferatu' ), '<a class="v" href="' . esc_url( get_author_posts_url( $nosferatu_author ) ) . '">' . esc_html( get_the_author() ) . '</a>' ],
		[ __( 'date', 'nosferatu' ), '<a class="s" href="' . esc_url( get_month_link( get_the_date( 'Y' ), get_the_date( 'm' ) ) ) . '">"' . esc_html( get_the_date( 'Y-m-d' ) ) . '"</a>' ],
	];

	if ( $nosferatu_category ) {
		$nosferatu_front[] = [ __( 'category', 'nosferatu' ), '<a class="s" href="' . esc_url( get_category_link( $nosferatu_category ) ) . '">"' . esc_html( $nosferatu_category->name ) . '"</a>' ];
	}

	$nosferatu_front[] = [ __( 'tags', 'nosferatu' ), $nosferatu_tags ];
	$nosferatu_front[] = [ __( 'reading', 'nosferatu' ), '<span class="s">"' . esc_html( $nosferatu_reading ) . '"</span>' ];

	get_template_part(
		'template-parts/hero',
		null,
		[
			'accent'      => 'pink',
			'gradient'    => 'from-drac-purple to-drac-pink',
			'eyebrow'     => $nosferatu_category ? '#' . $nosferatu_category->name : '',
			'eyebrow_url' => $nosferatu_category ? get_category_link( $nosferatu_category ) : '',
			'title'       => get_the_title(),
			'description' => nosferatu_get_excerpt(),
			'icon'        => 'document',
			'front'       => $nosferatu_front,
		]
	);

	get_template_part( 'template-parts/content', 'single' );

	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

nosferatu_layout_close();
get_footer();
