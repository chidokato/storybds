<?php
/**
 * Single Story (Book Landing Page) Template.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$story_id     = get_the_ID();
	$author_name  = ameristory_get_story_author_name( $story_id );
	$status_info  = ameristory_get_story_status_info( $story_id );
	$rating_label = ameristory_get_story_rating_label( $story_id );
	$tagline      = get_post_meta( $story_id, '_story_tagline', true );
	$schedule     = get_post_meta( $story_id, '_story_schedule', true );
	$chapters     = ameristory_get_story_chapters( $story_id, 'ASC' );
	$ch_count     = count( $chapters );
	$total_words  = (int) get_post_meta( $story_id, '_story_total_words', true );
	$total_views  = (int) get_post_meta( $story_id, '_story_views', true );
	$genres       = get_the_terms( $story_id, 'story_genre' );
	$tropes       = get_the_terms( $story_id, 'story_tag' );
	$first_ch     = ! empty( $chapters ) ? $chapters[0] : null;
	$latest_ch    = ! empty( $chapters ) ? end( $chapters ) : null;
	?>

	<article class="book-landing" data-track-post-id="<?php echo esc_attr( $story_id ); ?>" data-story-page-id="<?php echo esc_attr( $story_id ); ?>">
		<!-- Book Hero Header -->
		<header class="book-hero">
			<div class="container book-hero__grid">
				<div class="book-hero__cover">
					<?php ameristory_render_book_cover( $story_id, 'hero' ); ?>
				</div>

				<div class="book-hero__details">
					<div class="book-hero__badges">
						<span class="pill <?php echo esc_attr( $status_info['class'] ); ?>">
							<?php echo esc_html( $status_info['label'] ); ?>
						</span>
						<span class="pill"><?php echo esc_html( $rating_label ); ?></span>
						<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) ) : ?>
							<?php foreach ( $genres as $g ) : ?>
								<a href="<?php echo esc_url( get_term_link( $g ) ); ?>" class="pill pill--link">
									<?php echo esc_html( $g->name ); ?>
								</a>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>

					<h1 class="book-hero__title"><?php the_title(); ?></h1>
					<p class="book-hero__author"><?php echo esc_html( 'By ' . $author_name ); ?></p>

					<?php if ( $tagline ) : ?>
						<p class="book-hero__tagline"><?php echo esc_html( $tagline ); ?></p>
					<?php endif; ?>

					<div class="book-hero__metrics">
						<div class="metric-item">
							<strong><?php echo esc_html( number_format( $ch_count ) ); ?></strong>
							<span><?php echo esc_html( _n( 'Chapter', 'Chapters', $ch_count, 'ameristory' ) ); ?></span>
						</div>
						<div class="metric-item">
							<strong><?php echo esc_html( ameristory_format_compact_number( $total_words ) ); ?></strong>
							<span><?php esc_html_e( 'Words', 'ameristory' ); ?></span>
						</div>
						<div class="metric-item">
							<strong><?php echo esc_html( ameristory_format_reading_time( $total_words ) ); ?></strong>
							<span><?php esc_html_e( 'Est. Time', 'ameristory' ); ?></span>
						</div>
						<div class="metric-item">
							<strong><?php echo esc_html( ameristory_format_compact_number( $total_views ) ); ?></strong>
							<span><?php esc_html_e( 'Reads', 'ameristory' ); ?></span>
						</div>
					</div>

					<?php if ( $schedule ) : ?>
						<p class="book-hero__schedule">
							<span aria-hidden="true">📅</span> <?php echo esc_html( $schedule ); ?>
						</p>
					<?php endif; ?>

					<div class="book-hero__actions">
						<?php if ( $first_ch ) : ?>
							<a href="<?php echo esc_url( get_permalink( $first_ch->ID ) ); ?>" class="btn btn--primary btn--lg" id="book-start-btn">
								<?php esc_html_e( 'Start Reading (Ch. 1)', 'ameristory' ); ?>
							</a>
							<a href="#" class="btn btn--accent btn--lg" id="book-continue-btn" hidden>
								<?php esc_html_e( 'Continue Reading', 'ameristory' ); ?>
							</a>
						<?php else : ?>
							<span class="btn btn--outline btn--lg" style="opacity:0.7;cursor:default;">
								<?php esc_html_e( 'First Chapter Coming Soon', 'ameristory' ); ?>
							</span>
						<?php endif; ?>

						<button type="button" class="btn btn--outline btn--lg js-bookmark-story"
							data-story-id="<?php echo esc_attr( $story_id ); ?>"
							data-story-title="<?php echo esc_attr( get_the_title() ); ?>"
							data-story-url="<?php echo esc_url( get_permalink() ); ?>"
							data-story-author="<?php echo esc_attr( $author_name ); ?>">
							<span class="bookmark-label"><?php esc_html_e( '+ Save to Library', 'ameristory' ); ?></span>
						</button>

						<?php if ( is_user_logged_in() && current_user_can( 'edit_post', $story_id ) ) : ?>
							<a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'chapter', 'story_id' => $story_id ), home_url( '/write/' ) ) ); ?>" class="btn btn--ghost btn--lg">
								<?php echo esc_html( sprintf( '+ Write Ch. %d', $ch_count + 1 ) ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</header>

		<!-- Synopsis, Tropes & Interactive Table of Contents -->
		<div class="container book-body">
			<section class="book-section">
				<h2 class="book-section__heading"><?php esc_html_e( 'Synopsis', 'ameristory' ); ?></h2>
				<div class="book-synopsis prose">
					<?php the_content(); ?>
				</div>

				<?php if ( ! empty( $tropes ) && ! is_wp_error( $tropes ) ) : ?>
					<div class="book-tropes">
						<span class="book-tropes__label"><?php esc_html_e( 'Tropes & Themes:', 'ameristory' ); ?></span>
						<?php foreach ( $tropes as $tr ) : ?>
							<a href="<?php echo esc_url( get_term_link( $tr ) ); ?>" class="trope-tag">
								#<?php echo esc_html( $tr->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>

			<!-- Table of Contents -->
			<section class="book-section" id="chapters">
				<div class="toc-header">
					<div>
						<h2 class="book-section__heading" style="margin-bottom:4px;">
							<?php esc_html_e( 'Table of Contents', 'ameristory' ); ?>
							<span class="toc-count">(<?php echo esc_html( $ch_count ); ?>)</span>
						</h2>
						<?php if ( $latest_ch ) : ?>
							<p class="toc-latest-hint">
								<?php esc_html_e( 'Latest:', 'ameristory' ); ?>
								<a href="<?php echo esc_url( get_permalink( $latest_ch->ID ) ); ?>">
									<?php echo esc_html( $latest_ch->post_title ); ?>
								</a>
								(<?php echo esc_html( human_time_diff( get_post_time( 'U', false, $latest_ch->ID ), current_time( 'timestamp' ) ) . ' ago' ); ?>)
							</p>
						<?php endif; ?>
					</div>

					<?php if ( $ch_count > 1 ) : ?>
					<div class="toc-controls">
						<input type="search" id="toc-filter-input" class="toc-filter-input" placeholder="<?php esc_attr_e( 'Find a chapter...', 'ameristory' ); ?>" aria-label="<?php esc_attr_e( 'Filter chapters', 'ameristory' ); ?>" />
						<button type="button" id="toc-sort-btn" class="btn btn--subtle btn--sm" data-order="asc">
							<?php esc_html_e( 'Sort: Newest First ↓', 'ameristory' ); ?>
						</button>
					</div>
					<?php endif; ?>
				</div>

				<?php if ( empty( $chapters ) ) : ?>
					<div class="empty-card">
						<p><?php esc_html_e( 'No chapters have been published for this story yet. Save it to your library to check back soon!', 'ameristory' ); ?></p>
					</div>
				<?php else : ?>
					<ol class="toc-list" id="toc-list">
						<?php foreach ( $chapters as $ch ) :
							$ch_num   = get_post_meta( $ch->ID, '_chapter_number', true );
							$vol_name = get_post_meta( $ch->ID, '_volume_name', true );
							$ch_words = (int) get_post_meta( $ch->ID, '_word_count', true );
						?>
							<li class="toc-item" data-chapter-id="<?php echo esc_attr( $ch->ID ); ?>" data-title="<?php echo esc_attr( strtolower( $ch->post_title . ' ' . $ch_num ) ); ?>">
								<a href="<?php echo esc_url( get_permalink( $ch->ID ) ); ?>" class="toc-item__link">
									<div class="toc-item__left">
										<span class="toc-item__num">#<?php echo esc_html( $ch_num ); ?></span>
										<div class="toc-item__titles">
											<?php if ( $vol_name ) : ?>
												<span class="toc-item__vol"><?php echo esc_html( $vol_name ); ?></span>
											<?php endif; ?>
											<span class="toc-item__title"><?php echo esc_html( $ch->post_title ); ?></span>
										</div>
									</div>
									<div class="toc-item__right">
										<span class="toc-item__read-badge" hidden><?php esc_html_e( 'Read ✓', 'ameristory' ); ?></span>
										<span class="toc-item__words"><?php echo esc_html( ameristory_format_reading_time( $ch_words ) ); ?></span>
										<span class="toc-item__date"><?php echo esc_html( get_the_date( 'M j, Y', $ch->ID ) ); ?></span>
									</div>
								</a>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</section>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<section class="book-section">
					<?php comments_template(); ?>
				</section>
			<?php endif; ?>
		</div>
	</article>

<?php
endwhile;
get_footer();
