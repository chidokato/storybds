<?php
/**
 * Site Footer for AmeriStory.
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
		'number'     => 6,
	)
);
?>
</main>

<?php if ( ! $is_reader ) : ?>
<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-brand__link">
				<span class="site-brand__mark" aria-hidden="true">✦</span>
				<span class="site-brand__text"><?php bloginfo( 'name' ); ?></span>
			</a>
			<p class="site-footer__desc">
				<?php
				$tagline = get_bloginfo( 'description' );
				echo esc_html( $tagline ? $tagline : 'Original serialized fiction, page-turning dramas, and modern novels crafted for readers everywhere.' );
				?>
			</p>
		</div>

		<div class="site-footer__col">
			<h4 class="site-footer__heading"><?php esc_html_e( 'Explore', 'ameristory' ); ?></h4>
			<ul class="site-footer__list">
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>"><?php esc_html_e( 'All Stories', 'ameristory' ); ?></a></li>
				<li><a href="<?php echo esc_url( add_query_arg( 'sort', 'popular', get_post_type_archive_link( 'story' ) ) ); ?>"><?php esc_html_e( 'Most Popular', 'ameristory' ); ?></a></li>
				<li><a href="<?php echo esc_url( add_query_arg( 'status', 'completed', get_post_type_archive_link( 'story' ) ) ); ?>"><?php esc_html_e( 'Completed Novels', 'ameristory' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/library/' ) ); ?>"><?php esc_html_e( 'My Reading List', 'ameristory' ); ?></a></li>
			</ul>
		</div>

		<div class="site-footer__col">
			<h4 class="site-footer__heading"><?php esc_html_e( 'Genres', 'ameristory' ); ?></h4>
			<ul class="site-footer__list">
				<?php if ( ! empty( $genres ) && ! is_wp_error( $genres ) ) : ?>
					<?php foreach ( $genres as $g ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $g ) ); ?>"><?php echo esc_html( $g->name ); ?></a></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		</div>

		<div class="site-footer__col">
			<h4 class="site-footer__heading"><?php esc_html_e( 'Reader Experience', 'ameristory' ); ?></h4>
			<p class="site-footer__note">
				<?php esc_html_e( 'Your reading progress, font preferences, and personal library save automatically in your browser—no account required to start reading.', 'ameristory' ); ?>
			</p>
			<?php
			if ( function_exists( 'ameristory_get_public_traffic_summary' ) ) :
				$traffic = ameristory_get_public_traffic_summary();
			?>
			<div class="site-footer__stats" aria-label="<?php esc_attr_e( 'Website View Statistics', 'ameristory' ); ?>">
				<div class="footer-stat">
					<span class="footer-stat__label"><?php esc_html_e( 'This Month', 'ameristory' ); ?></span>
					<strong class="footer-stat__value"><?php echo esc_html( number_format( (int) $traffic['month_views'] ) ); ?> <small><?php esc_html_e( 'views', 'ameristory' ); ?></small></strong>
				</div>
				<div class="footer-stat">
					<span class="footer-stat__label"><?php esc_html_e( 'Total Views', 'ameristory' ); ?></span>
					<strong class="footer-stat__value"><?php echo esc_html( number_format( (int) $traffic['total_views'] ) ); ?> <small><?php esc_html_e( 'views', 'ameristory' ); ?></small></strong>
				</div>
			</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="container site-footer__bottom">
		<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'ameristory' ); ?></span>
		<span><?php esc_html_e( 'Crafted for distraction-free reading.', 'ameristory' ); ?></span>
	</div>
</footer>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
