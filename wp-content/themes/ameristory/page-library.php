<?php
/**
 * Template Name: My Library
 *
 * Personal Reading List & Reading History (client-side saved in browser).
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="catalog-page container" style="max-width:860px;">
	<header class="catalog-header">
		<h1 class="catalog-header__title"><?php esc_html_e( 'My Reading Library', 'ameristory' ); ?></h1>
		<p class="catalog-header__subtitle">
			<?php esc_html_e( 'Your saved books and chapter progress are stored privately in this browser for instant one-tap reading.', 'ameristory' ); ?>
		</p>
	</header>

	<section class="book-section">
		<h2 class="book-section__heading"><?php esc_html_e( 'Saved Stories', 'ameristory' ); ?></h2>
		<div class="library-list" id="my-library-mount"></div>
	</section>

	<section class="book-section">
		<h2 class="book-section__heading"><?php esc_html_e( 'Recent Reading History', 'ameristory' ); ?></h2>
		<div class="library-list" id="my-history-mount"></div>
	</section>
</div>

<?php
get_footer();
