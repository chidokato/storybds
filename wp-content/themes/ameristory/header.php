<?php
/**
 * Site Header for AmeriStory.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_reader = is_singular( 'chapter' );
$genres    = get_terms(
	array(
		'taxonomy'   => 'story_genre',
		'hide_empty' => false,
		'number'     => 10,
	)
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( $is_reader ? 'is-chapter-reader' : 'is-storefront' ); ?>>
<?php wp_body_open(); ?>

<?php if ( ! $is_reader ) : ?>
<header class="site-header" id="site-header">
	<div class="container site-header__inner">
		<div class="site-brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-brand__link">
					<span class="site-brand__mark" aria-hidden="true">✦</span>
					<span class="site-brand__text"><?php bloginfo( 'name' ); ?></span>
				</a>
			<?php endif; ?>
		</div>

		<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Main Navigation', 'ameristory' ); ?>">
			<form role="search" method="get" class="mobile-nav-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="post_type" value="story" />
				<svg class="header-search__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
				<input type="search" name="s" class="mobile-nav-search__input" placeholder="<?php esc_attr_e( 'Search stories, tropes...', 'ameristory' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="<?php esc_attr_e( 'Search stories', 'ameristory' ); ?>" />
			</form>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-nav__link <?php echo is_front_page() ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'Discover', 'ameristory' ); ?>
			</a>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="site-nav__link <?php echo ( is_post_type_archive( 'story' ) && empty( $_GET['status'] ) ) ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'Browse', 'ameristory' ); ?>
			</a>

			<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) ) : ?>
			<div class="site-nav__dropdown">
				<button type="button" class="site-nav__link site-nav__dropdown-btn" aria-expanded="false">
					<?php esc_html_e( 'Genres', 'ameristory' ); ?>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</button>
				<div class="site-nav__dropdown-menu">
					<?php foreach ( $genres as $g ) : ?>
						<a href="<?php echo esc_url( get_term_link( $g ) ); ?>" class="site-nav__dropdown-item">
							<span><?php echo esc_html( $g->name ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<a href="<?php echo esc_url( add_query_arg( 'status', 'completed', get_post_type_archive_link( 'story' ) ) ); ?>" class="site-nav__link <?php echo ( isset( $_GET['status'] ) && 'completed' === $_GET['status'] ) ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'Completed', 'ameristory' ); ?>
			</a>

			<a href="<?php echo esc_url( home_url( '/library/' ) ); ?>" class="site-nav__link <?php echo is_page( 'library' ) ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'My Library', 'ameristory' ); ?>
				<span class="library-count-badge" id="nav-library-count" hidden>0</span>
			</a>

			<a href="#" id="mobile-resume-link" class="site-nav__link site-nav__resume" hidden>
				<?php esc_html_e( 'Continue Last Read', 'ameristory' ); ?> →
			</a>
		</nav>

		<div class="site-header__actions">
			<form role="search" method="get" class="header-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="post_type" value="story" />
				<svg class="header-search__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
				<input type="search" name="s" class="header-search__input" placeholder="<?php esc_attr_e( 'Search stories, tropes...', 'ameristory' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="<?php esc_attr_e( 'Search stories', 'ameristory' ); ?>" />
			</form>

			<a href="#" id="header-resume-btn" class="btn btn--subtle btn--sm header-resume" hidden title="<?php esc_attr_e( 'Jump back to your last read chapter', 'ameristory' ); ?>">
				<?php esc_html_e( 'Resume', 'ameristory' ); ?> →
			</a>

			<button type="button" class="icon-btn" id="theme-toggle-btn" aria-label="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'ameristory' ); ?>" title="<?php esc_attr_e( 'Toggle Dark / Light Mode', 'ameristory' ); ?>">
				<svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
				<svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
			</button>

			<?php if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) : ?>
				<a href="<?php echo esc_url( home_url( '/write/' ) ); ?>" class="btn btn--primary btn--sm">
					<?php esc_html_e( 'Write', 'ameristory' ); ?>
				</a>
			<?php endif; ?>

			<button type="button" class="icon-btn mobile-menu-btn" id="mobile-menu-btn" aria-label="<?php esc_attr_e( 'Open Menu', 'ameristory' ); ?>" aria-expanded="false">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
			</button>
		</div>
	</div>
</header>
<?php endif; ?>
<main id="primary-content" class="site-main">
