<?php
/**
 * Helper functions
 */

/**
 * Whether the current view is the folding post list.
 */
function nosferatu_is_post_list() {
	return ! is_singular() && ! is_archive() && ! is_search() && ! is_404();
}

/**
 * Get the current cache generation. Bumping it retires every cached list.
 */
function nosferatu_cache_generation() {
	return (int) get_option( 'nosferatu_cache_generation', 1 );
}

/**
 * Whether WordPress is running a bulk import, which flushes once when it ends.
 */
function nosferatu_is_importing() {
	return defined( 'WP_IMPORTING' ) && WP_IMPORTING;
}

/**
 * Retire cached lists. Entries stay readable as stale data until rebuilt.
 */
function nosferatu_flush_cache() {
	if ( ! nosferatu_is_importing() ) {
		update_option( 'nosferatu_cache_generation', nosferatu_cache_generation() + 1, true );
	}
}

/**
 * Retire every cached list once an import has finished.
 */
function nosferatu_flush_after_import() {
	update_option( 'nosferatu_cache_generation', nosferatu_cache_generation() + 1, true );
	update_option( 'nosferatu_page_generation', nosferatu_page_generation() + 1, true );
}

/**
 * Drop the cached links of a post and the two posts beside it by date.
 */
function nosferatu_forget_neighbour_links( $post ) {
	if ( nosferatu_is_importing() ) {
		return;
	}

	delete_post_meta( $post->ID, '_nosferatu_links' );

	foreach ( [ 'before' => 'DESC', 'after' => 'ASC' ] as $side => $order ) {
		$neighbours = get_posts(
			[
				'date_query'     => [ [ $side => $post->post_date ] ],
				'orderby'        => 'date',
				'order'          => $order,
				'fields'         => 'ids',
				'posts_per_page' => 1,
			]
		);

		foreach ( $neighbours as $neighbour ) {
			delete_post_meta( $neighbour, '_nosferatu_links' );
		}
	}
}

/**
 * Get the generation of cached previous and next page links.
 */
function nosferatu_page_generation() {
	return (int) get_option( 'nosferatu_page_generation', 1 );
}

/**
 * Retire cached previous and next page links.
 */
function nosferatu_flush_page_links() {
	if ( ! nosferatu_is_importing() ) {
		update_option( 'nosferatu_page_generation', nosferatu_page_generation() + 1, true );
	}
}

/**
 * Flush when a post or page enters or leaves published status.
 */
function nosferatu_flush_on_status_change( $new_status, $old_status, $post ) {
	if ( $new_status === $old_status || ( 'publish' !== $new_status && 'publish' !== $old_status ) ) {
		return;
	}

	if ( 'post' === $post->post_type ) {
		nosferatu_flush_cache();
		nosferatu_forget_neighbour_links( $post );
	} elseif ( 'page' === $post->post_type ) {
		nosferatu_flush_page_links();
	}
}

/**
 * Flush when an edit changes what the cached lists are built from.
 */
function nosferatu_flush_on_post_update( $post_id, $after, $before ) {
	if ( 'publish' !== $after->post_status ) {
		return;
	}

	if ( 'post' === $after->post_type && $after->post_date !== $before->post_date ) {
		nosferatu_flush_cache();
		nosferatu_forget_neighbour_links( $before );
		nosferatu_forget_neighbour_links( $after );
	} elseif ( 'page' === $after->post_type && ( $after->post_parent !== $before->post_parent || $after->menu_order !== $before->menu_order || $after->post_title !== $before->post_title ) ) {
		nosferatu_flush_page_links();
	}
}

/**
 * Flush when a published post's categories or tags actually change.
 */
function nosferatu_flush_on_terms_change( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
	if ( ! nosferatu_is_list_taxonomy( $taxonomy ) || 'post' !== get_post_type( $object_id ) || 'publish' !== get_post_status( $object_id ) ) {
		return;
	}

	$new = array_map( 'intval', $tt_ids );
	$old = array_map( 'intval', $old_tt_ids );

	sort( $new );
	sort( $old );

	if ( $new !== $old ) {
		nosferatu_flush_cache();
		delete_post_meta( $object_id, '_nosferatu_links' );
	}
}

