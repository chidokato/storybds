<?php
/**
 * Template Helpers, Book Cover Generator, Story Cards & SEO Schema for AmeriStory.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get all published chapters belonging to a Story in reading order.
 *
 * @param int    $story_id Story post ID.
 * @param string $order    'ASC' or 'DESC'.
 * @return WP_Post[]
 */
function ameristory_get_story_chapters( $story_id, $order = 'ASC' ) {
	$order = ( 'DESC' === strtoupper( $order ) ) ? 'DESC' : 'ASC';
	return get_posts(
		array(
			'post_type'      => 'chapter',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'meta_key'       => '_chapter_number',
			'orderby'        => array(
				'meta_value_num' => $order,
				'date'           => $order,
				'ID'             => $order,
			),
			'meta_query'     => array(
				array(
					'key'   => '_story_id',
					'value' => absint( $story_id ),
				),
			),
		)
	);
}

/**
 * Get the first published chapter of a story.
 */
function ameristory_get_first_chapter( $story_id ) {
	$chapters = ameristory_get_story_chapters( $story_id, 'ASC' );
	return ! empty( $chapters ) ? $chapters[0] : null;
}

/**
 * Get the most recent chapter of a story (highest chapter number).
 */
function ameristory_get_latest_chapter( $story_id ) {
	$chapters = ameristory_get_story_chapters( $story_id, 'DESC' );
	return ! empty( $chapters ) ? $chapters[0] : null;
}

/**
 * Find previous & next chapters relative to current chapter within its parent story.
 */
function ameristory_get_adjacent_chapters( $chapter_id ) {
	$story_id = (int) get_post_meta( $chapter_id, '_story_id', true );
	$result   = array(
		'prev'     => null,
		'next'     => null,
		'index'    => 0,
		'total'    => 0,
		'chapters' => array(),
	);
	if ( ! $story_id ) {
		return $result;
	}

	$chapters           = ameristory_get_story_chapters( $story_id, 'ASC' );
	$result['chapters'] = $chapters;
	$result['total']    = count( $chapters );

	foreach ( $chapters as $idx => $ch ) {
		if ( (int) $ch->ID === (int) $chapter_id ) {
			$result['index'] = $idx + 1;
			if ( $idx > 0 ) {
				$result['prev'] = $chapters[ $idx - 1 ];
			}
			if ( $idx < count( $chapters ) - 1 ) {
				$result['next'] = $chapters[ $idx + 1 ];
			}
			break;
		}
	}

	return $result;
}

/**
 * Format large numbers in clean US editorial shorthand (e.g. 14.2K, 1.3M).
 */
function ameristory_format_compact_number( $number ) {
	$number = (int) $number;
	if ( $number >= 1000000 ) {
		return round( $number / 1000000, 1 ) . 'M';
	}
	if ( $number >= 1000 ) {
		return round( $number / 1000, 1 ) . 'K';
	}
	return (string) number_format( $number );
}

/**
 * Estimate reading time at 235 WPM (standard US adult fiction reading speed).
 */
function ameristory_format_reading_time( $words ) {
	$words = (int) $words;
	if ( $words <= 0 ) {
		return '1 min read';
	}
	$minutes = max( 1, (int) ceil( $words / 235 ) );
	if ( $minutes < 60 ) {
		return $minutes . ' min read';
	}
	$hours = (int) floor( $minutes / 60 );
	$rem   = $minutes % 60;
	return $rem > 0 ? sprintf( '%dh %dm read', $hours, $rem ) : sprintf( '%dh read', $hours );
}

/**
 * Get Story Author / Pen Name.
 */
function ameristory_get_story_author_name( $story_id ) {
	$pen = trim( (string) get_post_meta( $story_id, '_story_pen_name', true ) );
	if ( '' !== $pen ) {
		return $pen;
	}
	$author_id = (int) get_post_field( 'post_author', $story_id );
	$name      = get_the_author_meta( 'display_name', $author_id );
	return $name ? $name : __( 'Editorial Author', 'ameristory' );
}

/**
 * Return Story Status metadata (label + CSS modifier).
 */
