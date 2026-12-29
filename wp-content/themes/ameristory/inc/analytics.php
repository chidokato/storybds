<?php
/**
 * AmeriStory Built-in Traffic, Reader & Geolocation Analytics Engine.
 *
 * Tracks daily, monthly, and all-time views & unique readers, plus detailed
 * Country, US State/Region, City, Device, and Traffic Source breakdowns
 * without external bloat or storing raw visitor IPs.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMERISTORY_ANALYTICS_DB_VER', '1.0.0' );

/**
 * Get a DateTimeImmutable anchored strictly to Vietnam Time (Asia/Ho_Chi_Minh, UTC+7).
 */
function ameristory_vn_datetime( $modifier = 'now' ) {
	$tz = new DateTimeZone( 'Asia/Ho_Chi_Minh' );
	$dt = new DateTimeImmutable( 'now', $tz );
	if ( 'now' !== $modifier && '' !== $modifier ) {
		$dt = $dt->modify( $modifier );
	}
	return $dt;
}

/**
 * Format a date/time strictly in Vietnam Time (Asia/Ho_Chi_Minh, UTC+7).
 */
function ameristory_vn_date( $format = 'Y-m-d', $modifier = 'now' ) {
	return ameristory_vn_datetime( $modifier )->format( $format );
}

/**
 * Get the analytics summary table name.
 */
function ameristory_analytics_table_name() {
	global $wpdb;
	return $wpdb->prefix . 'ameristory_daily_stats';
}

/**
 * Create or upgrade the analytics database table once.
 */
function ameristory_maybe_install_analytics_table() {
	if ( AMERISTORY_ANALYTICS_DB_VER === get_option( 'ameristory_analytics_db_ver' ) ) {
		return;
	}

	global $wpdb;
	$table   = ameristory_analytics_table_name();
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		bucket_hash char(32) NOT NULL,
		stat_date date NOT NULL,
		stat_month char(7) NOT NULL,
		page_type varchar(24) NOT NULL DEFAULT 'other',
		post_id bigint(20) unsigned NOT NULL DEFAULT 0,
		story_id bigint(20) unsigned NOT NULL DEFAULT 0,
		country_code varchar(8) NOT NULL DEFAULT 'XX',
		country_name varchar(64) NOT NULL DEFAULT 'Unknown',
		region_name varchar(64) NOT NULL DEFAULT 'Unknown',
		city_name varchar(64) NOT NULL DEFAULT 'Unknown',
		device_type varchar(16) NOT NULL DEFAULT 'desktop',
		referrer_source varchar(48) NOT NULL DEFAULT 'Direct',
		views int(10) unsigned NOT NULL DEFAULT 0,
		unique_day int(10) unsigned NOT NULL DEFAULT 0,
		unique_month int(10) unsigned NOT NULL DEFAULT 0,
		unique_alltime int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY uniq_bucket (bucket_hash),
		KEY idx_stat_date (stat_date),
		KEY idx_stat_month (stat_month),
		KEY idx_country_region (country_code, region_name),
		KEY idx_story_id (story_id)
	) {$charset};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( 'ameristory_analytics_db_ver', AMERISTORY_ANALYTICS_DB_VER );
}
add_action( 'init', 'ameristory_maybe_install_analytics_table', 15 );

/**
 * Determine current page context for front-end tracking config.
 */
function ameristory_get_tracking_context() {
	$ctx = array(
		'pageType' => 'other',
		'postId'   => 0,
		'storyId'  => 0,
	);

	if ( is_front_page() ) {
		$ctx['pageType'] = 'home';
	} elseif ( is_singular( 'story' ) ) {
		$id              = (int) get_queried_object_id();
		$ctx['pageType'] = 'story';
		$ctx['postId']   = $id;
		$ctx['storyId']  = $id;
	} elseif ( is_singular( 'chapter' ) ) {
		$id              = (int) get_queried_object_id();
		$ctx['pageType'] = 'chapter';
		$ctx['postId']   = $id;
		$ctx['storyId']  = (int) get_post_meta( $id, '_story_id', true );
	} elseif ( is_post_type_archive( 'story' ) || is_tax( array( 'story_genre', 'story_tag' ) ) || is_search() ) {
		$ctx['pageType'] = 'archive';
	} elseif ( is_singular() ) {
		$ctx['pageType'] = 'page';
		$ctx['postId']   = (int) get_queried_object_id();
	}

	return $ctx;
}

/**
 * Extract the best client IP address (Cloudflare / Proxy / Standard).
 */
function ameristory_get_client_ip() {
	$headers = array(
		'HTTP_CF_CONNECTING_IP',
		'HTTP_TRUE_CLIENT_IP',
		'HTTP_X_REAL_IP',
		'HTTP_X_FORWARDED_FOR',
		'REMOTE_ADDR',
	);

	foreach ( $headers as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$raw = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
		$ips = array_map( 'trim', explode( ',', $raw ) );
		foreach ( $ips as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return $ip;
			}
		}
		foreach ( $ips as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}

	return '';
}

/**
 * Infer approximate country/region from IANA browser timezone when IP geo is unavailable (e.g. localhost).
 */
function ameristory_infer_geo_from_timezone( $tz ) {
	$tz = trim( (string) $tz );
	if ( '' === $tz ) {
		return null;
	}

	$us_tz_map = array(
		'America/New_York'             => 'US Eastern (NY/FL/OH/GA)',
		'America/Detroit'              => 'Michigan',
		'America/Chicago'              => 'US Central (TX/IL/TN)',
		'America/Indiana/Indianapolis' => 'Indiana',
		'America/Denver'               => 'US Mountain (CO/UT)',
		'America/Phoenix'              => 'Arizona',
		'America/Los_Angeles'          => 'US Pacific (CA/WA/OR)',
		'America/Anchorage'            => 'Alaska',
		'Pacific/Honolulu'             => 'Hawaii',
	);
	if ( isset( $us_tz_map[ $tz ] ) ) {
		return array(
			'country_code' => 'US',
			'country_name' => 'United States',
			'region_name'  => $us_tz_map[ $tz ],
			'city_name'    => 'Timezone Est.',
		);
	}

	if ( 'Asia/Ho_Chi_Minh' === $tz || 'Asia/Saigon' === $tz ) {
		return array(
			'country_code' => 'VN',
			'country_name' => 'Vietnam',
			'region_name'  => 'Ho Chi Minh',
			'city_name'    => 'Local / VN',
		);
	}

	$parts = explode( '/', $tz );
	if ( count( $parts ) >= 2 ) {
		$city = str_replace( '_', ' ', end( $parts ) );
		return array(
			'country_code' => 'XX',
			'country_name' => $parts[0],
			'region_name'  => $city,
			'city_name'    => $city,
		);
	}

	return null;
}

/**
 * Resolve visitor location (Country, State/Region, City) using Server GeoIP headers,
 * cached IP lookup (24h transient), and timezone fallback. Raw IPs are never stored.
 */