/**
 * Whether a taxonomy feeds the cached lists.
 */
function nosferatu_is_list_taxonomy( $taxonomy ) {
	return 'category' === $taxonomy || 'post_tag' === $taxonomy;
}

/**
 * Flush when a category or tag is renamed or deleted.
 */
function nosferatu_flush_on_term_change( $term_id, $tt_id, $taxonomy ) {
	if ( nosferatu_is_list_taxonomy( $taxonomy ) ) {
		nosferatu_flush_cache();
	}
}

/**
 * Flush when a published post or page is deleted without being trashed first.
 */
function nosferatu_flush_on_delete( $post_id, $post ) {
	if ( 'publish' !== $post->post_status ) {
		return;
	}

	if ( 'post' === $post->post_type ) {
		nosferatu_flush_cache();
		nosferatu_forget_neighbour_links( $post );
	} elseif ( 'page' === $post->post_type ) {
		nosferatu_flush_page_links();
	}
}

/**
 * Read a per-post cache from post meta, rebuilding it when its stamp changes.
 */
function nosferatu_post_cache( $post_id, $key, $stamp, $build ) {
	$cached = get_post_meta( $post_id, $key, true );

	if ( is_array( $cached ) && $stamp === $cached['stamp'] ) {
		return $cached['value'];
	}

	$value = $build();

	update_post_meta(
		$post_id,
		$key,
		wp_slash(
			[
				'stamp' => $stamp,
				'value' => $value,
			]
		)
	);

	return $value;
}

/**
 * Get a post's excerpt, building an automatic one only when the post changes.
 */
function nosferatu_get_excerpt( $post_id = null ) {
	static $excerpts = [];

	$post_id = $post_id ? (int) $post_id : get_the_ID();

	if ( ! isset( $excerpts[ $post_id ] ) ) {
		$post  = get_post( $post_id );
		$build = static fn() => get_the_excerpt( $post_id );

		$excerpts[ $post_id ] = '' !== $post->post_excerpt || '' !== $post->post_password
			? $build()
			: nosferatu_post_cache( $post_id, '_nosferatu_excerpt', crc32( get_post_modified_time( 'U', true, $post_id ) . '|' . apply_filters( 'excerpt_length', 55 ) . '|' . apply_filters( 'excerpt_more', ' [&hellip;]' ) ), $build );
	}

	return $excerpts[ $post_id ];
}

/**
 * Get a post's estimated reading time.
 */
function nosferatu_get_reading_time( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();

	return nosferatu_post_cache(
		$post_id,
		'_nosferatu_reading',
		(int) get_post_modified_time( 'U', true, $post_id ),
		static function () use ( $post_id ) {
			$content = nosferatu_run_code_shortcode( (string) get_post_field( 'post_content', $post_id ) );

			return max( 1, (int) ceil( str_word_count( wp_strip_all_tags( $content ) ) / 225 ) );
		}
	);
}

/**
 * Find the IDs of posts related to a post, by shared tags and then shared categories.
 */
function nosferatu_find_related_ids( $post_id, $count ) {
	$args = [
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'post__not_in'           => [ $post_id ],
		'posts_per_page'         => $count,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'fields'                 => 'ids',
	];

	$tags = wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] );

	if ( $tags ) {
		$args['tag__in'] = $tags;
	} else {
		$args['category__in'] = wp_get_post_categories( $post_id );
	}

	$query = new WP_Query( $args );

	return array_map( 'intval', $query->posts );
}

/**
 * Get the current post's neighbours and related posts, loaded in one query.
 */
