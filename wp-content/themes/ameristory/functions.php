<?php
/**
 * AmeriStory Theme Functions & Bootstrap.
 *
 * Designed for serialized fiction, webnovels, and literary storytelling for US readers.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMERISTORY_VERSION', '1.0.1' );
define( 'AMERISTORY_DIR', get_template_directory() );
define( 'AMERISTORY_URI', get_template_directory_uri() );

require_once AMERISTORY_DIR . '/inc/post-types.php';
require_once AMERISTORY_DIR . '/inc/template-tags.php';
require_once AMERISTORY_DIR . '/inc/author-studio.php';
require_once AMERISTORY_DIR . '/inc/auto-publish-api.php';

/**
 * Theme Setup.
 */
function ameristory_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 72,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Header Navigation', 'ameristory' ),
			'footer'  => __( 'Footer Navigation', 'ameristory' ),
		)
	);
}
add_action( 'after_setup_theme', 'ameristory_setup' );

/**
 * On Theme Activation: register types, seed default US genres, create utility pages, and flush rewrites.
 */
function ameristory_on_activation() {
	ameristory_register_content_types();
	ameristory_seed_default_genres();
	ameristory_ensure_utility_pages();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'ameristory_on_activation' );

/**
 * Also ensure rewrite rules & utility pages are initialized once if activated programmatically.
 */
function ameristory_maybe_init_once() {
	if ( AMERISTORY_VERSION !== get_option( 'ameristory_initialized_ver' ) ) {
		ameristory_seed_default_genres();
		ameristory_ensure_utility_pages();
		flush_rewrite_rules( false );
		update_option( 'ameristory_initialized_ver', AMERISTORY_VERSION );
	}
}
add_action( 'init', 'ameristory_maybe_init_once', 20 );

/**
 * Add preconnect hints for Google Fonts so reader typography paints faster.
 */
function ameristory_resource_hints() {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}
add_action( 'wp_head', 'ameristory_resource_hints', 2 );

/**
 * Ensure /library/ (My Reading List) and /write/ (Writer Studio) pages exist.
 */
function ameristory_ensure_utility_pages() {
	$pages = array(
		'library' => array(
			'title'    => 'My Library',
			'template' => 'page-library.php',
		),
		'write'   => array(
			'title'    => 'Writer Studio',
			'template' => 'page-write.php',
		),
	);

	foreach ( $pages as $slug => $info ) {
		$existing = get_page_by_path( $slug );
		if ( ! $existing ) {
			$page_id = wp_insert_post(
				array(
					'post_title'   => $info['title'],
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
				)
			);
			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_post_meta( $page_id, '_wp_page_template', $info['template'] );
			}
		}
	}
}

/**
 * Enqueue Google Fonts, Theme Styles, and Reader JS.
 */
function ameristory_enqueue_assets() {
	wp_enqueue_style(
		'ameristory-fonts',
		'https://fonts.googleapis.com/css2?family=Literata:ital,opsz,wght@0,7..72,400..700;1,7..72,400..600&family=Playfair+Display:ital,wght@0,600..800;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'ameristory-style',
		get_stylesheet_uri(),
		array( 'ameristory-fonts' ),
		AMERISTORY_VERSION
	);

	wp_enqueue_script(
		'ameristory-app',
		AMERISTORY_URI . '/assets/js/ameristory.js',
		array(),
		AMERISTORY_VERSION,
		true
	);

	wp_localize_script(
		'ameristory-app',
		'AmeriStoryConfig',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'ameristory_public_nonce' ),
			'homeUrl'    => home_url( '/' ),
			'libraryUrl' => home_url( '/library/' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'ameristory_enqueue_assets' );

/**
 * Prevent Flash of Unstyled Theme (Light/Dark preference restored before first paint).
 */
function ameristory_early_theme_script() {
	?>
	<script>
	(function(){
		try {
			var mode = localStorage.getItem('ameristory_site_theme');
			if (mode === 'dark' || (!mode && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
				document.documentElement.setAttribute('data-theme', 'dark');
			} else {
				document.documentElement.setAttribute('data-theme', 'light');
			}
		} catch(e){}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'ameristory_early_theme_script', 1 );

/**
 * AJAX View Counter for Stories & Chapters (cache-friendly).
 */
function ameristory_ajax_track_view() {
	check_ajax_referer( 'ameristory_public_nonce', 'nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $post_id ) {
		wp_send_json_error();
	}

	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, array( 'story', 'chapter' ), true ) ) {
		wp_send_json_error();
	}

	if ( 'story' === $post->post_type ) {
		$views = (int) get_post_meta( $post_id, '_story_views', true ) + 1;
		update_post_meta( $post_id, '_story_views', $views );
	} elseif ( 'chapter' === $post->post_type ) {
		$ch_views = (int) get_post_meta( $post_id, '_chapter_views', true ) + 1;
		update_post_meta( $post_id, '_chapter_views', $ch_views );

		$story_id = (int) get_post_meta( $post_id, '_story_id', true );
		if ( $story_id ) {
			$st_views = (int) get_post_meta( $story_id, '_story_views', true ) + 1;
			update_post_meta( $story_id, '_story_views', $st_views );
		}
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_ameristory_track_view', 'ameristory_ajax_track_view' );
add_action( 'wp_ajax_nopriv_ameristory_track_view', 'ameristory_ajax_track_view' );

/**
 * Enhance Story Archive, Taxonomy & Search Queries with Status & Sort Filters.
 */
function ameristory_filter_story_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	// Make site search prioritize Stories
	if ( $query->is_search() ) {
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'story';
		$query->set( 'post_type', array( $post_type ) );
		$query->set( 'posts_per_page', 16 );
	}

	if ( $query->is_post_type_archive( 'story' ) || $query->is_tax( array( 'story_genre', 'story_tag' ) ) || $query->is_search() ) {
		$query->set( 'posts_per_page', 16 );

		$meta_query = array();

		// Filter by Status (?status=ongoing|completed)
		if ( ! empty( $_GET['status'] ) ) {
			$status = sanitize_key( wp_unslash( $_GET['status'] ) );
			if ( in_array( $status, array( 'ongoing', 'completed', 'hiatus' ), true ) ) {
				$meta_query[] = array(
					'key'   => '_story_status',
					'value' => $status,
				);
			}
		}

		// Filter by Genre on main /stories/ archive (?genre=slug)
		if ( ! empty( $_GET['genre'] ) && $query->is_post_type_archive( 'story' ) ) {
			$genre_slug = sanitize_title( wp_unslash( $_GET['genre'] ) );
			$query->set(
				'tax_query',
				array(
					array(
						'taxonomy' => 'story_genre',
						'field'    => 'slug',
						'terms'    => $genre_slug,
					),
				)
			);
		}

		if ( ! empty( $meta_query ) ) {
			$query->set( 'meta_query', $meta_query );
		}

		// Sorting (?sort=updated|popular|words|newest)
		$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'updated';
		if ( 'popular' === $sort ) {
			$query->set( 'meta_key', '_story_views' );
			$query->set( 'orderby', array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ) );
		} elseif ( 'words' === $sort ) {
			$query->set( 'meta_key', '_story_total_words' );
			$query->set( 'orderby', array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ) );
		} elseif ( 'newest' === $sort ) {
			$query->set( 'orderby', 'date' );
			$query->set( 'order', 'DESC' );
		} elseif ( ! $query->is_search() ) {
			$query->set( 'meta_key', '_story_updated_at' );
			$query->set( 'orderby', array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ) );
		}
	}
}
add_action( 'pre_get_posts', 'ameristory_filter_story_queries' );
