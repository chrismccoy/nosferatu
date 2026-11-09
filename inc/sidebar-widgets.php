<?php
/**
 * Sidebar blocks
 */

if ( ! function_exists( 'nosferatu_widget_title' ) ) :
	/**
	 * Print a sidebar block heading.
	 */
	function nosferatu_widget_title( $icon, $color, $label ) {
		echo '<h2><span class="inline-flex flex-none ' . esc_attr( $color ) . '">';
		nosferatu_icon( $icon, 16 );
		echo '</span>' . esc_html( $label ) . '</h2>';
	}
endif;

if ( ! function_exists( 'nosferatu_widget_outline' ) ) :
	/**
	 * Print the outline of the current post or page.
	 */
	function nosferatu_widget_outline( $extra_class = '' ) {
		if ( post_password_required( get_queried_object_id() ) ) {
			return;
		}

		$headings = nosferatu_get_outline( get_queried_object_id() );

		if ( ! $headings ) {
			return;
		}

		echo '<div class="' . esc_attr( trim( 'widget widget_outline ' . $extra_class ) ) . '">';
		nosferatu_widget_title( 'list', 'text-drac-cyan', __( 'outline', 'nosferatu' ) );
		echo '<nav aria-label="' . esc_attr__( 'On this page', 'nosferatu' ) . '"><ul id="toc">';

		foreach ( $headings as $heading ) {
			echo '<li><a href="#' . esc_attr( $heading['id'] ) . '">' . esc_html( $heading['text'] ) . '</a></li>';
		}

		echo '</ul></nav></div>';
	}
endif;

if ( ! function_exists( 'nosferatu_widget_categories' ) ) :
	/**
	 * Print the categories block.
	 */
	function nosferatu_widget_categories() {
		$items = nosferatu_get_sidebar_categories();

		if ( ! $items ) {
			return;
		}

		$current = is_category() ? (int) get_queried_object_id() : 0;

		echo '<div class="widget widget_categories">';
		nosferatu_widget_title( 'folder', 'text-drac-yellow', __( 'categories/', 'nosferatu' ) );
		echo '<ul>';

		foreach ( $items as $item ) {
			printf(
				'<li><a href="%1$s"%2$s>%3$s<span>%4$s</span></a></li>',
				esc_url( $item['url'] ),
				$item['id'] === $current ? ' aria-current="page"' : '',
				esc_html( $item['name'] ),
				esc_html( number_format_i18n( $item['count'] ) )
			);
		}

		echo '</ul></div>';
	}
endif;

if ( ! function_exists( 'nosferatu_widget_tags' ) ) :
	/**
	 * Print the tags block: chips normally, a counted list on tag archives.
	 */
	function nosferatu_widget_tags() {
		$items = nosferatu_get_sidebar_tags();

		if ( ! $items ) {
			return;
		}

		$on_tag  = is_tag();
		$current = $on_tag ? (int) get_queried_object_id() : 0;

		echo '<div class="widget widget_tag_cloud">';
		nosferatu_widget_title( 'hash', 'text-drac-pink', __( 'tags/', 'nosferatu' ) );
		echo $on_tag ? '<ul>' : '<ul class="chips">';

		foreach ( $items as $item ) {
			printf(
				'<li><a href="%1$s"%2$s>%3$s%4$s</a></li>',
				esc_url( $item['url'] ),
				$item['id'] === $current ? ' aria-current="page"' : '',
				esc_html( $item['name'] ),
				$on_tag ? '<span>' . esc_html( number_format_i18n( $item['count'] ) ) . '</span>' : ''
			);
		}

		echo '</ul></div>';
	}
endif;

if ( ! function_exists( 'nosferatu_widget_archive' ) ) :
	/**
	 * Print the archive block, with month names grouped under each year.
	 */
	function nosferatu_widget_archive() {
		global $wp_locale;

		$items = nosferatu_get_month_archives();

		if ( ! $items ) {
			return;
		}

		$current_year  = is_month() ? (int) get_query_var( 'year' ) : 0;
		$current_month = is_month() ? (int) get_query_var( 'monthnum' ) : 0;
		$open_year     = 0;

		echo '<div class="widget widget_archive">';

		foreach ( $items as $item ) {
			if ( $item['year'] !== $open_year ) {
				if ( $open_year ) {
					echo '</ul>';
				}

				nosferatu_widget_title( 'calendar', 'text-drac-purple', sprintf( __( 'archive/%d/', 'nosferatu' ), $item['year'] ) );
				echo '<ul>';
				$open_year = $item['year'];
			}

			$is_current = $item['year'] === $current_year && $item['month'] === $current_month;

			printf(
				'<li><a href="%1$s"%2$s>%3$s<span>%4$s</span></a></li>',
				esc_url( get_month_link( $item['year'], $item['month'] ) ),
				$is_current ? ' aria-current="page"' : '',
				esc_html( $wp_locale->get_month( $item['month'] ) ),
				esc_html( number_format_i18n( $item['count'] ) )
			);
		}

		echo '</ul></div>';
	}
endif;
