<?php
/**
 * Distraction-Free Chapter Reader Template (single-chapter.php).
 *
 * Crafted for US serialized fiction & e-book readers (Kindle / Apple Books UX).
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$chapter_id  = get_the_ID();
	$story_id    = (int) get_post_meta( $chapter_id, '_story_id', true );
	$ch_num      = get_post_meta( $chapter_id, '_chapter_number', true );
	$vol_name    = get_post_meta( $chapter_id, '_volume_name', true );
	$note_top    = get_post_meta( $chapter_id, '_author_note_top', true );
	$note_bottom = get_post_meta( $chapter_id, '_author_note_bottom', true );
	$word_count  = (int) get_post_meta( $chapter_id, '_word_count', true );
	if ( ! $word_count ) {
		$word_count = ameristory_count_words( get_the_content() );
	}

	$story_title   = $story_id ? get_the_title( $story_id ) : get_bloginfo( 'name' );
	$story_url     = $story_id ? get_permalink( $story_id ) : home_url( '/' );
	$story_cover   = ( $story_id && has_post_thumbnail( $story_id ) ) ? get_the_post_thumbnail_url( $story_id, 'large' ) : '';
	$story_tagline = $story_id ? get_post_meta( $story_id, '_story_tagline', true ) : '';
	$author_name   = $story_id ? ameristory_get_story_author_name( $story_id ) : get_the_author();
	$adj           = ameristory_get_adjacent_chapters( $chapter_id );
	$prev_ch       = $adj['prev'];
	$next_ch       = $adj['next'];
	$all_chapters  = $adj['chapters'];
	?>

	<div class="reader-shell" id="reader-shell"
		data-track-post-id="<?php echo esc_attr( $chapter_id ); ?>"
		data-story-id="<?php echo esc_attr( $story_id ); ?>"
		data-story-title="<?php echo esc_attr( $story_title ); ?>"
		data-story-url="<?php echo esc_url( $story_url ); ?>"
		data-story-cover="<?php echo esc_url( $story_cover ); ?>"
		data-story-tagline="<?php echo esc_attr( $story_tagline ); ?>"
		data-story-author="<?php echo esc_attr( $author_name ); ?>"
		data-chapter-id="<?php echo esc_attr( $chapter_id ); ?>"
		data-chapter-num="<?php echo esc_attr( $ch_num ); ?>"
		data-total-chapters="<?php echo esc_attr( (int) $adj['total'] ); ?>"
		data-chapter-title="<?php echo esc_attr( get_the_title() ); ?>"
		data-chapter-url="<?php echo esc_url( get_permalink() ); ?>"
		data-prev-url="<?php echo $prev_ch ? esc_url( get_permalink( $prev_ch->ID ) ) : ''; ?>"
		data-next-url="<?php echo $next_ch ? esc_url( get_permalink( $next_ch->ID ) ) : ''; ?>">

		<!-- Live Top Scroll Progress Bar -->
		<div class="reader-progress" aria-hidden="true">
			<div class="reader-progress__bar" id="reader-progress-bar"></div>
		</div>

		<!-- Minimal Sticky Reader Bar -->
		<header class="reader-topbar">
			<div class="reader-topbar__inner">
				<div class="reader-topbar__left">
					<a href="<?php echo esc_url( $story_url ); ?>" class="reader-back-link" title="<?php esc_attr_e( 'Back to Book Page', 'ameristory' ); ?>">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
						<span class="reader-back-link__text"><?php echo esc_html( $story_title ); ?></span>
					</a>
				</div>

				<div class="reader-topbar__center">
					<?php if ( ! empty( $all_chapters ) ) : ?>
						<label for="reader-chapter-jump" class="sr-only"><?php esc_html_e( 'Jump to Chapter', 'ameristory' ); ?></label>
						<select id="reader-chapter-jump" class="reader-chapter-select" onchange="if(this.value) window.location.href=this.value;">
							<?php foreach ( $all_chapters as $c ) :
								$num = get_post_meta( $c->ID, '_chapter_number', true );
							?>
								<option value="<?php echo esc_url( get_permalink( $c->ID ) ); ?>" <?php selected( (int) $c->ID, (int) $chapter_id ); ?>>
									<?php echo esc_html( sprintf( 'Ch. %s — %s', $num, wp_html_excerpt( $c->post_title, 42, '…' ) ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</div>

				<div class="reader-topbar__right">
					<?php if ( $story_id ) : ?>
						<button type="button" class="reader-tool-btn js-bookmark-story"
							data-story-id="<?php echo esc_attr( $story_id ); ?>"
							data-story-title="<?php echo esc_attr( $story_title ); ?>"
							data-story-url="<?php echo esc_url( $story_url ); ?>"
							data-story-author="<?php echo esc_attr( $author_name ); ?>"
							title="<?php esc_attr_e( 'Save Story to My Library', 'ameristory' ); ?>">
							<span class="bookmark-label"><?php esc_html_e( 'Save', 'ameristory' ); ?></span>
						</button>
					<?php endif; ?>

					<button type="button" class="reader-tool-btn reader-tool-btn--aa" id="reader-settings-btn" aria-expanded="false" aria-controls="reader-settings-panel" title="<?php esc_attr_e( 'Reading Appearance & Font Settings', 'ameristory' ); ?>">
						<span>Aa</span>
					</button>

					<a href="<?php echo esc_url( add_query_arg( 'browse', '1', home_url( '/' ) ) ); ?>" class="reader-tool-btn" title="<?php esc_attr_e( 'Home', 'ameristory' ); ?>">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
					</a>
				</div>
			</div>

			<!-- Aa Typography & Theme Customization Popover -->
			<div class="reader-drawer" id="reader-settings-panel" hidden>
				<div class="reader-drawer__inner">
					<div class="reader-setting-row">
						<span class="reader-setting-label"><?php esc_html_e( 'Theme', 'ameristory' ); ?></span>
						<div class="reader-theme-swatches">
							<button type="button" class="swatch-btn swatch-btn--paper" data-reader-bg="paper"><?php esc_html_e( 'Paper', 'ameristory' ); ?></button>
							<button type="button" class="swatch-btn swatch-btn--sepia" data-reader-bg="sepia"><?php esc_html_e( 'Sepia', 'ameristory' ); ?></button>
							<button type="button" class="swatch-btn swatch-btn--sage" data-reader-bg="sage"><?php esc_html_e( 'Sage', 'ameristory' ); ?></button>
							<button type="button" class="swatch-btn swatch-btn--dark" data-reader-bg="dark"><?php esc_html_e( 'Midnight', 'ameristory' ); ?></button>
						</div>
					</div>

					<div class="reader-setting-row">
						<span class="reader-setting-label"><?php esc_html_e( 'Font', 'ameristory' ); ?></span>
						<div class="reader-btn-group">
							<button type="button" class="opt-btn" data-reader-font="serif"><?php esc_html_e( 'Literata Serif', 'ameristory' ); ?></button>
							<button type="button" class="opt-btn" data-reader-font="classic"><?php esc_html_e( 'Classic Book', 'ameristory' ); ?></button>
							<button type="button" class="opt-btn" data-reader-font="sans"><?php esc_html_e( 'Clean Sans', 'ameristory' ); ?></button>
						</div>
					</div>

					<div class="reader-setting-row">
						<span class="reader-setting-label"><?php esc_html_e( 'Size', 'ameristory' ); ?></span>
						<div class="reader-size-controls">
							<button type="button" class="opt-btn" id="font-decrease-btn" aria-label="<?php esc_attr_e( 'Decrease font size', 'ameristory' ); ?>">A−</button>
							<span class="reader-size-val" id="font-size-display">19px</span>
							<button type="button" class="opt-btn" id="font-increase-btn" aria-label="<?php esc_attr_e( 'Increase font size', 'ameristory' ); ?>">A+</button>
						</div>
					</div>

					<div class="reader-setting-row">
						<span class="reader-setting-label"><?php esc_html_e( 'Width', 'ameristory' ); ?></span>
						<div class="reader-btn-group">
							<button type="button" class="opt-btn" data-reader-width="narrow"><?php esc_html_e( 'Focused', 'ameristory' ); ?></button>
							<button type="button" class="opt-btn" data-reader-width="standard"><?php esc_html_e( 'Standard', 'ameristory' ); ?></button>
							<button type="button" class="opt-btn" data-reader-width="wide"><?php esc_html_e( 'Wide', 'ameristory' ); ?></button>
						</div>
					</div>
				</div>
			</div>
		</header>

		<!-- Chapter Content Container -->
		<article class="reader-article" id="reader-article">
			<header class="reader-chapter-header">
				<?php if ( $vol_name ) : ?>
					<p class="reader-chapter-vol"><?php echo esc_html( $vol_name ); ?></p>
				<?php elseif ( $adj['total'] > 0 ) : ?>
					<p class="reader-chapter-vol">
						<?php echo esc_html( sprintf( __( 'Chapter %1$s of %2$d', 'ameristory' ), $ch_num, $adj['total'] ) ); ?>
					</p>
				<?php endif; ?>

				<h1 class="reader-chapter-title"><?php the_title(); ?></h1>

				<div class="reader-chapter-meta">
					<span><?php echo esc_html( 'By ' . $author_name ); ?></span>
					<span class="meta-dot">·</span>
					<span><?php echo esc_html( number_format( $word_count ) . ' words' ); ?></span>
					<span class="meta-dot">·</span>
					<span><?php echo esc_html( ameristory_format_reading_time( $word_count ) ); ?></span>
				</div>
			</header>

			<?php if ( $note_top ) : ?>
				<aside class="author-note author-note--top">
					<strong class="author-note__title"><?php esc_html_e( "Author's Note", 'ameristory' ); ?></strong>
					<div class="author-note__body"><?php echo wp_kses_post( wpautop( $note_top ) ); ?></div>
				</aside>
			<?php endif; ?>

			<div class="reader-prose" id="reader-prose">
				<?php the_content(); ?>
			</div>

			<div class="reader-end-ornament" aria-hidden="true">✦ &nbsp; ✦ &nbsp; ✦</div>

			<?php if ( $note_bottom ) : ?>
				<aside class="author-note author-note--bottom">
					<strong class="author-note__title"><?php echo esc_html( sprintf( __( 'A Note from %s', 'ameristory' ), $author_name ) ); ?></strong>
					<div class="author-note__body"><?php echo wp_kses_post( wpautop( $note_bottom ) ); ?></div>
				</aside>
			<?php endif; ?>

			<!-- Primary Chapter Navigation -->
			<nav class="reader-nav" aria-label="<?php esc_attr_e( 'Chapter Navigation', 'ameristory' ); ?>">
				<?php if ( $prev_ch ) : ?>
					<a href="<?php echo esc_url( get_permalink( $prev_ch->ID ) ); ?>" class="reader-nav__btn reader-nav__btn--prev">
						<span class="reader-nav__hint"><?php esc_html_e( '← Previous Chapter', 'ameristory' ); ?></span>
						<strong class="reader-nav__title"><?php echo esc_html( $prev_ch->post_title ); ?></strong>
					</a>
				<?php else : ?>
					<a href="<?php echo esc_url( $story_url ); ?>" class="reader-nav__btn reader-nav__btn--prev">
						<span class="reader-nav__hint"><?php esc_html_e( '← Book Overview', 'ameristory' ); ?></span>
						<strong class="reader-nav__title"><?php echo esc_html( $story_title ); ?></strong>
					</a>
				<?php endif; ?>

				<a href="<?php echo esc_url( $story_url . '#chapters' ); ?>" class="reader-nav__toc" title="<?php esc_attr_e( 'Table of Contents', 'ameristory' ); ?>">
					<?php esc_html_e( 'All Chapters', 'ameristory' ); ?>
				</a>

				<?php if ( $next_ch ) : ?>
					<a href="<?php echo esc_url( get_permalink( $next_ch->ID ) ); ?>" class="reader-nav__btn reader-nav__btn--next">
						<span class="reader-nav__hint"><?php esc_html_e( 'Next Chapter →', 'ameristory' ); ?></span>
						<strong class="reader-nav__title"><?php echo esc_html( $next_ch->post_title ); ?></strong>
					</a>
				<?php else : ?>
					<div class="reader-nav__btn reader-nav__btn--caughtup">
						<span class="reader-nav__hint"><?php esc_html_e( "You're All Caught Up!", 'ameristory' ); ?></span>
						<strong class="reader-nav__title"><?php esc_html_e( 'Save to Library for Next Update', 'ameristory' ); ?></strong>
					</div>
				<?php endif; ?>
			</nav>

			<p class="reader-kbd-hint">
				<?php esc_html_e( 'Tip: Use Left ← and Right → arrow keys on desktop to turn chapters.', 'ameristory' ); ?>
			</p>

			<?php if ( is_user_logged_in() && $story_id && current_user_can( 'edit_post', $story_id ) ) : ?>
				<div style="text-align:center;margin:20px 0;">
					<a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'chapter', 'story_id' => $story_id ), home_url( '/write/' ) ) ); ?>" class="btn btn--outline btn--sm">
						<?php esc_html_e( '+ Write Next Chapter in Writer Studio', 'ameristory' ); ?>
					</a>
				</div>
			<?php endif; ?>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<section class="reader-discussion">
					<?php comments_template(); ?>
				</section>
			<?php endif; ?>
		</article>
	</div>

<?php
endwhile;
get_footer();
