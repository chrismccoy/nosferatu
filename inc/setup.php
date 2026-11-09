<?php
/**
 * Theme setup, asset loading and small global filters.
 */

/**
 * Register theme supports and menu locations.
 */
function nosferatu_setup() {
	load_theme_textdomain( 'nosferatu', get_template_directory() . '/languages' );

	add_post_type_support( 'page', 'excerpt' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		[
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		]
	);

	register_nav_menus(
		[
			'primary' => esc_html__( 'Primary Menu', 'nosferatu' ),
			'footer'  => esc_html__( 'Footer Menu', 'nosferatu' ),
		]
	);
}

/**
 * Get an asset's cache-busting version.
 */
function nosferatu_asset_version( $relative_path ) {
	$path = get_template_directory() . '/' . $relative_path;

	//return defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && file_exists( $path ) ? filemtime( $path ) : '1.0';
	return filemtime( $path );
}

/**
 * Enqueue one deferred footer script from the theme.
 */
function nosferatu_enqueue_script( $name, $deps = [] ) {
	$file = 'assets/js/' . $name . '.js';

	wp_enqueue_script(
		'nosferatu-' . $name,
		get_template_directory_uri() . '/' . $file,
		$deps,
		nosferatu_asset_version( $file ),
		[
			'in_footer' => true,
			'strategy'  => 'defer',
		]
	);
}

/**
 * Work out which Prism components a post's code blocks need.
 */
function nosferatu_get_prism_components( $content ) {
	$order    = [ 'core', 'css', 'javascript', 'typescript', 'bash', 'json', 'php', 'diff', 'yaml', 'sql' ];
	$html     = [ 'core', 'css', 'javascript' ];
	$js       = [ 'core', 'javascript' ];
	$ts       = [ 'core', 'javascript', 'typescript' ];
	$aliases  = [
		'markup'     => $html,
		'html'       => $html,
		'xml'        => $html,
		'svg'        => $html,
		'css'        => [ 'core', 'css' ],
		'clike'      => [ 'core' ],
		'javascript' => $js,
		'js'         => $js,
		'typescript' => $ts,
		'ts'         => $ts,
		'bash'       => [ 'core', 'bash' ],
		'shell'      => [ 'core', 'bash' ],
		'sh'         => [ 'core', 'bash' ],
		'json'       => [ 'core', 'json' ],
		'php'        => [ 'core', 'php' ],
		'diff'       => [ 'core', 'diff' ],
		'yaml'       => [ 'core', 'yaml' ],
		'yml'        => [ 'core', 'yaml' ],
		'sql'        => [ 'core', 'sql' ],
	];
	$prefixes = [ 'lang="', "lang='", 'lang=', 'language-', 'lang-' ];
	$needed   = [];

	foreach ( $aliases as $alias => $components ) {
		foreach ( $prefixes as $prefix ) {
			if ( false !== stripos( $content, $prefix . $alias ) ) {
				$needed = array_merge( $needed, $components );
				break;
			}
		}
	}

	return array_values( array_intersect( $order, $needed ) );
}

/**
 * Enqueue the given Prism files, each depending on the one before.
 */
function nosferatu_enqueue_prism( $components ) {
	$previous = [];

	foreach ( $components as $component ) {
		$handle = 'nosferatu-prism-' . $component;
		$file   = 'assets/js/vendor/prism-' . $component . '.min.js';

		wp_enqueue_script(
			$handle,
			get_template_directory_uri() . '/' . $file,
			$previous,
			nosferatu_asset_version( $file ),
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);

		$previous = [ $handle ];
	}

	return $previous;
}

/**
 * Enqueue styles and only the scripts the current page needs.
 */