function nosferatu_get_post_links( $count = 4 ) {
	$post_id = get_the_ID();
	$links   = nosferatu_post_cache(
		$post_id,
		'_nosferatu_links',
		(int) floor( ( time() + $post_id * 86413 ) / WEEK_IN_SECONDS ),
		static function () use ( $post_id, $count ) {
			$newer = get_adjacent_post( false, '', false );
			$older = get_adjacent_post( false, '', true );

			return [
				'newer'   => $newer instanceof WP_Post ? $newer->ID : 0,
				'older'   => $older instanceof WP_Post ? $older->ID : 0,
				'related' => nosferatu_find_related_ids( $post_id, $count ),
			];
		}
	);

	$ids   = array_values( array_unique( array_filter( array_merge( [ $links['newer'], $links['older'] ], $links['related'] ) ) ) );
	$posts = $ids
		? get_posts(
			[
				'post__in'               => $ids,
				'orderby'                => 'post__in',
				'posts_per_page'         => count( $ids ),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => str_contains( (string) get_option( 'permalink_structure' ), '%category%' ),
			]
		)
		: [];
	$by_id   = array_column( $posts, null, 'ID' );
	$related = [];

	foreach ( $links['related'] as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$related[] = $by_id[ $id ];
		}
	}

	return [
		'newer'   => $by_id[ $links['newer'] ] ?? null,
		'older'   => $by_id[ $links['older'] ] ?? null,
		'related' => $related,
	];
}

/**
 * Get the current page's previous and next siblings, among the first 200.
 */
function nosferatu_get_page_links() {
	$page_id = get_the_ID();
	$links   = nosferatu_post_cache(
		$page_id,
		'_nosferatu_page_links',
		nosferatu_page_generation(),
		static function () use ( $page_id ) {
			$siblings = get_posts(
				[
					'post_type'      => 'page',
					'post_parent'    => (int) wp_get_post_parent_id( $page_id ),
					'orderby'        => [
						'menu_order' => 'ASC',
						'title'      => 'ASC',
					],
					'fields'         => 'ids',
					'posts_per_page' => 200,
				]
			);
			$position = array_search( $page_id, $siblings, true );

			return [
				'previous' => false !== $position ? ( $siblings[ $position - 1 ] ?? 0 ) : 0,
				'next'     => false !== $position ? ( $siblings[ $position + 1 ] ?? 0 ) : 0,
			];
		}
	);

	$ids   = array_values( array_filter( $links ) );
	$posts = $ids
		? get_posts(
			[
				'post_type'              => 'page',
				'post__in'               => $ids,
				'orderby'                => 'post__in',
				'posts_per_page'         => count( $ids ),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			]
		)
		: [];
	$by_id = array_column( $posts, null, 'ID' );

	return [
		'previous' => $by_id[ $links['previous'] ] ?? null,
		'next'     => $by_id[ $links['next'] ] ?? null,
	];
}

/**
 * Get a post's first category.
 */
function nosferatu_get_primary_category( $post_id = null ) {
	$categories = get_the_category( $post_id ? (int) $post_id : get_the_ID() );

	return $categories ? $categories[0] : null;
}

/**
 * Count the code lines one post occupies in the folding list.
 */
function nosferatu_get_post_line_count( $post_id ) {
	return '' === nosferatu_get_excerpt( $post_id ) ? 4 : 5;
}

/**
 * Load the main query's authors in one query.
 */
function nosferatu_prime_page_authors() {
	global $wp_query;

	cache_users( array_values( array_unique( array_map( 'intval', wp_list_pluck( $wp_query->posts, 'post_author' ) ) ) ) );
}

/**
 * Get the distinct authors of the posts in the main query.
 */
function nosferatu_get_page_authors() {
	global $wp_query;

	nosferatu_prime_page_authors();

	$authors = [];

	foreach ( $wp_query->posts as $post ) {
		$id = (int) $post->post_author;

		if ( ! isset( $authors[ $id ] ) ) {
			$authors[ $id ] = [
				'name' => get_the_author_meta( 'display_name', $id ),
				'url'  => get_author_posts_url( $id ),
			];
		}
	}

	return array_values( $authors );
}

/**
 * Find the H2 headings in a piece of HTML.
 */
