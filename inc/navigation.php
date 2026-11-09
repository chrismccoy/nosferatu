<?php
/**
 * Navigation walker and menu fallbacks.
 */

/**
 * Prints menus as bare links, matching the design's <nav><a> markup.
 */
class Nosferatu_Walker extends Walker_Nav_Menu {

	/**
	 * Print no wrapper for submenus. Menus are one level deep.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * Print no wrapper for submenus. Menus are one level deep.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * Print one menu link.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$classes = (array) $data_object->classes;
		$current = in_array( 'current-menu-item', $classes, true ) || in_array( 'current_page_parent', $classes, true );
		$target  = $data_object->target ? ' target="' . esc_attr( $data_object->target ) . '"' : '';
		$rel     = $data_object->xfn ? ' rel="' . esc_attr( $data_object->xfn ) . '"' : '';

		$output .= sprintf(
			'<a href="%1$s"%2$s%3$s%4$s>%5$s</a>',
			esc_url( $data_object->url ),
			$current ? ' class="here" aria-current="page"' : '',
			$target,
			$rel,
			esc_html( $data_object->title )
		);
	}

	/**
	 * Print nothing after a link, since there is no list item to close.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {}
}

/**
 * Print a menu as bare links.
 */
function nosferatu_menu( $location, $fallback ) {
	wp_nav_menu(
		[
			'theme_location' => $location,
			'container'      => false,
			'items_wrap'     => '%3$s',
			'depth'          => 1,
			'walker'         => new Nosferatu_Walker(),
			'fallback_cb'    => $fallback,
		]
	);
}

/**
 * Print a default primary menu until one is assigned.
 */
function nosferatu_primary_menu_fallback() {
	$current = is_home() ? ' class="here" aria-current="page"' : '';

	echo '<a href="' . esc_url( home_url( '/' ) ) . '"' . $current . '>/' . esc_html__( 'home', 'nosferatu' ) . '</a>';

	foreach ( get_pages( [ 'number' => 4, 'sort_column' => 'menu_order' ] ) as $page ) {
		$here = is_page( $page->ID ) ? ' class="here" aria-current="page"' : '';

		echo '<a href="' . esc_url( get_permalink( $page ) ) . '"' . $here . '>/' . esc_html( $page->post_name ) . '</a>';
	}
}

/**
 * Print a default footer menu until one is assigned.
 */
function nosferatu_footer_menu_fallback() {
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'home', 'nosferatu' ) . '</a>';
	echo '<a href="' . esc_url( get_feed_link() ) . '">' . esc_html__( 'rss', 'nosferatu' ) . '</a>';
}
