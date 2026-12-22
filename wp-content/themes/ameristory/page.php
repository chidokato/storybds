<?php
/**
 * Standard Page Template (About, Contact, Terms, etc.).
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Route slug-based utility pages automatically even if template meta wasn't set
if ( is_page( 'library' ) ) {
	require get_template_directory() . '/page-library.php';
	return;
}
if ( is_page( 'write' ) ) {
	require get_template_directory() . '/page-write.php';
	return;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article class="catalog-page container" style="max-width:780px;">
		<header class="catalog-header">
			<h1 class="catalog-header__title"><?php the_title(); ?></h1>
		</header>
		<div class="book-synopsis prose">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
