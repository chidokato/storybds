<?php
/**
 * Front-End Writer Studio & One-Click US Sample Stories Seeder.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle Front-End Writer Studio Form Submissions (/write/).
 */
function ameristory_handle_frontend_writer() {
	if ( empty( $_POST['ameristory_writer_action'] ) ) {
		return;
	}

	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You must be signed in as an author to publish.', 'ameristory' ) );
	}

	if ( ! isset( $_POST['ameristory_writer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_writer_nonce'] ) ), 'ameristory_frontend_writer' ) ) {
		wp_die( esc_html__( 'Security verification failed. Please reload and try again.', 'ameristory' ) );
	}

	$action      = sanitize_key( wp_unslash( $_POST['ameristory_writer_action'] ) );
	$save_status = ( isset( $_POST['publish_mode'] ) && 'draft' === $_POST['publish_mode'] ) ? 'draft' : 'publish';

	if ( 'create_story' === $action ) {
		$title    = isset( $_POST['story_title'] ) ? sanitize_text_field( wp_unslash( $_POST['story_title'] ) ) : '';
		$synopsis = isset( $_POST['story_synopsis'] ) ? wp_kses_post( wp_unslash( $_POST['story_synopsis'] ) ) : '';
		$tagline  = isset( $_POST['story_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['story_tagline'] ) ) : '';
		$pen_name = isset( $_POST['story_pen_name'] ) ? sanitize_text_field( wp_unslash( $_POST['story_pen_name'] ) ) : '';
		$schedule = isset( $_POST['story_schedule'] ) ? sanitize_text_field( wp_unslash( $_POST['story_schedule'] ) ) : '';
		$status   = isset( $_POST['story_status'] ) ? sanitize_key( wp_unslash( $_POST['story_status'] ) ) : 'ongoing';
		$rating   = isset( $_POST['story_rating'] ) ? sanitize_key( wp_unslash( $_POST['story_rating'] ) ) : 'teen';
		$genre_id = isset( $_POST['story_genre'] ) ? absint( $_POST['story_genre'] ) : 0;
		$tropes   = isset( $_POST['story_tropes'] ) ? sanitize_text_field( wp_unslash( $_POST['story_tropes'] ) ) : '';

		if ( '' === $title ) {
			return;
		}

		$story_id = wp_insert_post(
			array(
				'post_type'    => 'story',
				'post_title'   => $title,
				'post_content' => $synopsis,
				'post_excerpt' => $tagline,
				'post_status'  => $save_status,
				'post_author'  => get_current_user_id(),
			)
		);

		if ( $story_id && ! is_wp_error( $story_id ) ) {
			update_post_meta( $story_id, '_story_tagline', $tagline );
			update_post_meta( $story_id, '_story_pen_name', $pen_name );
			update_post_meta( $story_id, '_story_schedule', $schedule );
			update_post_meta( $story_id, '_story_status', in_array( $status, array( 'ongoing', 'completed', 'hiatus', 'coming_soon' ), true ) ? $status : 'ongoing' );
			update_post_meta( $story_id, '_story_rating', in_array( $rating, array( 'everyone', 'teen', 'mature' ), true ) ? $rating : 'teen' );
			update_post_meta( $story_id, '_story_updated_at', current_time( 'timestamp' ) );

			if ( $genre_id ) {
				wp_set_object_terms( $story_id, array( $genre_id ), 'story_genre' );
			}
			if ( '' !== $tropes ) {
				wp_set_object_terms( $story_id, array_map( 'trim', explode( ',', $tropes ) ), 'story_tag' );
			}

			// Optional Cover Upload
			if ( ! empty( $_FILES['story_cover']['name'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				$attach_id = media_handle_upload( 'story_cover', $story_id );
				if ( ! is_wp_error( $attach_id ) ) {
					set_post_thumbnail( $story_id, $attach_id );
				}
			}

			wp_safe_redirect( add_query_arg( array( 'tab' => 'chapter', 'story_id' => $story_id, 'created' => '1' ), home_url( '/write/' ) ) );
			exit;
		}
	} elseif ( 'create_chapter' === $action ) {
		$story_id    = isset( $_POST['chapter_story_id'] ) ? absint( $_POST['chapter_story_id'] ) : 0;
		$ch_number   = isset( $_POST['chapter_number'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['chapter_number'] ) ) : 1;
		$ch_title    = isset( $_POST['chapter_title'] ) ? sanitize_text_field( wp_unslash( $_POST['chapter_title'] ) ) : '';
		$ch_volume   = isset( $_POST['chapter_volume'] ) ? sanitize_text_field( wp_unslash( $_POST['chapter_volume'] ) ) : '';
		$raw_content = isset( $_POST['chapter_content'] ) ? wp_kses_post( wp_unslash( $_POST['chapter_content'] ) ) : '';
		$note_bottom = isset( $_POST['chapter_note_bottom'] ) ? wp_kses_post( wp_unslash( $_POST['chapter_note_bottom'] ) ) : '';

		if ( ! $story_id || '' === $ch_title ) {
			return;
		}

		// Convert plain-text double line breaks into clean HTML paragraphs if needed
		$formatted_content = ( false === strpos( $raw_content, '<p>' ) ) ? wpautop( $raw_content ) : $raw_content;

		$chapter_id = wp_insert_post(
			array(
				'post_type'    => 'chapter',
				'post_title'   => $ch_title,
				'post_content' => $formatted_content,
				'post_status'  => $save_status,
				'post_author'  => get_current_user_id(),
			)
		);

		if ( $chapter_id && ! is_wp_error( $chapter_id ) ) {
			$clean_num = ( floor( $ch_number ) == $ch_number ) ? (int) $ch_number : round( $ch_number, 1 );
			update_post_meta( $chapter_id, '_story_id', $story_id );
			update_post_meta( $chapter_id, '_chapter_number', $clean_num );
			update_post_meta( $chapter_id, '_volume_name', $ch_volume );
			update_post_meta( $chapter_id, '_author_note_bottom', $note_bottom );
			update_post_meta( $chapter_id, '_word_count', ameristory_count_words( $formatted_content ) );

			ameristory_recalculate_story_aggregates( $story_id );

			if ( 'publish' === $save_status ) {
				wp_safe_redirect( get_permalink( $chapter_id ) );
			} else {
				wp_safe_redirect( add_query_arg( array( 'story_id' => $story_id, 'draft_saved' => '1' ), home_url( '/write/' ) ) );
			}
			exit;
		}
	}
}
add_action( 'template_redirect', 'ameristory_handle_frontend_writer' );

/**
 * Add "Story Studio Setup" under Appearance in WP Admin for 1-Click Sample Content.
 */
function ameristory_register_setup_menu() {
	add_theme_page(
		__( 'AmeriStory Setup & Demo Content', 'ameristory' ),
		__( 'AmeriStory Setup', 'ameristory' ),
		'manage_options',
		'ameristory-setup',
		'ameristory_render_setup_page'
	);
}
add_action( 'admin_menu', 'ameristory_register_setup_menu' );

/**
 * Render Admin Setup & Sample Data Page.
 */
function ameristory_render_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';
	if ( isset( $_POST['ameristory_demo_action'], $_POST['ameristory_setup_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_setup_nonce'] ) ), 'ameristory_demo_setup' ) ) {
		$act = sanitize_key( wp_unslash( $_POST['ameristory_demo_action'] ) );
		if ( 'seed' === $act ) {
			$count  = ameristory_seed_demo_stories();
			$notice = sprintf( 'Imported %d US sample stories with readable multi-chapter previews! Visit your homepage to experience the reader.', $count );
		} elseif ( 'remove' === $act ) {
			$removed = ameristory_remove_demo_stories();
			$notice  = sprintf( 'Removed %d sample items cleanly.', $removed );
		}
	}

	if ( isset( $_POST['ameristory_resume_action'], $_POST['ameristory_resume_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_resume_nonce'] ) ), 'ameristory_resume_settings' ) ) {
		$mode = isset( $_POST['ameristory_resume_mode'] ) ? sanitize_key( wp_unslash( $_POST['ameristory_resume_mode'] ) ) : 'swap_hero';
		if ( in_array( $mode, array( 'swap_hero', 'auto_redirect', 'banner' ), true ) ) {
			update_option( 'ameristory_resume_mode', $mode );
			$notice = __( 'Returning reader cache behavior saved!', 'ameristory' );
		}
	}

	if ( isset( $_POST['ameristory_cleanup_action'], $_POST['ameristory_cleanup_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_cleanup_nonce'] ) ), 'ameristory_cleanup_covers' ) ) {
		$delete_marked = ! empty( $_POST['delete_marked_vn_story'] );
		$delete_test   = ! empty( $_POST['delete_vn_test_episodes'] );
		$apply_covers  = ! empty( $_POST['apply_new_covers'] );
		$report        = ameristory_run_cleanup_and_covers( $delete_marked, $delete_test, $apply_covers );
		$notice        = $report;
	}
	$resume_mode = get_option( 'ameristory_resume_mode', 'swap_hero' );
	?>
	<div class="wrap" style="max-width:780px;">
		<h1><?php esc_html_e( 'AmeriStory — US Fiction Platform Setup', 'ameristory' ); ?></h1>
		<p style="font-size:14px;color:#475569;">
			<?php esc_html_e( 'Your site is configured for serialized English fiction and novels tailored to US readers.', 'ameristory' ); ?>
		</p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $notice ); ?></strong></p></div>
		<?php endif; ?>

		<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:24px;margin-top:20px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Quick Links', 'ameristory' ); ?></h2>
			<p style="display:flex;gap:10px;flex-wrap:wrap;">
				<a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View Live Storefront', 'ameristory' ); ?></a>
				<a class="button" href="<?php echo esc_url( home_url( '/write/' ) ); ?>" target="_blank"><?php esc_html_e( 'Open Front-End Writer Studio', 'ameristory' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=story' ) ); ?>"><?php esc_html_e( '+ Create New Story in Admin', 'ameristory' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=chapter' ) ); ?>"><?php esc_html_e( '+ Write New Chapter in Admin', 'ameristory' ); ?></a>
			</p>
		</div>

		<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:24px;margin-top:20px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Story Cleanup & Bespoke 2:3 Cover Replacer', 'ameristory' ); ?></h2>
			<p style="color:#475569;">
				<?php esc_html_e( 'Remove the marked story and replace all generic/bordered covers with custom 800×1200 (2:3) cinematic covers tailored to each story:', 'ameristory' ); ?>
			</p>
			<div style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:14px 0 18px;">
				<?php
				$cover_previews = ameristory_get_bundled_cover_map();
				foreach ( $cover_previews as $cp ) :
					$thumb_url = get_template_directory_uri() . '/assets/covers/' . $cp['file'];
				?>
					<div style="text-align:center;">
						<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $cp['title'] ); ?>" style="width:100%;aspect-ratio:2/3;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;" />
						<div style="font-size:11.5px;font-weight:600;margin-top:5px;color:#1e293b;"><?php echo esc_html( $cp['title'] ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
			<form method="post">
				<?php wp_nonce_field( 'ameristory_cleanup_covers', 'ameristory_cleanup_nonce' ); ?>
				<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
					<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
						<input type="checkbox" name="delete_marked_vn_story" value="1" checked />
						<span><?php esc_html_e( 'Delete marked story: "Bí Mật Dưới Lớp Vữa Trắng" (and all its chapters)', 'ameristory' ); ?></span>
					</label>
					<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
						<input type="checkbox" name="apply_new_covers" value="1" checked />
						<span><?php esc_html_e( 'Replace 5 covers with the new 2:3 cinematic images above (The Forgotten Medal, The Golden Heirloom Betrayal, The Heirloom Betrayal, The Golden-Year Eviction, The Golden Trust Betrayal)', 'ameristory' ); ?></span>
					</label>
					<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
						<input type="checkbox" name="delete_vn_test_episodes" value="1" />
						<span><?php esc_html_e( 'Also remove old Vietnamese test episodes ("Bất Động Sản Sài Gòn – Giá Tốt...")', 'ameristory' ); ?></span>
					</label>
				</div>
				<button type="submit" name="ameristory_cleanup_action" value="apply" class="button button-primary">
					<?php esc_html_e( 'Apply Cleanup & Update All 5 Covers Now', 'ameristory' ); ?>
				</button>
			</form>
		</div>

		<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:24px;margin-top:20px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Returning Reader Cache (Per-Visitor Resume)', 'ameristory' ); ?></h2>
			<p style="color:#475569;">
				<?php esc_html_e( 'Each reader’s browser automatically remembers the exact story, chapter, and scroll position they left off (e.g. Reader 1 sees Story A Ch. 2; Reader 2 sees Story B Ch. 4). Choose what happens when a returning reader opens your homepage:', 'ameristory' ); ?>
			</p>
			<form method="post" style="margin-top:14px;">
				<?php wp_nonce_field( 'ameristory_resume_settings', 'ameristory_resume_nonce' ); ?>
				<div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;">
					<label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
						<input type="radio" name="ameristory_resume_mode" value="swap_hero" <?php checked( $resume_mode, 'swap_hero' ); ?> style="margin-top:3px;" />
						<span><strong><?php esc_html_e( 'Personalize Homepage Spotlight (Recommended):', 'ameristory' ); ?></strong> <?php esc_html_e( 'Automatically replace the main Hero book on the homepage with that reader’s last-read story and a "Continue Reading — Ch. X" button.', 'ameristory' ); ?></span>
					</label>
					<label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
						<input type="radio" name="ameristory_resume_mode" value="auto_redirect" <?php checked( $resume_mode, 'auto_redirect' ); ?> style="margin-top:3px;" />
						<span><strong><?php esc_html_e( 'Auto-Open Last Read Chapter:', 'ameristory' ); ?></strong> <?php esc_html_e( 'When a returning reader opens the homepage in a new session, jump straight to the exact chapter and paragraph they left off (clicking Home inside a chapter still lets them browse).', 'ameristory' ); ?></span>
					</label>
					<label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
						<input type="radio" name="ameristory_resume_mode" value="banner" <?php checked( $resume_mode, 'banner' ); ?> style="margin-top:3px;" />
						<span><strong><?php esc_html_e( 'Continue Reading Bar Only:', 'ameristory' ); ?></strong> <?php esc_html_e( 'Keep the Admin Featured Spotlight fixed and show a "Continue Reading" bar at the top of the page.', 'ameristory' ); ?></span>
					</label>
				</div>
				<button type="submit" name="ameristory_resume_action" value="save" class="button button-primary">
					<?php esc_html_e( 'Save Reader Cache Mode', 'ameristory' ); ?>
				</button>
			</form>
		</div>

		<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:24px;margin-top:20px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'One-Click US Sample Stories (Preview Layout)', 'ameristory' ); ?></h2>
			<p style="color:#475569;">
				<?php esc_html_e( 'Want to see how book covers, the Hero spotlight, genres, table of contents, and the Kindle-style reader look with real English prose? Import 4 sample US stories below. You can delete all sample stories anytime with one click.', 'ameristory' ); ?>
			</p>
			<form method="post" style="display:flex;gap:12px;margin-top:16px;">
				<?php wp_nonce_field( 'ameristory_demo_setup', 'ameristory_setup_nonce' ); ?>
				<button type="submit" name="ameristory_demo_action" value="seed" class="button button-primary">
					<?php esc_html_e( 'Import 4 US Sample Stories & Chapters', 'ameristory' ); ?>
				</button>
				<button type="submit" name="ameristory_demo_action" value="remove" class="button" onclick="return confirm('Remove all sample demo stories and their chapters? Your own stories will NOT be touched.');">
					<?php esc_html_e( 'Remove Sample Stories', 'ameristory' ); ?>
				</button>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Seed 4 Authentic US-Market Sample Stories & Chapters (tagged with _ameristory_demo = 1).
 */
