<?php
/**
 * Story Catalog / Archive / Genre / Trope / Search Template.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$current_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$current_sort   = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'updated';
$current_genre  = isset( $_GET['genre'] ) ? sanitize_title( wp_unslash( $_GET['genre'] ) ) : '';

if ( is_tax( 'story_genre' ) ) {
	$queried       = get_queried_object();
	$page_title    = $queried->name;
	$page_subtitle = $queried->description ? $queried->description : sprintf( __( 'Browse original %s fiction & serialized novels.', 'ameristory' ), $queried->name );
	$current_genre = $queried->slug;
} elseif ( is_tax( 'story_tag' ) ) {
	$queried       = get_queried_object();
	$page_title    = '#' . $queried->name;
	$page_subtitle = sprintf( __( 'Stories featuring the "%s" trope.', 'ameristory' ), $queried->name );
} elseif ( is_search() ) {
	$page_title    = sprintf( __( 'Search Results for "%s"', 'ameristory' ), get_search_query() );
	$page_subtitle = __( 'Matching titles, synopses, and serialized fiction.', 'ameristory' );
} elseif ( 'completed' === $current_status ) {
	$page_title    = __( 'Completed Novels', 'ameristory' );
	$page_subtitle = __( 'Full-length finished stories ready to binge from start to finish.', 'ameristory' );
} else {
	$page_title    = __( 'Browse All Stories', 'ameristory' );
	$page_subtitle = __( 'Discover original serialized dramas, thrillers, romance, and speculative fiction.', 'ameristory' );
}

$genres   = get_terms(
	array(
		'taxonomy'   => 'story_genre',
		'hide_empty' => false,
	)
);
$base_url = is_tax() ? get_term_link( get_queried_object() ) : get_post_type_archive_link( 'story' );
if ( is_wp_error( $base_url ) || ! $base_url ) {
	$base_url = home_url( '/stories/' );
}
?>

<div class="catalog-page container">
	<header class="catalog-header">
		<div>
			<h1 class="catalog-header__title"><?php echo esc_html( $page_title ); ?></h1>
			<p class="catalog-header__subtitle"><?php echo esc_html( $page_subtitle ); ?></p>
		</div>
	</header>

	<!-- Filter & Sort Toolbar -->
	<div class="catalog-toolbar">
		<div class="catalog-filters">
			<a href="<?php echo esc_url( remove_query_arg( 'status' ) ); ?>" class="filter-chip <?php echo '' === $current_status ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'All Status', 'ameristory' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'status', 'ongoing' ) ); ?>" class="filter-chip <?php echo 'ongoing' === $current_status ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'Ongoing', 'ameristory' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'status', 'completed' ) ); ?>" class="filter-chip <?php echo 'completed' === $current_status ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'Completed', 'ameristory' ); ?>
			</a>
		</div>

		<div class="catalog-sorts">
			<label for="catalog-sort-select" class="sr-only"><?php esc_html_e( 'Sort by', 'ameristory' ); ?></label>
			<select id="catalog-sort-select" class="catalog-select" onchange="if(this.value) window.location.href=this.value;">
				<option value="<?php echo esc_url( add_query_arg( 'sort', 'updated' ) ); ?>" <?php selected( $current_sort, 'updated' ); ?>>
					<?php esc_html_e( 'Sort: Recently Updated', 'ameristory' ); ?>
				</option>
				<option value="<?php echo esc_url( add_query_arg( 'sort', 'popular' ) ); ?>" <?php selected( $current_sort, 'popular' ); ?>>
					<?php esc_html_e( 'Sort: Most Popular', 'ameristory' ); ?>
				</option>
				<option value="<?php echo esc_url( add_query_arg( 'sort', 'words' ) ); ?>" <?php selected( $current_sort, 'words' ); ?>>
					<?php esc_html_e( 'Sort: Word Count', 'ameristory' ); ?>
				</option>
				<option value="<?php echo esc_url( add_query_arg( 'sort', 'newest' ) ); ?>" <?php selected( $current_sort, 'newest' ); ?>>
					<?php esc_html_e( 'Sort: Newly Added', 'ameristory' ); ?>
				</option>
			</select>
		</div>
	</div>

	<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) && ! is_search() ) : ?>
		<div class="genre-bar__scroll" style="margin-bottom:28px;">
			<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="genre-pill <?php echo ( '' === $current_genre && ! is_tax() ) ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'All Genres', 'ameristory' ); ?>
			</a>
			<?php foreach ( $genres as $g ) : ?>
				<a href="<?php echo esc_url( get_term_link( $g ) ); ?>" class="genre-pill <?php echo ( $current_genre === $g->slug ) ? 'is-active' : ''; ?>">
					<?php echo esc_html( $g->name ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="story-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				if ( 'story' === get_post_type() ) {
					ameristory_render_story_card( get_the_ID() );
				} else {
					?>
					<article class="story-card">
						<div class="story-card__body">
							<h3 class="story-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="story-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
						</div>
					</article>
					<?php
				}
			endwhile;
			?>
		</div>

		<nav class="catalog-pagination">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'prev_text' => '← Previous',
						'next_text' => 'Next →',
					)
				)
			);
			?>
		</nav>
	<?php else : ?>
		<div class="empty-card">
			<h3><?php esc_html_e( 'No stories matched your filter', 'ameristory' ); ?></h3>
			<p><?php esc_html_e( 'Try clearing filters or exploring all genres.', 'ameristory' ); ?></p>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="btn btn--primary">
				<?php esc_html_e( 'Browse All Stories', 'ameristory' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
