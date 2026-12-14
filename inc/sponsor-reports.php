<?php
/**
 * Sponsor analytics and private reports.
 *
 * @package caverna
 */

function caverna_ad_metrics_table() {
	global $wpdb;
	return $wpdb->prefix . 'caverna_ad_events';
}

function caverna_house_ad_locations() {
	return array(
		'house_header' => __( 'Encabezado', 'caverna' ),
		'house_home'   => __( 'Portada, dentro y debajo de Últimas', 'caverna' ),
		'house_side'   => __( 'Barra lateral', 'caverna' ),
	);
}

function caverna_ad_metrics_install() {
	if ( '1' === get_option( 'caverna_ad_metrics_schema' ) ) {
		return;
	}
	global $wpdb;
	$table   = caverna_ad_metrics_table();
	$charset = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE $table (
			event_key char(32) NOT NULL,
			event_kind varchar(12) NOT NULL,
			sponsor_id bigint(20) unsigned NOT NULL,
			format varchar(12) NOT NULL,
			event_date date NOT NULL,
			PRIMARY KEY  (event_key,event_kind),
			KEY sponsor_date (sponsor_id,event_date)
		) ENGINE=InnoDB $charset;"
	);
	if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		return;
	}
	add_role( 'caverna_advertiser', __( 'Auspiciante', 'caverna' ), array( 'read' => true ) );
	add_option( 'caverna_ad_metrics_started', current_time( 'Y-m-d' ), '', false );
	update_option( 'caverna_ad_metrics_schema', '1' );
}
add_action( 'init', 'caverna_ad_metrics_install', 20 );

function caverna_ad_metrics_token( $id, $format, $day = null ) {
	$day = null === $day ? (int) floor( time() / DAY_IN_SECONDS ) : $day;
	return hash_hmac( 'sha256', $id . '|' . $format . '|' . $day, wp_salt( 'nonce' ) );
}

function caverna_ad_metrics_token_valid( $id, $format, $token ) {
	if ( ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) {
		return false;
	}
	$day = (int) floor( time() / DAY_IN_SECONDS );
	return hash_equals( caverna_ad_metrics_token( $id, $format, $day ), $token ) ||
		hash_equals( caverna_ad_metrics_token( $id, $format, $day - 1 ), $token );
}

