<?php
/**
 * Search metadata for public routes and utility pages.
 *
 * @package caverna
 */

function caverna_auxiliary_page_ids() {
	static $ids;
	if ( isset( $ids ) ) {
		return $ids;
	}
	$ids        = array();
	$main_pages = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
	foreach ( array( 'inicio', 'feed-2', 'panel-auspiciantes' ) as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page && ! in_array( $page->ID, $main_pages, true ) ) {
			$ids[] = $page->ID;
		}
	}
	return $ids;
}

function caverna_seo_plugin_robots( $robots, $args ) {
	if ( null === $args ) {
		$id = is_page() ? get_queried_object_id() : 0;
	} else {
		$id = empty( $args['tax'] ) && empty( $args['uid'] ) && empty( $args['pta'] ) ? (int) ( $args['id'] ?? 0 ) : 0;
	}
	if ( $id && in_array( $id, caverna_auxiliary_page_ids(), true ) ) {
		$robots['noindex'] = 'noindex';
	}
	return $robots;
}
add_filter( 'the_seo_framework_robots_meta_array', 'caverna_seo_plugin_robots', 10, 2 );

function caverna_core_robots( $robots ) {
	if ( ! function_exists( 'tsf' ) && is_page() && in_array( get_queried_object_id(), caverna_auxiliary_page_ids(), true ) ) {
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'caverna_core_robots' );

function caverna_seo_sitemap_exclusions( $excluded ) {
	return array_values( array_unique( array_merge( (array) $excluded, caverna_auxiliary_page_ids() ) ) );
}
add_filter( 'the_seo_framework_sitemap_exclude_ids', 'caverna_seo_sitemap_exclusions' );

function caverna_core_sitemap_args( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$args['post__not_in'] = caverna_seo_sitemap_exclusions( $args['post__not_in'] ?? array() );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'caverna_core_sitemap_args', 10, 2 );

function caverna_service_page_description( $description, $args = null ) {
	if ( null === $args && ! is_page() ) {
		return $description;
	}
	$id = null === $args ? get_queried_object_id() : (int) ( $args['id'] ?? 0 );
	if ( ! $id || ! empty( $args['tax'] ) || ! empty( $args['uid'] ) || 'page' !== get_post_type( $id ) ) {
		return $description;
	}

	switch ( get_post_field( 'post_name', $id ) ) {
		case 'radio':
			return __( 'Escucha Caverna Radio en vivo. Musica online, cultura y contenidos alternativos desde Ushuaia, con transmision digital 24/7.', 'caverna' );
		case 'publicite-con-nosotros':
			return __( 'Suma tu comercio, emprendimiento o marca a Caverna Radio. Publicidad digital local en Ushuaia con radio online, sitio web, redes sociales y servicios de Surco.ar.', 'caverna' );
		default:
			return $description;
	}
}
add_filter( 'the_seo_framework_generated_description', 'caverna_service_page_description', 10, 2 );

function caverna_redirect_previous_post_path() {
	if ( ! isset( $_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD'] ) || ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	$path = untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) );
	$paths = get_option( 'caverna_previous_post_paths', array() );
	$id    = (int) ( $paths[ $path ] ?? 0 );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return;
	}

	$url = get_permalink( $id );
	if ( $url && $path !== untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) && wp_safe_redirect( $url, 301, 'CavernaRadio' ) ) {
		exit;
	}
}
add_action( 'template_redirect', 'caverna_redirect_previous_post_path', 1 );
