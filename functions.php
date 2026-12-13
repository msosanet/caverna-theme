<?php
/**
 * caverna functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package caverna
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function caverna_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on caverna, use a find and replace
		* to change 'caverna' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'caverna', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'caverna' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'caverna_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	add_image_size( 'caverna-card', 640, 420, true );
	add_image_size( 'caverna-wide', 1200, 630, true );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'caverna_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function caverna_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'caverna_content_width', 640 );
}
add_action( 'after_setup_theme', 'caverna_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function caverna_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'caverna' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'caverna' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Ad - Home Top', 'caverna' ),
			'id'            => 'ad-home-top',
			'description'   => esc_html__( 'Ad slot under the featured block on the home page.', 'caverna' ),
			'before_widget' => '<section id="%1$s" class="widget ad-slot %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Ad - Home Inline', 'caverna' ),
			'id'            => 'ad-home-inline',
			'description'   => esc_html__( 'Ad slot between the secondary grid and the latest list.', 'caverna' ),
			'before_widget' => '<section id="%1$s" class="widget ad-slot %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Ad - Sidebar', 'caverna' ),
			'id'            => 'ad-sidebar',
			'description'   => esc_html__( 'Ad slot for the sidebar.', 'caverna' ),
			'before_widget' => '<section id="%1$s" class="widget ad-slot %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'caverna_widgets_init' );

/**
 * Enqueue scripts and styles.
 */
function caverna_scripts() {
	wp_enqueue_style( 'caverna-style', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_style_add_data( 'caverna-style', 'rtl', 'replace' );

	wp_enqueue_style( 'caverna-radio-player', get_template_directory_uri() . '/assets/css/radio-player.css', array( 'caverna-style' ), (string) filemtime( get_template_directory() . '/assets/css/radio-player.css' ) );
	wp_enqueue_style( 'caverna-home-categories', get_template_directory_uri() . '/assets/css/home-categories.css', array( 'caverna-style' ), (string) filemtime( get_template_directory() . '/assets/css/home-categories.css' ) );
	wp_enqueue_style( 'caverna-mobile-menu', get_template_directory_uri() . '/assets/css/mobile-menu.css', array( 'caverna-style' ), (string) filemtime( get_template_directory() . '/assets/css/mobile-menu.css' ) );

	wp_enqueue_script( 'caverna-navigation', get_template_directory_uri() . '/js/navigation.js', array(), (string) filemtime( get_template_directory() . '/js/navigation.js' ), true );
	wp_enqueue_script( 'caverna-radio-player', get_template_directory_uri() . '/assets/js/radio-player.js', array(), (string) filemtime( get_template_directory() . '/assets/js/radio-player.js' ), true );
	wp_localize_script(
		'caverna-radio-player',
		'cavernaRadio',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nowPlaying' => caverna_radio_now_playing_data(),
		)
	);
	wp_enqueue_script( 'caverna-ajax-navigation', get_template_directory_uri() . '/assets/js/ajax-navigation.js', array( 'caverna-radio-player' ), _S_VERSION, true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'caverna_scripts' );

/**
 * Determine whether the radio player assets are needed.
 *
 * @return bool
 */
function caverna_should_enqueue_radio_player() {
	return is_home() || is_front_page() || is_page( 'radio' );
}

/**
 * Remove block styles from the public site when the theme renders classic templates.
 *
 * @return void
 */
function caverna_dequeue_block_styles() {
	if ( is_admin() ) {
		return;
	}

	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
}
add_action( 'wp_enqueue_scripts', 'caverna_dequeue_block_styles', 100 );

/**
 * Load the main stylesheet without blocking first paint.
 *
 * @param string $html Style tag HTML.
 * @param string $handle Style handle.
 * @param string $href Stylesheet URL.
 * @param string $media Media attribute.
 * @return string
 */
function caverna_defer_theme_styles( $html, $handle, $href, $media ) {
	if ( is_admin() || 'caverna-style' !== $handle ) {
		return $html;
	}

	$media = $media ? $media : 'all';

	return sprintf(
		'<link rel="stylesheet" id="%1$s-css" href="%2$s" media="print" onload="this.media=%3$s"><noscript><link rel="stylesheet" id="%1$s-css-noscript" href="%2$s" media="%4$s"></noscript>' . "\n",
		esc_attr( $handle ),
		esc_url( $href ),
		esc_attr( "'" . $media . "'" ),
		esc_attr( $media )
	);
}
add_filter( 'style_loader_tag', 'caverna_defer_theme_styles', 10, 4 );

/**
 * Return the optimized theme logo fallback URL.
 *
 * @param string $size Logo asset size.
 * @return string
 */
function caverna_optimized_logo_url( $size = '192' ) {
	$file = '320' === $size ? 'caverna-logo-320.png' : 'caverna-logo-192.png';
	return get_template_directory_uri() . '/assets/' . $file;
}

/**
 * Render the header logo with explicit dimensions and priority hints.
 *
 * @return void
 */
function caverna_header_logo_markup() {
	if ( has_custom_logo() ) {
		$custom_logo_id = get_theme_mod( 'custom_logo' );
		$logo = wp_get_attachment_image(
			$custom_logo_id,
			'thumbnail',
			false,
			array(
				'class'         => 'custom-logo',
				'decoding'      => 'async',
				'fetchpriority' => is_front_page() ? 'high' : 'auto',
				'loading'       => is_front_page() ? 'eager' : 'lazy',
			)
		);
		echo '<a class="custom-logo-link" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . $logo . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	?>
	<a class="custom-logo-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<img class="custom-logo" src="<?php echo esc_url( caverna_optimized_logo_url( '192' ) ); ?>" srcset="<?php echo esc_url( caverna_optimized_logo_url( '192' ) ); ?> 192w, <?php echo esc_url( caverna_optimized_logo_url( '320' ) ); ?> 320w" sizes="96px" width="96" height="96" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" decoding="async" fetchpriority="high">
	</a>
	<?php
}

/**
 * Preload the header logo fallback when it is part of the first viewport.
 *
 * @return void
 */
function caverna_preload_logo_asset() {
	if ( ! is_front_page() || has_custom_logo() ) {
		return;
	}
	?>
	<link rel="preload" as="image" href="<?php echo esc_url( caverna_optimized_logo_url( '192' ) ); ?>" imagesrcset="<?php echo esc_attr( caverna_optimized_logo_url( '192' ) . ' 192w, ' . caverna_optimized_logo_url( '320' ) . ' 320w' ); ?>" imagesizes="96px">
	<?php
}
add_action( 'wp_head', 'caverna_preload_logo_asset', 1 );

/**
 * Render the reusable online radio player.
 *
 * @param array $args Player options.
 * @return void
 */
function caverna_radio_player( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class_name' => '',
		)
	);

	get_template_part( 'template-parts/radio-player', null, $args );
}

/**
 * Return the configured online radio stream URL.
 *
 * @return string
 */
function caverna_radio_stream_url() {
	$url = get_theme_mod( 'caverna_radio_stream_url', 'https://radio.cavernaradio.net/radio.mp3' );

	return $url ? esc_url_raw( $url ) : 'https://radio.cavernaradio.net/radio.mp3';
}

/**
 * Return the current public radio status.
 *
 * @return array
 */
function caverna_radio_now_playing_data() {
	return array(
		'title'    => get_option( 'caverna_now_playing_title', __( 'Caverna Radio', 'caverna' ) ),
		'program'  => get_option( 'caverna_now_playing_program', __( 'Música online 24/7 desde el sur', 'caverna' ) ),
		'category' => get_option( 'caverna_now_playing_category', __( 'EN VIVO', 'caverna' ) ),
		'artwork'  => esc_url_raw( get_option( 'caverna_now_playing_artwork', '' ) ),
	);
}

/**
 * Read the live track for Caverna's Icecast mount without delaying page renders.
 *
 * @return string Track display text, or an empty string if unavailable.
 */