function nosferatu_parse_headings( $html ) {
	$processor = new WP_HTML_Tag_Processor( $html );
	$headings  = [];
	$index     = 0;
	$inside    = false;
	$id        = '';
	$text      = '';

	while ( $processor->next_token() ) {
		$type = $processor->get_token_type();

		if ( '#tag' === $type && 'H2' === $processor->get_tag() ) {
			if ( $processor->is_tag_closer() ) {
				if ( $inside ) {
					$headings[] = [
						'id'   => $id,
						'text' => trim( $text ),
					];
					$inside     = false;
				}
			} else {
				++$index;
				$inside   = true;
				$text     = '';
				$existing = $processor->get_attribute( 'id' );
				$id       = is_string( $existing ) && '' !== $existing ? $existing : 'section-' . $index;
			}
		} elseif ( $inside && '#text' === $type ) {
			$text .= $processor->get_modifiable_text();
		}
	}

	return $headings;
}

/**
 * Give H2s in the main post an id, so the outline can link to them.
 */
function nosferatu_add_heading_ids( $content ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$processor = new WP_HTML_Tag_Processor( $content );
	$index     = 0;

	while ( $processor->next_tag( 'h2' ) ) {
		++$index;

		if ( ! $processor->get_attribute( 'id' ) ) {
			$processor->set_attribute( 'id', 'section-' . $index );
		}
	}

	return $processor->get_updated_html();
}

/**
 * Get the outline of a post.
 */
function nosferatu_get_outline( $post_id ) {
	$page  = max( 1, (int) get_query_var( 'page' ) );
	$parts = explode( '<!--nextpage-->', str_replace( '<!-- nextpage -->', '<!--nextpage-->', (string) get_post_field( 'post_content', $post_id ) ) );
	$part  = $parts[ $page - 1 ] ?? $parts[0];

	return nosferatu_post_cache(
		$post_id,
		1 === count( $parts ) ? '_nosferatu_outline' : '_nosferatu_outline_' . $page,
		(int) get_post_modified_time( 'U', true, $post_id ),
		static fn() => nosferatu_parse_headings( apply_filters( 'the_content', $part ) )
	);
}

/**
 * Build the category list for the sidebar: the 50 most used.
 */
function nosferatu_build_sidebar_categories() {
	$items = [];

	foreach ( get_categories( [ 'orderby' => 'count', 'order' => 'DESC', 'number' => 50 ] ) as $term ) {
		$items[] = [
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'count' => (int) $term->count,
			'url'   => get_category_link( $term->term_id ),
		];
	}

	return $items;
}

/**
 * Build the list of most used tags for the sidebar.
 */
function nosferatu_build_sidebar_tags() {
	$items = [];

	foreach ( get_tags( [ 'orderby' => 'count', 'order' => 'DESC', 'number' => 12 ] ) as $term ) {
		$items[] = [
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'count' => (int) $term->count,
			'url'   => get_tag_link( $term->term_id ),
		];
	}

	return $items;
}

/**
 * Build the list of the latest months that have posts.
 */
function nosferatu_build_month_archives() {
	global $wpdb;

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT YEAR(post_date) AS y, MONTH(post_date) AS m, COUNT(ID) AS c
			FROM {$wpdb->posts}
			WHERE post_type = %s AND post_status = %s
			GROUP BY y, m
			ORDER BY y DESC, m DESC
			LIMIT %d",
			'post',
			'publish',
			12
		)
	);

	$items = [];

	foreach ( (array) $rows as $row ) {
		$items[] = [
			'year'  => (int) $row->y,
			'month' => (int) $row->m,
			'count' => (int) $row->c,
		];
	}

	return $items;
}

/**
 * Get the sidebar lists from one cache entry, rebuilding it for only one visitor at a time.
 */
function nosferatu_get_sidebar_data() {
	static $data = null;

	if ( null !== $data ) {
		return $data;
	}

	$generation = nosferatu_cache_generation();
	$cached     = get_transient( 'nosferatu_sidebar' );
	$has_stale  = is_array( $cached );
	$fresh      = $has_stale && $generation === $cached['generation'] && $cached['built'] > time() - DAY_IN_SECONDS;

	if ( $fresh || ( $has_stale && get_transient( 'nosferatu_sidebar_lock' ) ) ) {
		$data = $cached;

		return $data;
	}

	set_transient( 'nosferatu_sidebar_lock', 1, 30 );

	$data = [
		'generation' => $generation,
		'built'      => time(),
		'categories' => nosferatu_build_sidebar_categories(),
		'tags'       => nosferatu_build_sidebar_tags(),
		'months'     => nosferatu_build_month_archives(),
	];

	set_transient( 'nosferatu_sidebar', $data, WEEK_IN_SECONDS );
	delete_transient( 'nosferatu_sidebar_lock' );

	return $data;
}

