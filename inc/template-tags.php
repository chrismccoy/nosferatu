<?php
/**
 * Template tags
 */

if ( ! function_exists( 'nosferatu_icon' ) ) :
	/**
	 * Print a theme icon.
	 */
	function nosferatu_icon( $name, $size = 26 ) {
		$icons = [
			'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
			'document' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
			'folder'   => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'hash'     => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
			'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
			'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
			'star'     => '<path d="M12 3v18M4.2 7.5l15.6 9M19.8 7.5l-15.6 9"/>',
			'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'alert'    => '<path d="M12 5v9M12 18.5h.01" stroke-width="3.5" stroke-linecap="round"/>',
		];

		if ( ! isset( $icons[ $name ] ) ) {
			return;
		}

		printf(
			'<svg width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">%2$s</svg>',
			absint( $size ),
			$icons[ $name ]
		);
	}
endif;

if ( ! function_exists( 'nosferatu_layout_open' ) ) :
	/**
	 * Open the page grid and main landmark.
	 */
	function nosferatu_layout_open( $sidebar = true ) {
		$columns = $sidebar ? ' lg:grid-cols-layout' : '';

		echo '<div class="mx-auto grid w-full max-w-frame flex-1 grid-cols-1 gap-8 px-4 pb-8 pt-5 sm:px-6 sm:pb-12 sm:pt-8' . esc_attr( $columns ) . '">';
		echo '<main id="primary" class="min-w-0">';
	}
endif;

if ( ! function_exists( 'nosferatu_layout_close' ) ) :
	/**
	 * Close the main landmark, print the sidebar and close the page grid.
	 */
	function nosferatu_layout_close( $sidebar = true ) {
		echo '</main>';

		if ( $sidebar ) {
			get_sidebar();
		}

		echo '</div>';
	}
endif;

if ( ! function_exists( 'nosferatu_breadcrumbs' ) ) :
	/**
	 * Print the breadcrumb trail.
	 */
	function nosferatu_breadcrumbs() {
		$crumbs = nosferatu_get_breadcrumbs();
		$last   = count( $crumbs ) - 1;

		echo '<nav class="crumbs text-drac-dim" aria-label="' . esc_attr__( 'Breadcrumb', 'nosferatu' ) . '"><p>';

		foreach ( $crumbs as $index => $crumb ) {
			if ( $index === $last ) {
				echo '<span class="text-drac-fg" aria-current="page">' . esc_html( $crumb['label'] ) . '</span>';
			} elseif ( '' !== $crumb['url'] ) {
				echo '<a href="' . esc_url( $crumb['url'] ) . '">' . esc_html( $crumb['label'] ) . '</a> / ';
			} else {
				echo esc_html( $crumb['label'] ) . ' / ';
			}
		}

		echo '</p></nav>';
	}
endif;

if ( ! function_exists( 'nosferatu_pagination' ) ) :
	/**
	 * Print windowed pagination for the main query.
	 */
	function nosferatu_pagination( $style = 'code', $line = 0 ) {
		global $wp_query;

		$total = (int) $wp_query->max_num_pages;

		if ( $total < 2 ) {
			return;
		}

		$current = max( 1, (int) get_query_var( 'paged' ) );
		$items   = nosferatu_get_pagination_items( $current, $total );
		$links   = [];

		foreach ( $items as $page ) {
			if ( null === $page ) {
				$links[] = 'code' === $style ? '...' : '<span class="dots" aria-hidden="true">...</span>';
				continue;
			}

			$links[] = sprintf(
				'<a %1$shref="%2$s"%3$s aria-label="%4$s">%5$d</a>',
				'code' === $style ? 'class="v" ' : '',
				esc_url( get_pagenum_link( $page, false ) ),
				$page === $current ? ' aria-current="page"' : '',
				esc_attr( sprintf( __( 'Page %d', 'nosferatu' ), $page ) ),
				$page
			);
		}

		$label = esc_attr__( 'Pagination', 'nosferatu' );

		if ( 'code' === $style ) {
			printf(
				'<nav class="l pg" data-n="%1$d" aria-label="%2$s"><span class="c"><span class="f">paginate</span>(%3$s);</span></nav>',
				absint( $line ),
				$label,
				implode( ', ', $links )
			);

			return;
		}

		printf(
			'<nav class="pages" aria-label="%1$s">%2$s</nav>',
			$label,
			implode( ' ', $links )
		);
	}
endif;

if ( ! function_exists( 'nosferatu_code_tags' ) ) :
	/**
	 * Print a post's tags as an array of string literals.
	 */
	function nosferatu_code_tags( $post_id, $mark = 0 ) {
		$tags  = get_the_tags( $post_id );
		$parts = [];

		foreach ( is_array( $tags ) ? $tags : [] as $tag ) {
			$parts[] = (int) $tag->term_id === (int) $mark
				? '<span class="sym">"' . esc_html( $tag->name ) . '"</span>'
				: '<a class="s" href="' . esc_url( get_tag_link( $tag->term_id ) ) . '">"' . esc_html( $tag->name ) . '"</a>';
		}

		echo '[' . implode( ', ', $parts ) . ']';
	}
endif;

if ( ! function_exists( 'nosferatu_reading_time' ) ) :
	/**
	 * Print a post's reading time.
	 */
	function nosferatu_reading_time( $post_id = null ) {
		$minutes = nosferatu_get_reading_time( $post_id );

		printf(
			esc_html( _n( '%d min', '%d min', $minutes, 'nosferatu' ) ),
			(int) $minutes
		);
	}
endif;

if ( ! function_exists( 'nosferatu_highlighted' ) ) :
	/**
	 * Print text with the current search terms marked.
	 */
	function nosferatu_highlighted( $text ) {
		foreach ( nosferatu_get_highlight_parts( $text ) as $part ) {
			echo $part['match'] ? '<mark>' . esc_html( $part['text'] ) . '</mark>' : esc_html( $part['text'] );
		}
	}
endif;

if ( ! function_exists( 'nosferatu_shell_prompt' ) ) :
	/**
	 * Print a shell prompt line.
	 */
	function nosferatu_shell_prompt( $path, $command = '' ) {
		printf(
			'<p class="cmd"><span class="who-p">reader@nosferatu</span> <span class="path">%1$s</span> <span class="sigil">$</span> %2$s</p>',
			esc_html( $path ),
			'' === $command ? '<span class="cursor" aria-hidden="true"></span>' : esc_html( $command )
		);
	}
endif;

if ( ! function_exists( 'nosferatu_status_line' ) ) :
	/**
	 * Print the sticky status line.
	 */
	function nosferatu_status_line() {
		$status = nosferatu_get_status();
		$hints  = [];

		foreach ( $status['hint'] as $hint ) {
			$keys = [];

			foreach ( $hint[0] as $key ) {
				$keys[] = '<kbd>' . esc_html( $key ) . '</kbd>';
			}

			$hints[] = implode( '/', $keys ) . ' ' . esc_html( $hint[1] );
		}
		?>
		<footer class="status" aria-label="<?php esc_attr_e( 'Editor status', 'nosferatu' ); ?>">
			<span class="mode"><?php echo esc_html( $status['mode'] ); ?></span>
			<span class="file hidden sm:inline"><?php echo esc_html( $status['file'] ); ?></span>
			<span class="flex-1"></span>
			<span class="hint hidden lg:inline"><?php echo implode( ', ', $hints );?></span>
			<span class="pos" id="pos"><?php echo esc_html( $status['pos'] ); ?></span>
		</footer>
		<?php
	}
endif;