function caverna_radio_live_track() {
	$stream = wp_parse_url( caverna_radio_stream_url() );
	if ( empty( $stream['host'] ) || 'radio.cavernaradio.net' !== strtolower( $stream['host'] ) || empty( $stream['path'] ) || '/radio.mp3' !== $stream['path'] ) {
		return '';
	}

	$cache_key = 'caverna_radio_live_track';
	$cached    = get_transient( $cache_key );
	if ( is_string( $cached ) ) {
		return $cached;
	}

	$response = wp_safe_remote_get(
		'https://radio.cavernaradio.net/status-json.xsl',
		array(
			'timeout'             => 3,
			'redirection'         => 0,
			'limit_response_size' => 32768,
		)
	);

	$track = '';
	if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
		$status  = json_decode( wp_remote_retrieve_body( $response ), true );
		$sources = isset( $status['icestats']['source'] ) ? $status['icestats']['source'] : array();
		if ( ! is_array( $sources ) ) {
			$sources = array();
		} elseif ( isset( $sources['listenurl'] ) ) {
			$sources = array( $sources );
		}

		foreach ( $sources as $source ) {
			if ( ! isset( $source['listenurl'] ) || ! is_string( $source['listenurl'] ) || $stream['path'] !== wp_parse_url( $source['listenurl'], PHP_URL_PATH ) ) {
				continue;
			}

			$title  = isset( $source['title'] ) && is_string( $source['title'] ) ? sanitize_text_field( $source['title'] ) : '';
			$artist = isset( $source['artist'] ) && is_string( $source['artist'] ) ? sanitize_text_field( $source['artist'] ) : '';
			$track  = $title;
			if ( $title && $artist && 0 !== stripos( $title, $artist . ' - ' ) && 0 !== stripos( $title, $artist . ' — ' ) ) {
				$track = $artist . ' — ' . $title;
			}
			break;
		}
	}

	set_transient( $cache_key, $track, 15 );
	return $track;
}

/**
 * AJAX endpoint for refreshing the radio status.
 *
 * @return void
 */
function caverna_ajax_now_playing() {
	$data          = caverna_radio_now_playing_data();
	$data['track'] = caverna_radio_live_track();
	wp_send_json_success( $data );
}
add_action( 'wp_ajax_caverna_now_playing', 'caverna_ajax_now_playing' );
add_action( 'wp_ajax_nopriv_caverna_now_playing', 'caverna_ajax_now_playing' );

/**
 * Register listener messages as private admin records.
 *
 * @return void
 */
