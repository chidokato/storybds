<?php
/**
 * Custom Post Types, Taxonomies, and Editorial Meta Boxes for AmeriStory.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Story & Chapter Post Types and Genre / Trope Taxonomies.
 */
function ameristory_register_content_types() {
	// 1. Genre Taxonomy
	register_taxonomy(
		'story_genre',
		array( 'story' ),
		array(
			'labels'            => array(
				'name'              => __( 'Genres', 'ameristory' ),
				'singular_name'     => __( 'Genre', 'ameristory' ),
				'search_items'      => __( 'Search Genres', 'ameristory' ),
				'all_items'         => __( 'All Genres', 'ameristory' ),
				'edit_item'         => __( 'Edit Genre', 'ameristory' ),
				'update_item'       => __( 'Update Genre', 'ameristory' ),
				'add_new_item'      => __( 'Add New Genre', 'ameristory' ),
				'new_item_name'     => __( 'New Genre Name', 'ameristory' ),
				'menu_name'         => __( 'Genres', 'ameristory' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'genre', 'with_front' => false ),
		)
	);

	// 2. Tropes & Tags Taxonomy (US fiction readers search heavily by trope)
	register_taxonomy(
		'story_tag',
		array( 'story' ),
		array(
			'labels'            => array(
				'name'          => __( 'Tropes & Tags', 'ameristory' ),
				'singular_name' => __( 'Trope / Tag', 'ameristory' ),
				'search_items'  => __( 'Search Tropes', 'ameristory' ),
				'all_items'     => __( 'All Tropes', 'ameristory' ),
				'add_new_item'  => __( 'Add New Trope', 'ameristory' ),
				'menu_name'     => __( 'Tropes & Tags', 'ameristory' ),
			),
			'hierarchical'      => false,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'trope', 'with_front' => false ),
		)
	);

	// 3. Story (Book / Serialized Novel) Post Type
	register_post_type(
		'story',
		array(
			'labels'        => array(
				'name'               => __( 'Stories', 'ameristory' ),
				'singular_name'      => __( 'Story', 'ameristory' ),
				'menu_name'          => __( 'Stories (Books)', 'ameristory' ),
				'add_new'            => __( 'Add New Story', 'ameristory' ),
				'add_new_item'       => __( 'Create New Story', 'ameristory' ),
				'edit_item'          => __( 'Edit Story', 'ameristory' ),
				'new_item'           => __( 'New Story', 'ameristory' ),
				'view_item'          => __( 'View Story Page', 'ameristory' ),
				'search_items'       => __( 'Search Stories', 'ameristory' ),
				'not_found'          => __( 'No stories found.', 'ameristory' ),
				'featured_image'     => __( 'Book Cover (2:3 Ratio Recommended)', 'ameristory' ),
				'set_featured_image' => __( 'Set Book Cover', 'ameristory' ),
			),
			'public'        => true,
			'has_archive'   => 'stories',
			'menu_icon'     => 'dashicons-book-alt',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'comments' ),
			'show_in_rest'  => true,
			'rewrite'       => array( 'slug' => 'story', 'with_front' => false ),
		)
	);

	// 4. Chapter Post Type
	register_post_type(
		'chapter',
		array(
			'labels'        => array(
				'name'          => __( 'Chapters', 'ameristory' ),
				'singular_name' => __( 'Chapter', 'ameristory' ),
				'menu_name'     => __( 'Chapters', 'ameristory' ),
				'add_new'       => __( 'Write New Chapter', 'ameristory' ),
				'add_new_item'  => __( 'Write New Chapter', 'ameristory' ),
				'edit_item'     => __( 'Edit Chapter', 'ameristory' ),
				'new_item'      => __( 'New Chapter', 'ameristory' ),
				'view_item'     => __( 'Read Chapter', 'ameristory' ),
				'search_items'  => __( 'Search Chapters', 'ameristory' ),
				'not_found'     => __( 'No chapters published yet.', 'ameristory' ),
			),
			'public'        => true,
			'has_archive'   => false,
			'menu_icon'     => 'dashicons-media-text',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'author', 'comments' ),
			'show_in_rest'  => true,
			'rewrite'       => array( 'slug' => 'read', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'ameristory_register_content_types' );

/**
 * Return the two primary Genres currently developed on the site.
 *
 * @return array<string,array<string,string>>
 */
function ameristory_get_focus_genres() {
	return array(
		'family-drama'       => array(
			'name' => 'Family Drama',
			'desc' => 'Emotional family sagas, inheritance battles, hidden betrayals, and household justice.',
		),
		'us-veteran-stories' => array(
			'name' => 'US Veteran Stories',
			'desc' => 'Stories of American veterans, military homecomings, brotherhood, honor, and hard-won justice.',
		),
	);
}

/**
 * Classify a story into one of the two focus genres based on title, synopsis, or tags.
 *
 * @param string $text Combined story title, excerpt, synopsis, or raw categories.
 * @return string[]
 */
function ameristory_classify_story_genre_names( $text ) {
	if ( preg_match( '/\b(veteran|veterans|marine|marines|u\.s\.?\s*army|u\.s\.?\s*navy|air\s*force|soldier|soldiers|deployment|deployed|afghanistan|iraq|combat|military|platoon|sergeant|colonel|medal|purple\s*heart|bronze\s*star|va\s*hospital|service\s*member)\b/i', (string) $text ) ) {
		return array( 'US Veteran Stories' );
	}
	return array( 'Family Drama' );
}

/**
 * Seed the two active US Fiction Genres on theme setup.
 */
function ameristory_seed_default_genres() {
	foreach ( ameristory_get_focus_genres() as $slug => $item ) {
		if ( ! term_exists( $slug, 'story_genre' ) && ! term_exists( $item['name'], 'story_genre' ) ) {
			wp_insert_term(
				$item['name'],
				'story_genre',
				array(
					'slug'        => $slug,
					'description' => $item['desc'],
				)
			);
		}
	}
}

/**
 * One-time consolidation (v1.1.5): focus Genres strictly on Family Drama and US Veteran Stories,
 * automatically assign all existing stories, and remove old overlapping genre terms.
 */
function ameristory_migrate_focus_genres_v115() {
	if ( '1' === get_option( 'ameristory_genre_focus_v115' ) ) {
		return;
	}

	ameristory_seed_default_genres();

	$focus_terms = array();
	foreach ( ameristory_get_focus_genres() as $slug => $item ) {
		$term = get_term_by( 'slug', $slug, 'story_genre' );
		if ( ! $term ) {
			$term = get_term_by( 'name', $item['name'], 'story_genre' );
		}
		if ( $term && ! is_wp_error( $term ) ) {
			wp_update_term(
				(int) $term->term_id,
				'story_genre',
				array(
					'name'        => $item['name'],
					'slug'        => $slug,
					'description' => $item['desc'],
				)
			);
			$focus_terms[ $item['name'] ] = (int) $term->term_id;
		}
	}

	if ( count( $focus_terms ) < 2 ) {
		return;
	}

	$stories = get_posts(
		array(
			'post_type'      => 'story',
			'posts_per_page' => -1,
			'post_status'    => 'any',
		)
	);

	foreach ( $stories as $st ) {
		$text = $st->post_title . ' ' . $st->post_excerpt . ' ' . wp_strip_all_tags( $st->post_content );
		if ( function_exists( 'ameristory_get_first_chapter' ) ) {
			$ch1 = ameristory_get_first_chapter( $st->ID );
			if ( $ch1 ) {
				$text .= ' ' . wp_trim_words( wp_strip_all_tags( $ch1->post_content ), 220, '' );
			}
		}

		$picked_names = ameristory_classify_story_genre_names( $text );
		$term_ids     = array();
		foreach ( $picked_names as $g_name ) {
			if ( isset( $focus_terms[ $g_name ] ) ) {
				$term_ids[] = $focus_terms[ $g_name ];
			}
		}
		if ( ! empty( $term_ids ) ) {
			wp_set_object_terms( $st->ID, $term_ids, 'story_genre', false );
		}
	}

	$keep_ids  = array_values( $focus_terms );
	$all_terms = get_terms(
		array(
			'taxonomy'   => 'story_genre',
			'hide_empty' => false,
		)
	);
	if ( ! is_wp_error( $all_terms ) ) {
		foreach ( $all_terms as $old_term ) {
			if ( ! in_array( (int) $old_term->term_id, $keep_ids, true ) ) {
				wp_delete_term( (int) $old_term->term_id, 'story_genre' );
			}
		}
	}

	clean_term_cache( $keep_ids, 'story_genre' );
	update_option( 'ameristory_genre_focus_v115', '1', true );
}
add_action( 'init', 'ameristory_migrate_focus_genres_v115', 20 );

/**
 * Register Meta Boxes for Stories and Chapters.
 */
function ameristory_add_meta_boxes() {
	add_meta_box(
		'ameristory_story_details',
		__( 'Story Metadata & Publishing Settings', 'ameristory' ),
		'ameristory_render_story_meta_box',
		'story',
		'normal',
		'high'
	);

	add_meta_box(
		'ameristory_story_chapters_panel',
		__( 'Story Chapters & Quick Writer', 'ameristory' ),
		'ameristory_render_story_chapters_box',
		'story',
		'normal',
		'default'
	);

	add_meta_box(
		'ameristory_chapter_details',
		__( 'Chapter Belongs To & Author Notes', 'ameristory' ),
		'ameristory_render_chapter_meta_box',
		'chapter',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ameristory_add_meta_boxes' );

/**
 * Render Story Metadata Meta Box.
 */
function ameristory_render_story_meta_box( $post ) {
	wp_nonce_field( 'ameristory_save_story_meta', 'ameristory_story_nonce' );

	$pen_name = get_post_meta( $post->ID, '_story_pen_name', true );
	$tagline  = get_post_meta( $post->ID, '_story_tagline', true );
	$status   = get_post_meta( $post->ID, '_story_status', true ) ?: 'ongoing';
	$rating   = get_post_meta( $post->ID, '_story_rating', true ) ?: 'teen';
	$schedule = get_post_meta( $post->ID, '_story_schedule', true );
	$featured = get_post_meta( $post->ID, '_story_featured', true );
	?>
	<style>
		.ameristory-admin-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-top: 8px; }
		.ameristory-admin-field { display: flex; flex-direction: column; gap: 6px; }
		.ameristory-admin-field.full { grid-column: 1 / -1; }
		.ameristory-admin-field label { font-weight: 600; color: #1e293b; }
		.ameristory-admin-field input[type="text"],
		.ameristory-admin-field select,
		.ameristory-admin-field textarea { width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #cbd5e1; }
		.ameristory-admin-hint { font-size: 12px; color: #64748b; margin: 0; }
	</style>
	<div class="ameristory-admin-grid">
		<div class="ameristory-admin-field full">
			<label for="ameristory_tagline"><?php esc_html_e( 'One-Line Hook / Tagline (US Reader Pitch)', 'ameristory' ); ?></label>
			<input type="text" id="ameristory_tagline" name="story_tagline" value="<?php echo esc_attr( $tagline ); ?>" placeholder="e.g. A cutthroat Manhattan broker risks his empire on one impossible restoration—and the architect who hates him." />
			<p class="ameristory-admin-hint"><?php esc_html_e( 'Displayed prominently under the book title on the story page and homepage spotlight.', 'ameristory' ); ?></p>
		</div>

		<div class="ameristory-admin-field">
			<label for="ameristory_pen_name"><?php esc_html_e( 'Author / Pen Name', 'ameristory' ); ?></label>
			<input type="text" id="ameristory_pen_name" name="story_pen_name" value="<?php echo esc_attr( $pen_name ); ?>" placeholder="Leave blank to use your WordPress display name" />
		</div>

		<div class="ameristory-admin-field">
			<label for="ameristory_schedule"><?php esc_html_e( 'Release Schedule', 'ameristory' ); ?></label>
			<input type="text" id="ameristory_schedule" name="story_schedule" value="<?php echo esc_attr( $schedule ); ?>" placeholder="e.g. New chapters every Tuesday & Friday" />
		</div>

		<div class="ameristory-admin-field">
			<label for="ameristory_status"><?php esc_html_e( 'Publication Status', 'ameristory' ); ?></label>
			<select id="ameristory_status" name="story_status">
				<option value="ongoing" <?php selected( $status, 'ongoing' ); ?>><?php esc_html_e( 'Ongoing (Updating)', 'ameristory' ); ?></option>
				<option value="completed" <?php selected( $status, 'completed' ); ?>><?php esc_html_e( 'Completed (Full Novel)', 'ameristory' ); ?></option>
				<option value="hiatus" <?php selected( $status, 'hiatus' ); ?>><?php esc_html_e( 'On Hiatus', 'ameristory' ); ?></option>
				<option value="coming_soon" <?php selected( $status, 'coming_soon' ); ?>><?php esc_html_e( 'Coming Soon', 'ameristory' ); ?></option>
			</select>
		</div>

		<div class="ameristory-admin-field">
			<label for="ameristory_rating"><?php esc_html_e( 'Audience / Content Rating (US Standard)', 'ameristory' ); ?></label>
			<select id="ameristory_rating" name="story_rating">
				<option value="everyone" <?php selected( $rating, 'everyone' ); ?>><?php esc_html_e( 'Everyone (All Ages)', 'ameristory' ); ?></option>
				<option value="teen" <?php selected( $rating, 'teen' ); ?>><?php esc_html_e( 'Teen & Young Adult (13+)', 'ameristory' ); ?></option>
				<option value="mature" <?php selected( $rating, 'mature' ); ?>><?php esc_html_e( 'Mature / Adult Fiction (17+)', 'ameristory' ); ?></option>
			</select>
		</div>

		<div class="ameristory-admin-field full" style="margin-top:4px;">
			<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
				<input type="checkbox" name="story_featured" value="1" <?php checked( $featured, '1' ); ?> />
				<span><?php esc_html_e( 'Feature this story in the Homepage Hero Spotlight', 'ameristory' ); ?></span>
			</label>
		</div>
	</div>
	<?php
}

/**
 * Render Quick Chapters Manager inside the Story Edit Screen.
 */
function ameristory_render_story_chapters_box( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p style="color:#64748b;">' . esc_html__( 'Save or publish this story first, then you can add chapters right from here.', 'ameristory' ) . '</p>';
		return;
	}

	$chapters = get_posts(
		array(
			'post_type'      => 'chapter',
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft', 'future' ),
			'meta_key'       => '_chapter_number',
			'orderby'        => array(
				'meta_value_num' => 'ASC',
				'date'           => 'ASC',
			),
			'meta_query'     => array(
				array(
					'key'   => '_story_id',
					'value' => $post->ID,
				),
			),
		)
	);

	$next_num = 1;
	if ( ! empty( $chapters ) ) {
		$last     = end( $chapters );
		$last_num = (float) get_post_meta( $last->ID, '_chapter_number', true );
		$next_num = floor( $last_num ) + 1;
	}

	$add_url = admin_url( 'post-new.php?post_type=chapter&story_id=' . intval( $post->ID ) . '&chapter_num=' . intval( $next_num ) );
	?>
	<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
		<strong><?php echo esc_html( sprintf( __( 'Total Chapters: %d', 'ameristory' ), count( $chapters ) ) ); ?></strong>
		<a href="<?php echo esc_url( $add_url ); ?>" class="button button-primary">
			<?php echo esc_html( sprintf( __( '+ Write Chapter %d', 'ameristory' ), $next_num ) ); ?>
		</a>
	</div>
	<?php if ( empty( $chapters ) ) : ?>
		<p style="color:#64748b;margin:0;"><?php esc_html_e( 'No chapters yet. Click the button above to write Chapter 1!', 'ameristory' ); ?></p>
	<?php else : ?>
		<table class="widefat striped" style="border-radius:6px;overflow:hidden;">
			<thead>
				<tr>
					<th style="width:90px;"><?php esc_html_e( 'Chapter #', 'ameristory' ); ?></th>
					<th><?php esc_html_e( 'Title', 'ameristory' ); ?></th>
					<th style="width:110px;"><?php esc_html_e( 'Words', 'ameristory' ); ?></th>
					<th style="width:100px;"><?php esc_html_e( 'Status', 'ameristory' ); ?></th>
					<th style="width:140px;"><?php esc_html_e( 'Actions', 'ameristory' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $chapters as $ch ) :
					$ch_num = get_post_meta( $ch->ID, '_chapter_number', true );
					$words  = (int) get_post_meta( $ch->ID, '_word_count', true );
				?>
					<tr>
						<td><strong>#<?php echo esc_html( $ch_num ); ?></strong></td>
						<td>
							<a href="<?php echo esc_url( get_edit_post_link( $ch->ID ) ); ?>">
								<strong><?php echo esc_html( $ch->post_title ); ?></strong>
							</a>
						</td>
						<td><?php echo esc_html( number_format( $words ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $ch->post_status ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( get_edit_post_link( $ch->ID ) ); ?>"><?php esc_html_e( 'Edit', 'ameristory' ); ?></a>
							|
							<a href="<?php echo esc_url( get_permalink( $ch->ID ) ); ?>" target="_blank"><?php esc_html_e( 'Read', 'ameristory' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif;
}

/**
 * Render Chapter Details Meta Box.
 */
function ameristory_render_chapter_meta_box( $post ) {
	wp_nonce_field( 'ameristory_save_chapter_meta', 'ameristory_chapter_nonce' );

	$story_id = (int) get_post_meta( $post->ID, '_story_id', true );
	if ( ! $story_id && isset( $_GET['story_id'] ) ) {
		$story_id = absint( $_GET['story_id'] );
	}

	$chapter_number = get_post_meta( $post->ID, '_chapter_number', true );
	if ( '' === $chapter_number && isset( $_GET['chapter_num'] ) ) {
		$chapter_number = sanitize_text_field( wp_unslash( $_GET['chapter_num'] ) );
	} elseif ( '' === $chapter_number && $story_id ) {
		$chapter_number = ameristory_get_next_chapter_number( $story_id );
	} elseif ( '' === $chapter_number ) {
		$chapter_number = '1';
	}

	$volume_name = get_post_meta( $post->ID, '_volume_name', true );
	$note_top    = get_post_meta( $post->ID, '_author_note_top', true );
	$note_bottom = get_post_meta( $post->ID, '_author_note_bottom', true );

	$stories = get_posts(
		array(
			'post_type'      => 'story',
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	?>
	<style>
		.ameristory-ch-grid { display: grid; grid-template-columns: 2fr 1fr 1.5fr; gap: 16px; margin-top: 8px; }
		.ameristory-ch-field { display: flex; flex-direction: column; gap: 6px; }
		.ameristory-ch-field.full { grid-column: 1 / -1; }
		.ameristory-ch-field label { font-weight: 600; color: #1e293b; }
		.ameristory-ch-field input, .ameristory-ch-field select, .ameristory-ch-field textarea {
			width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #cbd5e1;
		}
	</style>
	<div class="ameristory-ch-grid">
		<div class="ameristory-ch-field">
			<label for="ameristory_story_id"><?php esc_html_e( 'Select Story (Book)', 'ameristory' ); ?> *</label>
			<select id="ameristory_story_id" name="chapter_story_id" required>
				<option value=""><?php esc_html_e( '— Choose a Story —', 'ameristory' ); ?></option>
				<?php foreach ( $stories as $st ) : ?>
					<option value="<?php echo esc_attr( $st->ID ); ?>" <?php selected( $story_id, $st->ID ); ?>>
						<?php echo esc_html( $st->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="ameristory-ch-field">
			<label for="ameristory_chapter_number"><?php esc_html_e( 'Chapter Number', 'ameristory' ); ?> *</label>
			<input type="number" step="0.1" min="0" id="ameristory_chapter_number" name="chapter_number" value="<?php echo esc_attr( $chapter_number ); ?>" required />
		</div>

		<div class="ameristory-ch-field">
			<label for="ameristory_volume_name"><?php esc_html_e( 'Book / Act Label (Optional)', 'ameristory' ); ?></label>
			<input type="text" id="ameristory_volume_name" name="chapter_volume_name" value="<?php echo esc_attr( $volume_name ); ?>" placeholder="e.g. Act I: The Pitch" />
		</div>

		<div class="ameristory-ch-field full">
			<label for="ameristory_note_top"><?php esc_html_e( "Author's Note — Before Chapter (Optional)", 'ameristory' ); ?></label>
			<textarea id="ameristory_note_top" name="chapter_note_top" rows="2" placeholder="Optional greeting, content warning, or recap before the chapter begins..."><?php echo esc_textarea( $note_top ); ?></textarea>
		</div>

		<div class="ameristory-ch-field full">
			<label for="ameristory_note_bottom"><?php esc_html_e( "Author's Note — End of Chapter (Optional)", 'ameristory' ); ?></label>
			<textarea id="ameristory_note_bottom" name="chapter_note_bottom" rows="2" placeholder="Thank readers for reading, tease the next chapter, or ask a question to spark comments!"><?php echo esc_textarea( $note_bottom ); ?></textarea>
		</div>
	</div>
	<?php
}

/**
 * Helper to compute the next chapter number for a story.
 */
function ameristory_get_next_chapter_number( $story_id ) {
	$existing = get_posts(
		array(
			'post_type'      => 'chapter',
			'posts_per_page' => 1,
			'post_status'    => array( 'publish', 'draft', 'future' ),
			'meta_key'       => '_chapter_number',
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
			'meta_query'     => array(
				array(
					'key'   => '_story_id',
					'value' => absint( $story_id ),
				),
			),
		)
	);

	if ( empty( $existing ) ) {
		return 1;
	}
	$last_num = (float) get_post_meta( $existing[0]->ID, '_chapter_number', true );
	return (int) floor( $last_num ) + 1;
}

/**
 * Save Story Metadata.
 */
function ameristory_save_story_meta( $post_id ) {
	if ( ! isset( $_POST['ameristory_story_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_story_nonce'] ) ), 'ameristory_save_story_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$fields = array(
		'story_pen_name' => '_story_pen_name',
		'story_tagline'  => '_story_tagline',
		'story_schedule' => '_story_schedule',
	);
	foreach ( $fields as $input => $meta_key ) {
		if ( isset( $_POST[ $input ] ) ) {
			update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
		}
	}

	$allowed_statuses = array( 'ongoing', 'completed', 'hiatus', 'coming_soon' );
	if ( isset( $_POST['story_status'] ) ) {
		$status = sanitize_key( wp_unslash( $_POST['story_status'] ) );
		if ( in_array( $status, $allowed_statuses, true ) ) {
			update_post_meta( $post_id, '_story_status', $status );
		}
	}

	$allowed_ratings = array( 'everyone', 'teen', 'mature' );
	if ( isset( $_POST['story_rating'] ) ) {
		$rating = sanitize_key( wp_unslash( $_POST['story_rating'] ) );
		if ( in_array( $rating, $allowed_ratings, true ) ) {
			update_post_meta( $post_id, '_story_rating', $rating );
		}
	}

	$featured = isset( $_POST['story_featured'] ) ? '1' : '0';
	update_post_meta( $post_id, '_story_featured', $featured );

	// Ensure story has an initial _story_updated_at timestamp for sorting
	if ( ! get_post_meta( $post_id, '_story_updated_at', true ) ) {
		update_post_meta( $post_id, '_story_updated_at', current_time( 'timestamp' ) );
	}
}
add_action( 'save_post_story', 'ameristory_save_story_meta' );

/**
 * Count English words reliably from HTML chapter content.
 */
function ameristory_count_words( $html_content ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $html_content ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text ) {
		return 0;
	}
	return count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * Recalculate cached chapter count, word count, and updated timestamp on a parent Story.
 */
function ameristory_recalculate_story_aggregates( $story_id ) {
	$story_id = absint( $story_id );
	if ( ! $story_id ) {
		return;
	}

	$chapters = get_posts(
		array(
			'post_type'      => 'chapter',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				array(
					'key'   => '_story_id',
					'value' => $story_id,
				),
			),
		)
	);

	$total_words = 0;
	$latest_ts   = (int) get_post_time( 'U', false, $story_id );

	foreach ( $chapters as $ch ) {
		$total_words += (int) get_post_meta( $ch->ID, '_word_count', true );
		$ch_ts        = (int) get_post_time( 'U', false, $ch->ID );
		if ( $ch_ts > $latest_ts ) {
			$latest_ts = $ch_ts;
		}
	}

	update_post_meta( $story_id, '_story_chapter_count', count( $chapters ) );
	update_post_meta( $story_id, '_story_total_words', $total_words );
	update_post_meta( $story_id, '_story_updated_at', $latest_ts );
}

/**
 * Save Chapter Metadata & update parent Story aggregates.
 */
function ameristory_save_chapter_meta( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	$old_story_id = (int) get_post_meta( $post_id, '_story_id', true );
	$new_story_id = $old_story_id;

	if ( isset( $_POST['ameristory_chapter_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_chapter_nonce'] ) ), 'ameristory_save_chapter_meta' ) && current_user_can( 'edit_post', $post_id ) ) {
		if ( isset( $_POST['chapter_story_id'] ) ) {
			$new_story_id = absint( $_POST['chapter_story_id'] );
			update_post_meta( $post_id, '_story_id', $new_story_id );
		}

		if ( isset( $_POST['chapter_number'] ) ) {
			$num = (float) sanitize_text_field( wp_unslash( $_POST['chapter_number'] ) );
			// Store clean integer if no decimal part
			$clean_num = ( floor( $num ) == $num ) ? (int) $num : round( $num, 1 );
			update_post_meta( $post_id, '_chapter_number', $clean_num );
		}

		if ( isset( $_POST['chapter_volume_name'] ) ) {
			update_post_meta( $post_id, '_volume_name', sanitize_text_field( wp_unslash( $_POST['chapter_volume_name'] ) ) );
		}

		if ( isset( $_POST['chapter_note_top'] ) ) {
			update_post_meta( $post_id, '_author_note_top', wp_kses_post( wp_unslash( $_POST['chapter_note_top'] ) ) );
		}

		if ( isset( $_POST['chapter_note_bottom'] ) ) {
			update_post_meta( $post_id, '_author_note_bottom', wp_kses_post( wp_unslash( $_POST['chapter_note_bottom'] ) ) );
		}
	}

	// Always compute accurate word count from chapter content
	$words = ameristory_count_words( $post->post_content );
	update_post_meta( $post_id, '_word_count', $words );

	if ( $new_story_id ) {
		ameristory_recalculate_story_aggregates( $new_story_id );
	}
	if ( $old_story_id && $old_story_id !== $new_story_id ) {
		ameristory_recalculate_story_aggregates( $old_story_id );
	}
}
add_action( 'save_post_chapter', 'ameristory_save_chapter_meta', 10, 2 );

/**
 * Recalculate parent story stats when a chapter is trashed or deleted.
 */
function ameristory_on_chapter_status_change( $new_status, $old_status, $post ) {
	if ( 'chapter' !== $post->post_type || $new_status === $old_status ) {
		return;
	}
	$story_id = (int) get_post_meta( $post->ID, '_story_id', true );
	if ( $story_id ) {
		ameristory_recalculate_story_aggregates( $story_id );
	}
}
add_action( 'transition_post_status', 'ameristory_on_chapter_status_change', 10, 3 );

/**
 * Helpful Admin Columns for Stories & Chapters lists.
 */
function ameristory_story_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['story_status']   = __( 'Status', 'ameristory' );
			$new['story_chapters'] = __( 'Chapters', 'ameristory' );
			$new['story_words']    = __( 'Total Words', 'ameristory' );
			$new['story_add_ch']   = __( 'Quick Action', 'ameristory' );
		}
	}
	return $new;
}
add_filter( 'manage_story_posts_columns', 'ameristory_story_admin_columns' );

function ameristory_story_admin_column_content( $column, $post_id ) {
	if ( 'story_status' === $column ) {
		$status = get_post_meta( $post_id, '_story_status', true ) ?: 'ongoing';
		echo '<strong>' . esc_html( ucfirst( str_replace( '_', ' ', $status ) ) ) . '</strong>';
	} elseif ( 'story_chapters' === $column ) {
		echo esc_html( (int) get_post_meta( $post_id, '_story_chapter_count', true ) );
	} elseif ( 'story_words' === $column ) {
		echo esc_html( number_format( (int) get_post_meta( $post_id, '_story_total_words', true ) ) );
	} elseif ( 'story_add_ch' === $column ) {
		$next = ameristory_get_next_chapter_number( $post_id );
		$url  = admin_url( 'post-new.php?post_type=chapter&story_id=' . intval( $post_id ) . '&chapter_num=' . intval( $next ) );
		echo '<a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html( sprintf( '+ Ch. %d', $next ) ) . '</a>';
	}
}
add_action( 'manage_story_posts_custom_column', 'ameristory_story_admin_column_content', 10, 2 );

function ameristory_chapter_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$new['title']          = $label;
			$new['parent_story']   = __( 'Story (Book)', 'ameristory' );
			$new['chapter_number'] = __( 'Ch. #', 'ameristory' );
			$new['word_count']     = __( 'Words', 'ameristory' );
		} else {
			$new[ $key ] = $label;
		}
	}
	return $new;
}
add_filter( 'manage_chapter_posts_columns', 'ameristory_chapter_admin_columns' );

function ameristory_chapter_admin_column_content( $column, $post_id ) {
	if ( 'parent_story' === $column ) {
		$story_id = (int) get_post_meta( $post_id, '_story_id', true );
		if ( $story_id && get_post( $story_id ) ) {
			echo '<a href="' . esc_url( get_edit_post_link( $story_id ) ) . '"><strong>' . esc_html( get_the_title( $story_id ) ) . '</strong></a>';
		} else {
			echo '<span style="color:#dc2626;">' . esc_html__( 'Unassigned', 'ameristory' ) . '</span>';
		}
	} elseif ( 'chapter_number' === $column ) {
		echo '<strong>#' . esc_html( get_post_meta( $post_id, '_chapter_number', true ) ) . '</strong>';
	} elseif ( 'word_count' === $column ) {
		echo esc_html( number_format( (int) get_post_meta( $post_id, '_word_count', true ) ) );
	}
}
add_action( 'manage_chapter_posts_custom_column', 'ameristory_chapter_admin_column_content', 10, 2 );