function ameristory_resolve_visitor_location( $tz_hint = '' ) {
	$geo = array(
		'country_code' => 'XX',
		'country_name' => 'Unknown',
		'region_name'  => 'Unknown',
		'city_name'    => 'Unknown',
	);

	// 1. Check Server / CDN GeoIP Headers (Cloudflare, Hostinger LiteSpeed GeoIP)
	$header_cc = '';
	foreach ( array( 'HTTP_CF_IPCOUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE' ) as $k ) {
		if ( ! empty( $_SERVER[ $k ] ) ) {
			$val = strtoupper( sanitize_text_field( wp_unslash( $_SERVER[ $k ] ) ) );
			if ( 2 === strlen( $val ) && 'XX' !== $val && 'T1' !== $val ) {
				$header_cc = $val;
				break;
			}
		}
	}

	if ( $header_cc ) {
		$geo['country_code'] = $header_cc;
		$geo['country_name'] = ameristory_country_code_to_name( $header_cc );
		if ( ! empty( $_SERVER['HTTP_CF_REGION'] ) ) {
			$geo['region_name'] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_REGION'] ) );
		} elseif ( ! empty( $_SERVER['GEOIP_REGION_NAME'] ) ) {
			$geo['region_name'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_REGION_NAME'] ) );
		} elseif ( ! empty( $_SERVER['GEOIP_REGION'] ) ) {
			$geo['region_name'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_REGION'] ) );
		}
		if ( ! empty( $_SERVER['HTTP_CF_IPCITY'] ) ) {
			$geo['city_name'] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCITY'] ) );
		} elseif ( ! empty( $_SERVER['GEOIP_CITY'] ) ) {
			$geo['city_name'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_CITY'] ) );
		}
		if ( 'Unknown' !== $geo['region_name'] && 'Unknown' !== $geo['city_name'] ) {
			return $geo;
		}
	}

	// 2. Public IP Lookup (24h WordPress transient cache per IP hash)
	$ip        = ameristory_get_client_ip();
	$is_public = $ip && filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );

	if ( $is_public ) {
		$cache_key = 'ameristory_geo_' . md5( $ip );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['country_code'] ) ) {
			return $cached;
		}

		// Primary HTTPS lookup: ipwho.is
		$resp = wp_remote_get(
			'https://ipwho.is/' . rawurlencode( $ip ) . '?fields=success,country_code,country,region,city',
			array( 'timeout' => 1.8 )
		);
		if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
			$data = json_decode( wp_remote_retrieve_body( $resp ), true );
			if ( is_array( $data ) && ! empty( $data['success'] ) && ! empty( $data['country_code'] ) ) {
				$geo['country_code'] = substr( strtoupper( sanitize_text_field( $data['country_code'] ) ), 0, 8 );
				$geo['country_name'] = substr( sanitize_text_field( $data['country'] ?: $geo['country_code'] ), 0, 64 );
				$geo['region_name']  = substr( sanitize_text_field( ! empty( $data['region'] ) ? $data['region'] : 'Unknown' ), 0, 64 );
				$geo['city_name']    = substr( sanitize_text_field( ! empty( $data['city'] ) ? $data['city'] : 'Unknown' ), 0, 64 );
				set_transient( $cache_key, $geo, DAY_IN_SECONDS );
				return $geo;
			}
		}

		// Fallback lookup: ip-api.com
		$resp2 = wp_remote_get(
			'http://ip-api.com/json/' . rawurlencode( $ip ) . '?fields=status,countryCode,country,regionName,city',
			array( 'timeout' => 1.8 )
		);
		if ( ! is_wp_error( $resp2 ) && 200 === (int) wp_remote_retrieve_response_code( $resp2 ) ) {
			$data2 = json_decode( wp_remote_retrieve_body( $resp2 ), true );
			if ( is_array( $data2 ) && 'success' === ( $data2['status'] ?? '' ) && ! empty( $data2['countryCode'] ) ) {
				$geo['country_code'] = substr( strtoupper( sanitize_text_field( $data2['countryCode'] ) ), 0, 8 );
				$geo['country_name'] = substr( sanitize_text_field( $data2['country'] ?: $geo['country_code'] ), 0, 64 );
				$geo['region_name']  = substr( sanitize_text_field( ! empty( $data2['regionName'] ) ? $data2['regionName'] : 'Unknown' ), 0, 64 );
				$geo['city_name']    = substr( sanitize_text_field( ! empty( $data2['city'] ) ? $data2['city'] : 'Unknown' ), 0, 64 );
				set_transient( $cache_key, $geo, DAY_IN_SECONDS );
				return $geo;
			}
		}
	}

	// 3. Timezone Fallback (helpful on localhost or when API throttled)
	if ( 'XX' === $geo['country_code'] && $tz_hint ) {
		$tz_geo = ameristory_infer_geo_from_timezone( $tz_hint );
		if ( $tz_geo ) {
			return $tz_geo;
		}
	}

	return $geo;
}

/**
 * Normalize referrer host, URL query parameters (fbclid / utm_source), and in-app browsers
 * into clean US traffic source names.
 */
function ameristory_classify_referrer( $ref_url, $query_str = '' ) {
	$query_str = ltrim( trim( (string) $query_str ), '?' );
	if ( '' !== $query_str ) {
		parse_str( $query_str, $q_params );
		if ( ! empty( $q_params['fbclid'] ) ) {
			return 'Facebook';
		}
		if ( ! empty( $q_params['utm_source'] ) ) {
			$utm = strtolower( sanitize_text_field( (string) $q_params['utm_source'] ) );
			if ( in_array( $utm, array( 'facebook', 'fb', 'meta', 'fb_ads' ), true ) || 0 === strpos( $utm, 'fb_' ) ) {
				return 'Facebook';
			}
			if ( in_array( $utm, array( 'instagram', 'ig' ), true ) ) {
				return 'Instagram';
			}
			if ( 'threads' === $utm ) {
				return 'Threads';
			}
			if ( 'tiktok' === $utm ) {
				return 'TikTok';
			}
			if ( 'google' === $utm ) {
				return 'Google';
			}
			if ( 'reddit' === $utm ) {
				return 'Reddit';
			}
			if ( in_array( $utm, array( 'twitter', 'x' ), true ) ) {
				return 'X (Twitter)';
			}
		}
	}

	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

	$ref_url = trim( (string) $ref_url );
	if ( '' !== $ref_url ) {
		$host = wp_parse_url( $ref_url, PHP_URL_HOST );
		if ( $host ) {
			$host      = strtolower( (string) $host );
			$site_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
			if ( $site_host && false !== strpos( $host, $site_host ) ) {
				return 'Internal';
			}
			if ( false !== strpos( $host, 'facebook.com' ) || false !== strpos( $host, 'fb.com' ) || false !== strpos( $host, 'l.facebook' ) || false !== strpos( $host, 'lm.facebook' ) || false !== strpos( $host, 'm.facebook' ) ) {
				return 'Facebook';
			}
			if ( false !== strpos( $host, 'instagram.com' ) ) {
				return 'Instagram';
			}
			if ( false !== strpos( $host, 'threads.net' ) ) {
				return 'Threads';
			}
			if ( false !== strpos( $host, 'google.' ) ) {
				return 'Google';
			}
			if ( false !== strpos( $host, 'bing.com' ) || false !== strpos( $host, 'yahoo.com' ) || false !== strpos( $host, 'duckduckgo.com' ) ) {
				return 'Search (Other)';
			}
			if ( false !== strpos( $host, 'reddit.com' ) || false !== strpos( $host, 'redd.it' ) ) {
				return 'Reddit';
			}
			if ( false !== strpos( $host, 'tiktok.com' ) ) {
				return 'TikTok';
			}
			if ( false !== strpos( $host, 'twitter.com' ) || false !== strpos( $host, 't.co' ) || false !== strpos( $host, 'x.com' ) ) {
				return 'X (Twitter)';
			}
			if ( false !== strpos( $host, 'pinterest.' ) ) {
				return 'Pinterest';
			}
			return substr( preg_replace( '/^www\./', '', $host ), 0, 48 );
		}
	}

	// Facebook & Instagram mobile in-app browsers often strip document.referrer
	if ( '' !== $ua ) {
		if ( false !== strpos( $ua, 'Instagram' ) ) {
			return 'Instagram';
		}
		if ( false !== strpos( $ua, 'FBAN/' ) || false !== strpos( $ua, 'FBAV/' ) || false !== strpos( $ua, 'FB_IAB' ) || false !== strpos( $ua, 'FBIOS' ) ) {
			return 'Facebook';
		}
	}

	return 'Direct';
}