function caverna_register_air_message() {
	register_post_type(
		'caverna_air_message',
		array(
			'labels'              => array(
				'name'          => esc_html__( 'Mensajes al aire', 'caverna' ),
				'singular_name' => esc_html__( 'Mensaje al aire', 'caverna' ),
				'menu_name'     => esc_html__( 'Mensajes al aire', 'caverna' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-megaphone',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'caverna_register_air_message' );

/**
 * Store radio page message submissions.
 *
 * @return void
 */
function caverna_handle_air_message() {
	$redirect = wp_get_referer() ? wp_get_referer() : caverna_page_url( 'radio' );

	if ( ! empty( $_POST['air_message_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'mensaje', 'ok', $redirect ) );
		exit;
	}

	if ( ! isset( $_POST['caverna_air_message_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['caverna_air_message_nonce'] ) ), 'caverna_air_message' ) ) {
		wp_safe_redirect( add_query_arg( 'mensaje', 'error', $redirect ) );
		exit;
	}

	$name    = isset( $_POST['air_message_name'] ) ? sanitize_text_field( wp_unslash( $_POST['air_message_name'] ) ) : '';
	$contact = isset( $_POST['air_message_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['air_message_contact'] ) ) : '';
	$type    = isset( $_POST['air_message_type'] ) ? sanitize_key( wp_unslash( $_POST['air_message_type'] ) ) : 'mensaje';
	$message = isset( $_POST['air_message_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['air_message_text'] ) ) : '';

	if ( '' === $name || '' === $message ) {
		wp_safe_redirect( add_query_arg( 'mensaje', 'invalid', $redirect ) );
		exit;
	}

	$type_labels = array(
		'mensaje'  => __( 'Mensaje al aire', 'caverna' ),
		'cancion'  => __( 'Solicitud de cancion', 'caverna' ),
		'saludo'   => __( 'Saludo', 'caverna' ),
		'denuncia' => __( 'Dato / denuncia', 'caverna' ),
	);
	$type_label  = isset( $type_labels[ $type ] ) ? $type_labels[ $type ] : $type_labels['mensaje'];

	$message_id = wp_insert_post(
		array(
			'post_type'    => 'caverna_air_message',
			'post_status'  => 'private',
			'post_title'   => $type_label . ' - ' . $name,
			'post_content' => $message,
		)
	);

	if ( is_wp_error( $message_id ) || ! $message_id ) {
		wp_safe_redirect( add_query_arg( 'mensaje', 'error', $redirect ) );
		exit;
	}

	update_post_meta( $message_id, 'air_message_name', $name );
	update_post_meta( $message_id, 'air_message_contact', $contact );
	update_post_meta( $message_id, 'air_message_type', $type_label );
	update_post_meta( $message_id, 'air_message_source', esc_url_raw( $redirect ) );
	update_post_meta( $message_id, 'air_message_received', current_time( 'mysql' ) );

	caverna_notify_air_message( $message_id, $name, $contact, $type_label, $message );

	wp_safe_redirect( add_query_arg( 'mensaje', 'ok', $redirect ) );
	exit;
}
add_action( 'admin_post_nopriv_caverna_air_message', 'caverna_handle_air_message' );
add_action( 'admin_post_caverna_air_message', 'caverna_handle_air_message' );

/**
 * Email admins when a listener sends a radio message.
 *
 * @param int    $message_id Message post ID.
 * @param string $name Listener name.
 * @param string $contact Listener contact.
 * @param string $type Message type.
 * @param string $message Message body.
 * @return void
 */
function caverna_notify_air_message( $message_id, $name, $contact, $type, $message ) {
	$recipient = get_option( 'admin_email' );

	if ( ! is_email( $recipient ) ) {
		return;
	}

	$body = implode(
		"\n",
		array(
			__( 'Nuevo mensaje para Caverna Radio', 'caverna' ),
			'',
			sprintf( __( 'Tipo: %s', 'caverna' ), $type ),
			sprintf( __( 'Nombre: %s', 'caverna' ), $name ),
			sprintf( __( 'Contacto: %s', 'caverna' ), $contact ? $contact : __( 'No informado', 'caverna' ) ),
			'',
			$message,
			'',
			sprintf( __( 'Ver en WordPress: %s', 'caverna' ), get_edit_post_link( $message_id, 'raw' ) ),
		)
	);

	wp_mail( $recipient, __( 'Nuevo mensaje al aire', 'caverna' ), $body );
}

/**
 * Customize listener message admin columns.
 *
 * @param array $columns Admin columns.
 * @return array
 */
function caverna_air_message_columns( $columns ) {
	return array(
		'cb'      => $columns['cb'],
		'title'   => esc_html__( 'Mensaje', 'caverna' ),
		'type'    => esc_html__( 'Tipo', 'caverna' ),
		'name'    => esc_html__( 'Nombre', 'caverna' ),
		'contact' => esc_html__( 'Contacto', 'caverna' ),
		'date'    => esc_html__( 'Fecha', 'caverna' ),
	);
}
add_filter( 'manage_caverna_air_message_posts_columns', 'caverna_air_message_columns' );

/**
 * Render listener message admin columns.
 *
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function caverna_air_message_column_content( $column, $post_id ) {
	if ( 'type' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'air_message_type', true ) );
	}

	if ( 'name' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'air_message_name', true ) );
	}

	if ( 'contact' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'air_message_contact', true ) );
	}
}
add_action( 'manage_caverna_air_message_posts_custom_column', 'caverna_air_message_column_content', 10, 2 );

/**
 * Add listener message details in admin.
 *
 * @return void
 */
function caverna_air_message_add_meta_boxes() {
	add_meta_box(
		'caverna_air_message_details',
		__( 'Mensaje recibido', 'caverna' ),
		'caverna_air_message_render_details_box',
		'caverna_air_message',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_caverna_air_message', 'caverna_air_message_add_meta_boxes' );

/**
 * Render listener message details.
 *
 * @param WP_Post $post Message post.
 * @return void
 */
function caverna_air_message_render_details_box( $post ) {
	$fields = array(
		__( 'Tipo', 'caverna' )     => get_post_meta( $post->ID, 'air_message_type', true ),
		__( 'Nombre', 'caverna' )   => get_post_meta( $post->ID, 'air_message_name', true ),
		__( 'Contacto', 'caverna' ) => get_post_meta( $post->ID, 'air_message_contact', true ),
		__( 'Origen', 'caverna' )   => get_post_meta( $post->ID, 'air_message_source', true ),
		__( 'Recibido', 'caverna' ) => get_post_meta( $post->ID, 'air_message_received', true ),
	);
	?>
	<table class="widefat striped">
		<tbody>
			<?php foreach ( $fields as $label => $value ) : ?>
				<tr>
					<th scope="row" style="width: 180px;"><?php echo esc_html( $label ); ?></th>
					<td><?php echo esc_html( $value ? $value : __( 'No informado', 'caverna' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Mensaje', 'caverna' ); ?></th>
				<td><?php echo nl2br( esc_html( $post->post_content ) ); ?></td>
			</tr>
		</tbody>
	</table>
	<?php
}

/**
 * Register podcast recording inquiries as private admin records.
 *
 * @return void
 */
function caverna_register_podcast_inquiry() {
	register_post_type(
		'caverna_podcast_lead',
		array(
			'labels'              => array(
				'name'          => esc_html__( 'Consultas podcast', 'caverna' ),
				'singular_name' => esc_html__( 'Consulta podcast', 'caverna' ),
				'menu_name'     => esc_html__( 'Podcast leads', 'caverna' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-microphone',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'caverna_register_podcast_inquiry' );

/**
 * Store podcast recording inquiries.
 *
 * @return void
 */
function caverna_handle_podcast_inquiry() {
	$redirect = wp_get_referer() ? wp_get_referer() : caverna_page_url( 'radio' );

	if ( ! empty( $_POST['podcast_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'podcast', 'ok', $redirect ) );
		exit;
	}

	if ( ! isset( $_POST['caverna_podcast_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['caverna_podcast_nonce'] ) ), 'caverna_podcast_inquiry' ) ) {
		wp_safe_redirect( add_query_arg( 'podcast', 'error', $redirect ) );
		exit;
	}

	$name    = isset( $_POST['podcast_name'] ) ? sanitize_text_field( wp_unslash( $_POST['podcast_name'] ) ) : '';
	$contact = isset( $_POST['podcast_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['podcast_contact'] ) ) : '';
	$project = isset( $_POST['podcast_project'] ) ? sanitize_text_field( wp_unslash( $_POST['podcast_project'] ) ) : '';
	$message = isset( $_POST['podcast_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['podcast_message'] ) ) : '';

	if ( '' === $name || '' === $contact || '' === $project ) {
		wp_safe_redirect( add_query_arg( 'podcast', 'invalid', $redirect ) );
		exit;
	}

	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'caverna_podcast_lead',
			'post_status'  => 'private',
			'post_title'   => $project . ' - ' . $name,
			'post_content' => $message,
		)
	);

	if ( is_wp_error( $lead_id ) || ! $lead_id ) {
		wp_safe_redirect( add_query_arg( 'podcast', 'error', $redirect ) );
		exit;
	}

	update_post_meta( $lead_id, 'podcast_name', $name );
	update_post_meta( $lead_id, 'podcast_contact', $contact );
	update_post_meta( $lead_id, 'podcast_project', $project );
	update_post_meta( $lead_id, 'podcast_source', esc_url_raw( $redirect ) );
	update_post_meta( $lead_id, 'podcast_received', current_time( 'mysql' ) );
	update_post_meta( $lead_id, 'podcast_plan', '$100.000 ARS mensual / 4 horas - $25.000 ARS por hora' );

	caverna_notify_podcast_inquiry( $lead_id, $name, $contact, $project, $message );

	wp_safe_redirect( add_query_arg( 'podcast', 'ok', $redirect ) );
	exit;
}
add_action( 'admin_post_nopriv_caverna_podcast_inquiry', 'caverna_handle_podcast_inquiry' );
add_action( 'admin_post_caverna_podcast_inquiry', 'caverna_handle_podcast_inquiry' );

/**
 * Email admins when a podcast inquiry is submitted.
 *
 * @param int    $lead_id Lead post ID.
 * @param string $name Sender name.
 * @param string $contact Sender contact.
 * @param string $project Project name.
 * @param string $message Notes.
 * @return void
 */
function caverna_notify_podcast_inquiry( $lead_id, $name, $contact, $project, $message ) {
	$recipient = get_option( 'admin_email' );

	if ( ! is_email( $recipient ) ) {
		return;
	}

	$body = implode(
		"\n",
		array(
			__( 'Nueva consulta para grabar podcast en Caverna Radio', 'caverna' ),
			'',
			sprintf( __( 'Proyecto: %s', 'caverna' ), $project ),
			sprintf( __( 'Nombre: %s', 'caverna' ), $name ),
			sprintf( __( 'Contacto: %s', 'caverna' ), $contact ),
			sprintf( __( 'Plan: %s', 'caverna' ), '$100.000 ARS mensual / 4 horas - $25.000 ARS por hora' ),
			'',
			$message ? $message : __( 'Sin comentarios adicionales.', 'caverna' ),
			'',
			sprintf( __( 'Ver en WordPress: %s', 'caverna' ), get_edit_post_link( $lead_id, 'raw' ) ),
		)
	);

	wp_mail( $recipient, __( 'Nueva consulta de podcast', 'caverna' ), $body );
}

/**
 * Customize podcast inquiry admin columns.
 *
 * @param array $columns Admin columns.
 * @return array
 */
function caverna_podcast_inquiry_columns( $columns ) {
	return array(
		'cb'      => $columns['cb'],
		'title'   => esc_html__( 'Proyecto', 'caverna' ),
		'name'    => esc_html__( 'Nombre', 'caverna' ),
		'contact' => esc_html__( 'Contacto', 'caverna' ),
		'plan'    => esc_html__( 'Plan', 'caverna' ),
		'date'    => esc_html__( 'Fecha', 'caverna' ),
	);
}
add_filter( 'manage_caverna_podcast_lead_posts_columns', 'caverna_podcast_inquiry_columns' );

/**
 * Render podcast inquiry admin columns.
 *
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function caverna_podcast_inquiry_column_content( $column, $post_id ) {
	if ( 'name' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'podcast_name', true ) );
	}

	if ( 'contact' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'podcast_contact', true ) );
	}

	if ( 'plan' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'podcast_plan', true ) );
	}
}
add_action( 'manage_caverna_podcast_lead_posts_custom_column', 'caverna_podcast_inquiry_column_content', 10, 2 );

/**
 * Add podcast inquiry details in admin.
 *
 * @return void
 */
function caverna_podcast_inquiry_add_meta_boxes() {
	add_meta_box(
		'caverna_podcast_inquiry_details',
		__( 'Consulta para podcast', 'caverna' ),
		'caverna_podcast_inquiry_render_details_box',
		'caverna_podcast_lead',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_caverna_podcast_lead', 'caverna_podcast_inquiry_add_meta_boxes' );

/**
 * Render podcast inquiry details.
 *
 * @param WP_Post $post Inquiry post.
 * @return void
 */
function caverna_podcast_inquiry_render_details_box( $post ) {
	$fields = array(
		__( 'Proyecto', 'caverna' ) => get_post_meta( $post->ID, 'podcast_project', true ),
		__( 'Nombre', 'caverna' )   => get_post_meta( $post->ID, 'podcast_name', true ),
		__( 'Contacto', 'caverna' ) => get_post_meta( $post->ID, 'podcast_contact', true ),
		__( 'Plan', 'caverna' )     => get_post_meta( $post->ID, 'podcast_plan', true ),
		__( 'Origen', 'caverna' )   => get_post_meta( $post->ID, 'podcast_source', true ),
		__( 'Recibido', 'caverna' ) => get_post_meta( $post->ID, 'podcast_received', true ),
	);
	?>
	<table class="widefat striped">
		<tbody>
			<?php foreach ( $fields as $label => $value ) : ?>
				<tr>
					<th scope="row" style="width: 180px;"><?php echo esc_html( $label ); ?></th>
					<td><?php echo esc_html( $value ? $value : __( 'No informado', 'caverna' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Comentarios', 'caverna' ); ?></th>
				<td><?php echo nl2br( esc_html( $post->post_content ? $post->post_content : __( 'Sin comentarios adicionales.', 'caverna' ) ) ); ?></td>
			</tr>
		</tbody>
	</table>
	<?php
}

/**
 * Register newsletter subscribers in the admin.
 *
 * @return void
 */
function caverna_register_newsletter_subscriber() {
	register_post_type(
		'caverna_subscriber',
		array(
			'labels'              => array(
				'name'          => esc_html__( 'Suscriptores', 'caverna' ),
				'singular_name' => esc_html__( 'Suscriptor', 'caverna' ),
				'menu_name'     => esc_html__( 'Newsletter', 'caverna' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-email-alt2',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'caverna_register_newsletter_subscriber' );

/**
 * Store newsletter form submissions.
 *
 * @return void
 */
function caverna_handle_newsletter_subscribe() {
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	if ( ! empty( $_POST['newsletter_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'ok', $redirect ) );
		exit;
	}

	if ( ! isset( $_POST['caverna_newsletter_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['caverna_newsletter_nonce'] ) ), 'caverna_newsletter_subscribe' ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'error', $redirect ) );
		exit;
	}

	$name      = isset( $_POST['newsletter_name'] ) ? sanitize_text_field( wp_unslash( $_POST['newsletter_name'] ) ) : '';
	$email     = isset( $_POST['newsletter_email'] ) ? sanitize_email( wp_unslash( $_POST['newsletter_email'] ) ) : '';
	$interests = isset( $_POST['newsletter_interests'] ) && is_array( $_POST['newsletter_interests'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['newsletter_interests'] ) ) : array();
	$consent   = ! empty( $_POST['newsletter_consent'] );

	if ( ! is_email( $email ) || ! $consent ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'invalid', $redirect ) );
		exit;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'caverna_subscriber',
			'title'          => $email,
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( $existing ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'exists', $redirect ) );
		exit;
	}

	$subscriber_id = wp_insert_post(
		array(
			'post_type'   => 'caverna_subscriber',
			'post_status' => 'private',
			'post_title'  => $name ? $name . ' - ' . $email : $email,
		)
	);

	if ( is_wp_error( $subscriber_id ) || ! $subscriber_id ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'error', $redirect ) );
		exit;
	}

	update_post_meta( $subscriber_id, 'subscriber_name', $name );
	update_post_meta( $subscriber_id, 'subscriber_email', $email );
	update_post_meta( $subscriber_id, 'subscriber_source', esc_url_raw( $redirect ) );
	update_post_meta( $subscriber_id, 'subscriber_interests', implode( ', ', $interests ) );
	update_post_meta( $subscriber_id, 'subscriber_consent', current_time( 'mysql' ) );

	caverna_notify_newsletter_subscriber( $subscriber_id, $name, $email, $interests, $redirect );

	wp_safe_redirect( add_query_arg( 'newsletter', 'ok', $redirect ) );
	exit;
}
add_action( 'admin_post_nopriv_caverna_newsletter_subscribe', 'caverna_handle_newsletter_subscribe' );
add_action( 'admin_post_caverna_newsletter_subscribe', 'caverna_handle_newsletter_subscribe' );

/**
 * Notify the site administrator when a subscriber registers.
 *
 * @param int    $subscriber_id Subscriber post ID.
 * @param string $name Subscriber name.
 * @param string $email Subscriber email.
 * @param array  $interests Selected interests.
 * @param string $source Signup source URL.
 * @return void
 */
function caverna_notify_newsletter_subscriber( $subscriber_id, $name, $email, $interests, $source ) {
	$recipient = get_option( 'admin_email' );

	if ( ! is_email( $recipient ) ) {
		return;
	}

	$body = implode(
		"\n",
		array(
			__( 'Nuevo registro de newsletter en Caverna Radio', 'caverna' ),
			'',
			sprintf( __( 'Nombre: %s', 'caverna' ), $name ? $name : __( 'No informado', 'caverna' ) ),
			sprintf( __( 'Email: %s', 'caverna' ), $email ),
			sprintf( __( 'Intereses: %s', 'caverna' ), $interests ? implode( ', ', $interests ) : __( 'No informado', 'caverna' ) ),
			sprintf( __( 'Origen: %s', 'caverna' ), $source ),
			sprintf( __( 'Consentimiento: %s', 'caverna' ), current_time( 'mysql' ) ),
			'',
			sprintf( __( 'Ver registro: %s', 'caverna' ), get_edit_post_link( $subscriber_id, 'raw' ) ),
		)
	);

	wp_mail(
		$recipient,
		__( 'Nuevo suscriptor de Caverna Radio', 'caverna' ),
		$body,
		array( 'Reply-To: ' . ( $name ? $name : 'Caverna Radio' ) . ' <' . $email . '>' )
	);
}

/**
 * Customize newsletter subscriber admin columns.
 *
 * @param array $columns Admin columns.
 * @return array
 */
function caverna_subscriber_columns( $columns ) {
	return array(
		'cb'                => $columns['cb'],
		'title'             => esc_html__( 'Correo', 'caverna' ),
		'subscriber_name'   => esc_html__( 'Nombre', 'caverna' ),
		'interests'         => esc_html__( 'Intereses', 'caverna' ),
		'subscriber_source' => esc_html__( 'Origen', 'caverna' ),
		'date'              => esc_html__( 'Fecha', 'caverna' ),
	);
}
add_filter( 'manage_caverna_subscriber_posts_columns', 'caverna_subscriber_columns' );

/**
 * Render newsletter subscriber custom columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function caverna_subscriber_column_content( $column, $post_id ) {
	if ( 'subscriber_source' === $column ) {
		$source = get_post_meta( $post_id, 'subscriber_source', true );
		echo $source ? esc_url( $source ) : '&mdash;';
	}

	if ( 'subscriber_name' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'subscriber_name', true ) );
	}

	if ( 'interests' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'subscriber_interests', true ) );
	}
}
add_action( 'manage_caverna_subscriber_posts_custom_column', 'caverna_subscriber_column_content', 10, 2 );

/**
 * Add subscriber detail box in the admin.
 *
 * @return void
 */
function caverna_subscriber_add_meta_boxes() {
	if ( ! function_exists( 'add_meta_box' ) ) {
		return;
	}

	add_meta_box(
		'caverna_subscriber_details',
		__( 'Datos del suscriptor', 'caverna' ),
		'caverna_subscriber_render_details_box',
		'caverna_subscriber',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_caverna_subscriber', 'caverna_subscriber_add_meta_boxes' );

/**
 * Render subscriber details.
 *
 * @param WP_Post $post Subscriber post.
 * @return void
 */
function caverna_subscriber_render_details_box( $post ) {
	$fields = array(
		__( 'Nombre', 'caverna' )        => get_post_meta( $post->ID, 'subscriber_name', true ),
		__( 'Email', 'caverna' )         => get_post_meta( $post->ID, 'subscriber_email', true ),
		__( 'Intereses', 'caverna' )     => get_post_meta( $post->ID, 'subscriber_interests', true ),
		__( 'Origen', 'caverna' )        => get_post_meta( $post->ID, 'subscriber_source', true ),
		__( 'Consentimiento', 'caverna' ) => get_post_meta( $post->ID, 'subscriber_consent', true ),
	);
	?>
	<table class="widefat striped">
		<tbody>
			<?php foreach ( $fields as $label => $value ) : ?>
				<tr>
					<th scope="row" style="width: 180px;"><?php echo esc_html( $label ); ?></th>
					<td>
						<?php if ( is_email( $value ) ) : ?>
							<a href="mailto:<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $value ); ?></a>
						<?php elseif ( 0 === strpos( (string) $value, 'http' ) ) : ?>
							<a href="<?php echo esc_url( $value ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $value ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $value ? $value : __( 'No informado', 'caverna' ) ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Render newsletter signup form.
 *
 * @return void
 */
function caverna_newsletter_form( $variant = '' ) {
	$status  = isset( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : '';
	$classes = 'newsletter-signup';
	$interests = array(
		'cultura'  => __( 'Cultura', 'caverna' ),
		'cannabis' => __( 'Cannabis', 'caverna' ),
		'musica'   => __( 'Musica', 'caverna' ),
		'politica' => __( 'Politica', 'caverna' ),
		'eventos'  => __( 'Eventos', 'caverna' ),
	);

	if ( 'inline' === $variant ) {
		$classes .= ' newsletter-signup--inline';
	} else {
		$classes .= ' content-layout content-layout--narrow';
	}
	?>
	<section class="<?php echo esc_attr( $classes ); ?>">
		<div class="newsletter-signup__content">
			<p class="advertising-kicker"><?php esc_html_e( 'Newsletter', 'caverna' ); ?></p>
			<h2><?php esc_html_e( 'Recibi novedades de Caverna Radio', 'caverna' ); ?></h2>
			<p><?php esc_html_e( 'Dejanos tu correo para recibir notas, podcasts, novedades y acciones especiales.', 'caverna' ); ?></p>
		</div>
		<form class="newsletter-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="caverna_newsletter_subscribe">
			<?php wp_nonce_field( 'caverna_newsletter_subscribe', 'caverna_newsletter_nonce' ); ?>
			<label for="newsletter_name"><?php esc_html_e( 'Nombre', 'caverna' ); ?></label>
			<input id="newsletter_name" type="text" name="newsletter_name" placeholder="<?php esc_attr_e( 'Tu nombre', 'caverna' ); ?>" autocomplete="name">
			<label for="newsletter_email"><?php esc_html_e( 'Correo electronico', 'caverna' ); ?></label>
			<input id="newsletter_email" type="email" name="newsletter_email" placeholder="<?php esc_attr_e( 'tu@email.com', 'caverna' ); ?>" autocomplete="email" required>
			<fieldset class="newsletter-interests">
				<legend><?php esc_html_e( 'Intereses', 'caverna' ); ?></legend>
				<?php foreach ( $interests as $label ) : ?>
					<label>
						<input type="checkbox" name="newsletter_interests[]" value="<?php echo esc_attr( $label ); ?>">
						<span><?php echo esc_html( $label ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<label class="newsletter-consent">
				<input type="checkbox" name="newsletter_consent" value="1" required>
				<span><?php esc_html_e( 'Acepto recibir novedades de Caverna Radio y entiendo que puedo solicitar la baja cuando quiera.', 'caverna' ); ?></span>
			</label>
			<label class="newsletter-hp" for="newsletter_website"><?php esc_html_e( 'Sitio web', 'caverna' ); ?></label>
			<input class="newsletter-hp" id="newsletter_website" type="text" name="newsletter_website" tabindex="-1" autocomplete="off">
			<button type="submit"><?php esc_html_e( 'Registrarme', 'caverna' ); ?></button>
			<?php if ( 'ok' === $status ) : ?>
				<p class="newsletter-message"><?php esc_html_e( 'Listo, ya quedaste registrado.', 'caverna' ); ?></p>
			<?php elseif ( 'exists' === $status ) : ?>
				<p class="newsletter-message"><?php esc_html_e( 'Ese correo ya estaba registrado.', 'caverna' ); ?></p>
			<?php elseif ( $status ) : ?>
				<p class="newsletter-message newsletter-message--error"><?php esc_html_e( 'No pudimos registrar ese correo. Revisalo e intenta de nuevo.', 'caverna' ); ?></p>
			<?php endif; ?>
		</form>
	</section>
	<?php
}

/**
 * Export newsletter subscribers as CSV for administrators.
 *
 * @return void
 */
function caverna_export_newsletter_subscribers() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tenes permisos para exportar suscriptores.', 'caverna' ) );
	}

	check_admin_referer( 'caverna_export_newsletter' );

	$subscribers = get_posts(
		array(
			'post_type'      => 'caverna_subscriber',
			'post_status'    => 'private',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=caverna-newsletter.csv' );

	$output = fopen( 'php://output', 'w' );
	fputcsv( $output, array( 'nombre', 'email', 'intereses', 'origen', 'consentimiento', 'fecha' ) );

	foreach ( $subscribers as $subscriber ) {
		fputcsv(
			$output,
			array(
				get_post_meta( $subscriber->ID, 'subscriber_name', true ),
				get_post_meta( $subscriber->ID, 'subscriber_email', true ),
				get_post_meta( $subscriber->ID, 'subscriber_interests', true ),
				get_post_meta( $subscriber->ID, 'subscriber_source', true ),
				get_post_meta( $subscriber->ID, 'subscriber_consent', true ),
				get_the_date( 'c', $subscriber ),
			)
		);
	}

	fclose( $output );
	exit;
}
add_action( 'admin_post_caverna_export_newsletter', 'caverna_export_newsletter_subscribers' );

/**
 * Add export action to subscriber admin.
 *
 * @return void
 */
function caverna_newsletter_admin_export_link() {
	$screen = get_current_screen();

	if ( ! $screen || 'edit-caverna_subscriber' !== $screen->id ) {
		return;
	}

	$url = wp_nonce_url( admin_url( 'admin-post.php?action=caverna_export_newsletter' ), 'caverna_export_newsletter' );
	echo '<div class="notice notice-info"><p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Exportar correos CSV', 'caverna' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'caverna_newsletter_admin_export_link' );

/**
 * Register the radio tools admin page.
 *
 * @return void
 */
function caverna_radio_tools_admin_menu() {
	add_menu_page(
		__( 'Herramientas de radio', 'caverna' ),
		__( 'Radio Tools', 'caverna' ),
		'edit_posts',
		'caverna-radio-tools',
		'caverna_radio_tools_page',
		'dashicons-controls-volumeon',
		26
	);
}
add_action( 'admin_menu', 'caverna_radio_tools_admin_menu' );

/**
 * Save radio tools settings.
 *
 * @return void
 */
function caverna_save_radio_tools() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tenes permisos para editar la radio.', 'caverna' ) );
	}

	check_admin_referer( 'caverna_save_radio_tools' );

	$fields = array(
		'caverna_now_playing_title'    => 'sanitize_text_field',
		'caverna_now_playing_program'  => 'sanitize_text_field',
		'caverna_now_playing_category' => 'sanitize_text_field',
		'caverna_now_playing_artwork'  => 'esc_url_raw',
	);

	foreach ( $fields as $field => $callback ) {
		$value = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
		update_option( $field, call_user_func( $callback, $value ) );
	}

	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=caverna-radio-tools' ) ) );
	exit;
}
add_action( 'admin_post_caverna_save_radio_tools', 'caverna_save_radio_tools' );

/**
 * Enqueue admin assets for the radio tools page.
 *
 * @param string $hook Current admin hook.
 * @return void
 */
function caverna_radio_tools_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( 'toplevel_page_caverna-radio-tools' !== $hook && ( ! $screen || 'caverna_sponsor' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script( 'caverna-radio-tools-admin', get_template_directory_uri() . '/assets/js/radio-tools-admin.js', array(), (string) filemtime( get_template_directory() . '/assets/js/radio-tools-admin.js' ), true );
}
add_action( 'admin_enqueue_scripts', 'caverna_radio_tools_admin_assets' );

/**
 * Render the radio tools admin page.
 *
 * @return void
 */
function caverna_radio_tools_page() {
	$now_playing = caverna_radio_now_playing_data();
	?>
	<div class="wrap caverna-radio-tools">
		<h1><?php esc_html_e( 'Herramientas de radio', 'caverna' ); ?></h1>

		<?php if ( isset( $_GET['updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Estado de radio actualizado.', 'caverna' ); ?></p></div>
		<?php endif; ?>

		<div style="display: grid; gap: 24px; grid-template-columns: minmax(0, 1fr); max-width: 1120px;">
			<section class="card" style="max-width: none;">
				<h2><?php esc_html_e( 'Esta sonando', 'caverna' ); ?></h2>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="caverna_save_radio_tools">
					<?php wp_nonce_field( 'caverna_save_radio_tools' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="caverna_now_playing_category"><?php esc_html_e( 'Estado', 'caverna' ); ?></label></th>
							<td><input class="regular-text" id="caverna_now_playing_category" name="caverna_now_playing_category" value="<?php echo esc_attr( $now_playing['category'] ); ?>" placeholder="<?php esc_attr_e( 'EN VIVO', 'caverna' ); ?>"></td>
						</tr>
						<tr>
						<th scope="row"><label for="caverna_now_playing_title"><?php esc_html_e( 'Título del reproductor', 'caverna' ); ?></label></th>
						<td><input class="regular-text" id="caverna_now_playing_title" name="caverna_now_playing_title" value="<?php echo esc_attr( $now_playing['title'] ); ?>" placeholder="<?php esc_attr_e( 'Caverna Radio', 'caverna' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="caverna_now_playing_program"><?php esc_html_e( 'Programa / detalle', 'caverna' ); ?></label></th>
						<td><input class="regular-text" id="caverna_now_playing_program" name="caverna_now_playing_program" value="<?php echo esc_attr( $now_playing['program'] ); ?>" placeholder="<?php esc_attr_e( 'Música online 24/7 desde el sur', 'caverna' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="caverna_now_playing_artwork"><?php esc_html_e( 'Portada URL', 'caverna' ); ?></label></th>
							<td>
								<input class="regular-text" id="caverna_now_playing_artwork" name="caverna_now_playing_artwork" value="<?php echo esc_url( $now_playing['artwork'] ); ?>" placeholder="https://">
								<button class="button" type="button" data-caverna-media-target="caverna_now_playing_artwork"><?php esc_html_e( 'Elegir imagen', 'caverna' ); ?></button>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Actualizar estado', 'caverna' ) ); ?>
				</form>
			</section>

			<section class="card" style="max-width: none;">
				<h2><?php esc_html_e( 'Generador de placas para Instagram', 'caverna' ); ?></h2>
				<div style="display: grid; gap: 20px; grid-template-columns: minmax(260px, 360px) minmax(0, 540px); align-items: start;">
					<div>
						<p>
							<label for="caverna_plate_category"><strong><?php esc_html_e( 'Categoria', 'caverna' ); ?></strong></label><br>
							<input class="widefat" id="caverna_plate_category" type="text" value="CAVERNA RADIO">
						</p>
						<p>
							<label for="caverna_plate_title"><strong><?php esc_html_e( 'Titulo', 'caverna' ); ?></strong></label><br>
							<textarea class="widefat" id="caverna_plate_title" rows="4">Nueva placa de Caverna Radio</textarea>
						</p>
						<p>
							<label for="caverna_plate_image"><strong><?php esc_html_e( 'Imagen', 'caverna' ); ?></strong></label><br>
							<input id="caverna_plate_image" type="file" accept="image/*">
						</p>
						<p>
							<button class="button button-primary" type="button" id="caverna_plate_download"><?php esc_html_e( 'Descargar PNG', 'caverna' ); ?></button>
						</p>
					</div>
					<canvas id="caverna_plate_canvas" width="1080" height="1080" style="width: 100%; max-width: 540px; border: 1px solid #ccd0d4; background: #050005;"></canvas>
				</div>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Render popular posts for inline home placement.
 *
 * @param array $exclude_ids Post IDs to exclude.
 * @return void
 */
function caverna_render_popular_posts_block( $exclude_ids = array() ) {
	global $post;

	$query_args = array(
		'post_type'           => 'post',
		'posts_per_page'      => 4,
		'orderby'             => 'comment_count date',
		'order'               => 'DESC',
		'post__not_in'        => array_map( 'absint', $exclude_ids ),
		'ignore_sticky_posts' => 1,
	);

	$popular_query = new WP_Query( $query_args );
	$popular_posts = $popular_query->posts;

	if ( count( $popular_posts ) < 4 && ! empty( $query_args['post__not_in'] ) ) {
		$fallback_args                   = $query_args;
		$fallback_args['posts_per_page'] = 4 - count( $popular_posts );
		$fallback_args['post__not_in']   = wp_list_pluck( $popular_posts, 'ID' );
		$fallback_query                  = new WP_Query( $fallback_args );
		$popular_posts                   = array_merge( $popular_posts, $fallback_query->posts );
	}

	if ( ! $popular_posts ) {
		return;
	}
	?>
	<section class="popular-inline home-section--popular" aria-labelledby="popular-inline-title">
		<div class="home-section__header">
			<div>
				<p class="advertising-kicker"><?php esc_html_e( 'Lecturas recomendadas', 'caverna' ); ?></p>
				<h2 id="popular-inline-title" class="section-title"><?php esc_html_e( 'Mas leidas y comentadas', 'caverna' ); ?></h2>
				<p class="popular-inline__intro"><?php esc_html_e( 'Cuatro notas para seguir el pulso de la comunidad despues del newsletter.', 'caverna' ); ?></p>
			</div>
			<a class="read-more-link" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Ver archivo', 'caverna' ); ?></a>
		</div>
		<div class="secondary-grid popular-inline__grid">
			<?php
			foreach ( array_slice( $popular_posts, 0, 4 ) as $post ) :
				setup_postdata( $post );
				get_template_part( 'template-parts/content', 'secondary' );
			endforeach;
			wp_reset_postdata();
			?>
		</div>
	</section>
	<?php
}

/**
 * Pick between adsense and own ad on each page load.
 *
 * @param string $adsense AdSense or external ad code.
 * @param string $own Own ad HTML.
 * @return string
 */
function caverna_pick_ad( $adsense, $own ) {
	$adsense = trim( (string) $adsense );
	$own     = trim( (string) $own );

	if ( $adsense && $own ) {
		return wp_rand( 0, 1 ) ? $adsense : $own;
	}

	return $adsense ? $adsense : $own;
}

/**
 * Render the default in-house ad artwork.
 *
 * @param string $format horizontal|vertical.
 * @return string
 */
function caverna_default_ad( $format = 'horizontal' ) {
	$is_vertical = 'vertical' === $format;
	$horizontal  = caverna_default_ad_image( 'horizontal', 'png' );
	$vertical    = caverna_default_ad_image( 'vertical', 'png' );
	$horizontal_webp = caverna_default_ad_image( 'horizontal' );
	$vertical_webp   = caverna_default_ad_image( 'vertical' );
	$class       = $is_vertical ? 'caverna-house-ad--vertical' : 'caverna-house-ad--horizontal';
	$ad_url      = caverna_advertising_url();
	$image       = sprintf(
		'<picture><source srcset="%1$s" type="image/webp"><img src="%2$s" alt="%3$s" loading="eager" decoding="async" fetchpriority="high"></picture>',
		esc_url( $horizontal_webp ),
		esc_url( $is_vertical ? $vertical : $horizontal ),
		esc_attr__( 'Publicite aqui en Caverna Radio', 'caverna' )
	);

	if ( $is_vertical ) {
		$image = sprintf(
			'<picture><source srcset="%1$s" media="(min-width: 64em)" type="image/webp"><source srcset="%2$s" media="(min-width: 64em)">%3$s</picture>',
			esc_url( $vertical_webp ),
			esc_url( $vertical ),
			sprintf(
				'<source srcset="%1$s" type="image/webp"><img src="%2$s" alt="%3$s" loading="eager" decoding="async" fetchpriority="high">',
				esc_url( $horizontal_webp ),
				esc_url( $horizontal ),
				esc_attr__( 'Publicite aqui en Caverna Radio', 'caverna' )
			)
		);
	}

	return sprintf(
		'<a class="caverna-house-ad %1$s" href="%2$s">%3$s</a>',
		esc_attr( $class ),
		esc_url( $ad_url ),
		$image
	);
}

function caverna_default_ad_image( $format, $extension = 'webp' ) {
	return get_template_directory_uri() . '/assets/ads/publicite-aqui-' . $format . '.' . $extension;
}

/**
 * Estimate reading time for a post.
 *
 * @param int|null $post_id Post ID.
 * @return int
 */
function caverna_reading_time_minutes( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$content = get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );

	return max( 1, (int) ceil( $words / 220 ) );
}

/**
 * Render estimated reading time.
 *
 * @return void
 */
function caverna_reading_time_markup() {
	printf(
		'<span class="reading-time">%s</span>',
		esc_html(
			sprintf(
				/* translators: %d: reading time in minutes. */
				_n( '%d min de lectura', '%d min de lectura', caverna_reading_time_minutes(), 'caverna' ),
				caverna_reading_time_minutes()
			)
		)
	);
}

/**
 * Render compact post metadata for cards.
 *
 * @return void
 */
function caverna_card_meta() {
	if ( 'post' !== get_post_type() ) {
		return;
	}
	?>
	<div class="card-meta">
		<?php
		$categories = get_the_category();
		if ( $categories ) :
			?>
			<a class="card-meta__category" href="<?php echo esc_url( get_category_link( $categories[0] ) ); ?>"><?php echo esc_html( $categories[0]->name ); ?></a>
		<?php endif; ?>
		<?php caverna_reading_time_markup(); ?>
		<?php
		$comment_count = get_comments_number();
		if ( $comment_count > 0 ) :
			?>
			<span class="card-meta__comments">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: comment count. */
						_n( '%d comentario', '%d comentarios', $comment_count, 'caverna' ),
						$comment_count
					)
				);
				?>
			</span>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render branded fallback when a post has no thumbnail.
 *
 * @param string $class_name Extra class name.
 * @return void
 */
function caverna_post_visual_fallback( $class_name = '' ) {
	?>
	<a class="post-visual-fallback <?php echo esc_attr( $class_name ); ?>" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
		<span><?php esc_html_e( 'Caverna Radio', 'caverna' ); ?></span>
	</a>
	<?php
}

/**
 * Get the advertising landing page URL, falling back to email.
 *
 * @return string
 */
function caverna_advertising_url() {
	$page = get_page_by_path( 'publicite-con-nosotros' );

	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}

	return 'mailto:' . sanitize_email( get_option( 'admin_email' ) ) . '?subject=' . rawurlencode( __( 'Quiero publicitar en Caverna Radio', 'caverna' ) );
}

/**
 * Get a published page URL by slug.
 *
 * @param string $slug Page slug.
 * @return string
 */
function caverna_page_url( $slug ) {
	$page = get_page_by_path( $slug );

	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}

	return home_url( '/' . trim( $slug, '/' ) . '/' );
}

/**
 * Ensure the native radio page exists so /radio can use page-radio.php.
 *
 * @return void
 */
function caverna_ensure_radio_page() {
	$existing_page = get_page_by_path( 'radio' );

	if ( $existing_page instanceof WP_Post ) {
		if ( 'page-radio.php' !== get_page_template_slug( $existing_page ) ) {
			update_post_meta( $existing_page->ID, '_wp_page_template', 'page-radio.php' );
		}

		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'Radio', 'caverna' ),
			'post_name'    => 'radio',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		),
		true
	);

	if ( ! is_wp_error( $page_id ) ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-radio.php' );
		update_option( 'caverna_radio_page_created', (int) $page_id );
	}
}
add_action( 'after_switch_theme', 'caverna_ensure_radio_page' );

/**
 * Create the radio page once for already-active installs after this update ships.
 *
 * @return void
 */
function caverna_maybe_create_radio_page() {
	if ( get_option( 'caverna_radio_page_checked' ) ) {
		return;
	}

	caverna_ensure_radio_page();
	update_option( 'caverna_radio_page_checked', 1 );
}
add_action( 'admin_init', 'caverna_maybe_create_radio_page' );

/**
 * Get the configured advertising contact name.
 *
 * @return string
 */
function caverna_advertising_contact_name() {
	return get_theme_mod( 'caverna_ad_contact_name', 'Surco' );
}

/**
 * Get the configured advertising WhatsApp number.
 *
 * @return string
 */
function caverna_advertising_whatsapp_number() {
	return preg_replace( '/\D+/', '', get_theme_mod( 'caverna_ad_whatsapp', '5492901471028' ) );
}

/**
 * Get the configured advertising WhatsApp message.
 *
 * @return string
 */
function caverna_advertising_whatsapp_message() {
	return get_theme_mod( 'caverna_ad_whatsapp_message', 'Hola, quiero recibir informacion sobre los planes publicitarios de Caverna Radio y Surco.ar.' );
}

/**
 * Build WhatsApp URL for advertising inquiries.
 *
 * @return string
 */
function caverna_advertising_whatsapp_url() {
	$number  = caverna_advertising_whatsapp_number();
	$message = caverna_advertising_whatsapp_message();

	if ( ! $number ) {
		return caverna_advertising_url();
	}

	return 'https://wa.me/' . rawurlencode( $number ) . '?text=' . rawurlencode( $message );
}

/**
 * Customize selected document titles.
 *
 * @param string $title Document title.
 * @return string
 */
function caverna_document_title( $title ) {
	if ( is_page( 'publicite-con-nosotros' ) ) {
		return __( 'Publicita en Caverna Radio | Publicidad digital en Ushuaia', 'caverna' );
	}

	if ( is_page( 'radio' ) ) {
		return __( 'Caverna Radio en vivo | Radio online desde Ushuaia', 'caverna' );
	}

	return $title;
}
add_filter( 'pre_get_document_title', 'caverna_document_title' );

/**
 * Get configured social media links.
 *
 * @return array
 */
function caverna_social_links() {
	$networks = array(
		'instagram' => __( 'Instagram', 'caverna' ),
		'facebook'  => __( 'Facebook', 'caverna' ),
		'youtube'   => __( 'YouTube', 'caverna' ),
		'tiktok'    => __( 'TikTok', 'caverna' ),
		'x'         => __( 'X / Twitter', 'caverna' ),
		'spotify'   => __( 'Spotify', 'caverna' ),
	);
	$links    = array();

	foreach ( $networks as $key => $label ) {
		$url = trim( (string) get_theme_mod( 'caverna_social_' . $key, '' ) );

		if ( $url ) {
			$links[ $key ] = array(
				'label' => $label,
				'url'   => esc_url_raw( $url ),
			);
		}
	}

	return $links;
}

/**
 * Render social links.
 *
 * @param string $class_name Wrapper class.
 * @return void
 */
function caverna_social_links_markup( $class_name = 'social-links' ) {
	$links = caverna_social_links();

	if ( ! $links ) {
		return;
	}
	?>
	<nav class="<?php echo esc_attr( $class_name ); ?>" aria-label="<?php esc_attr_e( 'Redes sociales', 'caverna' ); ?>">
		<?php foreach ( $links as $network => $link ) : ?>
			<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $link['label'] ); ?>">
				<?php echo caverna_social_icon( $network ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $link['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * Return a compact SVG icon for a social network.
 *
 * @param string $network Network key.
 * @return string
 */
function caverna_social_icon( $network ) {
	$icons = array(
		'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.2" cy="6.8" r="0.9"></circle></svg>',
		'facebook'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 8h3V4h-3c-3.1 0-5 1.9-5 5v3H6v4h3v4h4v-4h3.2l.8-4h-4V9c0-.7.3-1 1-1Z"></path></svg>',
		'youtube'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 8.2a3 3 0 0 0-2.1-2.1C17 5.6 12 5.6 12 5.6s-5 0-6.9.5A3 3 0 0 0 3 8.2 31 31 0 0 0 2.5 12c0 1.3.1 2.6.5 3.8a3 3 0 0 0 2.1 2.1c1.9.5 6.9.5 6.9.5s5 0 6.9-.5a3 3 0 0 0 2.1-2.1c.4-1.2.5-2.5.5-3.8s-.1-2.6-.5-3.8Z"></path><path d="m10 15 5.2-3L10 9v6Z"></path></svg>',
		'tiktok'    => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3c.4 3 2.1 4.8 5 5.1v3.4a8 8 0 0 1-5-1.6v5.8a5.3 5.3 0 1 1-5.3-5.3c.4 0 .8 0 1.2.1v3.7a2 2 0 0 0-1.2-.4 1.9 1.9 0 1 0 1.9 1.9V3H14Z"></path></svg>',
		'x'         => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4l16 16"></path><path d="M20 4L4 20"></path></svg>',
		'spotify'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8"></circle><path d="M8.4 10.1c2.5-.7 5.2-.5 7.3.7"></path><path d="M8.9 13c1.9-.5 4-.4 5.8.6"></path><path d="M9.5 15.6c1.3-.3 2.7-.2 4 .5"></path></svg>',
	);

	return isset( $icons[ $network ] ) ? $icons[ $network ] : '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8"></circle></svg>';
}

/**
 * Get editable advertising package text.
 *
 * @return array
 */
function caverna_advertising_packages() {
	$default = array(
		'Web destacada|Banners en portada, notas o secciones para mantener tu marca visible mientras la audiencia navega.',
		'Radio online|Menciones, placas y presencia integrada en la transmision digital de Caverna Radio.',
		'Web + radio online|Un paquete combinado para estar presente en el sitio y reforzar el mensaje en la radio online.',
		'Campanas locales|Acciones para comercios, eventos, marcas locales y emprendimientos que necesitan llegada concreta.',
	);
	$raw     = get_theme_mod( 'caverna_ad_packages', implode( "\n", $default ) );
	$lines   = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
	$items   = array();

	foreach ( $lines as $line ) {
		$parts   = array_map( 'trim', explode( '|', $line, 2 ) );
		$items[] = array(
			'title' => $parts[0],
			'text'  => isset( $parts[1] ) ? $parts[1] : '',
		);
	}

	return $items;
}

/**
 * Print lightweight SEO and social metadata.
 *
 * @return void
 */
function caverna_seo_meta() {
	$description = get_bloginfo( 'description' );
	$title       = wp_get_document_title();
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$host        = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : wp_parse_url( home_url(), PHP_URL_HOST );
	$url         = set_url_scheme( 'http://' . $host . $request_uri );
	$image       = get_template_directory_uri() . '/assets/caverna-og.png';
	$image_width = 1200;
	$image_height = 630;
	$type        = 'website';
	$canonical   = $url;
	$schemas     = array();

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 28 );
			$url         = get_permalink( $post );
			$canonical   = $url;
			$type        = 'post' === get_post_type( $post ) ? 'article' : 'website';
			if ( has_post_thumbnail( $post ) ) {
				$thumbnail_id = get_post_thumbnail_id( $post );
				$image_data   = wp_get_attachment_image_src( $thumbnail_id, 'caverna-wide' );
				if ( $image_data ) {
					$image        = $image_data[0];
					$image_width  = (int) $image_data[1];
					$image_height = (int) $image_data[2];
				}
			}

			if ( 'post' === get_post_type( $post ) ) {
				$schemas[] = array(
					'@context'         => 'https://schema.org',
					'@type'            => 'Article',
					'headline'         => get_the_title( $post ),
					'description'      => wp_trim_words( wp_strip_all_tags( $description ), 32 ),
					'url'              => $url,
					'image'            => $image,
					'datePublished'    => get_the_date( DATE_W3C, $post ),
					'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
					'author'           => array(
						'@type' => 'Person',
						'name'  => get_the_author_meta( 'display_name', (int) $post->post_author ),
					),
					'publisher'        => array(
						'@type' => 'NewsMediaOrganization',
						'name'  => get_bloginfo( 'name' ),
						'url'   => home_url( '/' ),
						'logo'  => array(
							'@type' => 'ImageObject',
							'url'   => caverna_optimized_logo_url( '320' ),
						),
					),
					'mainEntityOfPage' => array(
						'@type' => 'WebPage',
						'@id'   => $url,
					),
				);
			} elseif ( is_page( 'publicite-con-nosotros' ) ) {
				$title       = __( 'Publicita en Caverna Radio | Publicidad digital en Ushuaia', 'caverna' );
				$description = __( 'Suma tu comercio, emprendimiento o marca a Caverna Radio. Publicidad digital local en Ushuaia con radio online, sitio web, redes sociales y servicios de Surco.ar.', 'caverna' );
			} elseif ( is_page( 'radio' ) ) {
				$title       = __( 'Caverna Radio en vivo | Radio online desde Ushuaia', 'caverna' );
				$description = __( 'Escucha Caverna Radio en vivo. Musica online, cultura y contenidos alternativos desde Ushuaia, con transmision digital 24/7.', 'caverna' );
			}
		}
	} elseif ( is_archive() ) {
		$description = wp_strip_all_tags( get_the_archive_description() );
		if ( ! $description ) {
			$description = sprintf( __( 'Notas, cultura y contenidos independientes de %s.', 'caverna' ), get_bloginfo( 'name' ) );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term_link = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $term_link ) ) {
				$canonical = $term_link;
			}
		}
	} elseif ( is_search() ) {
		$description = sprintf( __( 'Resultados de busqueda en %s.', 'caverna' ), get_bloginfo( 'name' ) );
		$canonical   = get_search_link();
	}

	$description = $description ? $description : 'Caverna Radio: comunicacion alternativa desde Ushuaia. Noticias, cultura, cannabis, podcasts y contenidos independientes.';
	$social_links = caverna_social_links();
	$organization = array(
		'@context' => 'https://schema.org',
		'@type'    => 'NewsMediaOrganization',
		'name'     => get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
		'logo'     => array(
			'@type' => 'ImageObject',
			'url'   => caverna_optimized_logo_url( '320' ),
		),
	);

	if ( $social_links ) {
		$organization['sameAs'] = wp_list_pluck( $social_links, 'url' );
	}

	$schemas[] = $organization;
	$schemas[] = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => get_bloginfo( 'name' ),
		'url'             => home_url( '/' ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => home_url( '/?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	if ( ! is_front_page() ) {
		$schemas[] = caverna_breadcrumb_schema();
	}
	?>
	<meta name="description" content="<?php echo esc_attr( wp_trim_words( wp_strip_all_tags( $description ), 32 ) ); ?>">
	<link rel="canonical" href="<?php echo esc_url( $canonical ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( wp_trim_words( wp_strip_all_tags( $description ), 32 ) ); ?>">
	<meta property="og:type" content="<?php echo esc_attr( $type ); ?>">
	<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
	<meta property="og:image:width" content="<?php echo esc_attr( (string) $image_width ); ?>">
	<meta property="og:image:height" content="<?php echo esc_attr( (string) $image_height ); ?>">
	<meta property="og:image:alt" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( wp_trim_words( wp_strip_all_tags( $description ), 32 ) ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $image ); ?>">
	<?php if ( is_search() ) : ?>
		<meta name="robots" content="noindex,follow">
	<?php endif; ?>
	<script type="application/ld+json"><?php echo wp_json_encode( $schemas, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?></script>
	<?php
}
add_action( 'wp_head', 'caverna_seo_meta', 4 );

/**
 * Build a compact BreadcrumbList schema.
 *
 * @return array
 */
function caverna_breadcrumb_schema() {
	$items = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'Inicio', 'caverna' ),
			'item'     => home_url( '/' ),
		),
	);

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && 'post' === get_post_type( $post ) ) {
			$categories = get_the_category( $post->ID );
			if ( $categories ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'name'     => $categories[0]->name,
					'item'     => get_category_link( $categories[0] ),
				);
			}
		}

		$items[] = array(
			'@type'    => 'ListItem',
			'position' => count( $items ) + 1,
			'name'     => get_the_title(),
			'item'     => get_permalink(),
		);
	} elseif ( is_archive() ) {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$host        = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : wp_parse_url( home_url(), PHP_URL_HOST );
		$archive_url = set_url_scheme( 'http://' . $host . $request_uri );
		if ( is_category() || is_tag() || is_tax() ) {
			$term_link = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $term_link ) ) {
				$archive_url = $term_link;
			}
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => wp_strip_all_tags( get_the_archive_title() ),
			'item'     => $archive_url,
		);
	} elseif ( is_search() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => sprintf( __( 'Busqueda: %s', 'caverna' ), get_search_query() ),
			'item'     => get_search_link(),
		);
	}

	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/**
 * Keep the primary menu concise when default/sample pages are present.
 *
 * @param array  $items Menu items.
 * @param object $args  Menu args.
 * @return array
 */
function caverna_clean_primary_menu_items( $items, $args ) {
	if ( empty( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $items;
	}

	$items     = array_values(
		array_filter(
			$items,
			function ( $item ) {
				$path = trim( (string) wp_parse_url( $item->url, PHP_URL_PATH ), '/' );
				if ( false !== strpos( $path, 'pagina-ejemplo' ) || false !== strpos( $path, 'sample-page' ) ) {
					return false;
				}

				if ( false !== stripos( $item->title, 'Publicite con nosotros' ) ) {
					$item->title = __( 'Publicite', 'caverna' );
				}

				return true;
			}
		)
	);

	$has_radio = false;
	foreach ( $items as $item ) {
		$path = trim( (string) wp_parse_url( $item->url, PHP_URL_PATH ), '/' );
		if ( 'radio' === basename( $path ) ) {
			$has_radio = true;
			$item->classes[] = 'menu-item-radio';
		}
	}

	if ( ! $has_radio ) {
		$radio_item = (object) array(
			'ID'               => 0,
			'db_id'            => 0,
			'menu_item_parent' => 0,
			'object_id'        => 0,
			'object'           => 'custom',
			'type'             => 'custom',
			'type_label'       => __( 'Custom Link', 'caverna' ),
			'title'            => __( 'Radio', 'caverna' ),
			'url'              => caverna_page_url( 'radio' ),
			'target'           => '',
			'attr_title'       => '',
			'description'      => '',
			'classes'          => array( 'menu-item', 'menu-item-radio' ),
			'xfn'              => '',
			'current'          => is_page( 'radio' ),
		);

		array_splice( $items, 1, 0, array( $radio_item ) );
	}

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'caverna_clean_primary_menu_items', 10, 2 );

/**
 * Render a compact primary menu when no WordPress menu is assigned.
 *
 * @return void
 */
function caverna_primary_menu_fallback() {
	?>
	<ul id="primary-menu" class="menu">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'caverna' ); ?></a></li>
		<li class="menu-item-radio"><a href="<?php echo esc_url( caverna_page_url( 'radio' ) ); ?>"><?php esc_html_e( 'Radio', 'caverna' ); ?></a></li>
		<li><a href="<?php echo esc_url( caverna_page_url( 'sobre-nosotros' ) ); ?>"><?php esc_html_e( 'Sobre nosotros', 'caverna' ); ?></a></li>
		<li><a href="<?php echo esc_url( caverna_advertising_url() ); ?>"><?php esc_html_e( 'Publicite', 'caverna' ); ?></a></li>
		<li><a href="<?php echo esc_url( caverna_page_url( 'contacto' ) ); ?>"><?php esc_html_e( 'Contacto', 'caverna' ); ?></a></li>
	</ul>
	<?php
}

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

require get_template_directory() . '/inc/sponsors.php';
require get_template_directory() . '/inc/sponsor-reports.php';
require get_template_directory() . '/inc/commercial.php';
if ( is_admin() ) {
	require get_template_directory() . '/inc/sponsor-admin.php';
}

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}

