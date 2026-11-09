<?php
/**
 * Theme functions and definitions.
 */

if ( ! isset( $content_width ) ) {
	$content_width = 684;
}

require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/navigation.php';
require get_template_directory() . '/inc/sidebar-widgets.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/schema.php';
require get_template_directory() . '/inc/rest-comments.php';
require get_template_directory() . '/inc/rest-contact.php';
require get_template_directory() . '/inc/shortcodes.php';

add_action( 'init', 'nosferatu_register_shortcodes' );
add_action( 'after_setup_theme', 'nosferatu_setup' );
add_action( 'wp_enqueue_scripts', 'nosferatu_scripts' );
add_action( 'wp_enqueue_scripts', 'nosferatu_dequeue_block_styles', 100 );
add_action( 'wp_head', 'nosferatu_print_js_class', 1 );
add_action( 'wp_head', 'nosferatu_print_schema', 20 );
add_action( 'customize_register', 'nosferatu_customize_register' );
add_action( 'rest_api_init', 'nosferatu_register_contact_route' );
add_action( 'rest_api_init', 'nosferatu_register_comment_route' );

add_action( 'transition_post_status', 'nosferatu_flush_on_status_change', 10, 3 );
add_action( 'post_updated', 'nosferatu_flush_on_post_update', 10, 3 );
add_action( 'deleted_post', 'nosferatu_flush_on_delete', 10, 2 );
add_action( 'set_object_terms', 'nosferatu_flush_on_terms_change', 10, 6 );
add_action( 'edited_term', 'nosferatu_flush_on_term_change', 10, 3 );
add_action( 'delete_term', 'nosferatu_flush_on_term_change', 10, 3 );
add_action( 'import_end', 'nosferatu_flush_after_import' );
add_action( 'after_switch_theme', 'nosferatu_flush_cache' );
add_action( 'after_switch_theme', 'nosferatu_flush_page_links' );

add_filter( 'wp_preload_resources', 'nosferatu_preload_fonts' );
add_filter( 'pre_option_page_comments', 'nosferatu_force_comment_paging' );
add_filter( 'body_class', 'nosferatu_body_class' );
add_filter( 'excerpt_length', 'nosferatu_excerpt_length' );
add_filter( 'excerpt_more', 'nosferatu_excerpt_more' );
add_filter( 'get_the_archive_title_prefix', 'nosferatu_archive_title_prefix' );
add_filter( 'strip_shortcodes_tagnames', 'nosferatu_keep_code_for_excerpt' );
add_filter( 'the_content', 'nosferatu_run_code_shortcode', 8 );
add_filter( 'the_content', 'nosferatu_add_heading_ids', 20 );
add_filter( 'use_block_editor_for_post_type', 'nosferatu_disable_block_editor' );
