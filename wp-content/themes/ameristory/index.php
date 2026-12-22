<?php
/**
 * Main Index Fallback Template.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( is_home() && is_front_page() ) {
	require get_template_directory() . '/front-page.php';
	return;
}

require get_template_directory() . '/archive-story.php';