function ameristory_get_story_status_info( $story_id ) {
	$status = get_post_meta( $story_id, '_story_status', true ) ?: 'ongoing';
	$map    = array(
		'ongoing'     => array( 'label' => 'Ongoing', 'class' => 'status-ongoing' ),
		'completed'   => array( 'label' => 'Completed', 'class' => 'status-completed' ),
		'hiatus'      => array( 'label' => 'On Hiatus', 'class' => 'status-hiatus' ),
		'coming_soon' => array( 'label' => 'Coming Soon', 'class' => 'status-soon' ),
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : $map['ongoing'];
}

/**
 * Return US Content Rating label.
 */
function ameristory_get_story_rating_label( $story_id ) {
	$rating = get_post_meta( $story_id, '_story_rating', true ) ?: 'teen';
	$map    = array(
		'everyone' => 'All Ages',
		'teen'     => 'Teen 13+',
		'mature'   => 'Mature 17+',
	);
	return isset( $map[ $rating ] ) ? $map[ $rating ] : 'Teen 13+';
}

/**
 * Render Book Cover (Uploaded Thumbnail or Bespoke US Hardcover Typographic Jacket).
 */
function ameristory_render_book_cover( $story_id, $size = 'large' ) {
	$title  = get_the_title( $story_id );
	$author = ameristory_get_story_author_name( $story_id );
	$genres = get_the_terms( $story_id, 'story_genre' );
	$genre  = ( ! empty( $genres ) && ! is_wp_error( $genres ) ) ? $genres[0]->name : 'Original Fiction';

	if ( has_post_thumbnail( $story_id ) ) {
		echo '<div class="book-cover book-cover--image book-cover--' . esc_attr( $size ) . '">';
		echo get_the_post_thumbnail(
			$story_id,
			'large',
			array(
				'class'   => 'book-cover__img',
				'alt'     => esc_attr( $title ),
				'loading' => 'lazy',
			)
		);
		echo '<span class="book-cover__spine" aria-hidden="true"></span>';
		echo '</div>';
		return;
	}

	// Curated US trade-book cover palettes (deterministic per story ID)
	$palettes = array(
		array( '#0f172a', '#1e3a5f', '#f59e0b' ), // Midnight Navy & Gold
		array( '#2c121e', '#6b1d39', '#f4c95d' ), // Burgundy Noir & Champagne
		array( '#102620', '#1d4d3e', '#e2c285' ), // Emerald Library & Brass
		array( '#1f1b2e', '#3d2c5e', '#f0abfc' ), // Velvet Plum & Lavender
		array( '#291c14', '#5c3a21', '#fbbf24' ), // Bourbon Leather & Amber
		array( '#111827', '#374151', '#38bdf8' ), // Manhattan Slate & Sky
	);
	$p     = $palettes[ absint( $story_id ) % count( $palettes ) ];
	$style = sprintf(
		'--cover-c1:%s;--cover-c2:%s;--cover-accent:%s;',
		esc_attr( $p[0] ),
		esc_attr( $p[1] ),
		esc_attr( $p[2] )
	);
	?>
	<div class="book-cover book-cover--generated book-cover--<?php echo esc_attr( $size ); ?>" style="<?php echo $style; ?>">
		<span class="book-cover__spine" aria-hidden="true"></span>
		<div class="book-cover__frame">
			<span class="book-cover__genre"><?php echo esc_html( $genre ); ?></span>
			<span class="book-cover__title"><?php echo esc_html( $title ); ?></span>
			<span class="book-cover__ornament" aria-hidden="true">✦</span>
			<span class="book-cover__author"><?php echo esc_html( $author ); ?></span>
		</div>
	</div>
	<?php
}

/**
 * Render a Reusable Story Card (2:3 US Trade Book Card).
 */
function ameristory_render_story_card( $story_id ) {
	$status_info = ameristory_get_story_status_info( $story_id );
	$chapters    = (int) get_post_meta( $story_id, '_story_chapter_count', true );
	$words       = (int) get_post_meta( $story_id, '_story_total_words', true );
	$views       = (int) get_post_meta( $story_id, '_story_views', true );
	$author      = ameristory_get_story_author_name( $story_id );
	$genres      = get_the_terms( $story_id, 'story_genre' );
	$genre_name  = ( ! empty( $genres ) && ! is_wp_error( $genres ) ) ? $genres[0]->name : '';
	$genre_link  = ( ! empty( $genres ) && ! is_wp_error( $genres ) ) ? get_term_link( $genres[0] ) : '';
	$tagline     = get_post_meta( $story_id, '_story_tagline', true );
	if ( ! $tagline ) {
		$tagline = wp_trim_words( get_the_excerpt( $story_id ), 18 );
	}
	?>
	<article class="story-card" data-story-id="<?php echo esc_attr( $story_id ); ?>">
		<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>" class="story-card__cover-link" aria-label="<?php echo esc_attr( get_the_title( $story_id ) ); ?>">
			<?php ameristory_render_book_cover( $story_id, 'card' ); ?>
			<span class="story-badge <?php echo esc_attr( $status_info['class'] ); ?>">
				<?php echo esc_html( $status_info['label'] ); ?>
			</span>
		</a>
		<div class="story-card__body">
			<?php if ( $genre_name && ! is_wp_error( $genre_link ) ) : ?>
				<a href="<?php echo esc_url( $genre_link ); ?>" class="story-card__genre"><?php echo esc_html( $genre_name ); ?></a>
			<?php endif; ?>
			<h3 class="story-card__title">
				<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>"><?php echo esc_html( get_the_title( $story_id ) ); ?></a>
			</h3>
			<p class="story-card__author"><?php echo esc_html( 'By ' . $author ); ?></p>
			<?php if ( $tagline ) : ?>
				<p class="story-card__excerpt"><?php echo esc_html( $tagline ); ?></p>
			<?php endif; ?>
			<div class="story-card__meta">
				<span><?php echo esc_html( sprintf( _n( '%d Ch', '%d Chs', $chapters, 'ameristory' ), $chapters ) ); ?></span>
				<span class="meta-dot">·</span>
				<span><?php echo esc_html( ameristory_format_compact_number( $words ) . ' words' ); ?></span>
				<?php if ( $views > 0 ) : ?>
					<span class="meta-dot">·</span>
					<span><?php echo esc_html( ameristory_format_compact_number( $views ) . ' reads' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
}

/**
 * Output Schema.org Book / Chapter JSON-LD for US Search Engine Rich Snippets.
 */
function ameristory_output_schema_jsonld() {
	if ( is_singular( 'story' ) ) {
		$id     = get_the_ID();
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Book',
			'name'          => get_the_title( $id ),
			'url'           => get_permalink( $id ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => ameristory_get_story_author_name( $id ),
			),
			'inLanguage'    => 'en-US',
			'bookFormat'    => 'https://schema.org/EBook',
			'description'   => wp_strip_all_tags( get_the_excerpt( $id ) ),
			'numberOfPages' => max( 1, (int) ceil( (int) get_post_meta( $id, '_story_total_words', true ) / 275 ) ),
		);
		if ( has_post_thumbnail( $id ) ) {
			$schema['image'] = get_the_post_thumbnail_url( $id, 'large' );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
	} elseif ( is_singular( 'chapter' ) ) {
		$id       = get_the_ID();
		$story_id = (int) get_post_meta( $id, '_story_id', true );
		$ch_num   = get_post_meta( $id, '_chapter_number', true );
		$schema   = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'Chapter',
			'name'       => get_the_title( $id ),
			'position'   => $ch_num,
			'url'        => get_permalink( $id ),
			'inLanguage' => 'en-US',
			'wordCount'  => (int) get_post_meta( $id, '_word_count', true ),
		);
		if ( $story_id ) {
			$schema['isPartOf'] = array(
				'@type' => 'Book',
				'name'  => get_the_title( $story_id ),
				'url'   => get_permalink( $story_id ),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'ameristory_output_schema_jsonld' );

/**
 * Output Open Graph, Twitter Card & meta description tags for social sharing (Facebook, X, iMessage).
 * Skipped automatically if an SEO plugin like Yoast SEO or Rank Math is active.
 */
function ameristory_output_social_meta_tags() {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
		return;
	}

	$site_name   = get_bloginfo( 'name' );
	$title       = wp_get_document_title();
	$description = get_bloginfo( 'description' );
	$url         = home_url( '/' );
	$type        = 'website';
	$image       = '';

	if ( is_singular( 'story' ) ) {
		$id          = get_the_ID();
		$title       = get_the_title( $id );
		$tagline     = get_post_meta( $id, '_story_tagline', true );
		$description = $tagline ? $tagline : wp_trim_words( wp_strip_all_tags( get_the_excerpt( $id ) ), 30 );
		$url         = get_permalink( $id );
		$type        = 'book';
		if ( has_post_thumbnail( $id ) ) {
			$image = get_the_post_thumbnail_url( $id, 'large' );
		}
	} elseif ( is_singular( 'chapter' ) ) {
		$id       = get_the_ID();
		$story_id = (int) get_post_meta( $id, '_story_id', true );
		$url      = get_permalink( $id );
		$type     = 'article';
		if ( $story_id ) {
			$title       = get_the_title( $id ) . ' — ' . get_the_title( $story_id );
			$tagline     = get_post_meta( $story_id, '_story_tagline', true );
			$description = $tagline ? $tagline : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 32 );
			if ( has_post_thumbnail( $story_id ) ) {
				$image = get_the_post_thumbnail_url( $story_id, 'large' );
			}
		} else {
			$title       = get_the_title( $id );
			$description = wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 32 );
		}
	} elseif ( is_front_page() ) {
		$featured = get_posts(
			array(
				'post_type'      => 'story',
				'posts_per_page' => 1,
				'post_status'    => 'publish',
				'meta_key'       => '_story_featured',
				'meta_value'     => '1',
			)
		);
		if ( ! empty( $featured ) ) {
			$fid     = $featured[0]->ID;
			$tagline = get_post_meta( $fid, '_story_tagline', true );
			if ( $tagline ) {
				$description = $tagline;
			}
			if ( has_post_thumbnail( $fid ) ) {
				$image = get_the_post_thumbnail_url( $fid, 'large' );
			}
		}
	}

	if ( $description ) {
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $description ) ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $description ) ) . '">' . "\n";
		echo '<meta name="twitter:description" content="' . esc_attr( wp_strip_all_tags( $description ) ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'ameristory_output_social_meta_tags', 5 );
