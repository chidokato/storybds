<?php
/**
 * AmeriStory Auto-Publish REST API & Admin Key Settings.
 *
 * Exposes endpoints under /wp-json/story-auto/v1/ so the external Windows
 * Fanpage Story Studio app can publish full multi-chapter stories directly
 * into the `story` and `chapter` post types and receive `link_chap_2`.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensure an API key exists on theme init.
 */
function ameristory_ensure_auto_api_key() {
	if ( ! get_option( 'ameristory_auto_api_key' ) ) {
		try {
			$key = 'as_' . bin2hex( random_bytes( 20 ) );
		} catch ( Exception $e ) {
			$key = 'as_' . wp_generate_password( 32, false, false );
		}
		update_option( 'ameristory_auto_api_key', $key, false );
	}
	if ( false === get_option( 'ameristory_auto_api_enabled' ) ) {
		update_option( 'ameristory_auto_api_enabled', '1', false );
	}
}
add_action( 'init', 'ameristory_ensure_auto_api_key' );

/**
 * Add "Auto Publish API" submenu under Stories (Books).
 */
function ameristory_register_auto_api_menu() {
	add_submenu_page(
		'edit.php?post_type=story',
		__( 'Auto Publish API', 'ameristory' ),
		__( 'Auto Publish API', 'ameristory' ),
		'manage_options',
		'ameristory-auto-api',
		'ameristory_render_auto_api_admin_page'
	);
}
add_action( 'admin_menu', 'ameristory_register_auto_api_menu' );

/**
 * Render the WP Admin page displaying the API endpoint and API Key.
 */