function ameristory_seed_demo_stories() {
	ameristory_seed_default_genres();
	ameristory_ensure_utility_pages();

	$samples = array(
		array(
			'title'    => 'The Hudson Penthouse Clause',
			'pen_name' => 'Cole Vance',
			'genre'    => 'Drama & Real Estate',
			'tropes'   => array( 'High Stakes', 'Manhattan Elite', 'Rivals to Partners', 'Billionaire' ),
			'status'   => 'ongoing',
			'rating'   => 'mature',
			'featured' => '1',
			'schedule' => 'New chapters every Tuesday & Friday',
			'views'    => 18420,
			'tagline'  => 'In Manhattan luxury real estate, a handshake means nothing—and one historic penthouse holds a secret worth forty million dollars.',
			'synopsis' => "<p>Julian Mercer built his reputation closing impossible Tribeca listings before breakfast. When reclusive heiress Eleanor Vance offers him exclusive rights to the legendary Glass Crown Penthouse overlooking the Hudson, there is only one catch: he has ninety days to co-list it with Claire Sterling—the brilliant preservation architect who torpedoed his biggest development two years ago.</p><p>Behind the penthouse's sealed cedar library lies an unrecorded deed from 1929 that could upend three of New York's most powerful families. As winter storms roll off the river, Julian and Claire must decide who they trust more: the contracts on the table, or each other.</p>",
			'chapters' => array(
				array(
					'num'    => 1,
					'vol'    => 'Act I: Brick & Glass',
					'title'  => 'Chapter 1: Forty-Two Floors Above the River',
					'note'   => 'Welcome to The Hudson Penthouse Clause! Drop a comment below if you enjoy high-stakes New York drama.',
					'body'   => "<p>Rain slanted hard against the floor-to-ceiling glass of the forty-second floor, turning the Hudson River into a ribbon of hammered pewter. Julian Mercer stood two paces back from the window, hands in the pockets of a charcoal overcoat he hadn't bothered to unbutton, counting the seconds it took the private elevator behind him to chime.</p><p>In Manhattan real estate, silence had a price tag. Up here, at the crest of West Street, silence cost forty-two million dollars plus monthly common charges that could fund a small Midwestern school district.</p><p>The bronze doors parted with a whisper. Instead of the estate attorney Julian had been promised, out stepped a woman shaking rainwater from a structured camel trench coat, a rolled blueprint tube tucked beneath one arm.</p><p>\"You're seven minutes early, Mercer,\" Claire Sterling said without looking up from unbuckling her leather portfolio. \"Which means either the Holland Tunnel miraculously cleared, or you're nervous.\"</p><p>Julian felt the corner of his mouth twitch. Two years since the Chelsea Pier hearing, and she still knew exactly where to plant the knife. \"I don't get nervous, Claire. I get prepared. What are you doing on Eleanor Vance's private floor?\"</p><p>Claire finally met his eyes. Hers were the cool, steady gray of limestone before a storm. She set a thick cream envelope onto the travertine kitchen island between them and tapped the wax seal once. \"Same thing you are. Reading Clause Fourteen.\"</p>",
				),
				array(
					'num'    => 2,
					'vol'    => 'Act I: Brick & Glass',
					'title'  => 'Chapter 2: The 1929 Covenant',
					'note'   => 'Next chapter drops Friday—wait until you see what is hidden behind the North Wall.',
					'body'   => "<p>Julian broke the seal with his thumb and slid two pages of heavy cotton bond onto the stone counter. Halfway down the first page, the air in the penthouse seemed to thin.</p><p><em>Joint Exclusive Representation. Ninety calendar days. Zero structural alterations without unanimous sign-off.</em></p><p>\"She's testing us,\" Julian murmured, scanning the signature at the bottom. \"Eleanor turned down Sotheby's and Douglas Elliman last month. Why chain a closer and a Landmark Preservation hawk to the same listing?\"</p><p>\"Because she doesn't just want it sold,\" Claire said quietly. She walked past him toward the walnut paneling lining the fireplace and pressed two fingers against an almost invisible seam in the molding. With a dry click, a narrow pocket door recessed an inch into the wall. \"She wants to know what her grandfather bricked up before the crash of twenty-nine—and she knows you're the only broker in New York ruthless enough to keep the board out while I open it.\"</p><p>Cold draft spilled from the dark gap, carrying the scent of old cedar, river damp, and century-old ink. Julian looked from the hidden doorway back to Claire's calm, expectant face, and realized ninety days might not be nearly long enough.</p>",
				),
				array(
					'num'    => 3,
					'vol'    => 'Act I: Brick & Glass',
					'title'  => 'Chapter 3: Off-Market Offers',
					'note'   => 'Thanks for reading! Bookmark the story so your reading progress saves automatically.',
					'body'   => "<p>By nine o'clock that evening, word had already leaked down to Wall Street that the Vance estate had chosen representation—though nobody outside the forty-second floor knew Claire's name was on the second line of the contract.</p><p>Julian's phone buzzed three times before his car even reached Spring Street. The first text was from Marcus Hale, managing partner at a private equity fund that bought skyline trophies the way other men collected vintage watches: <em>Name the number before it hits MLS. Cash. Fourteen-day close.</em></p><p>Across the backseat of the black town car, Claire looked up from the yellowed ledger they had carried out of the cedar alcove in an archival sleeve. Streetlights flashed amber across her cheekbones. \"Let me guess,\" she said. \"Marcus Hale?\"</p><p>Julian raised an eyebrow. \"You read minds now, or just upside-down text messages?\"</p><p>\"Neither,\" Claire replied, turning the brittle 1929 ledger toward him and pointing at the very first signature inked at the top of the mortgage register. \"Marcus Hale's great-grandfather was the witness on the original deed. Which means Hale isn't trying to buy an apartment, Julian. He's trying to bury evidence.\"</p>",
				),
			),
		),
		array(
			'title'    => 'Pines of Blackwood Creek',
			'pen_name' => 'Hannah Caldwell',
			'genre'    => 'Thriller & Suspense',
			'tropes'   => array( 'Small Town Secrets', 'Cold Case', 'Pacific Northwest', 'Plot Twist' ),
			'status'   => 'ongoing',
			'rating'   => 'mature',
			'featured' => '0',
			'schedule' => 'Updated every Wednesday',
			'views'    => 14950,
			'tagline'  => 'Twenty years after the fog swallowed a logging town’s star quarterback, his rusted truck washes out of a dam that was never supposed to drain.',
			'synopsis' => "<p>Former Seattle investigative reporter Maya Lin returned to Blackwood Creek, Oregon, for one reason: pack up her late father's hardware store and leave before the November rains locked the valley in.</p><p>Then the county drained Mercer Reservoir—and pulled a 2004 Ford Ranger from forty feet of silt. Inside the glovebox, sealed in a waterproof fishing pouch, is a cassette tape with Maya's name written in her own father's handwriting.</p>",
			'chapters' => array(
				array(
					'num'   => 1,
					'vol'   => 'Part One: Low Water',
					'title' => 'Chapter 1: What the Silt Kept',
					'note'  => 'Settle in with a cup of coffee—welcome to rainy Oregon.',
					'body'  => "<p>In Blackwood Creek, people measured time by two things: the year the timber mill closed, and the Friday night Caleb Boone vanished after the homecoming game.</p><p>Maya stood on the gravel shoulder above Mercer Reservoir with her collar turned up against the drizzle, watching a yellow tow winch groan as it hauled twenty years of river mud into the pale October daylight. Every sheriff's deputy in the county was parked along the ridge, red cruiser lights pulsing faintly through the mist rising off the pines.</p><p>\"You shouldn't be up here, Maya,\" Sheriff Ortiz said, stepping beside her with two paper cups of diner coffee and handing one over. Steam curled between them. \"The Seattle Times badge doesn't work south of Portland anymore.\"</p><p>\"Good thing I'm just a hardware store owner today,\" Maya said, wrapping chilled fingers around the cup. Down on the cracked mudflat, the truck's rear bumper broke free of the water. Even beneath rust and algae, the faded blue bumper sticker was unmistakable. Her stomach dropped. That wasn't Caleb Boone's sticker—it was the inventory tag from Lin & Sons Hardware.</p>",
				),
				array(
					'num'   => 2,
					'vol'   => 'Part One: Low Water',
					'title' => 'Chapter 2: Side B of the Tape',
					'note'  => 'What do you think Maya’s father heard that night?',
					'body'  => "<p>Back in the apartment above the hardware store, Maya had to rummage through three cardboard boxes of vintage fishing tackle before she found an old Walkman that still spun when she slid two fresh AA batteries inside.</p><p>She didn't have the tape from the reservoir—that was locked in Sheriff Ortiz's evidence locker—but she had her father's ledger from October 2004. Turning to the second Friday of that month, she found a torn carbon-copy receipt stapled to the back cover: two spools of heavy steel cable, a padlock, and a blank Maxell 90-minute cassette, paid for in cash at 11:42 p.m., nearly two hours after closing time.</p><p>Beneath the total, her father had penciled three initials—and a locker number at the Greyhound terminal in Eugene that had never been closed.</p>",
				),
			),
		),
		array(
			'title'    => ' Porchlights in Savannah',
			'pen_name' => 'Elena Brooks',
			'genre'    => 'Contemporary Romance',
			'tropes'   => array( 'Slow Burn', 'Second Chance', 'Southern Charm', 'Found Family' ),
			'status'   => 'completed',
			'rating'   => 'teen',
			'featured' => '0',
			'schedule' => 'Completed Full Story',
			'views'    => 26300,
			'tagline'  => 'She inherited a crumbling Savannah bookshop with a leaking roof; the carpenter hired to fix it happens to be the boy she left at the train station eight summers ago.',
			'synopsis' => "<p>After burning out at a Chicago publishing house, Clara Bennett expects quiet evenings sorting first editions beneath Spanish moss in Savannah's historic district. She does not expect Luke Callahan—now broader-shouldered, quieter, and running the finest historic restoration crew on the Georgia coast—standing on her wraparound porch with a toolbox and an old grudge.</p>",
			'chapters' => array(
				array(
					'num'   => 1,
					'vol'   => 'Summer on Jones Street',
					'title' => 'Chapter 1: Magnolia & Sawdust',
					'note'  => 'A warm, completed Southern romance ready to binge!',
					'body'  => "<p>Savannah heat didn't arrive politely; it draped itself around your shoulders the second you stepped onto the brick sidewalk of Jones Street, thick with jasmine, salt air from the river, and the distant hum of cicadas in the live oaks.</p><p>Clara balanced a stack of water-stained poetry hardcovers against her hip and nudged the brass bell door of <em>The Paper Lantern</em> open with her boot—only to freeze halfway across the heart-pine threshold.</p><p>A ladder stood beneath the crooked skylight. Up on the third rung, bathed in dusty gold sunbeams and holding a carpenter's level, was a man in a faded coastal blue t-shirt she would have recognized in pitch darkness.</p><p>Luke lowered the level slowly. Eight years settled into the quiet space between the bookshelves. \"Roof flashing's shot on the east gable,\" he said, his low Georgia drawl steadier than her heartbeat. \"And hello to you too, Clara.\"</p>",
				),
				array(
					'num'   => 2,
					'vol'   => 'Summer on Jones Street',
					'title' => 'Chapter 2: Margin Notes',
					'note'  => 'Thank you for reading Porchlights in Savannah!',
					'body'  => "<p>By Thursday afternoon, an unspoken truce had formed over iced sweet tea and cedar shavings. Luke rebuilt the warped window seat facing the square while Clara cataloged her aunt's rare regional collection—until a slim clothbound volume of coastal maps slipped from the highest shelf and landed open at Luke's boots.</p><p>He bent to pick it up, then paused as a folded Amtrak ticket from August 2018 fluttered onto the floorboards—unused, punched for two seats to Chicago instead of one.</p><p>Clara looked down at the faded stub in his calloused palm, her breath catching. \"You came to the station?\"</p><p>\"Train pulled out four minutes early because of the coastal storm warning,\" Luke said softly, handing the ticket back without letting go right away. \"I stood on Platform Two in the rain for an hour thinking you'd changed your mind about us. Turns out we just missed each other by four minutes.\"</p>",
				),
			),
		),
		array(
			'title'    => 'Starlight Over Sector Nine',
			'pen_name' => 'Marcus Sterling',
			'genre'    => 'Sci-Fi & LitRPG',
			'tropes'   => array( 'Underdog Lead', 'Space Frontier', 'AI Companion', 'Progression' ),
			'status'   => 'ongoing',
			'rating'   => 'teen',
			'featured' => '0',
			'schedule' => 'Mon / Wed / Fri Updates',
			'views'    => 11800,
			'tagline'  => 'On the rust-belt orbital docks above Mars, a salvage diver boots up a derelict pre-war corvette—and wakes an Admiral’s tactical AI.',
			'synopsis' => "<p>Every scrapper in the Belt knows the rule: salvage the hull, sell the reactor, never plug into an unverified neural core. When nineteen-year-old Evan Cross finds an intact Concordat stealth ship drifting inside an ice asteroid, breaking that rule might be the only way to save Colony Nine from corporate blockade.</p>",
			'chapters' => array(
				array(
					'num'   => 1,
					'vol'   => 'Book I: Cold Ignition',
					'title' => 'Chapter 1: Ghost in the Ice',
					'note'  => 'For fans of classic space adventure and smart progression sci-fi!',
					'body'  => "<p>Frost spiderwebbed across Evan's visor as his plasma cutter hissed through the last titanium latch of the airlock. Outside the ice cavern, Mars hung low on the black horizon like a dull copper coin, wrapped in the navigation beacons of three corporate blockade cruisers.</p><p>\"Oxygen at twenty-two minutes, kid,\" crackled his uncle's voice over short-range comms. \"Grab the nav capacitors and get out before the patrol sweep hits our sector.\"</p><p>\"Copy,\" Evan whispered—except there weren't any standard capacitors behind the bulkhead. Inside the dark bridge sat a pristine obsidian command chair, untouched by vacuum for sixty years. The moment Evan's magnetized boot touched the deck plates, pale sapphire telemetry bloomed across the wraparound glass.</p><p><em>[ Hull Integrity: 94%. Unregistered Pilot Detected. State your fleet authorization—or a very convincing excuse. ]</em></p>",
				),
			),
		),
	);

	$created_count = 0;
	foreach ( $samples as $item ) {
		$title = trim( $item['title'] );
		// Skip if already seeded
		$exists = get_posts(
			array(
				'post_type'      => 'story',
				'title'          => $title,
				'posts_per_page' => 1,
				'post_status'    => 'any',
			)
		);
		if ( ! empty( $exists ) ) {
			continue;
		}

		$story_id = wp_insert_post(
			array(
				'post_type'    => 'story',
				'post_title'   => $title,
				'post_content' => $item['synopsis'],
				'post_excerpt' => $item['tagline'],
				'post_status'  => 'publish',
			)
		);

		if ( ! $story_id || is_wp_error( $story_id ) ) {
			continue;
		}

		update_post_meta( $story_id, '_ameristory_demo', '1' );
		update_post_meta( $story_id, '_story_pen_name', $item['pen_name'] );
		update_post_meta( $story_id, '_story_tagline', $item['tagline'] );
		update_post_meta( $story_id, '_story_status', $item['status'] );
		update_post_meta( $story_id, '_story_rating', $item['rating'] );
		update_post_meta( $story_id, '_story_featured', $item['featured'] );
		update_post_meta( $story_id, '_story_schedule', $item['schedule'] );
		update_post_meta( $story_id, '_story_views', (int) $item['views'] );

		$genre_term = get_term_by( 'name', $item['genre'], 'story_genre' );
		if ( $genre_term ) {
			wp_set_object_terms( $story_id, array( (int) $genre_term->term_id ), 'story_genre' );
		}
		if ( ! empty( $item['tropes'] ) ) {
			wp_set_object_terms( $story_id, $item['tropes'], 'story_tag' );
		}

		foreach ( $item['chapters'] as $ch ) {
			$ch_id = wp_insert_post(
				array(
					'post_type'    => 'chapter',
					'post_title'   => $ch['title'],
					'post_content' => $ch['body'],
					'post_status'  => 'publish',
				)
			);
			if ( $ch_id && ! is_wp_error( $ch_id ) ) {
				update_post_meta( $ch_id, '_ameristory_demo', '1' );
				update_post_meta( $ch_id, '_story_id', $story_id );
				update_post_meta( $ch_id, '_chapter_number', $ch['num'] );
				update_post_meta( $ch_id, '_volume_name', $ch['vol'] );
				update_post_meta( $ch_id, '_author_note_bottom', $ch['note'] );
				update_post_meta( $ch_id, '_word_count', ameristory_count_words( $ch['body'] ) );
			}
		}

		ameristory_recalculate_story_aggregates( $story_id );
		++$created_count;
	}

	return $created_count;
}