/**
 * Get category data for the sidebar.
 */
function nosferatu_get_sidebar_categories() {
	return nosferatu_get_sidebar_data()['categories'];
}

/**
 * Get data for the most used tags.
 */
function nosferatu_get_sidebar_tags() {
	return nosferatu_get_sidebar_data()['tags'];
}

/**
 * Get the latest months that have posts.
 */
function nosferatu_get_month_archives() {
	return nosferatu_get_sidebar_data()['months'];
}

/**
 * Get the 404 page's recent post rows as cached HTML.
 */
function nosferatu_get_recent_posts_html() {
	$generation = nosferatu_cache_generation();
	$cached     = get_transient( 'nosferatu_recent_html' );

	if ( is_array( $cached ) && $generation === $cached['generation'] ) {
		return $cached['html'];
	}

	$query = new WP_Query(
		[
			'posts_per_page'      => 2,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		]
	);

	ob_start();

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/content', 'category' );
	}

	wp_reset_postdata();

	$html = (string) ob_get_clean();

	set_transient(
		'nosferatu_recent_html',
		[
			'generation' => $generation,
			'html'       => $html,
		],
		HOUR_IN_SECONDS
	);

	return $html;
}

/**
 * Get the heading above a post's comments.
 */
function nosferatu_get_comments_title( $post_id ) {
	$count = (int) get_comments_number( $post_id );

	return sprintf(
		_n( '%1$s comment on “%2$s”', '%1$s comments on “%2$s”', $count, 'nosferatu' ),
		number_format_i18n( $count ),
		get_the_title( $post_id )
	);
}

/**
 * Work out which page numbers a windowed pagination shows.
 */
function nosferatu_get_pagination_items( $current, $total ) {
	$items = [];
	$last  = 0;

	for ( $page = 1; $page <= $total; $page++ ) {
		$in_window = abs( $page - $current ) <= 2;

		if ( 1 !== $page && $total !== $page && ! $in_window ) {
			continue;
		}

		if ( 2 === $page - $last ) {
			$items[] = $last + 1;
		} elseif ( $page - $last > 2 ) {
			$items[] = null;
		}

		$items[] = $page;
		$last    = $page;
	}

	return $items;
}

/**
 * Get a stable, decorative commit hash for a post.
 */
function nosferatu_get_commit_hash( $post_id ) {
	return substr( sha1( (string) get_post_field( 'post_name', $post_id ) . $post_id ), 0, 7 );
}

/**
 * Get the commit graph color class for a month.
 */
function nosferatu_get_month_color( $month ) {
	$colors = [ 'm-pink', 'm-purple', 'm-cyan', 'm-green' ];

	return $colors[ ( 11 - $month + 12 ) % 4 ];
}

/**
 * Group the main query's posts by first category, for the tag references panel.
 */
function nosferatu_get_tag_reference_groups() {
	global $wp_query;

	$groups = [];

	foreach ( $wp_query->posts as $post ) {
		$category = nosferatu_get_primary_category( $post->ID );
		$key      = $category ? $category->slug : '';

		if ( ! isset( $groups[ $key ] ) ) {
			$groups[ $key ] = [
				'name'  => $category ? $category->name : __( 'uncategorized', 'nosferatu' ),
				'posts' => [],
			];
		}

		$groups[ $key ]['posts'][] = $post;
	}

	return array_values( $groups );
}

/**
 * Find other tags used by the posts in the main query.
 */