function ameristory_render_auto_api_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';
	if ( isset( $_POST['ameristory_api_action'] ) && check_admin_referer( 'ameristory_auto_api_settings', 'ameristory_api_nonce' ) ) {
		$action = sanitize_key( wp_unslash( $_POST['ameristory_api_action'] ) );
		if ( 'save_settings' === $action ) {
			$enabled = isset( $_POST['ameristory_auto_api_enabled'] ) ? '1' : '0';
			update_option( 'ameristory_auto_api_enabled', $enabled, false );
			if ( ! empty( $_POST['ameristory_auto_api_key'] ) ) {
				update_option( 'ameristory_auto_api_key', sanitize_text_field( wp_unslash( $_POST['ameristory_auto_api_key'] ) ), false );
			}
			$notice = __( 'API settings saved.', 'ameristory' );
		} elseif ( 'regenerate_key' === $action ) {
			try {
				$new_key = 'as_' . bin2hex( random_bytes( 20 ) );
			} catch ( Exception $e ) {
				$new_key = 'as_' . wp_generate_password( 32, false, false );
			}
			update_option( 'ameristory_auto_api_key', $new_key, false );
			$notice = __( 'New API Key generated.', 'ameristory' );
		}
	}

	$api_key     = (string) get_option( 'ameristory_auto_api_key', '' );
	$api_enabled = '1' === (string) get_option( 'ameristory_auto_api_enabled', '1' );
	$publish_url = rest_url( 'story-auto/v1/publish' );
	$health_url  = rest_url( 'story-auto/v1/health' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AmeriStory — Auto Publish API', 'ameristory' ); ?></h1>
		<p><?php esc_html_e( 'Use these credentials in Fanpage Story Studio (Windows App) to publish full stories + chapters and receive link_chap_2 automatically.', 'ameristory' ); ?></p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<div class="card" style="max-width:820px;padding:20px;margin-top:16px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Connection Details', 'ameristory' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Site Base URL', 'ameristory' ); ?></th>
					<td><code><?php echo esc_html( home_url( '/' ) ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Publish Endpoint', 'ameristory' ); ?></th>
					<td><code><?php echo esc_html( $publish_url ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Health Check Endpoint', 'ameristory' ); ?></th>
					<td><code><?php echo esc_html( $health_url ); ?></code></td>
				</tr>
			</table>

			<form method="post" style="margin-top:12px;">
				<?php wp_nonce_field( 'ameristory_auto_api_settings', 'ameristory_api_nonce' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable Auto Publish API', 'ameristory' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="ameristory_auto_api_enabled" value="1" <?php checked( $api_enabled ); ?> />
								<?php esc_html_e( 'Allow authenticated external requests to publish stories & chapters', 'ameristory' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ameristory_auto_api_key"><?php esc_html_e( 'X-API-Key', 'ameristory' ); ?></label></th>
						<td>
							<input type="text" id="ameristory_auto_api_key" name="ameristory_auto_api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text code" style="width:420px;" />
						</td>
					</tr>
				</table>
				<p class="submit" style="display:flex;gap:10px;">
					<button type="submit" name="ameristory_api_action" value="save_settings" class="button button-primary"><?php esc_html_e( 'Save Settings', 'ameristory' ); ?></button>
					<button type="submit" name="ameristory_api_action" value="regenerate_key" class="button"><?php esc_html_e( 'Regenerate API Key', 'ameristory' ); ?></button>
				</p>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Permission callback: requires either valid X-API-Key header or logged-in editor/admin.
 */
function ameristory_auto_api_permission_check( WP_REST_Request $request ) {
	if ( '1' !== (string) get_option( 'ameristory_auto_api_enabled', '1' ) ) {
		return new WP_Error(
			'ameristory_api_disabled',
			__( 'Auto Publish API is disabled in WordPress settings.', 'ameristory' ),
			array( 'status' => 403 )
		);
	}

	$provided_key = (string) $request->get_header( 'x_api_key' );
	if ( '' === $provided_key && $request->get_param( 'api_key' ) ) {
		$provided_key = (string) $request->get_param( 'api_key' );
	}
	$expected_key = (string) get_option( 'ameristory_auto_api_key', '' );

	if ( '' !== $provided_key && '' !== $expected_key && hash_equals( $expected_key, $provided_key ) ) {
		return true;
	}

	if ( current_user_can( 'edit_posts' ) ) {
		return true;
	}

	return new WP_Error(
		'ameristory_unauthorized',
		__( 'Invalid or missing X-API-Key.', 'ameristory' ),
		array( 'status' => 401 )
	);
}

/**
 * Resolve default author ID when request authenticates via X-API-Key.
 */
function ameristory_auto_api_resolve_author( $requested_author_id = 0 ) {
	$requested_author_id = absint( $requested_author_id );
	if ( $requested_author_id && get_user_by( 'id', $requested_author_id ) ) {
		return $requested_author_id;
	}
	$current_id = get_current_user_id();
	if ( $current_id ) {
		return $current_id;
	}
	$admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => array( 'ID' ),
		)
	);
	if ( ! empty( $admins ) ) {
		return (int) $admins[0]->ID;
	}
	return 1;
}

/**
 * Register REST routes under /wp-json/story-auto/v1/.
 */
function ameristory_register_auto_publish_rest_routes() {
	register_rest_route(
		'story-auto/v1',
		'/health',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ameristory_auto_api_health',
			'permission_callback' => 'ameristory_auto_api_permission_check',
		)
	);

	register_rest_route(
		'story-auto/v1',
		'/publish',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ameristory_auto_api_publish',
			'permission_callback' => 'ameristory_auto_api_permission_check',
		)
	);

	register_rest_route(
		'story-auto/v1',
		'/cleanup-covers',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ameristory_auto_api_cleanup_covers',
			'permission_callback' => 'ameristory_auto_api_permission_check',
		)
	);
}
add_action( 'rest_api_init', 'ameristory_register_auto_publish_rest_routes' );

/**
 * REST API handler to run story cleanup and cover updates remotely.
 */
function ameristory_auto_api_cleanup_covers( WP_REST_Request $request ) {
	$params        = $request->get_json_params() ?: $request->get_body_params();
	$delete_marked = isset( $params['delete_marked'] ) ? (bool) $params['delete_marked'] : true;
	$delete_test   = isset( $params['delete_test'] ) ? (bool) $params['delete_test'] : false;
	$apply_covers  = isset( $params['apply_covers'] ) ? (bool) $params['apply_covers'] : true;

	$report = function_exists( 'ameristory_run_cleanup_and_covers' )
		? ameristory_run_cleanup_and_covers( $delete_marked, $delete_test, $apply_covers )
		: 'Cleanup handler unavailable.';

	return rest_ensure_response(
		array(
			'success' => true,
			'message' => $report,
		)
	);
}