/**
 * Remove all demo stories & chapters tagged with _ameristory_demo = 1.
 */
function ameristory_remove_demo_stories() {
	$demo_posts = get_posts(
		array(
			'post_type'      => array( 'chapter', 'story' ),
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'meta_key'       => '_ameristory_demo',
			'meta_value'     => '1',
		)
	);

	$removed = 0;
	foreach ( $demo_posts as $p ) {
		wp_delete_post( $p->ID, true );
		++$removed;
	}
	return $removed;
}

/**
 * Mapping between live stories and bundled 800x1200 (2:3) custom covers.
 */
function ameristory_get_bundled_cover_map() {
	return array(
		array(
			'id'    => 103,
			'slug'  => 'the-forgotten-medal',
			'title' => 'The Forgotten Medal',
			'file'  => 'cover-103-forgotten-medal.webp',
		),
		array(
			'id'    => 97,
			'slug'  => 'the-golden-heirloom-betrayal',
			'title' => 'The Golden Heirloom Betrayal',
			'file'  => 'cover-97-golden-heirloom-betrayal.webp',
		),
		array(
			'id'    => 91,
			'slug'  => 'the-heirloom-betrayal',
			'title' => 'The Heirloom Betrayal',
			'file'  => 'cover-91-heirloom-betrayal.webp',
		),
		array(
			'id'    => 81,
			'slug'  => 'the-golden-year-eviction',
			'title' => 'The Golden-Year Eviction',
			'file'  => 'cover-81-golden-year-eviction.webp',
		),
		array(
			'id'    => 71,
			'slug'  => 'the-golden-trust-betrayal',
			'title' => 'The Golden Trust Betrayal',
			'file'  => 'cover-71-golden-trust-betrayal.webp',
		),
	);
}

