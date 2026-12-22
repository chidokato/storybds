<?php
/**
 * Standard Blog Post Template (Author Announcements / News).
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article class="catalog-page container" style="max-width:760px;">
		<header class="catalog-header">
			<span class="pill pill--accent" style="margin-bottom:10px;"><?php esc_html_e( 'Author Dispatch', 'ameristory' ); ?></span>
			<h1 class="catalog-header__title"><?php the_title(); ?></h1>
			<p class="catalog-header__subtitle">
				<?php echo esc_html( get_the_date( 'F j, Y' ) . ' · By ' . get_the_author() ); ?>
			</p>
		</header>
		<div class="book-synopsis prose">
			<?php the_content(); ?>
		</div>
		<?php if ( comments_open() || get_comments_number() ) : ?>
			<section class="book-section" style="margin-top:40px;">
				<?php comments_template(); ?>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