/**
 * Health check handler.
 */
function ameristory_auto_api_health() {
	$genres = get_terms(
		array(
			'taxonomy'   => 'story_genre',
			'hide_empty' => false,
		)
	);
	$genre_names = array();
	if ( ! is_wp_error( $genres ) ) {
		foreach ( $genres as $g ) {
			$genre_names[] = array(
				'id'   => (int) $g->term_id,
				'name' => $g->name,
				'slug' => $g->slug,
			);
		}
	}

	$counts = wp_count_posts( 'story' );
	return rest_ensure_response(
		array(
			'success'       => true,
			'site_name'     => get_bloginfo( 'name' ),
			'site_url'      => home_url( '/' ),
			'theme'         => wp_get_theme()->get_stylesheet(),
			'stories_count' => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'genres'        => $genre_names,
		)
	);
}

/**
 * Resolve or create taxonomy terms for a story.
 */
function ameristory_auto_api_assign_terms( $post_id, $items, $taxonomy ) {
	if ( empty( $items ) || ! is_array( $items ) ) {
		return;
	}
	$term_ids = array();
	foreach ( $items as $item ) {
		$name = sanitize_text_field( (string) $item );
		if ( '' === $name ) {
			continue;
		}
		$existing = term_exists( $name, $taxonomy );
		if ( ! $existing ) {
			$existing = wp_insert_term( $name, $taxonomy );
		}
		if ( ! is_wp_error( $existing ) && isset( $existing['term_id'] ) ) {
			$term_ids[] = (int) $existing['term_id'];
		}
	}
	if ( ! empty( $term_ids ) ) {
		wp_set_object_terms( $post_id, $term_ids, $taxonomy, false );
	}
}

/**
 * Publish a complete story and all chapters, returning `link_chap_2`.
 */
