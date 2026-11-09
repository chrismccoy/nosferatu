<?php
/**
 * Schema.org JSON-LD structured data.
 */

/**
 * Build the BreadcrumbList node for the current view.
 */
function nosferatu_schema_breadcrumbs() {
	$items    = [];
	$position = 0;

	foreach ( nosferatu_get_breadcrumbs() as $crumb ) {
		++$position;

		$item = [
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => $crumb['label'],
		];

		if ( '' !== $crumb['url'] ) {
			$item['item'] = $crumb['url'];
		}

		$items[] = $item;
	}

	return [
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	];
}

/**
 * Build the Article or WebPage node for the current singular view.
 */
function nosferatu_schema_singular( $post ) {
	$author_id = (int) $post->post_author;

	return [
		'@type'         => is_page() ? 'WebPage' : 'Article',
		'headline'      => get_the_title( $post ),
		'description'   => wp_strip_all_tags( nosferatu_get_excerpt( $post->ID ) ),
		'url'           => get_permalink( $post ),
		'datePublished' => get_the_date( 'c', $post ),
		'dateModified'  => get_the_modified_date( 'c', $post ),
		'author'        => [
			'@type' => 'Person',
			'name'  => get_the_author_meta( 'display_name', $author_id ),
			'url'   => get_author_posts_url( $author_id ),
		],
	];
}

/**
 * Print structured data in the document head.
 */
function nosferatu_print_schema() {
	if ( is_404() ) {
		return;
	}

	$graph = [];

	if ( is_front_page() || is_home() ) {
		$graph[] = [
			'@type'           => 'WebSite',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'potentialAction' => [
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			],
		];
	}

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( $post instanceof WP_Post ) {
			$graph[] = nosferatu_schema_singular( $post );
		}
	}

	if ( ! is_front_page() ) {
		$graph[] = nosferatu_schema_breadcrumbs();
	}

	if ( ! $graph ) {
		return;
	}

	wp_print_inline_script_tag(
		wp_json_encode(
			[
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			]
		),
		[ 'type' => 'application/ld+json' ]
	);
}