function nosferatu_get_page_related_tags( $term_id, $limit = 3 ) {
	global $wp_query;

	$tally = [];
	$terms = [];

	foreach ( $wp_query->posts as $post ) {
		foreach ( (array) get_the_tags( $post->ID ) as $tag ) {
			if ( ! $tag instanceof WP_Term || (int) $tag->term_id === (int) $term_id ) {
				continue;
			}

			$terms[ $tag->term_id ] = $tag;
			$tally[ $tag->term_id ] = ( $tally[ $tag->term_id ] ?? 0 ) + 1;
		}
	}

	arsort( $tally );

	$related = [];

	foreach ( array_slice( array_keys( $tally ), 0, $limit ) as $id ) {
		$related[] = $terms[ $id ];
	}

	return $related;
}

/**
 * Split text around the current search terms.
 */
function nosferatu_get_highlight_parts( $text ) {
	$terms = array_filter( array_map( 'strval', (array) get_query_var( 'search_terms' ) ) );
	$parts = [];
	$pos   = 0;

	while ( $terms ) {
		$found_at  = false;
		$found_len = 0;

		foreach ( $terms as $term ) {
			$at = stripos( $text, $term, $pos );

			if ( false !== $at && ( false === $found_at || $at < $found_at ) ) {
				$found_at  = $at;
				$found_len = strlen( $term );
			}
		}

		if ( false === $found_at ) {
			break;
		}

		if ( $found_at > $pos ) {
			$parts[] = [
				'text'  => substr( $text, $pos, $found_at - $pos ),
				'match' => false,
			];
		}

		$parts[] = [
			'text'  => substr( $text, $found_at, $found_len ),
			'match' => true,
		];
		$pos     = $found_at + $found_len;
	}

	if ( $pos < strlen( $text ) ) {
		$parts[] = [
			'text'  => substr( $text, $pos ),
			'match' => false,
		];
	}

	return $parts;
}

/**
 * Whether any current search term appears in a piece of text.
 */
function nosferatu_text_has_match( $text ) {
	foreach ( nosferatu_get_highlight_parts( $text ) as $part ) {
		if ( $part['match'] ) {
			return true;
		}
	}

	return false;
}

/**
 * Get the breadcrumb trail for the current view.
 */
function nosferatu_get_breadcrumbs() {
	$crumbs = [
		[
			'label' => __( 'home', 'nosferatu' ),
			'url'   => home_url( '/' ),
		],
	];
	$posts  = [
		'label' => __( 'posts', 'nosferatu' ),
		'url'   => get_post_type_archive_link( 'post' ),
	];

	if ( is_single() ) {
		$crumbs[] = $posts;
		$crumbs[] = [
			'label' => get_the_title(),
			'url'   => '',
		];
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
			$crumbs[] = [
				'label' => get_the_title( $ancestor ),
				'url'   => get_permalink( $ancestor ),
			];
		}

		$crumbs[] = [
			'label' => get_the_title(),
			'url'   => '',
		];
	} elseif ( is_category() ) {
		$crumbs[] = [
			'label' => __( 'categories', 'nosferatu' ),
			'url'   => '',
		];
		$crumbs[] = [
			'label' => single_cat_title( '', false ),
			'url'   => '',
		];
	} elseif ( is_tag() ) {
		$crumbs[] = [
			'label' => __( 'tags', 'nosferatu' ),
			'url'   => '',
		];
		$crumbs[] = [
			'label' => '#' . single_tag_title( '', false ),
			'url'   => '',
		];
	} elseif ( is_archive() ) {
		$crumbs[] = [
			'label' => __( 'archive', 'nosferatu' ),
			'url'   => '',
		];
		$crumbs[] = [
			'label' => wp_strip_all_tags( get_the_archive_title() ),
			'url'   => '',
		];
	} elseif ( is_search() ) {
		$crumbs[] = [
			'label' => __( 'search', 'nosferatu' ),
			'url'   => '',
		];
	} elseif ( is_404() ) {
		$crumbs[] = [
			'label' => '404',
			'url'   => '',
		];
	} else {
		$crumbs[] = [
			'label' => __( 'posts', 'nosferatu' ),
			'url'   => '',
		];
	}

	return $crumbs;
}

/**
 * Get the home page heading.
 */
function nosferatu_get_home_title() {
	return (string) get_theme_mod( 'nosferatu_home_title', __( 'Latest posts', 'nosferatu' ) );
}

/**
 * Get the home page tagline.
 */