function ameristory_auto_api_publish( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( empty( $params ) || ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}

	$chapters_input = isset( $params['chapters'] ) && is_array( $params['chapters'] ) ? $params['chapters'] : array();
	if ( empty( $chapters_input ) ) {
		return new WP_REST_Response(
			array(
				'success'     => false,
				'link_chap_2' => null,
				'error'       => 'Missing or empty `chapters` array.',
			),
			400
		);
	}

	$allowed_statuses = array( 'publish', 'draft', 'pending', 'future' );
	$post_status      = isset( $params['status'] ) ? sanitize_key( (string) $params['status'] ) : 'publish';
	if ( ! in_array( $post_status, $allowed_statuses, true ) ) {
		$post_status = 'publish';
	}

	$author_id = ameristory_auto_api_resolve_author( isset( $params['author_id'] ) ? $params['author_id'] : 0 );
	$story_id  = isset( $params['story_id'] ) ? absint( $params['story_id'] ) : 0;

	if ( $story_id ) {
		$existing_story = get_post( $story_id );
		if ( ! $existing_story || 'story' !== $existing_story->post_type ) {
			return new WP_REST_Response(
				array(
					'success'     => false,
					'link_chap_2' => null,
					'error'       => 'Provided story_id does not exist or is not a `story` post.',
				),
				404
			);
		}
	} else {
		$story_title = isset( $params['story_title'] ) ? sanitize_text_field( (string) $params['story_title'] ) : '';
		if ( '' === $story_title ) {
			return new WP_REST_Response(
				array(
					'success'     => false,
					'link_chap_2' => null,
					'error'       => 'Missing `story_title` for new story.',
				),
				400
			);
		}

		$story_slug = isset( $params['story_slug'] ) ? sanitize_title( (string) $params['story_slug'] ) : '';
		$summary    = isset( $params['summary'] ) ? wp_kses_post( (string) $params['summary'] ) : '';
		$pen_name   = isset( $params['pen_name'] ) ? sanitize_text_field( (string) $params['pen_name'] ) : '';
		$tagline    = isset( $params['tagline'] ) ? sanitize_text_field( (string) $params['tagline'] ) : '';

		$story_meta = array(
			'_story_status'     => 'ongoing',
			'_story_rating'     => 'teen',
			'_story_updated_at' => current_time( 'timestamp' ),
		);
		if ( '' !== $pen_name ) {
			$story_meta['_story_pen_name'] = $pen_name;
		}
		if ( '' !== $tagline ) {
			$story_meta['_story_tagline'] = $tagline;
		}
		if ( ! empty( $params['story_status'] ) ) {
			$st = sanitize_key( (string) $params['story_status'] );
			if ( in_array( $st, array( 'ongoing', 'completed', 'hiatus', 'coming_soon' ), true ) ) {
				$story_meta['_story_status'] = $st;
			}
		}
		if ( ! empty( $params['rating'] ) ) {
			$rt = sanitize_key( (string) $params['rating'] );
			if ( in_array( $rt, array( 'everyone', 'teen', 'mature' ), true ) ) {
				$story_meta['_story_rating'] = $rt;
			}
		}
		if ( ! empty( $params['source_page_name'] ) ) {
			$story_meta['_source_page_name'] = sanitize_text_field( (string) $params['source_page_name'] );
		}

		$story_args = array(
			'post_type'    => 'story',
			'post_title'   => $story_title,
			'post_content' => $summary,
			'post_excerpt' => wp_strip_all_tags( $summary ),
			'post_status'  => $post_status,
			'post_author'  => $author_id,
			'meta_input'   => $story_meta,
		);
		if ( '' !== $story_slug ) {
			$story_args['post_name'] = $story_slug;
		}

		$story_id = wp_insert_post( $story_args, true );
		if ( is_wp_error( $story_id ) ) {
			return new WP_REST_Response(
				array(
					'success'     => false,
					'link_chap_2' => null,
					'error'       => $story_id->get_error_message(),
				),
				500
			);
		}

		if ( ! empty( $params['categories'] ) || '' !== $story_title ) {
			$raw_cats     = ! empty( $params['categories'] ) ? (array) $params['categories'] : array();
			$classify_src = $story_title . ' ' . wp_strip_all_tags( $summary ) . ' ' . implode( ' ', $raw_cats );
			$focus_cats   = function_exists( 'ameristory_classify_story_genre_names' )
				? ameristory_classify_story_genre_names( $classify_src )
				: $raw_cats;
			ameristory_auto_api_assign_terms( $story_id, $focus_cats, 'story_genre' );
		}
		if ( ! empty( $params['tags'] ) ) {
			ameristory_auto_api_assign_terms( $story_id, $params['tags'], 'story_tag' );
		}
	}

	// Attach Book Cover image as Featured Image if provided.
	if ( ! empty( $params['cover_image_base64'] ) ) {
		$raw_b64 = (string) $params['cover_image_base64'];
		if ( false !== strpos( $raw_b64, ',' ) ) {
			$parts   = explode( ',', $raw_b64, 2 );
			$raw_b64 = $parts[1];
		}
		$decoded = base64_decode( $raw_b64, true );
		if ( false !== $decoded && strlen( $decoded ) > 100 ) {
			$filename = ! empty( $params['cover_image_filename'] )
				? sanitize_file_name( (string) $params['cover_image_filename'] )
				: ( 'story-cover-' . $story_id . '.png' );
			$upload = wp_upload_bits( $filename, null, $decoded );
			if ( empty( $upload['error'] ) && ! empty( $upload['file'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$wp_filetype = wp_check_filetype( $upload['file'], null );
				$attach_id   = wp_insert_attachment(
					array(
						'post_mime_type' => $wp_filetype['type'] ?: 'image/png',
						'post_title'     => get_the_title( $story_id ) . ' Cover',
						'post_content'   => '',
						'post_status'    => 'inherit',
					),
					$upload['file'],
					$story_id
				);
				if ( $attach_id && ! is_wp_error( $attach_id ) ) {
					$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
					wp_update_attachment_metadata( $attach_id, $attach_data );
					set_post_thumbnail( $story_id, $attach_id );
				}
			}
		}
	}

	// Create all chapters linked to $story_id.
	$created_chapters = array();
	$next_num         = ameristory_get_next_chapter_number( $story_id );
	$parent_slug      = sanitize_title( (string) get_post_field( 'post_name', $story_id ) );

	foreach ( $chapters_input as $idx => $ch ) {
		if ( ! is_array( $ch ) ) {
			continue;
		}
		$ch_num = isset( $ch['chapter_number'] ) && '' !== (string) $ch['chapter_number']
			? (float) $ch['chapter_number']
			: ( $next_num + $idx );
		$clean_num = ( floor( $ch_num ) == $ch_num ) ? (int) $ch_num : round( $ch_num, 1 );

		$ch_title   = isset( $ch['title'] ) ? sanitize_text_field( (string) $ch['title'] ) : sprintf( 'Chapter %s', $clean_num );
		$ch_content = isset( $ch['content'] ) ? wp_kses_post( (string) $ch['content'] ) : '';
		$ch_status  = isset( $ch['status'] ) ? sanitize_key( (string) $ch['status'] ) : $post_status;
		if ( ! in_array( $ch_status, $allowed_statuses, true ) ) {
			$ch_status = $post_status;
		}

		$ch_meta = array(
			'_story_id'       => $story_id,
			'_chapter_number' => $clean_num,
			'_word_count'     => ameristory_count_words( $ch_content ),
		);
		if ( ! empty( $ch['volume_name'] ) ) {
			$ch_meta['_volume_name'] = sanitize_text_field( (string) $ch['volume_name'] );
		}
		if ( ! empty( $ch['note_top'] ) ) {
			$ch_meta['_author_note_top'] = wp_kses_post( (string) $ch['note_top'] );
		}
		if ( ! empty( $ch['note_bottom'] ) ) {
			$ch_meta['_author_note_bottom'] = wp_kses_post( (string) $ch['note_bottom'] );
		}

		$ch_args = array(
			'post_type'    => 'chapter',
			'post_title'   => $ch_title,
			'post_content' => $ch_content,
			'post_status'  => $ch_status,
			'post_author'  => $author_id,
			'meta_input'   => $ch_meta,
		);
		$ch_base_slug = ! empty( $ch['slug'] ) ? sanitize_title( (string) $ch['slug'] ) : ( 'chapter-' . $clean_num );
		if ( '' !== $parent_slug && 0 !== strpos( $ch_base_slug, $parent_slug ) ) {
			$ch_args['post_name'] = $parent_slug . '-' . $ch_base_slug;
		} else {
			$ch_args['post_name'] = $ch_base_slug;
		}

		$ch_id = wp_insert_post( $ch_args, true );

		if ( is_wp_error( $ch_id ) ) {
			return new WP_REST_Response(
				array(
					'success'     => false,
					'story_id'    => $story_id,
					'link_chap_2' => null,
					'error'       => $ch_id->get_error_message(),
				),
				500
			);
		}

		$created_chapters[] = array(
			'chapter_number' => $clean_num,
			'post_id'        => (int) $ch_id,
			'title'          => $ch_title,
			'url'            => get_permalink( $ch_id ),
		);
	}

	ameristory_recalculate_story_aggregates( $story_id );

	$target_chap_num = isset( $params['target_link_chapter'] ) ? (float) $params['target_link_chapter'] : 2;
	$target_url      = null;

	foreach ( $created_chapters as $item ) {
		if ( (float) $item['chapter_number'] === $target_chap_num ) {
			$target_url = $item['url'];
			break;
		}
	}
	if ( ! $target_url && count( $created_chapters ) >= 2 ) {
		$target_url = $created_chapters[1]['url'];
	}
	if ( ! $target_url && ! empty( $created_chapters ) ) {
		$target_url = $created_chapters[0]['url'];
	}

	return rest_ensure_response(
		array(
			'success'               => true,
			'story_id'              => (int) $story_id,
			'story_url'             => get_permalink( $story_id ),
			'cover_image_url'       => get_the_post_thumbnail_url( $story_id, 'full' ) ?: null,
			'target_chapter_number' => $target_chap_num,
			'link_chap_2'           => $target_url,
			'target_chapter_url'    => $target_url,
			'chapters'              => $created_chapters,
			'error'                 => null,
		)
	);
}