/**
 * Delete a story along with all its linked chapters.
 */
function ameristory_delete_story_and_chapters( $story_id ) {
	$story_id = absint( $story_id );
	if ( ! $story_id ) {
		return 0;
	}
	$chapters = get_posts(
		array(
			'post_type'      => 'chapter',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'meta_query'     => array(
				array(
					'key'   => '_story_id',
					'value' => $story_id,
				),
			),
		)
	);
	$count = 0;
	foreach ( $chapters as $ch ) {
		wp_delete_post( $ch->ID, true );
		++$count;
	}
	wp_delete_post( $story_id, true );
	return $count + 1;
}

/**
 * Execute 1-click Story Cleanup & Cover Replacement in WP Admin.
 */
function ameristory_run_cleanup_and_covers( $delete_marked, $delete_test, $apply_covers ) {
	$messages = array();

	if ( $delete_marked ) {
		$targets = get_posts(
			array(
				'post_type'      => 'story',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'name'           => 'bi-mat-duoi-lop-vua-trang',
			)
		);
		if ( empty( $targets ) ) {
			$all_st = get_posts(
				array(
					'post_type'      => 'story',
					'posts_per_page' => -1,
					'post_status'    => 'any',
				)
			);
			foreach ( $all_st as $st ) {
				if ( false !== stripos( $st->post_title, 'Bí Mật Dưới Lớp Vữa Trắng' ) ) {
					$targets[] = $st;
				}
			}
		}
		$deleted_items = 0;
		foreach ( $targets as $t ) {
			$deleted_items += ameristory_delete_story_and_chapters( $t->ID );
		}
		$messages[] = $deleted_items > 0
			? sprintf( 'Deleted "Bí Mật Dưới Lớp Vữa Trắng" (%d posts/chapters removed).', $deleted_items )
			: '"Bí Mật Dưới Lớp Vữa Trắng" was already removed.';
	}

	if ( $delete_test ) {
		$all_st = get_posts(
			array(
				'post_type'      => 'story',
				'posts_per_page' => -1,
				'post_status'    => 'any',
			)
		);
		$vn_removed = 0;
		foreach ( $all_st as $st ) {
			if ( false !== stripos( $st->post_title, 'Bất Động Sản Sài Gòn' ) ) {
				$vn_removed += ameristory_delete_story_and_chapters( $st->ID );
			}
		}
		$messages[] = sprintf( 'Removed %d Vietnamese test posts/chapters.', $vn_removed );
	}

	if ( $apply_covers ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$upload_dir  = wp_upload_dir();
		wp_mkdir_p( $upload_dir['path'] );
		$updated_cnt = 0;

		foreach ( ameristory_get_bundled_cover_map() as $item ) {
			$src_file = get_template_directory() . '/assets/covers/' . $item['file'];
			if ( ! file_exists( $src_file ) ) {
				continue;
			}

			// Locate story by slug, exact title, or ID
			$story = null;
			$by_slug = get_posts(
				array(
					'post_type'      => 'story',
					'name'           => $item['slug'],
					'posts_per_page' => 1,
					'post_status'    => 'any',
				)
			);
			if ( ! empty( $by_slug ) ) {
				$story = $by_slug[0];
			} else {
				$by_id = get_post( $item['id'] );
				if ( $by_id && 'story' === $by_id->post_type && false !== stripos( $by_id->post_title, $item['title'] ) ) {
					$story = $by_id;
				}
			}

			if ( ! $story ) {
				continue;
			}

			$dest_name = wp_unique_filename( $upload_dir['path'], $item['file'] );
			$dest_path = trailingslashit( $upload_dir['path'] ) . $dest_name;
			if ( copy( $src_file, $dest_path ) ) {
				$attach_id = wp_insert_attachment(
					array(
						'guid'           => trailingslashit( $upload_dir['url'] ) . $dest_name,
						'post_mime_type' => 'image/webp',
						'post_title'     => $item['title'] . ' Cover',
						'post_content'   => '',
						'post_status'    => 'inherit',
					),
					$dest_path,
					$story->ID
				);
				if ( $attach_id && ! is_wp_error( $attach_id ) ) {
					$meta = wp_generate_attachment_metadata( $attach_id, $dest_path );
					wp_update_attachment_metadata( $attach_id, $meta );
					set_post_thumbnail( $story->ID, $attach_id );
					++$updated_cnt;
				}
			}
		}

		$messages[] = sprintf( 'Updated %d bespoke 2:3 book covers!', $updated_cnt );
	}

	return implode( ' ', $messages );
}
