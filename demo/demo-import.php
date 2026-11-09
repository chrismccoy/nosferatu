<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- The procedure fixes this file name.
/**
 * Demo content importer. Run with: wp eval-file demo/demo-import.php [reset|purge|verify] [count=N] [seed=N] [no-comments]
 *
 * Fills an empty site with content for every view the theme renders. See demo/README.md.
 *
 * @package Nosferatu
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

/**
 * Creates, verifies and removes the Nosferatu demo content.
 *
 * @since 1.0.0
 */
final class Nosferatu_Demo_Import {

	/** Marks everything the importer created. */
	const FLAG = '_nosferatu_demo';

	/** Holds the settings to restore on reset and purge. */
	const BACKUP = '_nosferatu_demo_settings_backup';

	/** Posts in a full import. */
	const DEFAULT_COUNT = 50;

	/** The content kinds the templates render differently, in rotation order. */
	const KINDS = [ 'guide', 'essay', 'manual', 'note', 'php' ];

	/** Post index that gets enough comments to reach a second comment page. */
	const BUSY_COMMENTS_INDEX = 1;

	/** Post index split across pages with nextpage. */
	const PAGED_INDEX = 10;

	/** Post index protected by a password. */
	const PROTECTED_INDEX = 23;

	/** Post indexes marked sticky. */
	const STICKY_INDEXES = [ 7, 21 ];

	/**
	 * Command line arguments.
	 *
	 * @var string[]
	 */
	private $args;

	/**
	 * Posts to create.
	 *
	 * @var int
	 */
	private $count = self::DEFAULT_COUNT;

	/**
	 * Random seed.
	 *
	 * @var int
	 */
	private $seed = 1;

	/**
	 * Whether to skip comments.
	 *
	 * @var bool
	 */
	private $no_comments = false;

	/**
	 * Today at 00:00 UTC, as a timestamp. No demo date is later than this.
	 *
	 * @var int
	 */
	private $anchor = 0;

	/**
	 * Demo author IDs.
	 *
	 * @var int[]
	 */
	private $authors = [];

	/**
	 * Demo category IDs by slug.
	 *
	 * @var int[]
	 */
	private $categories = [];

	/**
	 * Demo tag IDs, busiest first.
	 *
	 * @var int[]
	 */
	private $tags = [];

	/**
	 * Demo page IDs by slug.
	 *
	 * @var int[]
	 */
	private $pages = [];

	/**
	 * Attachments created.
	 *
	 * @var int
	 */
	private $images = 0;

	/**
	 * Store the command line arguments.
	 *
	 * @since 1.0.0
	 *
	 * @param  string[] $args Positional arguments.
	 */
	public function __construct( $args ) {
		$this->args = (array) $args;
	}