function nosferatu_scripts() {
	wp_enqueue_style(
		'nosferatu-style',
		get_template_directory_uri() . '/assets/css/theme.css',
		[],
		nosferatu_asset_version( 'assets/css/theme.css' )
	);

	nosferatu_enqueue_script( 'keyboard' );
	wp_localize_script(
		'nosferatu-keyboard',
		'nosferatuStrings',
		[
			'postOf'     => __( 'post %1$d of %2$d', 'nosferatu' ),
			'linePostOf' => __( 'Ln %1$d, post %2$d of %3$d', 'nosferatu' ),
			'refOf'      => __( 'ref %1$d of %2$d', 'nosferatu' ),
			'fold'       => __( 'Fold %s', 'nosferatu' ),
			'unfold'     => __( 'Unfold %s', 'nosferatu' ),
		]
	);

	if ( nosferatu_is_post_list() ) {
		nosferatu_enqueue_script( 'post-list', [ 'nosferatu-keyboard' ] );
	}

	if ( is_tag() ) {
		nosferatu_enqueue_script( 'tag-references', [ 'nosferatu-keyboard' ] );
	}

	if ( is_page_template( 'template-pages/template-contact.php' ) ) {
		nosferatu_enqueue_script( 'contact' );
		wp_localize_script(
			'nosferatu-contact',
			'nosferatuContact',
			[
				'url'     => esc_url_raw( rest_url( 'nosferatu/v1/contact' ) ),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'sending' => __( 'Sending...', 'nosferatu' ),
				'failed'  => __( 'Your message could not be sent. Try again, or use the email address above.', 'nosferatu' ),
				'expired' => __( 'This page has expired. Reload it and try again.', 'nosferatu' ),
			]
		);
	}

	if ( ! is_singular() ) {
		return;
	}

	nosferatu_enqueue_script( 'outline' );

	$post_content = (string) get_post_field( 'post_content', get_queried_object_id() );

	if ( str_contains( $post_content, '<pre' ) || has_shortcode( $post_content, 'code' ) ) {
		nosferatu_enqueue_script( 'code-blocks', nosferatu_enqueue_prism( nosferatu_get_prism_components( $post_content ) ) );
		wp_localize_script(
			'nosferatu-code-blocks',
			'nosferatuCode',
			[
				'copy'       => __( 'copy', 'nosferatu' ),
				'copied'     => __( 'copied', 'nosferatu' ),
				'copyFailed' => __( 'copy failed', 'nosferatu' ),
				'label'      => __( 'Code sample: %s', 'nosferatu' ),
			]
		);
	}

	if ( comments_open() ) {
		if ( get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		nosferatu_enqueue_script( 'ajax-comments' );
		wp_localize_script(
			'nosferatu-ajax-comments',
			'nosferatuComments',
			[
				'url'     => esc_url_raw( rest_url( 'nosferatu/v1/comment' ) ),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'order'   => get_option( 'comment_order' ),
				'error'   => __( 'Your comment could not be posted. Try again.', 'nosferatu' ),
				'expired' => __( 'This page has expired. Reload it and try again.', 'nosferatu' ),
			]
		);
	}
}

/**
 * Remove block styles this classic theme never uses.
 */
function nosferatu_dequeue_block_styles() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}

/**
 * Preload the two font files every page paints first.
 */
function nosferatu_preload_fonts( $resources ) {
	foreach ( [ 'texturina-latin', 'jetbrains-mono-latin-400' ] as $font ) {
		$resources[] = [
			'href'        => get_template_directory_uri() . '/assets/fonts/' . $font . '.woff2',
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		];
	}

	return $resources;
}

/**
 * Always page comments, so a popular post can't load all of them on every view.
 */
function nosferatu_force_comment_paging() {
	return 1;
}

/**
 * Keep the classic editor for every post type.
 */
function nosferatu_disable_block_editor() {
	return false;
}

/**
 * Mark the document as JavaScript-capable before first paint, so posts fold without a flash.
 */
function nosferatu_print_js_class() {
	wp_print_inline_script_tag( "document.documentElement.classList.add('js');" );
}

/**
 * Add the theme's root class to body.
 */
function nosferatu_body_class( $classes ) {
	$classes[] = 'castle';

	return $classes;
}

/**
 * Keep excerpts short enough for a one-line code comment.
 */
function nosferatu_excerpt_length() {
	return 20;
}

/**
 * Replace the default excerpt ending.
 */
function nosferatu_excerpt_more() {
	return '...';
}

/**
 * Remove "Month:", "Author:" and similar prefixes from archive titles.
 */
function nosferatu_archive_title_prefix() {
	return '';
}