function nosferatu_get_home_tagline() {
	return (string) get_theme_mod( 'nosferatu_home_tagline', __( 'Code after midnight hits different.', 'nosferatu' ) );
}

/**
 * Get the address contact form messages go to.
 */
function nosferatu_get_contact_email() {
	$email = (string) get_theme_mod( 'nosferatu_contact_email', '' );

	return '' !== $email ? $email : (string) get_option( 'admin_email' );
}

/**
 * Get the feed URL shown on the contact page.
 */
function nosferatu_get_rss_url() {
	$url = (string) get_theme_mod( 'nosferatu_rss_url', '' );

	return '' !== $url ? $url : get_feed_link();
}

/**
 * Get the sitemap URL shown on the contact page.
 */
function nosferatu_get_sitemap_url() {
	$url = (string) get_theme_mod( 'nosferatu_sitemap_url', '' );

	return '' !== $url ? $url : home_url( '/wp-sitemap.xml' );
}

/**
 * Get the status line contents for the current view.
 */
function nosferatu_get_status() {
	global $wp_query;

	$move   = [ [ [ 'j', 'k' ], __( 'move', 'nosferatu' ) ], [ [ 'enter' ], __( 'open', 'nosferatu' ) ], [ [ '/' ], __( 'search', 'nosferatu' ) ] ];
	$search = [ [ [ '/' ], __( 'search', 'nosferatu' ) ] ];
	$count  = (int) $wp_query->post_count;

	if ( is_page_template( 'template-pages/template-contact.php' ) ) {
		return [
			'mode' => 'NORMAL',
			'file' => 'contact.md',
			'pos'  => __( 'draft', 'nosferatu' ),
			'hint' => [ [ [ 'esc' ], __( 'stop typing', 'nosferatu' ) ], [ [ '/' ], __( 'search', 'nosferatu' ) ] ],
		];
	}

	if ( is_singular() ) {
		return [
			'mode' => 'READ',
			'file' => get_post_field( 'post_name', get_queried_object_id() ) . '.md',
			'pos'  => 'Ln 1, 0%',
			'hint' => [ [ [ 'j', 'k' ], __( 'scroll', 'nosferatu' ) ], [ [ ']', '[' ], __( 'section', 'nosferatu' ) ], [ [ '/' ], __( 'search', 'nosferatu' ) ] ],
		];
	}

	if ( is_category() ) {
		$found = (int) $wp_query->found_posts;

		return [
			'mode' => 'TERMINAL',
			'file' => 'categories/' . get_queried_object()->slug . '/',
			'pos'  => sprintf( _n( '%s post', '%s posts', $found, 'nosferatu' ), number_format_i18n( $found ) ),
			'hint' => $search,
		];
	}

	if ( is_tag() ) {
		return [
			'mode' => 'REFS',
			'file' => 'tags.ts',
			'pos'  => sprintf( __( 'ref 1 of %d', 'nosferatu' ), $count ),
			'hint' => $move,
		];
	}

	if ( is_search() ) {
		return [
			'mode' => 'SEARCH',
			'file' => 'rg',
			'pos'  => sprintf( __( 'post 1 of %d', 'nosferatu' ), $count ),
			'hint' => [ [ [ '/' ], __( 'edit', 'nosferatu' ) ], [ [ 'n', 'N' ], __( 'next and previous', 'nosferatu' ) ], [ [ 'enter' ], __( 'open', 'nosferatu' ) ] ],
		];
	}

	if ( is_archive() ) {
		return [
			'mode' => 'GIT',
			'file' => 'main',
			'pos'  => sprintf( __( 'post 1 of %d', 'nosferatu' ), $count ),
			'hint' => $move,
		];
	}

	if ( is_404() ) {
		return [
			'mode' => '404',
			'file' => 'bash',
			'pos'  => 'exit 2',
			'hint' => $search,
		];
	}

	return [
		'mode' => 'NORMAL',
		'file' => 'posts.ts',
		'pos'  => sprintf( __( 'Ln 5, post 1 of %d', 'nosferatu' ), $count ),
		'hint' => $move,
	];
}