/**
 * Detect device category from User-Agent.
 */
function ameristory_detect_device_type() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
	if ( '' === $ua ) {
		return 'desktop';
	}
	if ( preg_match( '/ipad|tablet|(android(?!.*mobile))/', $ua ) ) {
		return 'tablet';
	}
	if ( preg_match( '/mobile|iphone|ipod|android|blackberry|iemobile|opera mini/', $ua ) ) {
		return 'mobile';
	}
	return 'desktop';
}

/**
 * Basic crawler/bot User-Agent filter.
 */
function ameristory_is_bot_request() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) $_SERVER['HTTP_USER_AGENT'] ) : '';
	if ( '' === $ua ) {
		return true;
	}
	return (bool) preg_match( '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|facebot|whatsapp|telegrambot|curl|wget|python|httpclient|headless|lighthouse/', $ua );
}

/**
 * Map common ISO country codes to readable English names + flag emoji.
 */
function ameristory_country_code_to_name( $code ) {
	$code = strtoupper( trim( (string) $code ) );
	$map  = array(
		'US' => 'United States',
		'CA' => 'Canada',
		'GB' => 'United Kingdom',
		'AU' => 'Australia',
		'NZ' => 'New Zealand',
		'IE' => 'Ireland',
		'DE' => 'Germany',
		'FR' => 'France',
		'PH' => 'Philippines',
		'IN' => 'India',
		'SG' => 'Singapore',
		'VN' => 'Vietnam',
		'JP' => 'Japan',
		'KR' => 'South Korea',
		'BR' => 'Brazil',
		'MX' => 'Mexico',
	);
	return isset( $map[ $code ] ) ? $map[ $code ] : $code;
}

function ameristory_country_flag( $code ) {
	$code = strtoupper( trim( (string) $code ) );
	if ( 2 !== strlen( $code ) || 'XX' === $code ) {
		return '🌐';
	}
	$flags = array(
		'US' => '🇺🇸',
		'CA' => '🇨🇦',
		'GB' => '🇬🇧',
		'AU' => '🇦🇺',
		'NZ' => '🇳🇿',
		'IE' => '🇮🇪',
		'DE' => '🇩🇪',
		'FR' => '🇫🇷',
		'PH' => '🇵🇭',
		'IN' => '🇮🇳',
		'SG' => '🇸🇬',
		'VN' => '🇻🇳',
		'JP' => '🇯🇵',
		'KR' => '🇰🇷',
		'BR' => '🇧🇷',
		'MX' => '🇲🇽',
	);
	return isset( $flags[ $code ] ) ? $flags[ $code ] : '🌍';
}

/**
 * Unified AJAX Visit & View Tracker (handles all pages + Story/Chapter post meta).
 */
