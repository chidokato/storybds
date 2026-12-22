<?php
/**
 * 404 Page Not Found Template.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="catalog-page container" style="max-width:680px;text-align:center;">
	<div class="empty-card" style="padding:56px 32px;">
		<span class="pill pill--accent"><?php esc_html_e( '404 — Missing Page', 'ameristory' ); ?></span>
		<h1 style="font-family:var(--font-display);font-size:34px;margin:16px 0 10px;">
			<?php esc_html_e( 'This Chapter Has Not Been Written Yet', 'ameristory' ); ?>
		</h1>
		<p><?php esc_html_e( 'The page or chapter you followed may have moved or been unpublished.', 'ameristory' ); ?></p>
		<div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:20px;">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--primary btn--lg"><?php esc_html_e( 'Back to Homepage', 'ameristory' ); ?></a>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'story' ) ); ?>" class="btn btn--outline btn--lg"><?php esc_html_e( 'Browse All Stories', 'ameristory' ); ?></a>
		</div>
	</div>
</div>

<?php
get_footer();