	/**
	 * Run the requested action.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run() {
		if ( is_multisite() ) {
			WP_CLI::error( 'This importer does not support multisite: users are network-wide.' );
		}

		$reset  = false;
		$purge  = false;
		$verify = false;

		foreach ( $this->args as $arg ) {
			if ( 'reset' === $arg ) {
				$reset = true;
			} elseif ( 'purge' === $arg ) {
				$purge = true;
			} elseif ( 'verify' === $arg ) {
				$verify = true;
			} elseif ( 'no-comments' === $arg ) {
				$this->no_comments = true;
			} elseif ( str_starts_with( $arg, 'count=' ) ) {
				$this->count = max( 1, (int) substr( $arg, 6 ) );
			} elseif ( str_starts_with( $arg, 'seed=' ) ) {
				$this->seed = (int) substr( $arg, 5 );
			} else {
				WP_CLI::error( sprintf( 'Unknown argument: %s', $arg ) );
			}
		}

		$this->anchor = (int) strtotime( gmdate( 'Y-m-d 00:00:00' ) );

		if ( $verify ) {
			$this->verify();

			return;
		}

		$this->load_admin_files();
		$this->switch_to_admin();

		if ( ! defined( 'WP_IMPORTING' ) ) {
			define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant that stops pings and enclosure checks.
		}

		if ( $purge ) {
			$this->purge();
			WP_CLI::success( 'Demo content removed and settings restored.' );

			return;
		}

		if ( $this->has_demo() ) {
			if ( ! $reset ) {
				WP_CLI::error( 'Demo content already exists. Pass reset to replace it, or purge to remove it.' );
			}

			$this->purge();
		}

		$this->import();
	}

	/**
	 * Load the admin files that media and user functions need.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function load_admin_files() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/user.php';
		require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
	}

	/**
	 * Run as the first administrator, so kses and capability checks behave.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function switch_to_admin() {
		if ( get_current_user_id() ) {
			return;
		}

		$admins = get_users(
			[
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			]
		);

		if ( ! $admins ) {
			WP_CLI::error( 'No administrator found.' );
		}

		wp_set_current_user( (int) $admins[0] );
	}

	/**
	 * Create every piece of demo content.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function import() {
		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );

		$this->backup_settings();
		$this->remove_default_content();
		$this->create_users();
		$this->create_terms();
		$this->create_pages();

		$progress = WP_CLI\Utils\make_progress_bar( 'Creating posts', $this->count );
		$posts    = $this->create_posts( $progress );

		$progress->finish();

		$this->create_page_comments();
		$this->create_menus();
		$this->apply_customizer();

		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );

		$this->clear_theme_caches();

		WP_CLI::success( sprintf( '%d posts, %d images, 0 failed downloads, seed %d.', count( $posts ), $this->images, $this->seed ) );
	}

	/**
	 * Seed the generator for one item, so a skipped item can't shift later ones.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $type  Kind of item.
	 * @param  int    $index Item index.
	 * @return void
	 */
	private function seed_for( $type, $index ) {
		mt_srand( crc32( "{$this->seed}:{$type}:{$index}" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- Repeatable output is the point of the seed argument.
		mt_rand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Discards the first draw, as above.
	}

	/**
	 * Draw a seeded number.
	 *
	 * @since 1.0.0
	 *
	 * @param  int $min Minimum.
	 * @param  int $max Maximum.
	 * @return int      Number in the range.
	 */
	private function rand( $min, $max ) {
		return mt_rand( $min, $max ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Seeded, so a seed always gives the same content.
	}

	/**
	 * Shuffle a list with the seeded generator.
	 *
	 * @since 1.0.0
	 *
	 * @param  array $items List.
	 * @return array        Shuffled list.
	 */
	private function shuffled( $items ) {
		$items = array_values( $items );

		for ( $i = count( $items ) - 1; $i > 0; $i-- ) {
			$j           = $this->rand( 0, $i );
			$swap        = $items[ $i ];
			$items[ $i ] = $items[ $j ];
			$items[ $j ] = $swap;
		}

		return $items;
	}

	/**
	 * List the option names the import changes.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Option names.
	 */
	private function backup_keys() {
		return [
			'theme_mods_' . get_option( 'stylesheet' ),
			'site_logo',
			'sidebars_widgets',
			'sticky_posts',
			'blogname',
			'blogdescription',
			'site_icon',
			'show_on_front',
			'page_on_front',
			'page_for_posts',
		];
	}

	/**
	 * Save every setting the import changes. An existing backup is never replaced.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function backup_settings() {
		if ( false !== get_option( self::BACKUP, false ) ) {
			return;
		}

		$missing = new stdClass();
		$backup  = [];

		foreach ( $this->backup_keys() as $key ) {
			$value          = get_option( $key, $missing );
			$backup[ $key ] = [
				'exists' => $value !== $missing,
				'value'  => $value === $missing ? null : $value,
			];
		}

		add_option( self::BACKUP, $backup, '', false );
	}

	/**
	 * Put one backed-up option back exactly as it was.
	 *
	 * @since 1.0.0
	 *
	 * @param  array  $backup Backup array.
	 * @param  string $key    Option name.
	 * @return void
	 */
	private function restore_option( $backup, $key ) {
		if ( ! isset( $backup[ $key ] ) ) {
			return;
		}

		if ( $backup[ $key ]['exists'] ) {
			update_option( $key, $backup[ $key ]['value'] );
		} else {
			delete_option( $key );
		}
	}

	/**
	 * Restore every backed-up setting and delete the backup.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function restore_settings() {
		$backup = get_option( self::BACKUP, false );

		if ( ! is_array( $backup ) ) {
			return;
		}

		$mods = 'theme_mods_' . get_option( 'stylesheet' );

		// Core mirrors custom_logo into site_logo, so theme mods are written on both sides of it.
		$this->restore_option( $backup, $mods );
		$this->restore_option( $backup, 'site_logo' );
		$this->restore_option( $backup, $mods );

		foreach ( $this->backup_keys() as $key ) {
			if ( $mods !== $key && 'site_logo' !== $key ) {
				$this->restore_option( $backup, $key );
			}
		}

		delete_option( self::BACKUP );
	}

	/**
	 * Find every flagged post, page, menu item and attachment.
	 *
	 * @since 1.0.0
	 *
	 * @param  string|string[] $post_type Post types.
	 * @return int[]                      Post IDs.
	 */
	private function flagged_posts( $post_type ) {
		return get_posts(
			[
				'post_type'        => $post_type,
				'post_status'      => [ 'publish', 'draft', 'pending', 'private', 'future', 'inherit', 'trash' ],
				'numberposts'      => -1, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- Cleanup must see every demo item; CLI only.
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'meta_key'         => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Finds flagged items; CLI only.
				'suppress_filters' => true,
			]
		);
	}

	/**
	 * Find every flagged term.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_Term[] Terms.
	 */
	private function flagged_terms() {
		$terms = get_terms(
			[
				'taxonomy'   => [ 'category', 'post_tag', 'nav_menu' ],
				'hide_empty' => false,
				'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Finds flagged items; CLI only.
			]
		);

		return is_array( $terms ) ? $terms : [];
	}

	/**
	 * Find every flagged user.
	 *
	 * @since 1.0.0
	 *
	 * @return int[] User IDs.
	 */
	private function flagged_users() {
		return array_map(
			'intval',
			get_users(
				[
					'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Finds flagged items; CLI only.
					'fields'   => 'ID',
				]
			)
		);
	}

	/**
	 * Whether any demo content or backup exists.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if so.
	 */
	private function has_demo() {
		return false !== get_option( self::BACKUP, false )
			|| $this->flagged_posts( [ 'post', 'page', 'attachment', 'nav_menu_item' ] )
			|| $this->flagged_terms()
			|| $this->flagged_users();
	}

	/**
	 * Delete everything flagged and restore the settings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function purge() {
		foreach ( $this->flagged_posts( 'attachment' ) as $id ) {
			wp_delete_attachment( $id, true );
		}

		foreach ( $this->flagged_posts( [ 'post', 'page', 'nav_menu_item' ] ) as $id ) {
			wp_delete_post( $id, true );
		}

		foreach ( $this->flagged_terms() as $term ) {
			if ( 'nav_menu' === $term->taxonomy ) {
				wp_delete_nav_menu( $term->term_id );
			} else {
				wp_delete_term( $term->term_id, $term->taxonomy );
			}
		}

		foreach ( $this->flagged_users() as $id ) {
			wp_delete_user( $id );
		}

		$this->recount_terms();
		$this->restore_settings();
		$this->clear_theme_caches();
	}

	/**
	 * Recount the remaining categories and tags, in case a crashed import left deferred counts.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function recount_terms() {
		foreach ( [ 'category', 'post_tag' ] as $taxonomy ) {
			$ids = get_terms(
				[
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'tt_ids',
				]
			);

			if ( is_array( $ids ) && $ids ) {
				wp_update_term_count_now( array_map( 'intval', $ids ), $taxonomy );
			}
		}
	}

	/**
	 * Permanently delete core's default content if it is unchanged.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function remove_default_content() {
		$defaults = [
			[ 'post', 'hello-world', 'Hello world!' ],
			[ 'page', 'sample-page', 'Sample Page' ],
		];

		foreach ( $defaults as $default ) {
			$item = get_page_by_path( $default[1], OBJECT, $default[0] );

			if ( $item instanceof WP_Post && $default[2] === $item->post_title && $item->post_modified === $item->post_date ) {
				wp_delete_post( $item->ID, true );
			}
		}

		foreach ( get_comments( [ 'author_email' => 'wapuu@wordpress.example' ] ) as $comment ) {
			if ( 'A WordPress Commenter' === $comment->comment_author && str_starts_with( $comment->comment_content, 'Hi, this is a comment.' ) ) {
				wp_delete_comment( (int) $comment->comment_ID, true );
			}
		}
	}

	/**
	 * Create the demo authors. The last one has no bio, so both author archive states show.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function create_users() {
		$people = [
			[ 'mara-voss', 'Mara Voss', 'Writes the CSS nobody else wants to touch. Ten years on design systems and still fond of the cascade.' ],
			[ 'ilya-kessler', 'Ilya Kessler', 'Backend developer who reads query plans for fun and keeps a list of every outage he has caused.' ],
			[ 'odette-lang', 'Odette Lang', 'Accessibility lead. Tests everything with a keyboard first and a screen reader second.' ],
			[ 'tomasz-reyes', 'Tomasz Reyes', 'Runs the build and the deploys. Believes most pipelines are one shell script wearing a costume.' ],
			[ 'priya-hale', 'Priya Hale', 'Maintains the WordPress side of the house and has opinions about hooks.' ],
			[ 'jonas-whitlock', 'Jonas Whitlock', '' ],
		];

		foreach ( $people as $person ) {
			$id = wp_insert_user(
				[
					'user_login'   => $person[0],
					'user_pass'    => wp_generate_password( 24 ),
					'user_email'   => $person[0] . '@example.com',
					'display_name' => $person[1],
					'nickname'     => $person[1],
					'first_name'   => strtok( $person[1], ' ' ),
					'last_name'    => substr( $person[1], (int) strpos( $person[1], ' ' ) + 1 ),
					'description'  => $person[2],
					'role'         => 'author',
				]
			);

			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $id->get_error_message() );
				continue;
			}

			update_user_meta( $id, self::FLAG, '1' );
			$this->authors[] = (int) $id;
		}

		if ( ! $this->authors ) {
			WP_CLI::error( 'No demo authors could be created.' );
		}
	}

	/**
	 * Create one flagged term.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $name        Term name.
	 * @param  string $taxonomy    Taxonomy.
	 * @param  string $description Description.
	 * @return int                 Term ID, or 0 on failure.
	 */
	private function create_term( $name, $taxonomy, $description ) {
		$term = wp_insert_term( $name, $taxonomy, [ 'description' => $description ] );

		if ( is_wp_error( $term ) ) {
			WP_CLI::warning( $term->get_error_message() );

			return 0;
		}

		update_term_meta( (int) $term['term_id'], self::FLAG, '1' );

		return (int) $term['term_id'];
	}

	/**
	 * Create the demo categories and tags. A few have no description, so both hero states show.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function create_terms() {
		foreach ( $this->category_data() as $slug => $category ) {
			$this->categories[ $slug ] = $this->create_term( $category[0], 'category', $category[1] );
		}

		foreach ( $this->tag_data() as $tag ) {
			$id = $this->create_term( $tag[0], 'post_tag', $tag[1] );

			if ( $id ) {
				$this->tags[] = $id;
			}
		}
	}

	/**
	 * Create the demo pages, including one for the Contact template and a parent with children.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function create_pages() {
		foreach ( $this->page_data() as $slug => $page ) {
			$id = wp_insert_post(
				wp_slash(
					[
						'post_type'      => 'page',
						'post_status'    => 'publish',
						'post_name'      => $slug,
						'post_title'     => $page['title'],
						'post_excerpt'   => $page['excerpt'],
						'post_content'   => $page['content'],
						'post_author'    => $this->authors[0],
						'post_parent'    => isset( $page['parent'] ) ? $this->pages[ $page['parent'] ] : 0,
						'menu_order'     => $page['order'],
						'comment_status' => $page['comments'] ? 'open' : 'closed',
						'ping_status'    => 'closed',
						'page_template'  => $page['template'],
						'post_date'      => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $this->anchor - 200 * DAY_IN_SECONDS ) ),
						'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', $this->anchor - 200 * DAY_IN_SECONDS ),
					]
				),
				true
			);

			if ( is_wp_error( $id ) ) {
				WP_CLI::error( $id->get_error_message() );
			}

			update_post_meta( $id, self::FLAG, '1' );
			$this->pages[ $slug ] = (int) $id;
		}
	}

	/**
	 * Get the data for one post index. Titles repeat with a part number past the list's end.
	 *
	 * @since 1.0.0
	 *
	 * @param  int $index Post index.
	 * @return array      Title, excerpt, category slug and language.
	 */
	private function post_data( $index ) {
		$list  = $this->title_data();
		$total = count( $list );
		$item  = $list[ $index % $total ];
		$cycle = (int) floor( $index / $total );

		if ( $cycle ) {
			$item[0] .= sprintf( ' (part %d)', $cycle + 1 );
		}

		return $item;
	}

	/**
	 * Create the demo posts and their comments.
	 *
	 * @since 1.0.0
	 *
	 * @param  object $progress WP-CLI progress bar.
	 * @return int[]            Post IDs.
	 */
	private function create_posts( $progress ) {
		$posts = [];

		for ( $index = 0; $index < $this->count; $index++ ) {
			$this->seed_for( 'post', $index );

			$item   = $this->post_data( $index );
			$kind   = self::KINDS[ $index % count( self::KINDS ) ];
			$offset = 0 === $index % 3 ? $this->rand( 1, 6 ) * DAY_IN_SECONDS : $this->rand( 8, 1000 ) * DAY_IN_SECONDS;
			$date   = $this->anchor - $offset - $this->rand( 3600, 80000 );
			$author = $this->authors[ $this->rand( 0, count( $this->authors ) - 1 ) ];
			$gmt    = gmdate( 'Y-m-d H:i:s', $date );
			$body   = $this->build_body( $kind, $item[3], $index, $author );
			$tags   = $this->pick_tags( $index );
			$cats   = $this->pick_categories( $index, $item[2] );

			$id = wp_insert_post(
				wp_slash(
					[
						'post_type'      => 'post',
						'post_status'    => 'publish',
						'post_title'     => $item[0],
						// About one post in six keeps an automatic excerpt, so that path shows too.
						'post_excerpt'   => 5 === $index % 6 ? '' : $item[1],
						'post_content'   => $body,
						'post_author'    => $author,
						'post_date'      => get_date_from_gmt( $gmt ),
						'post_date_gmt'  => $gmt,
						'post_category'  => $cats,
						'post_password'  => self::PROTECTED_INDEX === $index ? 'nightshift' : '',
						'comment_status' => 'open',
						'ping_status'    => 'closed',
					]
				),
				true
			);

			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $id->get_error_message() );
				$progress->tick();
				continue;
			}

			update_post_meta( $id, self::FLAG, (string) ( $index + 1 ) );
			wp_set_object_terms( $id, $tags, 'post_tag' );

			if ( in_array( $index, self::STICKY_INDEXES, true ) ) {
				stick_post( $id );
			}

			if ( ! $this->no_comments && self::PROTECTED_INDEX !== $index ) {
				$this->create_comments( $id, $date, $author, 'post', $index, self::BUSY_COMMENTS_INDEX === $index ? 60 : -1 );
			}

			$posts[] = (int) $id;
			$progress->tick();
		}

		return $posts;
	}

	/**
	 * Choose a post's tags: one of the three busiest, so those archives paginate, plus others.
	 *
	 * @since 1.0.0
	 *
	 * @param  int $index Post index.
	 * @return int[]      Tag IDs.
	 */
	private function pick_tags( $index ) {
		$hot    = $this->tags[ $index % 3 ];
		$others = array_slice( $this->shuffled( array_slice( $this->tags, 3 ) ), 0, $this->rand( 1, 4 ) );

		return array_map( 'intval', array_merge( [ $hot ], $others ) );
	}

	/**
	 * Choose a post's categories, adding two busy ones so those archives paginate.
	 *
	 * @since 1.0.0
	 *
	 * @param  int    $index Post index.
	 * @param  string $slug  Main category slug.
	 * @return int[]         Category IDs.
	 */
	private function pick_categories( $index, $slug ) {
		$slugs = [ $slug ];

		if ( 0 === $index % 3 ) {
			$slugs[] = 'field-notes';
		}

		if ( 1 === $index % 4 ) {
			$slugs[] = 'tooling';
		}

		$ids = [];

		foreach ( array_unique( $slugs ) as $item ) {
			$ids[] = (int) $this->categories[ $item ];
		}

		return $ids;
	}

	/**
	 * Wrap code in the theme's [code] shortcode.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $language Language key.
	 * @return string           Shortcode.
	 */
	private function code_shortcode( $language ) {
		$samples = $this->code_samples();

		return sprintf( "[code lang=\"%s\"]\n%s\n[/code]", $language, $samples[ $language ] );
	}

	/**
	 * Write code as a hand-written block.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $language Language key.
	 * @return string           HTML.
	 */
	private function code_manual( $language ) {
		$samples = $this->code_samples();

		return sprintf( '<pre><code class="language-%s">%s</code></pre>', $language, esc_html( $samples[ $language ] ) );
	}

	/**
	 * Count the words in a piece of HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $html HTML.
	 * @return int          Words.
	 */
	private function words( $html ) {
		return str_word_count( wp_strip_all_tags( $html ) );
	}

	/**
	 * Build classic-editor HTML for one post, sized so reading times spread from 1 to 6 minutes.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $kind     Content kind.
	 * @param  string $language Main code language.
	 * @param  int    $index    Post index.
	 * @param  int    $author   Author ID.
	 * @return string           Post HTML.
	 */
	private function build_body( $kind, $language, $index, $author ) {
		if ( 'note' === $kind ) {
			$notes = $this->shuffled( $this->note_paragraphs() );

			return '<p>' . $notes[0] . "</p>\n\n<p>" . $notes[1] . '</p>';
		}

		$targets = [
			'guide'  => [ 700, 1350 ],
			'essay'  => [ 450, 1100 ],
			'manual' => [ 400, 650 ],
			'php'    => [ 450, 900 ],
		];

		$target     = $this->rand( $targets[ $kind ][0], $targets[ $kind ][1] );
		$paragraphs = $this->shuffled( $this->paragraphs() );
		$headings   = $this->shuffled( $this->headings() );
		$blocks     = [];
		$words      = 0;
		$section    = 0;

		foreach ( $paragraphs as $position => $paragraph ) {
			if ( $words >= $target ) {
				break;
			}

			if ( 0 === $position % 3 && $position > 0 ) {
				$blocks[] = '<h2>' . $headings[ $section % count( $headings ) ] . '</h2>';

				if ( self::PAGED_INDEX === $index && 2 === $section ) {
					array_splice( $blocks, count( $blocks ) - 1, 0, '<!--nextpage-->' );
				}

				$blocks = array_merge( $blocks, $this->section_extra( $kind, $language, $section, $author ) );
				++$section;
			}

			$blocks[] = '<p>' . $paragraph . '</p>';
			$words   += $this->words( $paragraph );
		}

		return implode( "\n\n", $blocks );
	}

	/**
	 * Get what a section adds after its heading for each content kind.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $kind     Content kind.
	 * @param  string $language Main code language.
	 * @param  int    $section  Section number.
	 * @param  int    $author   Author ID.
	 * @return string[]         HTML blocks.
	 */
	private function section_extra( $kind, $language, $section, $author ) {
		if ( 'guide' === $kind ) {
			if ( 0 === $section % 2 ) {
				return [ $this->code_shortcode( $language ) ];
			}

			return 1 === $section ? [ "[code]\nno language here, so this block gets line numbers but no colors\n[/code]" ] : [];
		}

		if ( 'manual' === $kind ) {
			return 0 === $section ? [ $this->code_manual( $language ), '<pre>plain preformatted text with no code element</pre>' ] : [];
		}

		if ( 'php' === $kind ) {
			return 0 === $section ? [ $this->code_shortcode( 'php' ) ] : ( 1 === $section ? [ $this->code_shortcode( 'diff' ) ] : [] );
		}

		if ( 0 === $section ) {
			return [ $this->list_html() ];
		}

		if ( 1 === $section ) {
			return [ $this->quote_html( $author ) ];
		}

		return [];
	}

	/**
	 * Build a list of 3 to 5 shuffled items.
	 *
	 * @since 1.0.0
	 *
	 * @return string HTML.
	 */
	private function list_html() {
		$items = array_slice( $this->shuffled( $this->list_items() ), 0, $this->rand( 3, 5 ) );

		return "<ul>\n<li>" . implode( "</li>\n<li>", $items ) . "</li>\n</ul>";
	}

	/**
	 * Build a blockquote credited to a demo author, never to a real person.
	 *
	 * @since 1.0.0
	 *
	 * @param  int $author Author ID.
	 * @return string      HTML.
	 */
	private function quote_html( $author ) {
		$quotes = $this->quotes();
		$user   = get_userdata( $author );
		$name   = $user ? $user->display_name : 'the on-call notes';

		return sprintf( "<blockquote>\n<p>%s</p>\n<cite>%s</cite>\n</blockquote>", $quotes[ $this->rand( 0, count( $quotes ) - 1 ) ], esc_html( $name ) );
	}

	/**
	 * Create a threaded comment set: about a third are replies, all after the post and before the anchor.
	 *
	 * @since 1.0.0
	 *
	 * @param  int    $post_id Post ID.
	 * @param  int    $date    Post timestamp.
	 * @param  int    $author  Post author ID.
	 * @param  string $type    Item kind, for the seed.
	 * @param  int    $index   Item index.
	 * @param  int    $total   Comments to create, or -1 for a random 0 to 12.
	 * @return void
	 */
	private function create_comments( $post_id, $date, $author, $type, $index, $total ) {
		$this->seed_for( 'comments-' . $type, $index );

		$total   = -1 === $total ? $this->rand( 0, 12 ) : $total;
		$span    = max( 601, $this->anchor - $date );
		$times   = [];
		$created = [];

		for ( $i = 0; $i < $total; $i++ ) {
			$times[] = $date + $this->rand( 600, $span );
		}

		sort( $times );

		$people = $this->commenters();
		$bodies = $this->comments();
		$replies = $this->replies();
		$owner  = get_userdata( $author );

		foreach ( $times as $position => $time ) {
			$is_reply  = $created && 1 === $this->rand( 1, 3 );
			$is_owner  = $is_reply && 1 === $this->rand( 1, 4 ) && $owner;
			$person    = $people[ $this->rand( 0, count( $people ) - 1 ) ];
			$parent    = $is_reply ? $created[ $this->rand( 0, count( $created ) - 1 ) ] : 0;
			$body      = $is_reply ? $replies[ $this->rand( 0, count( $replies ) - 1 ) ] : $bodies[ $this->rand( 0, count( $bodies ) - 1 ) ];
			$gmt       = gmdate( 'Y-m-d H:i:s', min( $time, $this->anchor ) );
			$comment   = wp_insert_comment(
				wp_slash(
					[
						'comment_post_ID'      => $post_id,
						'comment_author'       => $is_owner ? $owner->display_name : $person[0],
						'comment_author_email' => $is_owner ? $owner->user_email : $person[1],
						'comment_author_url'   => 0 === $position % 4 ? 'https://example.com/' . sanitize_title( $person[0] ) : '',
						'comment_content'      => $body,
						'comment_parent'       => $parent,
						'comment_approved'     => 1,
						'comment_type'         => 'comment',
						'comment_date'         => get_date_from_gmt( $gmt ),
						'comment_date_gmt'     => $gmt,
						'user_id'              => $is_owner ? $author : 0,
					]
				)
			);

			if ( $comment ) {
				add_comment_meta( $comment, self::FLAG, '1' );
				$created[] = (int) $comment;
			}
		}
	}

	/**
	 * Give the About page a few comments, since page.php shows them when comments are open.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function create_page_comments() {
		if ( ! $this->no_comments ) {
			$this->create_comments( $this->pages['about'], $this->anchor - 200 * DAY_IN_SECONDS, $this->authors[0], 'page', 0, 4 );
		}
	}

	/**
	 * Add one flagged menu item.
	 *
	 * @since 1.0.0
	 *
	 * @param  int   $menu Menu ID.
	 * @param  array $data Menu item fields.
	 * @return void
	 */
	private function add_menu_item( $menu, $data ) {
		$id = wp_update_nav_menu_item( $menu, 0, array_merge( [ 'menu-item-status' => 'publish' ], $data ) );

		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $id->get_error_message() );

			return;
		}