function caverna_ad_request_string( $key ) {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

function caverna_ad_metrics_record( $key, $kind, $sponsor, $format ) {
	global $wpdb;
	$table = caverna_ad_metrics_table();
	$date  = current_time( 'Y-m-d' );
	$sql   = "INSERT IGNORE INTO $table (event_key,event_kind,sponsor_id,format,event_date) VALUES (%s,%s,%d,%s,%s)";
	$args  = array( $key, $kind, $sponsor, $format, $date );
	if ( in_array( $kind, array( 'click', 'dismiss' ), true ) ) {
		$sql .= ', (%s,%s,%d,%s,%s)';
		$args = array_merge( $args, array( $key, 'view', $sponsor, $format, $date ) );
	}
	return false !== $wpdb->query( $wpdb->prepare( $sql, $args ) );
}

function caverna_ad_metrics_collect() {
	if ( empty( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_send_json_error( null, 405 );
	}
	if ( isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) && 'cross-site' === $_SERVER['HTTP_SEC_FETCH_SITE'] ) {
		wp_send_json_error( null, 403 );
	}

	$key     = caverna_ad_request_string( 'event_key' );
	$kind    = caverna_ad_request_string( 'kind' );
	$format  = caverna_ad_request_string( 'format' );
	$sponsor = absint( caverna_ad_request_string( 'sponsor' ) );
	$token   = caverna_ad_request_string( 'token' );

	$is_site = 'site' === $format && ! $sponsor && in_array( $kind, array( 'page_view', 'radio_start' ), true );
	$is_house = ! $sponsor && isset( caverna_house_ad_locations()[ $format ] ) && in_array( $kind, array( 'view', 'click' ), true );
	$is_ad   = $sponsor && isset( caverna_sponsor_formats()[ $format ] ) &&
		( in_array( $kind, array( 'view', 'click' ), true ) || ( 'popup' === $format && 'dismiss' === $kind ) );

	if ( ! preg_match( '/^[a-f0-9]{32}$/D', $key ) || ( ! $is_site && ! $is_house && ! $is_ad ) || ! caverna_ad_metrics_token_valid( $sponsor, $format, $token ) ) {
		wp_send_json_error( null, 400 );
	}
	if ( $is_ad && ( 'caverna_sponsor' !== get_post_type( $sponsor ) || 'running' !== caverna_sponsor_state( $sponsor ) ) ) {
		wp_send_json_error( null, 404 );
	}
	if ( ! caverna_ad_metrics_record( $key, $kind, $sponsor, $format ) ) {
		wp_send_json_error( null, 503 );
	}
	if ( $is_house && ! get_option( 'caverna_house_metrics_started' ) ) {
		add_option( 'caverna_house_metrics_started', current_time( 'Y-m-d' ), '', false );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_caverna_ad_event', 'caverna_ad_metrics_collect' );
add_action( 'wp_ajax_nopriv_caverna_ad_event', 'caverna_ad_metrics_collect' );

function caverna_reporting_sponsors( $user ) {
	if ( ! $user->exists() ) {
		return array();
	}
	$args = array(
		'post_type'      => 'caverna_sponsor',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	if ( ! user_can( $user, 'manage_options' ) ) {
		if ( ! in_array( 'caverna_advertiser', $user->roles, true ) ) {
			return array();
		}
		$args['meta_key']   = '_caverna_sponsor_client';
		$args['meta_value'] = (string) $user->ID;
	}
	return get_posts( $args );
}

function caverna_ad_metrics_counts( $sponsor, $from, $through ) {
	$counts = caverna_ad_metrics_totals( array( $sponsor ), $from, $through );
	return null === $counts ? null : ( $counts[ $sponsor ] ?? array() );
}

function caverna_ad_metrics_totals( $sponsors, $from, $through ) {
	global $wpdb;
	if ( ! $sponsors ) {
		return array();
	}
	$table        = caverna_ad_metrics_table();
	$placeholders = implode( ', ', array_fill( 0, count( $sponsors ), '%d' ) );
	$rows         = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT sponsor_id,format,event_kind,COUNT(*) AS total FROM $table WHERE sponsor_id IN ($placeholders) AND event_date BETWEEN %s AND %s GROUP BY sponsor_id,format,event_kind",
			array_merge( $sponsors, array( $from, $through ) )
		),
		ARRAY_A
	);
	if ( $wpdb->last_error ) {
		return null;
	}
	$counts = array();
	foreach ( $rows as $row ) {
		$counts[ (int) $row['sponsor_id'] ][ $row['format'] ][ $row['event_kind'] ] = (int) $row['total'];
	}
	return $counts;
}

function caverna_ad_metrics_period( $days ) {
	$days  = in_array( $days, array( 7, 30, 90 ), true ) ? $days : 30;
	$today = new DateTimeImmutable( 'today', wp_timezone() );
	return array( $days, $today->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ), $today->format( 'Y-m-d' ) );
}

function caverna_sponsor_report_ajax() {
	nocache_headers();
	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		wp_send_json_error( null, 401 );
	}
	$sponsors = caverna_reporting_sponsors( $user );
	$allowed  = array_map( 'intval', wp_list_pluck( $sponsors, 'ID' ) );
	$id       = absint( caverna_ad_request_string( 'sponsor' ) );
	if ( ! $allowed || ( $id && ! in_array( $id, $allowed, true ) ) ) {
		wp_send_json_error( null, 403 );
	}
	$id    = $id ? $id : $allowed[0];
	list( , $from, $until ) = caverna_ad_metrics_period( absint( caverna_ad_request_string( 'days' ) ) );
	$stats = caverna_ad_metrics_counts( $id, $from, $until );
	$site  = caverna_ad_metrics_counts( 0, $from, $until );
	if ( null === $stats || null === $site ) {
		wp_send_json_error( null, 503 );
	}

	ob_start();
	get_template_part(
		'template-parts/sponsor-report',
		null,
		array(
			'sponsor' => get_post( $id ),
			'stats'   => $stats,
			'site'    => isset( $site['site'] ) ? $site['site'] : array(),
			'from'    => $from,
			'until'   => $until,
		)
	);
	$html    = ob_get_clean();
	$choices = array();
	foreach ( $sponsors as $sponsor ) {
		$choices[] = array( 'id' => (int) $sponsor->ID, 'name' => wp_strip_all_tags( $sponsor->post_title ) );
	}
	wp_send_json_success( array( 'sponsor' => $id, 'choices' => $choices, 'html' => $html ) );
}
add_action( 'wp_ajax_caverna_sponsor_report', 'caverna_sponsor_report_ajax' );
add_action( 'wp_ajax_nopriv_caverna_sponsor_report', 'caverna_sponsor_report_ajax' );

function caverna_sponsor_panel_url() {
	return home_url( '/panel-auspiciantes/' );
}

function caverna_sponsor_panel_nocache() {
	if ( is_page( 'panel-auspiciantes' ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}
add_action( 'template_redirect', 'caverna_sponsor_panel_nocache', 0 );

function caverna_advertiser_login( $redirect, $requested, $user ) {
	if ( $user instanceof WP_User && in_array( 'caverna_advertiser', $user->roles, true ) && ! user_can( $user, 'manage_options' ) ) {
		return caverna_sponsor_panel_url();
	}
	return $redirect;
}
add_filter( 'login_redirect', 'caverna_advertiser_login', 10, 3 );

function caverna_sponsor_panel_assets() {
	if ( ! is_page( 'panel-auspiciantes' ) ) {
		return;
	}
	$path = get_template_directory();
	$uri  = get_template_directory_uri();
	wp_enqueue_style( 'caverna-sponsor-panel', $uri . '/assets/css/sponsor-portal.css', array( 'caverna-sponsors' ), (string) filemtime( $path . '/assets/css/sponsor-portal.css' ) );
	wp_enqueue_script( 'caverna-sponsor-panel', $uri . '/assets/js/sponsor-portal.js', array(), (string) filemtime( $path . '/assets/js/sponsor-portal.js' ), true );
}
add_action( 'wp_enqueue_scripts', 'caverna_sponsor_panel_assets', 20 );
