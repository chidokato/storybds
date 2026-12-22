<?php
/**
 * Homepage Storefront Template (front-page.php).
 *
 * Designed for US fiction readers: Hero Spotlight, Continue Reading bar,
 * Genre quick-pills, Trending Book Shelf, Fresh Chapter Releases, and Completed Novels.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// 1. Find Hero Spotlight Story (explicitly featured first, else most recently updated story)
$featured_stories = get_posts(
	array(
		'post_type'      => 'story',
		'posts_per_page' => 1,
		'post_status'    => 'publish',
		'meta_query'     => array(
			array(
				'key'   => '_story_featured',
				'value' => '1',
			),
		),
	)
);

if ( empty( $featured_stories ) ) {
	$featured_stories = get_posts(
		array(
			'post_type'      => 'story',
			'posts_per_page' => 1,
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

$hero_story = ! empty( $featured_stories ) ? $featured_stories[0] : null;

// 2. Popular / Trending Stories
$popular_stories = get_posts(
	array(
		'post_type'      => 'story',
		'posts_per_page' => 8,
		'post_status'    => 'publish',
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

// 3. Recently Published Chapters (Live Serialized Feed)
$recent_chapters = get_posts(
	array(
		'post_type'      => 'chapter',
		'posts_per_page' => 8,
		'post_status'    => 'publish',
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

// 4. Completed Binge-Ready Novels
$completed_stories = get_posts(
	array(
		'post_type'      => 'story',
		'posts_per_page' => 4,
		'post_status'    => 'publish',
		'meta_query'     => array(
			array(
				'key'   => '_story_status',
				'value' => 'completed',
			),
		),
	)
);

$genres = get_terms(
	array(
		'taxonomy'   => 'story_genre',
		'hide_empty' => false,
		'number'     => 10,
	)
);
?>

<!-- Returning Reader "Continue Reading" Banner (populated via localStorage) -->
<section class="continue-strip container" id="home-continue-strip" hidden>
	<div class="continue-strip__card">
		<div class="continue-strip__info">
			<span class="continue-strip__eyebrow"><?php esc_html_e( 'Continue Reading', 'ameristory' ); ?></span>
			<strong class="continue-strip__title" id="continue-story-title"></strong>
			<span class="continue-strip__chapter" id="continue-chapter-title"></span>
		</div>
		<div class="continue-strip__actions">
			<a href="#" class="btn btn--primary btn--sm" id="continue-chapter-link"><?php esc_html_e( 'Pick Up Where You Left Off →', 'ameristory' ); ?></a>
		</div>
	</div>
</section>

<?php if ( $hero_story ) :
	$hero_id       = $hero_story->ID;
	$hero_author   = ameristory_get_story_author_name( $hero_id );
	$hero_status   = ameristory_get_story_status_info( $hero_id );
	$hero_rating   = ameristory_get_story_rating_label( $hero_id );
	$hero_chapters = (int) get_post_meta( $hero_id, '_story_chapter_count', true );
	$hero_words    = (int) get_post_meta( $hero_id, '_story_total_words', true );
	$hero_tagline  = get_post_meta( $hero_id, '_story_tagline', true );
	$hero_genres   = get_the_terms( $hero_id, 'story_genre' );
	$first_ch      = ameristory_get_first_chapter( $hero_id );
?>
<section class="hero-spotlight" id="hero-spotlight" data-default-story-id="<?php echo esc_attr( $hero_id ); ?>">
	<div class="container hero-spotlight__grid">
		<div class="hero-spotlight__cover-wrap" id="hero-cover-wrap">
			<a href="<?php echo esc_url( get_permalink( $hero_id ) ); ?>" class="hero-spotlight__cover-link" id="hero-cover-link">
				<?php ameristory_render_book_cover( $hero_id, 'hero' ); ?>
			</a>
		</div>

		<div class="hero-spotlight__content">
			<div class="hero-spotlight__badges" id="hero-badges">
				<span class="pill pill--accent" id="hero-primary-pill"><?php esc_html_e( 'Featured Spotlight', 'ameristory' ); ?></span>
				<span class="pill <?php echo esc_attr( $hero_status['class'] ); ?>" id="hero-status-pill"><?php echo esc_html( $hero_status['label'] ); ?></span>
				<span class="pill" id="hero-rating-pill"><?php echo esc_html( $hero_rating ); ?></span>
				<?php if ( ! empty( $hero_genres ) && ! is_wp_error( $hero_genres ) ) : ?>
					<a href="<?php echo esc_url( get_term_link( $hero_genres[0] ) ); ?>" class="pill pill--link" id="hero-genre-pill">
						<?php echo esc_html( $hero_genres[0]->name ); ?>
					</a>
				<?php endif; ?>
			</div>

			<h1 class="hero-spotlight__title">
				<a href="<?php echo esc_url( get_permalink( $hero_id ) ); ?>" id="hero-title-link"><?php echo esc_html( get_the_title( $hero_id ) ); ?></a>
			</h1>

			<p class="hero-spotlight__author" id="hero-author"><?php echo esc_html( 'By ' . $hero_author ); ?></p>

			<?php if ( $hero_tagline ) : ?>
				<p class="hero-spotlight__hook" id="hero-hook"><?php echo esc_html( $hero_tagline ); ?></p>
			<?php else : ?>
				<p class="hero-spotlight__hook" id="hero-hook"><?php echo esc_html( wp_trim_words( get_the_excerpt( $hero_id ), 32 ) ); ?></p>
			<?php endif; ?>

			<div class="hero-resume-progress" id="hero-resume-progress" hidden>
				<div class="hero-resume-progress__meta">
					<strong id="hero-resume-chapter-label"></strong>
					<span id="hero-resume-pct-label"></span>
				</div>
				<div class="hero-resume-progress__track"><span id="hero-resume-progress-bar"></span></div>
			</div>

			<div class="hero-spotlight__stats" id="hero-stats">
				<div>
					<strong><?php echo esc_html( number_format( $hero_chapters ) ); ?></strong>
					<span><?php echo esc_html( _n( 'Chapter', 'Chapters', $hero_chapters, 'ameristory' ) ); ?></span>
				</div>
				<div>
					<strong><?php echo esc_html( ameristory_format_compact_number( $hero_words ) ); ?></strong>
					<span><?php esc_html_e( 'Words', 'ameristory' ); ?></span>
				</div>
				<div>
					<strong><?php echo esc_html( ameristory_format_reading_time( $hero_words ) ); ?></strong>
					<span><?php esc_html_e( 'Length', 'ameristory' ); ?></span>
				</div>
			</div>

			<div class="hero-spotlight__actions">
				<?php if ( $first_ch ) : ?>
					<a href="<?php echo esc_url( get_permalink( $first_ch->ID ) ); ?>" class="btn btn--primary btn--lg" id="hero-start-btn">
						<?php esc_html_e( 'Start Reading — Ch. 1', 'ameristory' ); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( get_permalink( $hero_id ) ); ?>" class="btn btn--outline btn--lg" id="hero-details-btn">
					<?php esc_html_e( 'Book Details & Chapters', 'ameristory' ); ?>
				</a>
				<button type="button" class="btn btn--ghost btn--lg js-bookmark-story" id="hero-bookmark-btn"
					data-story-id="<?php echo esc_attr( $hero_id ); ?>"
					data-story-title="<?php echo esc_attr( get_the_title( $hero_id ) ); ?>"
					data-story-url="<?php echo esc_url( get_permalink( $hero_id ) ); ?>"
					data-story-author="<?php echo esc_attr( $hero_author ); ?>">
					<span class="bookmark-label"><?php esc_html_e( '+ Save to Library', 'ameristory' ); ?></span>
				</button>
			</div>
		</div>
	</div>
</section>
<?php else : ?>
<!-- Empty Storefront Welcome State (when 0 stories exist yet) -->
<section class="hero-empty container">
	<div class="hero-empty__box">
		<span class="pill pill--accent"><?php esc_html_e( 'Welcome to Your New Fiction Platform', 'ameristory' ); ?></span>
		<h1><?php esc_html_e( 'Ready for Your First American Bestseller', 'ameristory' ); ?></h1>
		<p><?php esc_html_e( 'Publish original serialized novels, dramas, and short fiction in a distraction-free Kindle-grade reading experience.', 'ameristory' ); ?></p>
		<div class="hero-empty__actions">
			<?php if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) : ?>
				<a href="<?php echo esc_url( home_url( '/write/' ) ); ?>" class="btn btn--primary btn--lg"><?php esc_html_e( 'Write Your First Story', 'ameristory' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'themes.php?page=ameristory-setup' ) ); ?>" class="btn btn--outline btn--lg"><?php esc_html_e( 'Import 4 US Sample Stories (1-Click)', 'ameristory' ); ?></a>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url( home_url( '/write/' ) ) ); ?>" class="btn btn--primary btn--lg"><?php esc_html_e( 'Author Sign In', 'ameristory' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) ) : ?>
<section class="genre-bar container" aria-label="<?php esc_attr_e( 'Browse by Genre', 'ameristory' ); ?>">
	<div class="genre-bar__scroll">
		<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="genre-pill is-active"><?php esc_html_e( 'All Genres', 'ameristory' ); ?></a>
		<?php foreach ( $genres as $g ) : ?>
			<a href="<?php echo esc_url( get_term_link( $g ) ); ?>" class="genre-pill">
				<?php echo esc_html( $g->name ); ?>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $popular_stories ) ) : ?>
<section class="section container">
	<div class="section__header">
		<div>
			<h2 class="section__title"><?php esc_html_e( 'Featured & Trending Stories', 'ameristory' ); ?></h2>
			<p class="section__subtitle"><?php esc_html_e( 'Handpicked serialized fiction & original novels.', 'ameristory' ); ?></p>
		</div>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="section__more">
			<?php esc_html_e( 'View All →', 'ameristory' ); ?>
		</a>
	</div>

	<div class="story-grid">
		<?php foreach ( $popular_stories as $st ) : ?>
			<?php ameristory_render_story_card( $st->ID ); ?>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $recent_chapters ) ) : ?>
<section class="section container">
	<div class="section__header">
		<div>
			<h2 class="section__title"><?php esc_html_e( 'Latest Chapter Releases', 'ameristory' ); ?></h2>
			<p class="section__subtitle"><?php esc_html_e( 'Freshly published chapters straight from the desk.', 'ameristory' ); ?></p>
		</div>
		<a href="<?php echo esc_url( add_query_arg( 'sort', 'updated', get_post_type_archive_link( 'story' ) ) ); ?>" class="section__more">
			<?php esc_html_e( 'Recently Updated →', 'ameristory' ); ?>
		</a>
	</div>

	<div class="updates-list">
		<?php foreach ( $recent_chapters as $ch ) :
			$parent_id = (int) get_post_meta( $ch->ID, '_story_id', true );
			if ( ! $parent_id || 'publish' !== get_post_status( $parent_id ) ) {
				continue;
			}
			$ch_num  = get_post_meta( $ch->ID, '_chapter_number', true );
			$words   = (int) get_post_meta( $ch->ID, '_word_count', true );
			$st_term = get_the_terms( $parent_id, 'story_genre' );
			$g_name  = ( ! empty( $st_term ) && ! is_wp_error( $st_term ) ) ? $st_term[0]->name : 'Fiction';
		?>
			<div class="update-row">
				<div class="update-row__main">
					<span class="update-row__genre"><?php echo esc_html( $g_name ); ?></span>
					<a href="<?php echo esc_url( get_permalink( $parent_id ) ); ?>" class="update-row__story">
						<?php echo esc_html( get_the_title( $parent_id ) ); ?>
					</a>
				</div>
				<div class="update-row__chapter">
					<a href="<?php echo esc_url( get_permalink( $ch->ID ) ); ?>" class="update-row__ch-link">
						<span class="update-row__ch-badge">Ch. <?php echo esc_html( $ch_num ); ?></span>
						<span><?php echo esc_html( $ch->post_title ); ?></span>
					</a>
				</div>
				<div class="update-row__meta">
					<span><?php echo esc_html( ameristory_format_reading_time( $words ) ); ?></span>
					<span class="meta-dot">·</span>
					<time datetime="<?php echo esc_attr( get_the_date( 'c', $ch->ID ) ); ?>">
						<?php echo esc_html( human_time_diff( get_post_time( 'U', false, $ch->ID ), current_time( 'timestamp' ) ) . ' ago' ); ?>
					</time>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $completed_stories ) ) : ?>
<section class="section container">
	<div class="section__header">
		<div>
			<h2 class="section__title"><?php esc_html_e( 'Completed & Ready to Binge', 'ameristory' ); ?></h2>
			<p class="section__subtitle"><?php esc_html_e( 'Finished stories you can read from first page to finale tonight.', 'ameristory' ); ?></p>
		</div>
		<a href="<?php echo esc_url( add_query_arg( 'status', 'completed', get_post_type_archive_link( 'story' ) ) ); ?>" class="section__more">
			<?php esc_html_e( 'All Completed →', 'ameristory' ); ?>
		</a>
	</div>

	<div class="story-grid">
		<?php foreach ( $completed_stories as $st ) : ?>
			<?php ameristory_render_story_card( $st->ID ); ?>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
get_footer();