		update_post_meta( $id, self::FLAG, '1' );
	}

	/**
	 * Build the data for a page menu item.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $title Label.
	 * @param  string $slug  Demo page slug.
	 * @return array         Menu item fields.
	 */
	private function page_item( $title, $slug ) {
		return [
			'menu-item-title'     => $title,
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $this->pages[ $slug ],
			'menu-item-type'      => 'post_type',
		];
	}

	/**
	 * Build the data for a custom link menu item.
	 *
	 * @since 1.0.0
	 *
	 * @param  string $title Label.
	 * @param  string $url   URL.
	 * @return array         Menu item fields.
	 */
	private function custom_item( $title, $url ) {
		return [
			'menu-item-title' => $title,
			'menu-item-url'   => $url,
			'menu-item-type'  => 'custom',
		];
	}

	/**
	 * Create both menus and assign them to the theme's locations.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function create_menus() {
		$primary = wp_create_nav_menu( 'Nightshift primary' );
		$footer  = wp_create_nav_menu( 'Nightshift footer' );

		if ( is_wp_error( $primary ) || is_wp_error( $footer ) ) {
			WP_CLI::error( 'Could not create the demo menus.' );
		}

		update_term_meta( $primary, self::FLAG, '1' );
		update_term_meta( $footer, self::FLAG, '1' );

		$this->add_menu_item( $primary, $this->custom_item( '/posts', home_url( '/' ) ) );
		$this->add_menu_item( $primary, $this->page_item( '/about', 'about' ) );
		$this->add_menu_item( $primary, $this->page_item( '/handbook', 'handbook' ) );
		$this->add_menu_item( $primary, $this->page_item( '/contact', 'contact' ) );

		$this->add_menu_item( $footer, $this->page_item( 'privacy', 'privacy-notice' ) );
		$this->add_menu_item( $footer, $this->custom_item( 'rss', get_feed_link() ) );
		$this->add_menu_item( $footer, $this->custom_item( 'sitemap', home_url( '/wp-sitemap.xml' ) ) );

		$locations            = (array) get_theme_mod( 'nav_menu_locations', [] );
		$locations['primary'] = $primary;
		$locations['footer']  = $footer;

		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * Draw the site icon with GD and add it to the media library.
	 *
	 * @since 1.0.0
	 *
	 * @return int Attachment ID, or 0 on failure.
	 */
	private function create_site_icon() {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			WP_CLI::warning( 'GD is not available, so the site icon was skipped.' );

			return 0;
		}

		$size  = 512;
		$icon  = imagecreatetruecolor( $size, $size );
		$glyph = imagecreatetruecolor( 16, 16 );

		imagefill( $icon, 0, 0, imagecolorallocate( $icon, 0x28, 0x2a, 0x36 ) );
		imagefill( $glyph, 0, 0, imagecolorallocate( $glyph, 0x28, 0x2a, 0x36 ) );
		imagestring( $glyph, 5, 4, 0, 'N', imagecolorallocate( $glyph, 0xbd, 0x93, 0xf9 ) );
		imagecopyresized( $icon, $glyph, 56, 56, 0, 0, 400, 400, 16, 16 );

		$file = wp_tempnam( 'nightshift-icon.png' );

		imagepng( $icon, $file );

		$id = media_handle_sideload(
			[
				'name'     => 'nightshift-icon.png',
				'type'     => 'image/png',
				'tmp_name' => $file,
				'error'    => 0,
				'size'     => (int) filesize( $file ),
			],
			0,
			null,
			[ 'post_title' => 'Nightshift site icon' ]
		);

		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $id->get_error_message() );
			unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Removes the temporary copy after a failed sideload.

			return 0;
		}

		update_post_meta( $id, self::FLAG, '1' );
		update_post_meta( $id, '_wp_attachment_image_alt', 'Nightshift site icon: a purple letter N on a dark background' );
		++$this->images;

		return (int) $id;
	}

	/**
	 * Get every Customizer value the import writes.
	 *
	 * @since 1.0.0
	 *
	 * @param  int $icon Site icon attachment ID.
	 * @return array     Setting IDs and values.
	 */
	private function customizer_values( $icon ) {
		$values = [
			'blogname'                => 'nightshift.dev',
			'blogdescription'         => 'Field notes from the late shift of web development.',
			'nosferatu_home_title'    => 'Tonight in the build log',
			'nosferatu_home_tagline'  => 'Field notes from the people who answer the pager.',
			'nosferatu_contact_email' => 'hello@example.com',
			'nosferatu_rss_url'       => get_feed_link(),
			'nosferatu_sitemap_url'   => home_url( '/wp-sitemap.xml' ),
			'nosferatu_footer_text'   => 'Built after hours by the <strong>nightshift.dev</strong> crew. <a href="' . esc_url( home_url( '/about/' ) ) . '">Meet the crew</a>.',
		];

		if ( $icon ) {
			$values['site_icon'] = $icon;
		}

		return $values;
	}

	/**
	 * Write the Customizer values through each setting's own save path.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function apply_customizer() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

		$GLOBALS['wp_customize'] = new WP_Customize_Manager(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Core expects the manager in this global.

		$manager = $GLOBALS['wp_customize'];

		do_action( 'customize_register', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, fired so settings exist under WP-CLI.

		foreach ( $this->customizer_values( $this->create_site_icon() ) as $id => $value ) {
			$setting = $manager->get_setting( $id );

			if ( $setting ) {
				$manager->set_post_value( $id, $value );
				$setting->save();
			} else {
				WP_CLI::warning( sprintf( 'Customizer setting not found: %s', $id ) );
			}
		}

		do_action( 'customize_save_after', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, fired so themes can build derived values.

		update_option( 'show_on_front', 'posts' );
	}

	/**
	 * Clear the theme's cached lists, so the front end shows the new content at once.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function clear_theme_caches() {
		delete_transient( 'nosferatu_sidebar' );
		delete_transient( 'nosferatu_sidebar_lock' );
		delete_transient( 'nosferatu_recent_html' );

		if ( function_exists( 'nosferatu_flush_after_import' ) ) {
			nosferatu_flush_after_import();
		}
	}

	/**
	 * Check every demo item and fail if anything is missing or malformed. Changes nothing.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function verify() {
		$problems = [];
		$posts    = $this->flagged_posts( 'post' );
		$users    = $this->flagged_users();

		if ( 6 !== count( $users ) ) {
			$problems[] = sprintf( 'Expected 6 demo authors, found %d.', count( $users ) );
		}

		if ( ! $posts ) {
			$problems[] = 'No demo posts found.';
		}

		foreach ( $posts as $id ) {
			$problems = array_merge( $problems, $this->verify_post( (int) $id, $users ) );
		}

		$problems = array_merge( $problems, $this->verify_terms(), $this->verify_pages(), $this->verify_comments(), $this->verify_site() );

		if ( $problems ) {
			foreach ( $problems as $problem ) {
				WP_CLI::warning( $problem );
			}

			WP_CLI::error( sprintf( '%d problems found.', count( $problems ) ) );
		}

		WP_CLI::success( sprintf( '%d demo posts checked. Nothing to report.', count( $posts ) ) );
	}

	/**
	 * Check one demo post.
	 *
	 * @since 1.0.0
	 *
	 * @param  int   $id    Post ID.
	 * @param  int[] $users Demo author IDs.
	 * @return string[]     Problems.
	 */
	private function verify_post( $id, $users ) {
		$post     = get_post( $id );
		$index    = (int) get_post_meta( $id, self::FLAG, true ) - 1;
		$problems = [];
		$tags     = wp_get_post_terms( $id, 'post_tag', [ 'fields' => 'ids' ] );
		$cats     = wp_get_post_categories( $id );

		if ( '' === $post->post_title || '' === $post->post_content ) {
			$problems[] = sprintf( 'Post %d has an empty title or body.', $id );
		}

		if ( ( 5 === $index % 6 ) !== ( '' === $post->post_excerpt ) ) {
			$problems[] = sprintf( 'Post %d has the wrong excerpt state.', $id );
		}

		if ( ! in_array( (int) $post->post_author, $users, true ) ) {
			$problems[] = sprintf( 'Post %d is not by a demo author.', $id );
		}

		if ( ! is_array( $tags ) || count( $tags ) < 2 || count( $tags ) > 5 ) {
			$problems[] = sprintf( 'Post %d should have 2 to 5 tags.', $id );
		}

		if ( ! $cats ) {
			$problems[] = sprintf( 'Post %d has no category.', $id );
		}

		if ( '0000-00-00 00:00:00' === $post->post_date_gmt || strtotime( $post->post_date_gmt . ' UTC' ) > $this->anchor ) {
			$problems[] = sprintf( 'Post %d has a bad GMT date.', $id );
		}

		return $problems;
	}

	/**
	 * Check the demo categories and tags.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Problems.
	 */
	private function verify_terms() {
		$counts = [
			'category' => 0,
			'post_tag' => 0,
			'nav_menu' => 0,
		];

		foreach ( $this->flagged_terms() as $term ) {
			++$counts[ $term->taxonomy ];
		}

		$problems = [];

		foreach ( [ [ 'category', count( $this->category_data() ) ], [ 'post_tag', count( $this->tag_data() ) ], [ 'nav_menu', 2 ] ] as $expected ) {
			if ( $expected[1] !== $counts[ $expected[0] ] ) {
				$problems[] = sprintf( 'Expected %d %s terms, found %d.', $expected[1], $expected[0], $counts[ $expected[0] ] );
			}
		}

		return $problems;
	}

	/**
	 * Check the demo pages.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Problems.
	 */
	private function verify_pages() {
		$problems = [];
		$found    = [];

		foreach ( $this->flagged_posts( 'page' ) as $id ) {
			$found[ get_post_field( 'post_name', $id ) ] = (int) $id;
		}

		foreach ( $this->page_data() as $slug => $page ) {
			if ( ! isset( $found[ $slug ] ) ) {
				$problems[] = sprintf( 'Page missing: %s.', $slug );
			} elseif ( '' !== $page['template'] && get_post_meta( $found[ $slug ], '_wp_page_template', true ) !== $page['template'] ) {
				$problems[] = sprintf( 'Page %s has the wrong template.', $slug );
			}
		}

		return $problems;
	}

	/**
	 * Check every demo comment's date and flag.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Problems.
	 */
	private function verify_comments() {
		$problems = [];
		$comments = get_comments(
			[
				'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Finds flagged items; CLI only.
				'status'   => 'all',
			]
		);

		foreach ( $comments as $comment ) {
			$time = strtotime( $comment->comment_date_gmt . ' UTC' );
			$post = get_post( (int) $comment->comment_post_ID );

			if ( ! $post || $time > $this->anchor || $time < strtotime( $post->post_date_gmt . ' UTC' ) ) {
				$problems[] = sprintf( 'Comment %d has a date outside its post and the anchor.', $comment->comment_ID );
			}

			if ( ! is_email( $comment->comment_author_email ) || ! str_ends_with( $comment->comment_author_email, '@example.com' ) ) {
				$problems[] = sprintf( 'Comment %d has a non-example email.', $comment->comment_ID );
			}
		}

		return $problems;
	}

	/**
	 * Check the menus, Customizer values, site identity and backup.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Problems.
	 */
	private function verify_site() {
		$problems  = [];
		$locations = (array) get_theme_mod( 'nav_menu_locations', [] );

		foreach ( [ 'primary', 'footer' ] as $location ) {
			if ( empty( $locations[ $location ] ) || ! wp_get_nav_menu_items( $locations[ $location ] ) ) {
				$problems[] = sprintf( 'Menu location %s has no items.', $location );
			}
		}

		foreach ( [ 'nosferatu_home_title', 'nosferatu_home_tagline', 'nosferatu_footer_text' ] as $mod ) {
			if ( '' === (string) get_theme_mod( $mod, '' ) ) {
				$problems[] = sprintf( 'Theme mod is empty: %s.', $mod );
			}
		}

		foreach ( [ 'nosferatu_rss_url', 'nosferatu_sitemap_url' ] as $mod ) {
			if ( ! filter_var( (string) get_theme_mod( $mod, '' ), FILTER_VALIDATE_URL ) ) {
				$problems[] = sprintf( 'Theme mod is not a URL: %s.', $mod );
			}
		}

		if ( ! str_ends_with( (string) get_theme_mod( 'nosferatu_contact_email', '' ), '@example.com' ) ) {
			$problems[] = 'nosferatu_contact_email is not an @example.com address.';
		}

		if ( 'nightshift.dev' !== get_option( 'blogname' ) ) {
			$problems[] = 'blogname does not hold the demo brand.';
		}

		if ( function_exists( 'imagecreatetruecolor' ) && 'attachment' !== get_post_type( (int) get_option( 'site_icon' ) ) ) {
			$problems[] = 'site_icon does not point at an attachment.';
		}

		if ( ! is_array( get_option( self::BACKUP, false ) ) ) {
			$problems[] = 'The settings backup is missing.';
		}

		return $problems;
	}

	/**
	 * Get the demo categories. Two have no description, so both hero states show.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Name and description by slug.
	 */
	private function category_data() {
		return [
			'field-notes'    => [ 'Field Notes', 'Short reports from whatever broke this week.' ],
			'tooling'        => [ 'Tooling', 'Editors, build steps and the scripts holding them together.' ],
			'css'            => [ 'CSS', 'Layout, color and the cascade, used on purpose.' ],
			'javascript'     => [ 'JavaScript', 'The language, the browser and the parts that surprise people.' ],
			'typescript'     => [ 'TypeScript', 'Types that catch real bugs instead of decorating them.' ],
			'php'            => [ 'PHP', 'Modern PHP for people who last looked in 2012.' ],
			'wordpress'      => [ 'WordPress', 'Themes, hooks and keeping a site quick under load.' ],
			'performance'    => [ 'Performance', 'Measuring first, then making it faster.' ],
			'accessibility'  => [ 'Accessibility', 'Building for keyboards, screen readers and tired eyes.' ],
			'databases'      => [ 'Databases', 'Query plans, indexes and migrations that finish.' ],
			'devops'         => [ 'DevOps', '' ],
			'design-systems' => [ 'Design Systems', '' ],
		];
	}

	/**
	 * Get the demo tags, the three busiest first. Later ones have no description.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Name and description.
	 */
	private function tag_data() {
		$described = [
			[ 'debugging', 'Finding out why it did that.' ],
			[ 'refactoring', 'Changing the shape of code without changing what it does.' ],
			[ 'on-call', 'Notes written shortly after the pager went off.' ],
			[ 'grid', 'CSS Grid, mostly used for things it was built for.' ],
			[ 'flexbox', 'One-dimensional layout and its edge cases.' ],
			[ 'dark-mode', 'Color schemes that survive the night.' ],
			[ 'tailwind', 'Utility classes and the config behind them.' ],
			[ 'hooks', 'Actions, filters and their load order.' ],
			[ 'rest-api', 'Endpoints, nonces and honest status codes.' ],
			[ 'caching', 'The second hard problem.' ],
			[ 'sql', 'Reading what the database actually did.' ],
			[ 'keyboard', 'Everything reachable without a mouse.' ],
		];
		$plain     = [ 'focus-states', 'screen-readers', 'contrast', 'generics', 'type-guards', 'modules', 'bundlers', 'vite', 'linting', 'git', 'rebase', 'shell', 'docker', 'ci', 'deploys', 'nginx', 'redis', 'indexes', 'migrations', 'transients', 'shortcodes', 'templates', 'tokens', 'fonts', 'lighthouse', 'web-vitals', 'testing', 'playwright', 'phpunit', 'composer', 'npm', 'logs', 'incidents' ];

		foreach ( $plain as $name ) {
			$described[] = [ $name, '' ];
		}

		return $described;
	}

	/**
	 * Get the demo pages. Parents come before their children.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Page fields by slug.
	 */
	private function page_data() {
		$base = [
			'excerpt'  => '',
			'order'    => 0,
			'comments' => false,
			'template' => '',
		];

		return [
			'about'          => array_merge(
				$base,
				[
					'title'    => 'About the crew',
					'excerpt'  => 'Six developers who write things down after the incident is over.',
					'order'    => 1,
					'comments' => true,
					'content'  => "<p>nightshift.dev is a fictional journal kept by six developers who take turns on the pager. Everything here was written after something broke, or just before it was about to.</p>\n\n<h2>What we write about</h2>\n\n<p>Mostly the unglamorous middle of the job: build steps, query plans, focus states and the small scripts that hold a release together.</p>\n\n<h2>How to read it</h2>\n\n<p>Every post is laid out like the tools we use all day. Press <code>/</code> to search and <code>j</code> or <code>k</code> to move around.</p>\n\n[code lang=\"bash\"]\ngit log --oneline --since=midnight\n[/code]\n\n<h2>Who pays for it</h2>\n\n<p>Nobody. It is a hobby with a very dark color scheme.</p>",
				]
			),
			'contact'        => array_merge(
				$base,
				[
					'title'    => 'Contact',
					'excerpt'  => 'Fastest reply is after 22:00 UTC.',
					'order'    => 2,
					'template' => 'template-pages/template-contact.php',
					'content'  => "<p>Write to us about a bug, a correction or a story we should tell. Phone: 555-0142. Post: 13 Coffin Row, Sublevel B, Fictionville. Office hours are Monday to Friday, 22:00 to 06:00 UTC.</p>",
				]
			),
			'privacy-notice' => array_merge(
				$base,
				[
					'title'   => 'Privacy notice',
					'order'   => 3,
					'content' => "<p>This demo site keeps the comments you post and the email address you post them with. It sets the cookies WordPress sets for commenters and nothing else.</p>\n\n<h2>Contact form</h2>\n\n<p>Messages go to one inbox and are deleted once answered. Your address is hashed for rate limiting and never stored as written.</p>\n\n<h2>Requests</h2>\n\n<p>Ask at hello@example.com to see or delete what we hold about you.</p>",
				]
			),
			'handbook'       => array_merge(
				$base,
				[
					'title'   => 'The handbook',
					'order'   => 4,
					'content' => "<p>The short version of how the crew works. Each chapter is its own page, so you can link to the part someone needs.</p>\n\n<h2>Chapters</h2>\n\n<p>Start with deploying, then read about being on call. Reviews come last because by then you will have opinions.</p>",
				]
			),
			'deploying'      => array_merge(
				$base,
				[
					'title'   => 'Deploying',
					'parent'  => 'handbook',
					'order'   => 1,
					'content' => "<p>Deploys go out from main, one at a time, with someone awake to watch them.</p>\n\n<h2>Before you ship</h2>\n\n<p>Run the build locally and read the diff one more time.</p>\n\n[code lang=\"bash\"]\nnpm run build && git push origin main\n[/code]\n\n<h2>After you ship</h2>\n\n<p>Watch the error log for ten minutes. If it gets louder, roll back first and ask questions afterwards.</p>",
				]
			),
			'on-call'        => array_merge(
				$base,
				[
					'title'   => 'Being on call',
					'parent'  => 'handbook',
					'order'   => 2,
					'content' => "<p>One person holds the pager for a week. They are allowed to fix things badly at night and properly in the morning.</p>\n\n<h2>When it goes off</h2>\n\n<p>Acknowledge first. Then write down what you see, because nobody remembers it later.</p>\n\n<h2>Handing over</h2>\n\n<p>Leave a note listing anything you patched and did not finish.</p>",
				]
			),
			'code-review'    => array_merge(
				$base,
				[
					'title'   => 'Code review',
					'parent'  => 'handbook',
					'order'   => 3,
					'content' => "<p>Review the change, not the author. Ask questions when you can and leave requests when you must.</p>\n\n<h2>What to look for</h2>\n\n<p>Does it do what the ticket says, and can the next person read it at three in the morning?</p>",
				]
			),
		];
	}

	/**
	 * Get every post's title, blurb, main category and code language.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] One row per post.
	 */
	private function title_data() {
		return [
			[ 'A Build Step Nobody Remembered Writing', 'We found a shell script running in CI that no one could explain, so we read it.', 'tooling', 'bash' ],
			[ 'The Cascade Is Not Your Enemy', 'Most specificity fights are arguments with your own earlier decisions.', 'css', 'css' ],
			[ 'Three Ways to Fold a Long List', 'Details elements, a little script and the one that broke keyboard users.', 'accessibility', 'html' ],
			[ 'Nil, Null & Other Late-Night Surprises', 'A short field report on an empty value that was not actually empty.', 'field-notes', 'js' ],
			[ 'Reading a Hook Backtrace Without Crying', 'How to find out who changed your content and at what priority.', 'wordpress', 'php' ],
			[ 'Types That Pay Rent', 'If a type has never caught a bug, it may just be furniture.', 'typescript', 'ts' ],
			[ 'Why We Stopped Using Tabs in Config', 'A YAML parser taught us a lesson at the worst possible hour.', 'devops', 'yaml' ],
			[ 'Container Queries for People Who Gave Up on Them', 'Components that respond to their own space, without the viewport guessing game.', 'css', 'css' ],
			[ 'The Pager Went Off During Dinner', 'An hour-by-hour account of a very small outage.', 'field-notes', 'bash' ],
			[ 'Replacing a Transient With Post Meta', 'One cached value per post, already loaded with the post, and one less query.', 'php', 'php' ],
			[ 'Index First, Ask Questions Later', 'A guided walk through a query plan that scanned every row.', 'databases', 'sql' ],
			[ 'Dark Mode Is a Contrast Problem', 'Inverting colors is the easy part. Passing contrast checks takes actual work.', 'accessibility', 'css' ],
			[ 'Rebasing Without Fear', 'What actually happens to your commits, and how to get them back.', 'tooling', 'bash' ],
			[ 'A Quick Note on Focus Rings', 'Please stop removing them.', 'accessibility', 'css' ],
			[ 'Shortcodes That Survive wpautop', 'Filter priority is the difference between code and a pile of paragraph tags.', 'wordpress', 'php' ],
			[ 'Narrowing Unknown the Boring Way', 'Type guards, written plainly, beat clever generics at two in the morning.', 'typescript', 'ts' ],
			[ 'Small Tokens, Large Consequences', 'What happened when we renamed a single color variable.', 'design-systems', 'json' ],
			[ 'Our Deploy Script Is Forty Lines', 'And why we have refused every offer to make it longer.', 'devops', 'bash' ],
			[ 'The Query That Only Failed on Tuesdays', 'A scheduled report, a missing index and a very patient database.', 'databases', 'sql' ],
			[ 'Self-Hosting Fonts Without the Flash', 'Preloading the two files that matter and leaving the rest alone.', 'performance', 'css' ],
			[ 'What the Status Bar Is For', 'Showing state where people already look, instead of inventing a new place.', 'design-systems', 'html' ],
			[ 'Debouncing Is Not a Personality', 'When to wait, when to throttle, and when to just do less work.', 'javascript', 'js' ],
			[ 'Prism, Line Numbers and One Stubborn Gutter', 'Keeping numbers still while long lines scroll sideways.', 'javascript', 'js' ],
			[ 'Crew Only: Next Quarter', 'Plans for the on-call rotation, kept behind a password.', 'field-notes', 'bash' ],
			[ 'Pagination Without paginate_links', 'A windowed page list in one small function and no regular expressions.', 'wordpress', 'php' ],
			[ 'Variables Are Not Tokens', 'A custom property is a mechanism. A token is a decision.', 'design-systems', 'css' ],
			[ 'We Measured the Hero Image', 'It was fine. The third-party script next to it was not.', 'performance', 'js' ],
			[ 'Unions Over Enums, Mostly', 'A small preference with a surprisingly large effect on the bundle.', 'typescript', 'ts' ],
			[ 'Diffs Are for Reading', 'Small commits are a kindness to whoever finds them in two years.', 'tooling', 'diff' ],
			[ 'Nonces on Cached Pages', 'How a full-page cache quietly broke every comment form we had.', 'wordpress', 'php' ],
			[ 'A Surprisingly Long Explanation of Why the Sticky Header Jumped Exactly Once on Every Page Load on Phones', 'The title is the short version.', 'css', 'css' ],
			[ 'Fixture Data That Looks Like Real Data', 'Believable test content finds the bugs that lorem ipsum politely hides.', 'tooling', 'json' ],
			[ 'Migrations That Finish', 'Batching a table rewrite so nobody has to stay up for it.', 'databases', 'sql' ],
			[ 'Tab Order Is a Design Decision', 'If you have not pressed Tab on it, you have not finished it.', 'accessibility', 'html' ],
			[ 'Autoloaded Options, Revisited', 'What loads on every request and how to find out in one query.', 'php', 'php' ],
			[ 'Reading the Lighthouse Report Honestly', 'The score is a summary. The trace is the evidence.', 'performance', 'js' ],
			[ 'Docker for the Reluctant', 'Just enough containers to run the same thing twice.', 'devops', 'yaml' ],
			[ 'Three Lines of Logging', 'The note I left for myself that saved the next incident.', 'field-notes', 'bash' ],
			[ 'Template Parts and Other Small Mercies', 'Passing data in beats making every partial go and fetch it.', 'wordpress', 'php' ],
			[ 'Promises You Forgot to Await', 'A lint rule, a production bug and a short apology.', 'javascript', 'ts' ],
			[ 'Spacing Scales Are Arguments Settled in Advance', 'Why we picked seven values and stopped discussing it.', 'design-systems', 'css' ],
			[ 'An Nginx Config We Can Explain', 'Every line has a reason, or it does not get to stay.', 'devops', 'yaml' ],
			[ 'The Cost of One More Web Font', 'Measured on a cheap phone on a slow connection.', 'performance', 'css' ],
			[ 'Skip Links Still Matter', 'Thirty seconds of markup and a much better morning for someone.', 'accessibility', 'html' ],
			[ 'Filters All the Way Down', 'Following one value through six callbacks to find the one that changed it.', 'wordpress', 'php' ],
			[ 'Generics, but Only Where They Help', 'Three examples worth writing and two worth deleting.', 'typescript', 'ts' ],
			[ 'Backups You Have Actually Restored', 'An untested backup is only a hopeful file.', 'databases', 'sql' ],
			[ 'Why the Linter Stays On', 'It is cheaper to argue with a machine.', 'tooling', 'json' ],
			[ 'Things I Would Tell Myself at 3am', 'Short, practical and mostly about going to bed.', 'field-notes', 'bash' ],
			[ 'Composer Autoload Without the Mystery', 'What that generated file does and why it is fast.', 'php', 'php' ],
		];
	}

	/**
	 * Get the code samples, one per language.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Code by language key.
	 */
	private function code_samples() {
		return [
			'bash' => "#!/usr/bin/env bash\nset -euo pipefail\n\nfor file in dist/*.js; do\n  gzip -9 --keep \"\$file\"\ndone\n\necho \"compressed \$(ls dist/*.gz | wc -l) files\"",
			'css'  => ".card {\n  container-type: inline-size;\n  color: oklch(90% 0.02 280);\n}\n\n@container (min-width: 34rem) {\n  .card__body { display: grid; grid-template-columns: 1fr 2fr; }\n}",
			'html' => "<nav aria-label=\"Chapters\">\n  <a href=\"#one\" aria-current=\"true\">One</a>\n  <a href=\"#two\">Two [draft]</a>\n</nav>",
			'js'   => "export function debounce(fn, wait = 200) {\n  let timer;\n\n  return (...args) => {\n    clearTimeout(timer);\n    timer = setTimeout(() => fn(...args), wait);\n  };\n}",
			'ts'   => "type Result<T> = { ok: true; value: T } | { ok: false; error: string };\n\nexport function parse(input: unknown): Result<number> {\n  if (typeof input !== 'number') {\n    return { ok: false, error: 'not a number' };\n  }\n\n  return { ok: true, value: input };\n}",
			'json' => "{\n  \"color\": { \"bg\": \"#282a36\", \"accent\": \"#bd93f9\" },\n  \"space\": [4, 8, 16, 24, 32, 48, 64]\n}",
			'yaml' => "services:\n  web:\n    image: nginx:stable\n    ports:\n      - \"8080:80\"\n    restart: unless-stopped",
			'sql'  => "EXPLAIN SELECT post_id, COUNT(*) AS total\nFROM wp_postmeta\nWHERE meta_key = '_price'\nGROUP BY post_id\nORDER BY total DESC\nLIMIT 10;",
			'diff' => "--- a/inc/cache.php\n+++ b/inc/cache.php\n@@ -12,3 +12,3 @@\n-\$key = 'related_' . \$id . '_' . \$generation;\n+\$key = 'related_' . \$id;\n return get_transient( \$key );",
			'php'  => "<?php\nnamespace App\\Cache;\n\nfinal class Related {\n\tpublic function ids( int \$post_id ): array {\n\t\t\$cached = get_post_meta( \$post_id, '_related', true );\n\n\t\treturn is_array( \$cached ) ? \$cached : [];\n\t}\n}",
		];
	}

	/**
	 * Get the shared body paragraphs.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Paragraphs.
	 */
	private function paragraphs() {
		return [
			'The first thing to do when something breaks is to stop guessing. Open the log, find the first line that looks wrong, and read it twice. Most of the time the message is telling you exactly what happened, and the only thing standing in the way is the theory you formed on the walk to the keyboard.',
			'We had been treating this as a small problem for about a year. It only ever appeared under load, it went away on a retry, and nobody could reproduce it on a laptop. That combination is how a small problem gets to stay in a codebase long enough to become part of the architecture.',
			'The fix itself took four lines. Finding out where those four lines belonged took most of a week, including one afternoon spent proving that the bug was not where everyone, including me, had been absolutely certain it was. That is a normal ratio, and it is worth telling new people about.',
			'Write the failing case down before you change anything. It can be a test, a curl command or a sentence in the ticket. The point is that you have something outside your own head that says what wrong looks like, because your memory of the bug starts drifting the moment you begin working on it.',
			'There is a version of this that uses a library, and for a larger team it might be the right call. We looked at it, read the changelog and counted the dependencies. For the handful of cases we actually have, thirty lines we understand beat three thousand we would have to trust.',
			'What surprised me was how much of the cost was in the waiting. The work itself was quick. The build took nine minutes, the review sat for a day and the deploy window was on Thursdays. Shaving a second off the code path would have been easy and would not have changed a thing.',
			'Naming turned out to matter more than the structure did. Once the function stopped being called <code>process</code> and started saying what it did, two of the three bugs in the surrounding code became obvious to everybody reading it, including the person who had written them, who was me.',
			'A good default is one that nobody has to think about. We spent a long time making this configurable and then discovered that every single environment used the same value. So we deleted the setting, wrote the value down in one place and removed an entire class of support questions.',
			'Keep the change small enough to explain in one sentence. If the description needs the word <code>and</code>, it is probably two changes, and the second one will be the one that causes trouble. Reviewers can hold one idea in their heads at a time, and so, at three in the morning, can you.',
			'It helps to separate what you measured from what you concluded. We measured that the page took longer after the change. We concluded that the new query was responsible. Only the first of those was a fact, and it took an embarrassing amount of time to notice that the second one was wrong.',
			'Every layer in this stack is caching something, and each one was added by a reasonable person solving a real problem. The trouble only starts when nobody remembers all of them. Before adding another, draw the whole path on paper and write down who clears each cache and when it happens.',
			'The browser is already very good at most of this. A surprising share of the script we removed was reimplementing things a plain link, a form or a <strong>details</strong> element will do for free, with better keyboard support and without the bugs we had carefully written ourselves.',
			'Test it with the keyboard before you call it finished. Tab through the page, press Enter on things and see where focus lands afterwards. It takes less than a minute, it needs no tooling at all, and it finds a remarkable number of problems that an automated checker will never report.',
			'Old code deserves a little respect, even when it is bad. It has been running in production for years and has already met all the strange inputs you have not thought of yet. Read it carefully before rewriting it, because the odd conditional in the middle is usually a scar from a real incident.',
			'We now write a short note after every incident, and the rule is that it has to be useful to somebody who was asleep at the time. What happened, how we noticed, what we did and what we changed. Blame is not one of the headings, and it has never needed to be.',
			'Nobody reads the documentation until something is on fire, so write it for that reader. Put the command they need at the top. Say what it changes and how to undo it. Leave the history of how we got here for a later section, where it can be appreciated at leisure.',
			'The number looked great on the dashboard, which should have been the first warning. It turned out we were averaging across every request, including the health checks, which are very fast and very frequent. Once they were excluded the graph told a much less flattering and far more useful story.',
			'Choosing boring technology is mostly about choosing where your surprises will come from. The database has been around for decades and its failure modes are written up in great detail. The newer thing may well be better, but its surprises will belong entirely to you, at a time of its choosing.',
			'Do the rename in its own commit. It feels like extra ceremony right up until someone tries to find out when the behavior changed and the history shows a single enormous diff. Separating the mechanical change from the interesting one costs thirty seconds and saves a very long afternoon.',
			'After that, the only thing left was to delete the workaround. This is the step that tends to get skipped, which is how a codebase ends up with fixes for bugs that stopped existing years ago. Put the removal in the same ticket, or accept that it will outlive everyone on the team.',
			'One useful habit is to ask what would have told us sooner. Not who should have caught it, but what signal already existed and was not being looked at. Usually there was a log line or a metric sitting there the whole time, and a small alert costs far less than the outage did.',
			'Performance work is mostly subtraction. Before reaching for a clever technique, find out what the page is doing that nobody asked it to do. We have never yet profiled something without finding a piece of work that could simply be removed, and removal has the best cost profile of anything.',
			'Staging will lie to you, gently and often. It has less data, less traffic and a much more forgiving network. Treat a clean run there as a sign the change is not obviously broken, and keep watching the real thing for a while after it ships, with one hand near the rollback.',
			'The review comment that stuck with me was a question: what happens if this runs twice? It had not occurred to me, and the answer was unpleasant. Since then I ask it of every job, webhook and migration I touch, and it has been worth more than any tool I have installed.',
		];
	}

	/**
	 * Get the short paragraphs for note posts.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Paragraphs.
	 */
	private function note_paragraphs() {
		return [
			'Short one tonight. The fix was a missing semicolon in a config file that only one environment ever reads.',
			'If you take one thing from this week, make it this: look at the first error, not the last one.',
			'We shipped it. It worked. I am as surprised as you are, and I am going to bed before that changes.',
			'Reminder to self: the server clock and my clock have never once agreed, and they are not going to start now.',
			'Three people asked about this in one day, so here is the answer in writing, where it can be ignored properly.',
			'No lesson here. It was a typo, and I only found it by reading the code out loud to an empty room.',
		];
	}

	/**
	 * Get the section headings.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Headings.
	 */
	private function headings() {
		return [ 'Where it started', 'What we measured', 'The wrong theory', 'Reading the evidence', 'The actual fix', 'What it cost', 'What we changed afterwards', 'Things that did not help', 'A simpler version', 'Trying it yourself', 'What to watch for', 'Why it stayed broken' ];
	}

	/**
	 * Get the list items.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Items.
	 */
	private function list_items() {
		return [ 'Write down what you expected to happen.', 'Change one thing at a time.', 'Read the first error, not the last.', 'Check the clock on the server.', 'Keep the rollback command in your clipboard.', 'Run it twice and see what breaks.', 'Delete the workaround when the cause is fixed.', 'Test it with the keyboard.', 'Say what you measured separately from what you concluded.', 'Leave a note for the next person.' ];
	}

	/**
	 * Get the blockquote lines.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Quotes.
	 */
	private function quotes() {
		return [ 'If the dashboard looks great during an incident, the dashboard is the incident.', 'Nothing is more permanent than the temporary fix you shipped on a Friday.', 'Every clever line of code is a note to a future tired person. Be kind to them.', 'We did not find the bug. We found the place where it had been living.' ];
	}

	/**
	 * Get the guest commenters.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Name and email.
	 */
	private function commenters() {
		return [
			[ 'Ada Brandt', 'ada.brandt@example.com' ],
			[ 'Luca Ferro', 'luca.ferro@example.com' ],
			[ 'Nia Okafor', 'nia.okafor@example.com' ],
			[ 'Sven Dahl', 'sven.dahl@example.com' ],
			[ 'Rosa Quintero', 'rosa.quintero@example.com' ],
			[ 'Hiro Tanabe', 'hiro.tanabe@example.com' ],
			[ 'Greta Mohr', 'greta.mohr@example.com' ],
			[ 'Owen Pryce', 'owen.pryce@example.com' ],
		];
	}

	/**
	 * Get the top-level comments.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Comments.
	 */
	private function comments() {
		return [
			'We hit almost exactly this last spring. The part about the logs is painfully accurate.',
			'Thanks for writing this up. I have sent it to two people who needed it and one who will deny it.',
			'Did you try this with a cold cache? We saw very different numbers on the first request.',
			'The run-it-twice question should be printed on a mug.',
			'I disagree about the library, but only because I have already paid the cost of learning it.',
			'This would have saved me a weekend in 2023.',
			'Small correction: the default changed in a recent release, so check which version you are on.',
			'How long did the migration take on the full table?',
			'Reading this at 2am with the pager next to me. Very on brand.',
			'Bookmarked for the next time someone proposes rewriting it from scratch.',
		];
	}

	/**
	 * Get the reply comments.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Replies.
	 */
	private function replies() {
		return [
			'Good catch, thank you. I will add a note.',
			'Same here. Glad it is not only us.',
			'About forty minutes, batched, with nobody watching it.',
			'Fair point. It depends a lot on team size.',
			'I would buy that mug.',
			'Yes, and that was the moment we started measuring properly.',
		];
	}
}

( new Nosferatu_Demo_Import( $args ) )->run();