function ameristory_ajax_track_visit() {
	if ( ameristory_is_bot_request() ) {
		wp_send_json_success( array( 'ignored' => 'bot' ) );
	}

	// Verify nonce OR allow same-host referer in case full-page cache holds an older nonce
	$nonce_ok = isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'ameristory_public_nonce' );
	if ( ! $nonce_ok ) {
		$ref_host  = wp_parse_url( wp_get_referer() ?: '', PHP_URL_HOST );
		$site_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( ! $ref_host || ! $site_host || strtolower( (string) $ref_host ) !== strtolower( (string) $site_host ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
	}

	// Optional: skip counting logged-in site admins browsing their own site if setting enabled
	if ( '1' === get_option( 'ameristory_ignore_admin_views', '1' ) && current_user_can( 'manage_options' ) ) {
		wp_send_json_success( array( 'ignored' => 'admin' ) );
	}

	ameristory_maybe_install_analytics_table();

	$allowed_types = array( 'home', 'story', 'chapter', 'archive', 'page', 'other' );
	$page_type     = isset( $_POST['page_type'] ) ? sanitize_key( wp_unslash( $_POST['page_type'] ) ) : 'other';
	if ( ! in_array( $page_type, $allowed_types, true ) ) {
		$page_type = 'other';
	}

	$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$story_id = isset( $_POST['story_id'] ) ? absint( $_POST['story_id'] ) : 0;

	if ( $post_id ) {
		$post = get_post( $post_id );
		if ( $post && 'publish' === $post->post_status ) {
			if ( 'story' === $post->post_type ) {
				$story_id  = $post_id;
				$page_type = 'story';
				$views     = (int) get_post_meta( $post_id, '_story_views', true ) + 1;
				update_post_meta( $post_id, '_story_views', $views );
			} elseif ( 'chapter' === $post->post_type ) {
				$page_type = 'chapter';
				$ch_views  = (int) get_post_meta( $post_id, '_chapter_views', true ) + 1;
				update_post_meta( $post_id, '_chapter_views', $ch_views );

				$parent_id = (int) get_post_meta( $post_id, '_story_id', true );
				if ( $parent_id ) {
					$story_id = $parent_id;
					$st_views = (int) get_post_meta( $parent_id, '_story_views', true ) + 1;
					update_post_meta( $parent_id, '_story_views', $st_views );
				}
			}
		} else {
			$post_id = 0;
		}
	}

	$unique_day     = ! empty( $_POST['u_day'] ) ? 1 : 0;
	$unique_month   = ! empty( $_POST['u_month'] ) ? 1 : 0;
	$unique_alltime = ! empty( $_POST['u_all'] ) ? 1 : 0;
	$tz_hint        = isset( $_POST['tz'] ) ? sanitize_text_field( wp_unslash( $_POST['tz'] ) ) : '';
	$ext_ref        = isset( $_POST['ref'] ) ? esc_url_raw( wp_unslash( $_POST['ref'] ) ) : '';
	$query_hint     = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';

	$geo      = ameristory_resolve_visitor_location( $tz_hint );
	$device   = ameristory_detect_device_type();
	$source   = ameristory_classify_referrer( $ext_ref, $query_hint );
	$today    = ameristory_vn_date( 'Y-m-d' );
	$month    = substr( $today, 0, 7 );

	global $wpdb;
	$table       = ameristory_analytics_table_name();
	$bucket_hash = md5(
		implode(
			'|',
			array(
				$today,
				$page_type,
				$post_id,
				$geo['country_code'],
				$geo['region_name'],
				$geo['city_name'],
				$device,
				$source,
			)
		)
	);

	$sql = $wpdb->prepare(
		"INSERT INTO {$table}
		(bucket_hash, stat_date, stat_month, page_type, post_id, story_id, country_code, country_name, region_name, city_name, device_type, referrer_source, views, unique_day, unique_month, unique_alltime)
		VALUES (%s, %s, %s, %s, %d, %d, %s, %s, %s, %s, %s, %s, 1, %d, %d, %d)
		ON DUPLICATE KEY UPDATE
			views = views + 1,
			unique_day = unique_day + VALUES(unique_day),
			unique_month = unique_month + VALUES(unique_month),
			unique_alltime = unique_alltime + VALUES(unique_alltime)",
		$bucket_hash,
		$today,
		$month,
		$page_type,
		$post_id,
		$story_id,
		$geo['country_code'],
		$geo['country_name'],
		$geo['region_name'],
		$geo['city_name'],
		$device,
		$source,
		$unique_day,
		$unique_month,
		$unique_alltime
	);
	$wpdb->query( $sql );
	delete_transient( 'ameristory_footer_traffic_cache' );

	wp_send_json_success(
		array(
			'country' => $geo['country_code'],
			'region'  => $geo['region_name'],
		)
	);
}
add_action( 'wp_ajax_ameristory_track_visit', 'ameristory_ajax_track_visit' );
add_action( 'wp_ajax_nopriv_ameristory_track_visit', 'ameristory_ajax_track_visit' );
add_action( 'wp_ajax_ameristory_track_view', 'ameristory_ajax_track_visit' );
add_action( 'wp_ajax_nopriv_ameristory_track_view', 'ameristory_ajax_track_visit' );

/**
 * Register public REST route /wp-json/story-auto/v1/visit so front-end view tracking
 * never hits /wp-admin/admin-ajax.php (prevents Hostinger /wp-admin/ 429 rate limits).
 */
function ameristory_register_visit_rest_route() {
	register_rest_route(
		'story-auto/v1',
		'/visit',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ameristory_rest_track_visit',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'ameristory_register_visit_rest_route' );

function ameristory_rest_track_visit( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( empty( $params ) || ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}
	foreach ( array( 'nonce', 'page_type', 'post_id', 'story_id', 'u_day', 'u_month', 'u_all', 'tz', 'ref', 'q' ) as $k ) {
		if ( isset( $params[ $k ] ) && ! isset( $_POST[ $k ] ) ) {
			$_POST[ $k ] = $params[ $k ];
		}
	}
	ameristory_ajax_track_visit();
}

/**
 * Seed / update default Google Analytics 4 (G-N9CVXWWZB7) tag once & set WP Timezone to Vietnam (UTC+7).
 */
function ameristory_maybe_seed_default_gtm() {
	if ( '1' !== get_option( 'ameristory_ga4_migrated_113' ) ) {
		$cur = strtoupper( trim( (string) get_option( 'ameristory_ga4_id', '' ) ) );
		if ( '' === $cur || 'GTM-WZWK898Q' === $cur || 'GTM-N7T9RVQ7' === $cur ) {
			update_option( 'ameristory_ga4_id', 'G-N9CVXWWZB7' );
		}
		update_option( 'ameristory_ga4_migrated_113', '1', true );
	}
	if ( '1' !== get_option( 'ameristory_vn_tz_114' ) ) {
		if ( '' === (string) get_option( 'timezone_string', '' ) ) {
			update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
		}
		update_option( 'ameristory_vn_tz_114', '1', true );
	}
}
add_action( 'init', 'ameristory_maybe_seed_default_gtm', 16 );

/**
 * Output Google Tag Manager (GTM-...) or Google Analytics 4 (G-...) snippet(s) in <head>.
 */
function ameristory_output_ga4_snippet() {
	$raw = trim( (string) get_option( 'ameristory_ga4_id', 'G-N9CVXWWZB7' ) );
	if ( '' === $raw ) {
		return;
	}

	$ids        = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
	$gtm_ids    = array();
	$ga4_ids    = array();
	foreach ( $ids as $id ) {
		if ( preg_match( '/^GTM-[A-Z0-9]+$/i', $id ) ) {
			$gtm_ids[] = strtoupper( $id );
		} elseif ( preg_match( '/^G-[A-Z0-9]+$/i', $id ) ) {
			$ga4_ids[] = strtoupper( $id );
		}
	}

	foreach ( $gtm_ids as $gid ) :
		?>
<script async src="https://www.googletagmanager.com/gtm.js?id=<?php echo esc_attr( $gid ); ?>"></script>
		<?php
	endforeach;

	foreach ( $ga4_ids as $gid ) :
		?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $gid ); ?>"></script>
		<?php
	endforeach;

	if ( ! empty( $gtm_ids ) || ! empty( $ga4_ids ) ) :
		?>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
		<?php foreach ( $ga4_ids as $gid ) : ?>
  gtag('config', '<?php echo esc_js( $gid ); ?>');
		<?php endforeach; ?>
</script>
		<?php
	endif;
}
add_action( 'wp_head', 'ameristory_output_ga4_snippet', 3 );

/**
 * Query Helper: Get summary totals for a date range.
 */
function ameristory_get_period_totals( $where_sql = '1=1', $params = array() ) {
	global $wpdb;
	$table = ameristory_analytics_table_name();
	$sql   = "SELECT
		COALESCE(SUM(views), 0) AS views,
		COALESCE(SUM(unique_day), 0) AS unique_day,
		COALESCE(SUM(unique_month), 0) AS unique_month,
		COALESCE(SUM(unique_alltime), 0) AS unique_alltime
	FROM {$table} WHERE {$where_sql}";

	if ( ! empty( $params ) ) {
		$sql = $wpdb->prepare( $sql, $params );
	}

	$row = $wpdb->get_row( $sql, ARRAY_A );
	return is_array( $row ) ? array_map( 'intval', $row ) : array(
		'views'          => 0,
		'unique_day'     => 0,
		'unique_month'   => 0,
		'unique_alltime' => 0,
	);
}

/**
 * Lightweight cached summary of Monthly Views & Total Website Views for the site footer.
 * Uses the exact same source of truth as the Admin Dashboard & Location Report.
 */
function ameristory_get_public_traffic_summary() {
	$cached = get_transient( 'ameristory_footer_traffic_cache' );
	if ( is_array( $cached ) && isset( $cached['month_views'], $cached['total_views'] ) ) {
		return $cached;
	}

	ameristory_maybe_install_analytics_table();

	$month_str = ameristory_vn_date( 'Y-m' );
	$month_tot = ameristory_get_period_totals( 'stat_month = %s', array( $month_str ) );
	$all_tot   = ameristory_get_period_totals();

	$summary = array(
		'month_views' => (int) $month_tot['views'],
		'total_views' => (int) $all_tot['views'],
	);
	set_transient( 'ameristory_footer_traffic_cache', $summary, 120 );
	return $summary;
}

/**
 * Register "Traffic & Locations" submenu under Stories (Books) + Dashboard Widget.
 */
function ameristory_register_analytics_admin() {
	add_submenu_page(
		'edit.php?post_type=story',
		__( 'Traffic & Locations Analytics', 'ameristory' ),
		__( 'Traffic & Locations', 'ameristory' ),
		'manage_options',
		'ameristory-analytics',
		'ameristory_render_analytics_page'
	);
}
add_action( 'admin_menu', 'ameristory_register_analytics_admin' );

function ameristory_add_dashboard_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget(
		'ameristory_traffic_summary_widget',
		__( 'AmeriStory — Daily, Monthly & Location Traffic', 'ameristory' ),
		'ameristory_render_dashboard_widget'
	);
}
add_action( 'wp_dashboard_setup', 'ameristory_add_dashboard_widget' );

function ameristory_render_dashboard_widget() {
	ameristory_maybe_install_analytics_table();
	$today_str = ameristory_vn_date( 'Y-m-d' );
	$month_str = ameristory_vn_date( 'Y-m' );

	$today = ameristory_get_period_totals( 'stat_date = %s', array( $today_str ) );
	$month = ameristory_get_period_totals( 'stat_month = %s', array( $month_str ) );
	$total = ameristory_get_period_totals();

	global $wpdb;
	$table     = ameristory_analytics_table_name();
	$top_place = $wpdb->get_row(
		"SELECT country_code, country_name, SUM(views) AS total_v FROM {$table} GROUP BY country_code, country_name ORDER BY total_v DESC LIMIT 1",
		ARRAY_A
	);
	$fb_today = ameristory_get_period_totals( "stat_date = %s AND referrer_source = 'Facebook'", array( $today_str ) );
	$fb_month = ameristory_get_period_totals( "stat_month = %s AND referrer_source = 'Facebook'", array( $month_str ) );
	$fb_total = ameristory_get_period_totals( "referrer_source = 'Facebook'" );
	?>
	<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:12px;">
		<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;">
			<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;"><?php esc_html_e( 'Today', 'ameristory' ); ?></div>
			<div style="font-size:20px;font-weight:700;color:#0f172a;margin:2px 0;"><?php echo esc_html( number_format( $today['views'] ) ); ?></div>
			<div style="font-size:12px;color:#475569;"><?php echo esc_html( number_format( $today['unique_day'] ) . ' readers' ); ?></div>
		</div>
		<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;">
			<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;"><?php esc_html_e( 'This Month', 'ameristory' ); ?></div>
			<div style="font-size:20px;font-weight:700;color:#0f172a;margin:2px 0;"><?php echo esc_html( number_format( $month['views'] ) ); ?></div>
			<div style="font-size:12px;color:#475569;"><?php echo esc_html( number_format( $month['unique_month'] ) . ' readers' ); ?></div>
		</div>
		<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;">
			<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;"><?php esc_html_e( 'All-Time Total', 'ameristory' ); ?></div>
			<div style="font-size:20px;font-weight:700;color:#b45309;margin:2px 0;"><?php echo esc_html( number_format( $total['views'] ) ); ?></div>
			<div style="font-size:12px;color:#475569;"><?php echo esc_html( number_format( $total['unique_alltime'] ) . ' readers' ); ?></div>
		</div>
	</div>
	<p style="margin:0 0 8px;font-size:13px;color:#1e40af;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;padding:7px 10px;">
		<strong><?php esc_html_e( 'Facebook Clicks:', 'ameristory' ); ?></strong>
		<?php
		echo esc_html(
			sprintf(
				'Today %s · This Month %s · Total %s',
				number_format( $fb_today['views'] ),
				number_format( $fb_month['views'] ),
				number_format( $fb_total['views'] )
			)
		);
		?>
	</p>
	<?php if ( ! empty( $top_place ) ) : ?>
		<p style="margin:0 0 6px;font-size:13px;color:#334155;">
			<strong><?php esc_html_e( 'Top Location:', 'ameristory' ); ?></strong>
			<?php echo esc_html( ameristory_country_flag( $top_place['country_code'] ) . ' ' . $top_place['country_name'] . ' (' . number_format( (int) $top_place['total_v'] ) . ' views)' ); ?>
		</p>
	<?php endif; ?>
	<p style="margin:0 0 10px;font-size:11.5px;color:#64748b;">
		<?php echo esc_html( sprintf( 'Timezone: Vietnam (UTC+7) · Today: %s', ameristory_vn_date( 'd/m/Y H:i' ) ) ); ?>
	</p>
	<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=story&page=ameristory-analytics' ) ); ?>" class="button button-primary">
		<?php esc_html_e( 'View Full Location & Traffic Report →', 'ameristory' ); ?>
	</a>
	<?php
}

/**
 * Render Full Admin Analytics Page (Daily, Monthly, Total + Country/State/City Deep-Dive).
 */
function ameristory_render_analytics_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	ameristory_maybe_install_analytics_table();

	$notice = '';
	if ( isset( $_POST['ameristory_analytics_action'], $_POST['ameristory_analytics_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ameristory_analytics_nonce'] ) ), 'ameristory_analytics_settings' ) ) {
		$act = sanitize_key( wp_unslash( $_POST['ameristory_analytics_action'] ) );
		if ( 'save_settings' === $act ) {
			$ignore_admin = isset( $_POST['ignore_admin_views'] ) ? '1' : '0';
			$ga4_id       = isset( $_POST['ga4_id'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['ga4_id'] ) ) ) : '';
			update_option( 'ameristory_ignore_admin_views', $ignore_admin );
			update_option( 'ameristory_ga4_id', $ga4_id );
			$notice = __( 'Analytics settings updated.', 'ameristory' );
		} elseif ( 'reset_stats' === $act ) {
			global $wpdb;
			$table = ameristory_analytics_table_name();
			$wpdb->query( "TRUNCATE TABLE {$table}" );
			$notice = __( 'Analytics table cleared cleanly.', 'ameristory' );
		}
	}

	global $wpdb;
	$table      = ameristory_analytics_table_name();
	$today_str  = ameristory_vn_date( 'Y-m-d' );
	$yest_str   = ameristory_vn_date( 'Y-m-d', '-1 day' );
	$month_str  = ameristory_vn_date( 'Y-m' );
	$prev_m_str = ameristory_vn_date( 'Y-m', 'first day of -1 month' );

	// Top KPI Summaries
	$kpi_today = ameristory_get_period_totals( 'stat_date = %s', array( $today_str ) );
	$kpi_yest  = ameristory_get_period_totals( 'stat_date = %s', array( $yest_str ) );
	$kpi_month = ameristory_get_period_totals( 'stat_month = %s', array( $month_str ) );
	$kpi_prev  = ameristory_get_period_totals( 'stat_month = %s', array( $prev_m_str ) );
	$kpi_total = ameristory_get_period_totals();

	// Period & Country Filters for Deep-Dive Tables
	$period  = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'this_month';
	$country = isset( $_GET['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['country'] ) ) ) : '';

	$where_parts  = array( '1=1' );
	$where_params = array();

	if ( 'today' === $period ) {
		$where_parts[]  = 'stat_date = %s';
		$where_params[] = $today_str;
	} elseif ( 'yesterday' === $period ) {
		$where_parts[]  = 'stat_date = %s';
		$where_params[] = $yest_str;
	} elseif ( '7days' === $period ) {
		$where_parts[]  = 'stat_date >= %s';
		$where_params[] = ameristory_vn_date( 'Y-m-d', '-6 days' );
	} elseif ( 'this_month' === $period ) {
		$where_parts[]  = 'stat_month = %s';
		$where_params[] = $month_str;
	} elseif ( 'last_month' === $period ) {
		$where_parts[]  = 'stat_month = %s';
		$where_params[] = $prev_m_str;
	}

	$where_no_country_sql = implode( ' AND ', $where_parts );
	$where_no_country_p   = $where_params;

	if ( '' !== $country && 'ALL' !== $country ) {
		$where_parts[]  = 'country_code = %s';
		$where_params[] = $country;
	}
	$where_sql = implode( ' AND ', $where_parts );

	// Helper to prepare safely
	$prep = function( $sql, $args ) use ( $wpdb ) {
		return empty( $args ) ? $sql : $wpdb->prepare( $sql, $args );
	};

	// Daily Series (Last 14 Days in Vietnam Time)
	$start_14  = ameristory_vn_date( 'Y-m-d', '-13 days' );
	$daily_raw = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT stat_date, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE stat_date >= %s GROUP BY stat_date ORDER BY stat_date ASC",
			$start_14
		),
		ARRAY_A
	);
	$daily_map = array();
	foreach ( $daily_raw as $r ) {
		$daily_map[ $r['stat_date'] ] = $r;
	}
	$daily_series = array();
	$max_daily_v  = 1;
	for ( $i = 13; $i >= 0; $i-- ) {
		$dt_i = ameristory_vn_datetime( "-{$i} days" );
		$d    = $dt_i->format( 'Y-m-d' );
		$v    = isset( $daily_map[ $d ] ) ? (int) $daily_map[ $d ]['views'] : 0;
		$rd   = isset( $daily_map[ $d ] ) ? (int) $daily_map[ $d ]['readers'] : 0;
		if ( $v > $max_daily_v ) {
			$max_daily_v = $v;
		}
		$daily_series[] = array( 'date' => $d, 'label' => $dt_i->format( 'm/d' ), 'views' => $v, 'readers' => $rd );
	}

	// Monthly Series (Last 12 Months in Vietnam Time)
	$monthly_raw = $wpdb->get_results(
		"SELECT stat_month, SUM(views) AS views, SUM(unique_month) AS readers FROM {$table} GROUP BY stat_month ORDER BY stat_month DESC LIMIT 12",
		ARRAY_A
	);
	$monthly_map = array();
	foreach ( $monthly_raw as $r ) {
		$monthly_map[ $r['stat_month'] ] = $r;
	}
	$monthly_series = array();
	$max_monthly_v  = 1;
	for ( $m = 11; $m >= 0; $m-- ) {
		$dt_m = ameristory_vn_datetime( "first day of -{$m} months" );
		$ym   = $dt_m->format( 'Y-m' );
		$v    = isset( $monthly_map[ $ym ] ) ? (int) $monthly_map[ $ym ]['views'] : 0;
		$rd   = isset( $monthly_map[ $ym ] ) ? (int) $monthly_map[ $ym ]['readers'] : 0;
		if ( $v > $max_monthly_v ) {
			$max_monthly_v = $v;
		}
		$monthly_series[] = array( 'month' => $ym, 'label' => $dt_m->format( 'M y' ), 'views' => $v, 'readers' => $rd );
	}

	// Breakdowns: Countries, States/Regions, Cities, Sources, Devices, Top Stories
	$countries = $wpdb->get_results(
		$prep( "SELECT country_code, country_name, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE {$where_no_country_sql} GROUP BY country_code, country_name ORDER BY views DESC LIMIT 20", $where_no_country_p ),
		ARRAY_A
	);
	$regions = $wpdb->get_results(
		$prep( "SELECT country_code, region_name, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE {$where_sql} GROUP BY country_code, region_name ORDER BY views DESC LIMIT 20", $where_params ),
		ARRAY_A
	);
	$cities = $wpdb->get_results(
		$prep( "SELECT country_code, region_name, city_name, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE {$where_sql} GROUP BY country_code, region_name, city_name ORDER BY views DESC LIMIT 20", $where_params ),
		ARRAY_A
	);
	$sources = $wpdb->get_results(
		$prep( "SELECT referrer_source, SUM(views) AS views FROM {$table} WHERE {$where_sql} GROUP BY referrer_source ORDER BY views DESC LIMIT 10", $where_params ),
		ARRAY_A
	);
	$devices = $wpdb->get_results(
		$prep( "SELECT device_type, SUM(views) AS views FROM {$table} WHERE {$where_sql} GROUP BY device_type ORDER BY views DESC", $where_params ),
		ARRAY_A
	);
	$top_stories = $wpdb->get_results(
		$prep( "SELECT story_id, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE {$where_sql} AND story_id > 0 GROUP BY story_id ORDER BY views DESC LIMIT 10", $where_params ),
		ARRAY_A
	);
	$fb_stories = $wpdb->get_results(
		$prep( "SELECT story_id, SUM(views) AS views, SUM(unique_day) AS readers FROM {$table} WHERE {$where_sql} AND referrer_source = 'Facebook' AND story_id > 0 GROUP BY story_id ORDER BY views DESC LIMIT 10", $where_params ),
		ARRAY_A
	);
	$fb_kpi_today = ameristory_get_period_totals( "stat_date = %s AND referrer_source = 'Facebook'", array( $today_str ) );
	$fb_kpi_month = ameristory_get_period_totals( "stat_month = %s AND referrer_source = 'Facebook'", array( $month_str ) );
	$fb_kpi_total = ameristory_get_period_totals( "referrer_source = 'Facebook'" );

	$period_totals = ameristory_get_period_totals( $where_sql, $where_params );
	$total_period_views = max( 1, $period_totals['views'] );
	$ignore_admin = '1' === get_option( 'ameristory_ignore_admin_views', '1' );
	$ga4_id       = (string) get_option( 'ameristory_ga4_id', '' );
	$base_url     = admin_url( 'edit.php?post_type=story&page=ameristory-analytics' );
	?>
	<style>
		.as-wrap { max-width: 1220px; margin: 18px 20px 40px 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
		.as-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 18px 0 24px; }
		.as-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(15,23,42,0.04); }
		.as-kpi-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; font-weight: 700; }
		.as-kpi-val { font-size: 30px; font-weight: 800; color: #0f172a; margin: 6px 0 4px; line-height: 1.1; }
		.as-kpi-sub { font-size: 13px; color: #475569; }
		.as-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
		.as-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
		.as-tab { display: inline-block; padding: 7px 14px; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; color: #334155; text-decoration: none; font-weight: 600; font-size: 13px; }
		.as-tab.is-active { background: #0f172a; border-color: #0f172a; color: #fff; }
		.as-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; }
		.as-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; }
		.as-chart { display: flex; align-items: flex-end; gap: 6px; height: 155px; padding-top: 18px; border-bottom: 1px solid #e2e8f0; }
		.as-bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; min-width: 0; }
		.as-bar-val { font-size: 10px; color: #64748b; margin-bottom: 3px; }
		.as-bar { width: 100%; max-width: 28px; background: linear-gradient(180deg, #f59e0b 0%, #b45309 100%); border-radius: 4px 4px 0 0; min-height: 3px; transition: opacity 0.15s; }
		.as-bar:hover { opacity: 0.85; }
		.as-bar-lbl { font-size: 10.5px; color: #64748b; margin-top: 6px; white-space: nowrap; }
		.as-table { width: 100%; border-collapse: collapse; font-size: 13px; }
		.as-table th { text-align: left; padding: 8px 6px; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11.5px; text-transform: uppercase; }
		.as-table td { padding: 9px 6px; border-bottom: 1px solid #f1f5f9; }
		.as-progress { height: 6px; background: #f1f5f9; border-radius: 999px; overflow: hidden; margin-top: 4px; }
		.as-progress > span { display: block; height: 100%; background: #b45309; border-radius: 999px; }
		@media (max-width: 960px) { .as-kpis, .as-grid-2, .as-grid-3 { grid-template-columns: 1fr; } }
	</style>

	<div class="as-wrap">
		<h1 style="margin:0 0 4px;"><?php esc_html_e( 'Traffic, Readers & Location Analytics', 'ameristory' ); ?></h1>
		<p style="margin:0;color:#475569;"><?php echo esc_html( sprintf( 'Real-time daily, monthly, all-time views and Country / US State / City breakdown · Timezone: Vietnam (UTC+7, %s).', ameristory_vn_date( 'd/m/Y H:i' ) ) ); ?></p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible" style="margin-top:14px;"><p><strong><?php echo esc_html( $notice ); ?></strong></p></div>
		<?php endif; ?>

		<!-- Top KPI Cards -->
		<div class="as-kpis">
			<div class="as-card">
				<div class="as-kpi-label"><?php esc_html_e( 'Today (Hôm nay)', 'ameristory' ); ?></div>
				<div class="as-kpi-val"><?php echo esc_html( number_format( $kpi_today['views'] ) ); ?> <span style="font-size:14px;font-weight:600;color:#64748b;">views</span></div>
				<div class="as-kpi-sub">
					<strong><?php echo esc_html( number_format( $kpi_today['unique_day'] ) ); ?></strong> unique readers
					· Yesterday: <?php echo esc_html( number_format( $kpi_yest['views'] ) ); ?>
				</div>
			</div>

			<div class="as-card">
				<div class="as-kpi-label"><?php esc_html_e( 'This Month (Tháng này)', 'ameristory' ); ?></div>
				<div class="as-kpi-val"><?php echo esc_html( number_format( $kpi_month['views'] ) ); ?> <span style="font-size:14px;font-weight:600;color:#64748b;">views</span></div>
				<div class="as-kpi-sub">
					<strong><?php echo esc_html( number_format( $kpi_month['unique_month'] ) ); ?></strong> unique readers
					· Last mo: <?php echo esc_html( number_format( $kpi_prev['views'] ) ); ?>
				</div>
			</div>

			<div class="as-card">
				<div class="as-kpi-label"><?php esc_html_e( 'Total Website Views (Tổng lượt xem)', 'ameristory' ); ?></div>
				<div class="as-kpi-val" style="color:#b45309;"><?php echo esc_html( number_format( $kpi_total['views'] ) ); ?></div>
				<div class="as-kpi-sub">
					<strong><?php echo esc_html( number_format( $kpi_total['unique_alltime'] ) ); ?></strong> total unique readers all-time
				</div>
			</div>

			<div class="as-card">
				<div class="as-kpi-label"><?php esc_html_e( 'Selected Filter Summary', 'ameristory' ); ?></div>
				<div class="as-kpi-val"><?php echo esc_html( number_format( $period_totals['views'] ) ); ?> <span style="font-size:14px;font-weight:600;color:#64748b;">views</span></div>
				<div class="as-kpi-sub">
					<?php echo $country ? esc_html( 'Filtered: ' . ameristory_country_flag( $country ) . ' ' . ameristory_country_code_to_name( $country ) ) : esc_html__( 'All locations combined', 'ameristory' ); ?>
				</div>
			</div>
		</div>

		<!-- Charts: Last 14 Days & Last 12 Months -->
		<div class="as-grid-2">
			<div class="as-card">
				<h2 style="margin:0 0 6px;font-size:16px;"><?php esc_html_e( 'Daily Views — Last 14 Days (Theo ngày)', 'ameristory' ); ?></h2>
				<div class="as-chart">
					<?php foreach ( $daily_series as $d ) :
						$h = $d['views'] > 0 ? max( 6, (int) round( ( $d['views'] / $max_daily_v ) * 105 ) ) : 2;
					?>
						<div class="as-bar-col" title="<?php echo esc_attr( $d['date'] . ': ' . $d['views'] . ' views, ' . $d['readers'] . ' readers' ); ?>">
							<span class="as-bar-val"><?php echo $d['views'] > 0 ? esc_html( $d['views'] ) : ''; ?></span>
							<div class="as-bar" style="height:<?php echo esc_attr( $h ); ?>px;<?php echo 0 === $d['views'] ? 'background:#e2e8f0;' : ''; ?>"></div>
							<span class="as-bar-lbl"><?php echo esc_html( $d['label'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="as-card">
				<h2 style="margin:0 0 6px;font-size:16px;"><?php esc_html_e( 'Monthly Views — Last 12 Months (Theo tháng)', 'ameristory' ); ?></h2>
				<div class="as-chart">
					<?php foreach ( $monthly_series as $m ) :
						$h = $m['views'] > 0 ? max( 6, (int) round( ( $m['views'] / $max_monthly_v ) * 105 ) ) : 2;
					?>
						<div class="as-bar-col" title="<?php echo esc_attr( $m['month'] . ': ' . $m['views'] . ' views, ' . $m['readers'] . ' readers' ); ?>">
							<span class="as-bar-val"><?php echo $m['views'] > 0 ? esc_html( $m['views'] ) : ''; ?></span>
							<div class="as-bar" style="height:<?php echo esc_attr( $h ); ?>px;background:linear-gradient(180deg,#1e293b 0%,#0f172a 100%);<?php echo 0 === $m['views'] ? 'background:#e2e8f0;' : ''; ?>"></div>
							<span class="as-bar-lbl"><?php echo esc_html( $m['label'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- Filter Bar for Location & Content Tables -->
		<div class="as-toolbar">
			<div class="as-tabs">
				<?php
				$periods = array(
					'today'      => 'Today',
					'yesterday'  => 'Yesterday',
					'7days'      => 'Last 7 Days',
					'this_month' => 'This Month',
					'last_month' => 'Last Month',
					'all'        => 'All Time',
				);
				foreach ( $periods as $p_key => $p_label ) :
					$url = add_query_arg( array( 'period' => $p_key, 'country' => $country ?: 'ALL' ), $base_url );
				?>
					<a href="<?php echo esc_url( $url ); ?>" class="as-tab <?php echo $period === $p_key ? 'is-active' : ''; ?>">
						<?php echo esc_html( $p_label ); ?>
					</a>
				<?php endforeach; ?>
			</div>

			<div>
				<label for="as-country-filter" style="font-weight:600;margin-right:6px;"><?php esc_html_e( 'Inspect Country / US States:', 'ameristory' ); ?></label>
				<select id="as-country-filter" onchange="if(this.value) window.location.href=this.value;">
					<option value="<?php echo esc_url( add_query_arg( array( 'period' => $period, 'country' => 'ALL' ), $base_url ) ); ?>" <?php selected( $country, '' ); selected( $country, 'ALL' ); ?>>
						<?php esc_html_e( 'All Countries', 'ameristory' ); ?>
					</option>
					<?php foreach ( $countries as $c ) :
						$c_url = add_query_arg( array( 'period' => $period, 'country' => $c['country_code'] ), $base_url );
					?>
						<option value="<?php echo esc_url( $c_url ); ?>" <?php selected( $country, $c['country_code'] ); ?>>
							<?php echo esc_html( ameristory_country_flag( $c['country_code'] ) . ' ' . $c['country_name'] . ' (' . number_format( (int) $c['views'] ) . ')' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<!-- Deep-Dive Location Breakdown (Country -> US States/Regions -> Cities) -->
		<div class="as-grid-3">
			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( '1. By Country (Quốc gia)', 'ameristory' ); ?></h2>
				<?php if ( empty( $countries ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No location traffic recorded in this period yet.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>Country</th><th>Views</th><th>Share</th></tr></thead>
						<tbody>
							<?php foreach ( $countries as $c ) :
								$pct = round( ( (int) $c['views'] / max( 1, array_sum( wp_list_pluck( $countries, 'views' ) ) ) ) * 100, 1 );
							?>
								<tr>
									<td>
										<a href="<?php echo esc_url( add_query_arg( array( 'period' => $period, 'country' => $c['country_code'] ), $base_url ) ); ?>" style="font-weight:600;text-decoration:none;">
											<?php echo esc_html( ameristory_country_flag( $c['country_code'] ) . ' ' . $c['country_name'] ); ?>
										</a>
										<div class="as-progress"><span style="width:<?php echo esc_attr( $pct ); ?>%;"></span></div>
									</td>
									<td><strong><?php echo esc_html( number_format( (int) $c['views'] ) ); ?></strong></td>
									<td><?php echo esc_html( $pct . '%' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( '2. States / Regions (Bang tại Mỹ & Khu vực)', 'ameristory' ); ?></h2>
				<?php if ( empty( $regions ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No state/region data recorded yet.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>State / Region</th><th>Views</th><th>Share</th></tr></thead>
						<tbody>
							<?php foreach ( $regions as $r ) :
								$pct = round( ( (int) $r['views'] / $total_period_views ) * 100, 1 );
							?>
								<tr>
									<td>
										<strong><?php echo esc_html( $r['region_name'] ); ?></strong>
										<span style="color:#64748b;font-size:11.5px;">(<?php echo esc_html( $r['country_code'] ); ?>)</span>
										<div class="as-progress"><span style="width:<?php echo esc_attr( $pct ); ?>%;background:#0f172a;"></span></div>
									</td>
									<td><strong><?php echo esc_html( number_format( (int) $r['views'] ) ); ?></strong></td>
									<td><?php echo esc_html( $pct . '%' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( '3. Top Cities (Thành phố)', 'ameristory' ); ?></h2>
				<?php if ( empty( $cities ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No city data recorded yet.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>City</th><th>Region</th><th>Views</th></tr></thead>
						<tbody>
							<?php foreach ( $cities as $ct ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $ct['city_name'] ); ?></strong></td>
									<td style="color:#64748b;"><?php echo esc_html( $ct['region_name'] . ', ' . $ct['country_code'] ); ?></td>
									<td><strong><?php echo esc_html( number_format( (int) $ct['views'] ) ); ?></strong></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>

		<!-- Sources, Devices & Top Stories -->
		<div class="as-grid-3">
			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( 'Traffic Sources (Nguồn truy cập)', 'ameristory' ); ?></h2>
				<?php if ( empty( $sources ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No traffic source data yet.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>Source</th><th>Views</th><th>Share</th></tr></thead>
						<tbody>
							<?php foreach ( $sources as $s ) :
								$pct = round( ( (int) $s['views'] / $total_period_views ) * 100, 1 );
							?>
								<tr>
									<td><strong><?php echo esc_html( $s['referrer_source'] ); ?></strong></td>
									<td><?php echo esc_html( number_format( (int) $s['views'] ) ); ?></td>
									<td><?php echo esc_html( $pct . '%' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( 'Devices (Thiết bị đọc)', 'ameristory' ); ?></h2>
				<?php if ( empty( $devices ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No device data yet.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>Device</th><th>Views</th><th>Share</th></tr></thead>
						<tbody>
							<?php foreach ( $devices as $dv ) :
								$pct = round( ( (int) $dv['views'] / $total_period_views ) * 100, 1 );
							?>
								<tr>
									<td><strong><?php echo esc_html( ucfirst( $dv['device_type'] ) ); ?></strong></td>
									<td><?php echo esc_html( number_format( (int) $dv['views'] ) ); ?></td>
									<td><?php echo esc_html( $pct . '%' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="as-card">
				<h2 style="margin:0 0 12px;font-size:15.5px;"><?php esc_html_e( 'Most Read Stories (Truyện đọc nhiều)', 'ameristory' ); ?></h2>
				<?php if ( empty( $top_stories ) ) : ?>
					<p style="color:#64748b;"><?php esc_html_e( 'No story reads recorded in this period.', 'ameristory' ); ?></p>
				<?php else : ?>
					<table class="as-table">
						<thead><tr><th>Story</th><th>Views</th></tr></thead>
						<tbody>
							<?php foreach ( $top_stories as $ts ) :
								$sid = (int) $ts['story_id'];
							?>
								<tr>
									<td>
										<a href="<?php echo esc_url( get_permalink( $sid ) ); ?>" target="_blank" style="font-weight:600;text-decoration:none;">
											<?php echo esc_html( wp_html_excerpt( get_the_title( $sid ), 48, '…' ) ); ?>
										</a>
									</td>
									<td><strong><?php echo esc_html( number_format( (int) $ts['views'] ) ); ?></strong></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>

		<!-- Facebook Clicks Deep-Dive -->
		<div class="as-card" style="margin-bottom:18px;border-color:#bfdbfe;background:linear-gradient(180deg,#f8fbff 0%,#ffffff 100%);">
			<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
				<div>
					<h2 style="margin:0 0 2px;font-size:16px;color:#1e3a8a;"><?php esc_html_e( 'Facebook Clicks Report (Thống kê click từ Facebook)', 'ameristory' ); ?></h2>
					<p style="margin:0;font-size:12.5px;color:#475569;"><?php esc_html_e( 'Tracks clicks via facebook.com referrers, fbclid, utm_source=facebook, and Facebook mobile app browsers.', 'ameristory' ); ?></p>
				</div>
				<div style="display:flex;gap:18px;flex-wrap:wrap;">
					<div><span style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;display:block;">Today</span><strong style="font-size:18px;color:#1d4ed8;"><?php echo esc_html( number_format( $fb_kpi_today['views'] ) ); ?></strong></div>
					<div><span style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;display:block;">This Month</span><strong style="font-size:18px;color:#1d4ed8;"><?php echo esc_html( number_format( $fb_kpi_month['views'] ) ); ?></strong></div>
					<div><span style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;display:block;">All-Time</span><strong style="font-size:18px;color:#0f172a;"><?php echo esc_html( number_format( $fb_kpi_total['views'] ) ); ?></strong></div>
				</div>
			</div>
			<?php if ( empty( $fb_stories ) ) : ?>
				<p style="margin:0;color:#64748b;font-size:13px;"><?php esc_html_e( 'No Facebook story clicks recorded in this selected filter period yet.', 'ameristory' ); ?></p>
			<?php else : ?>
				<table class="as-table">
					<thead><tr><th>Top Stories Clicked from Facebook</th><th>FB Clicks</th><th>Unique Readers</th></tr></thead>
					<tbody>
						<?php foreach ( $fb_stories as $fs ) :
							$fsid = (int) $fs['story_id'];
						?>
							<tr>
								<td><a href="<?php echo esc_url( get_permalink( $fsid ) ); ?>" target="_blank" style="font-weight:600;text-decoration:none;"><?php echo esc_html( get_the_title( $fsid ) ); ?></a></td>
								<td><strong><?php echo esc_html( number_format( (int) $fs['views'] ) ); ?></strong></td>
								<td><?php echo esc_html( number_format( (int) $fs['readers'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<!-- Tracking Settings & Google Tag Manager / GA4 -->
		<div class="as-card">
			<h2 style="margin:0 0 10px;font-size:16px;"><?php esc_html_e( 'Tracking Settings & Google Tag Manager / GA4', 'ameristory' ); ?></h2>
			<form method="post" style="display:flex;flex-wrap:wrap;align-items:center;gap:18px;">
				<?php wp_nonce_field( 'ameristory_analytics_settings', 'ameristory_analytics_nonce' ); ?>
				<label style="display:flex;align-items:center;gap:6px;">
					<input type="checkbox" name="ignore_admin_views" value="1" <?php checked( $ignore_admin ); ?> />
					<span><?php esc_html_e( 'Exclude logged-in Admin visits from counters (recommended)', 'ameristory' ); ?></span>
				</label>

				<label style="display:flex;align-items:center;gap:8px;">
					<span><?php esc_html_e( 'Google Tag / GTM / GA4 ID:', 'ameristory' ); ?></span>
					<input type="text" name="ga4_id" value="<?php echo esc_attr( $ga4_id ); ?>" placeholder="G-N9CVXWWZB7" class="regular-text" style="width:220px;" />
				</label>

				<button type="submit" name="ameristory_analytics_action" value="save_settings" class="button button-primary">
					<?php esc_html_e( 'Save Settings', 'ameristory' ); ?>
				</button>

				<button type="submit" name="ameristory_analytics_action" value="reset_stats" class="button" style="margin-left:auto;" onclick="return confirm('Clear all tracked traffic history?');">
					<?php esc_html_e( 'Reset Stats', 'ameristory' ); ?>
				</button>
			</form>
		</div>
	</div>
	<?php
}
