<?php
/**
 * Template Name: Writer Studio
 *
 * Distraction-Free Front-End Author Studio for creating Stories & publishing Chapters.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$stories = array();
if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
	$stories = get_posts(
		array(
			'post_type'      => 'story',
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

$active_tab        = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ( empty( $stories ) ? 'story' : 'chapter' );
$selected_story_id = isset( $_GET['story_id'] ) ? absint( $_GET['story_id'] ) : ( ! empty( $stories ) ? $stories[0]->ID : 0 );
$default_ch_num    = $selected_story_id ? ameristory_get_next_chapter_number( $selected_story_id ) : 1;
$genres            = get_terms( array( 'taxonomy' => 'story_genre', 'hide_empty' => false ) );
?>

<div class="writer-studio">
	<header class="catalog-header">
		<h1 class="catalog-header__title"><?php esc_html_e( 'Writer Studio', 'ameristory' ); ?></h1>
		<p class="catalog-header__subtitle"><?php esc_html_e( 'Draft and publish serialized chapters or launch a new book.', 'ameristory' ); ?></p>
	</header>

	<?php if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) : ?>
		<div class="empty-card">
			<h3><?php esc_html_e( 'Author Sign-In Required', 'ameristory' ); ?></h3>
			<p><?php esc_html_e( 'Sign in with your author or administrator account to publish stories and chapters.', 'ameristory' ); ?></p>
			<a href="<?php echo esc_url( wp_login_url( home_url( '/write/' ) ) ); ?>" class="btn btn--primary btn--lg">
				<?php esc_html_e( 'Sign In to Writer Studio', 'ameristory' ); ?>
			</a>
		</div>
	<?php else : ?>

		<?php if ( isset( $_GET['created'] ) ) : ?>
			<div class="continue-strip__card" style="margin-bottom:20px;">
				<strong><?php esc_html_e( '✓ Your new book is live! Write Chapter 1 below to kick off the story.', 'ameristory' ); ?></strong>
			</div>
		<?php elseif ( isset( $_GET['draft_saved'] ) ) : ?>
			<div class="continue-strip__card" style="margin-bottom:20px;">
				<strong><?php esc_html_e( '✓ Draft saved! You can continue editing it anytime in WordPress Admin → Chapters.', 'ameristory' ); ?></strong>
			</div>
		<?php endif; ?>

		<div class="writer-tabs">
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'chapter', home_url( '/write/' ) ) ); ?>" class="btn <?php echo 'chapter' === $active_tab ? 'btn--primary' : 'btn--subtle'; ?>">
				<?php esc_html_e( 'Write New Chapter', 'ameristory' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'story', home_url( '/write/' ) ) ); ?>" class="btn <?php echo 'story' === $active_tab ? 'btn--primary' : 'btn--subtle'; ?>">
				<?php esc_html_e( '+ Create New Story (Book)', 'ameristory' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=story' ) ); ?>" class="btn btn--ghost" style="margin-left:auto;">
				<?php esc_html_e( 'Manage All in WP Admin →', 'ameristory' ); ?>
			</a>
		</div>

		<?php if ( 'chapter' === $active_tab && ! empty( $stories ) ) : ?>
			<form method="post" class="writer-card">
				<?php wp_nonce_field( 'ameristory_frontend_writer', 'ameristory_writer_nonce' ); ?>
				<input type="hidden" name="ameristory_writer_action" value="create_chapter" />

				<div class="writer-grid">
					<div class="writer-field">
						<label for="writer-story-select"><?php esc_html_e( 'Story (Book)', 'ameristory' ); ?> *</label>
						<select id="writer-story-select" name="chapter_story_id" required>
							<?php foreach ( $stories as $st ) :
								$next_n = ameristory_get_next_chapter_number( $st->ID );
							?>
								<option value="<?php echo esc_attr( $st->ID ); ?>" data-next-chapter="<?php echo esc_attr( $next_n ); ?>" <?php selected( $selected_story_id, $st->ID ); ?>>
									<?php echo esc_html( $st->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="writer-field">
						<label for="writer-chapter-num"><?php esc_html_e( 'Chapter Number', 'ameristory' ); ?> *</label>
						<input type="number" step="0.1" min="0" id="writer-chapter-num" name="chapter_number" value="<?php echo esc_attr( $default_ch_num ); ?>" required />
					</div>

					<div class="writer-field">
						<label for="writer-chapter-title"><?php esc_html_e( 'Chapter Title', 'ameristory' ); ?> *</label>
						<input type="text" id="writer-chapter-title" name="chapter_title" required placeholder="e.g. Chapter 1: The Midnight Closing" />
					</div>

					<div class="writer-field">
						<label for="writer-chapter-vol"><?php esc_html_e( 'Act / Book Label (Optional)', 'ameristory' ); ?></label>
						<input type="text" id="writer-chapter-vol" name="chapter_volume" placeholder="e.g. Act I: Manhattan Winter" />
					</div>

					<div class="writer-field writer-field--full">
						<label for="writer-chapter-content"><?php esc_html_e( 'Chapter Manuscript', 'ameristory' ); ?> *</label>
						<textarea id="writer-chapter-content" name="chapter_content" class="writer-manuscript" required placeholder="Begin your chapter here... Separate paragraphs with a blank line for clean e-book formatting."></textarea>
					</div>

					<div class="writer-field writer-field--full">
						<label for="writer-note-bottom"><?php esc_html_e( "Author's Note at End of Chapter (Optional)", 'ameristory' ); ?></label>
						<textarea id="writer-note-bottom" name="chapter_note_bottom" rows="2" placeholder="Thank readers, drop a teaser for next week, or ask a question!"></textarea>
					</div>
				</div>

				<div class="writer-statusbar">
					<span id="writer-live-wordcount" style="font-size:13.5px;font-weight:600;color:var(--ink-muted);">0 words · ~1 min read</span>
					<div style="display:flex;gap:10px;">
						<button type="submit" name="publish_mode" value="draft" class="btn btn--outline">
							<?php esc_html_e( 'Save Draft', 'ameristory' ); ?>
						</button>
						<button type="submit" name="publish_mode" value="publish" class="btn btn--primary btn--lg">
							<?php esc_html_e( 'Publish Chapter →', 'ameristory' ); ?>
						</button>
					</div>
				</div>
			</form>
		<?php else : ?>
			<form method="post" enctype="multipart/form-data" class="writer-card">
				<?php wp_nonce_field( 'ameristory_frontend_writer', 'ameristory_writer_nonce' ); ?>
				<input type="hidden" name="ameristory_writer_action" value="create_story" />

				<div class="writer-grid">
					<div class="writer-field writer-field--full">
						<label for="new-story-title"><?php esc_html_e( 'Book / Story Title', 'ameristory' ); ?> *</label>
						<input type="text" id="new-story-title" name="story_title" required placeholder="e.g. Keys to Fifth Avenue" />
					</div>

					<div class="writer-field">
						<label for="new-story-pen"><?php esc_html_e( 'Author Pen Name', 'ameristory' ); ?></label>
						<input type="text" id="new-story-pen" name="story_pen_name" placeholder="e.g. J.M. Sterling" />
					</div>

					<div class="writer-field">
						<label for="new-story-genre"><?php esc_html_e( 'Primary Genre', 'ameristory' ); ?></label>
						<select id="new-story-genre" name="story_genre">
							<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) ) : ?>
								<?php foreach ( $genres as $g ) : ?>
									<option value="<?php echo esc_attr( $g->term_id ); ?>"><?php echo esc_html( $g->name ); ?></option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</div>

					<div class="writer-field writer-field--full">
						<label for="new-story-tagline"><?php esc_html_e( 'One-Line Hook / Pitch', 'ameristory' ); ?> *</label>
						<input type="text" id="new-story-tagline" name="story_tagline" required placeholder="A sharp, compelling one-sentence hook that makes US readers click Start Reading..." />
					</div>

					<div class="writer-field">
						<label for="new-story-status"><?php esc_html_e( 'Story Status', 'ameristory' ); ?></label>
						<select id="new-story-status" name="story_status">
							<option value="ongoing"><?php esc_html_e( 'Ongoing (Serialized)', 'ameristory' ); ?></option>
							<option value="completed"><?php esc_html_e( 'Completed', 'ameristory' ); ?></option>
							<option value="coming_soon"><?php esc_html_e( 'Coming Soon', 'ameristory' ); ?></option>
						</select>
					</div>

					<div class="writer-field">
						<label for="new-story-rating"><?php esc_html_e( 'Target Audience Rating', 'ameristory' ); ?></label>
						<select id="new-story-rating" name="story_rating">
							<option value="teen"><?php esc_html_e( 'Teen & Young Adult (13+)', 'ameristory' ); ?></option>
							<option value="mature"><?php esc_html_e( 'Mature / Adult Fiction (17+)', 'ameristory' ); ?></option>
							<option value="everyone"><?php esc_html_e( 'Everyone (All Ages)', 'ameristory' ); ?></option>
						</select>
					</div>

					<div class="writer-field">
						<label for="new-story-schedule"><?php esc_html_e( 'Update Schedule', 'ameristory' ); ?></label>
						<input type="text" id="new-story-schedule" name="story_schedule" placeholder="e.g. New chapters every Tuesday & Friday" />
					</div>

					<div class="writer-field">
						<label for="new-story-cover"><?php esc_html_e( 'Book Cover Image (Optional — 2:3 Ratio)', 'ameristory' ); ?></label>
						<input type="file" id="new-story-cover" name="story_cover" accept="image/*" />
					</div>

					<div class="writer-field writer-field--full">
						<label for="new-story-tropes"><?php esc_html_e( 'Tropes & Tags (comma-separated)', 'ameristory' ); ?></label>
						<input type="text" id="new-story-tropes" name="story_tropes" placeholder="e.g. Slow Burn, High Stakes, Manhattan, Found Family, Plot Twist" />
					</div>

					<div class="writer-field writer-field--full">
						<label for="new-story-synopsis"><?php esc_html_e( 'Full Back-Cover Synopsis / Blurb', 'ameristory' ); ?> *</label>
						<textarea id="new-story-synopsis" name="story_synopsis" rows="6" required placeholder="Introduce your protagonist, the stakes, and the central conflict..."></textarea>
					</div>
				</div>

				<div class="writer-statusbar">
					<span style="font-size:13px;color:var(--ink-muted);"><?php esc_html_e( 'No cover yet? AmeriStory automatically generates a hardcover jacket for you.', 'ameristory' ); ?></span>
					<button type="submit" name="publish_mode" value="publish" class="btn btn--primary btn--lg">
						<?php esc_html_e( 'Create Story & Write Chapter 1 →', 'ameristory' ); ?>
					</button>
				</div>
			</form>
		<?php endif; ?>

	<?php endif; ?>
</div>

<?php
get_footer();
