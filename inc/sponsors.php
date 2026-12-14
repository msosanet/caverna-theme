<?php
/**
 * Published sponsor creatives and placement rotation.
 *
 * @package caverna
 */

function caverna_sponsor_formats() {
	return array(
		'horizontal' => __( 'Horizontal · 1200 × 300 recomendado', 'caverna' ),
		'vertical'   => __( 'Vertical · 600 × 900 recomendado', 'caverna' ),
		'popup'      => __( 'Aviso del reproductor · 600 × 300 recomendado', 'caverna' ),
	);
}

function caverna_register_sponsors() {
	register_post_type(
		'caverna_sponsor',
		array(
			'labels'             => array(
				'name'          => __( 'Auspiciantes', 'caverna' ),
				'singular_name' => __( 'Auspiciante', 'caverna' ),
				'add_new_item'  => __( 'Agregar auspiciante', 'caverna' ),
				'edit_item'     => __( 'Editar auspiciante', 'caverna' ),
			),
			'public'             => false,
			'show_ui'            => true,
			'menu_icon'          => 'dashicons-megaphone',
			'exclude_from_search' => true,
			'supports'           => array( 'title' ),
		)
	);
}
add_action( 'init', 'caverna_register_sponsors' );

function caverna_sponsor_fields() {
	add_meta_box( 'caverna-sponsor-creatives', __( 'Imágenes de publicidad', 'caverna' ), 'caverna_sponsor_fields_markup', 'caverna_sponsor' );
	add_meta_box( 'caverna-sponsor-schedule', __( 'Programación de la pauta', 'caverna' ), 'caverna_sponsor_schedule_markup', 'caverna_sponsor', 'side', 'high' );
}
add_action( 'add_meta_boxes_caverna_sponsor', 'caverna_sponsor_fields' );

function caverna_sponsor_schedule( $post_id ) {
	return (array) get_post_meta( $post_id, '_caverna_sponsor_schedule', true );
}

function caverna_sponsor_date( $day ) {
	if ( ! preg_match( '/^[1-9]\d{3}-\d{2}-\d{2}$/D', $day ) ) {
		return null;
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $day, wp_timezone() );
	return $date && $date->format( 'Y-m-d' ) === $day ? $date : null;
}

function caverna_sponsor_state( $post_id, $today = null ) {
	$schedule = caverna_sponsor_schedule( $post_id );
	$today    = $today ?? wp_date( 'Y-m-d' );
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return 'unpublished';
	}
	if ( ! empty( $schedule['paused'] ) ) {
		return 'paused';
	}
	if ( ! empty( $schedule['start'] ) && $today < $schedule['start'] ) {
		return 'scheduled';
	}
	if ( ! empty( $schedule['end'] ) && $today > $schedule['end'] ) {
		return 'ended';
	}
	return 'running';
}

function caverna_sponsor_state_label( $post_id ) {
	$labels = array(
		'unpublished' => __( 'Sin publicar', 'caverna' ),
		'paused'      => __( 'Pausada', 'caverna' ),
		'scheduled'   => __( 'Programada', 'caverna' ),
		'ended'       => __( 'Finalizada', 'caverna' ),
		'running'     => __( 'Activa', 'caverna' ),
	);
	return $labels[ caverna_sponsor_state( $post_id ) ];
}

function caverna_sponsor_schedule_markup( $post ) {
	$schedule = caverna_sponsor_schedule( $post->ID );
	?>
	<p><strong><?php echo esc_html( caverna_sponsor_state_label( $post->ID ) ); ?></strong></p>
	<p><label for="caverna_sponsor_start"><?php esc_html_e( 'Fecha de inicio', 'caverna' ); ?></label><br>
	<input type="date" id="caverna_sponsor_start" name="caverna_sponsor_schedule[start]" value="<?php echo esc_attr( $schedule['start'] ?? '' ); ?>"></p>
	<p><label for="caverna_sponsor_end"><?php esc_html_e( 'Fecha de fin', 'caverna' ); ?></label><br>
	<input type="date" id="caverna_sponsor_end" name="caverna_sponsor_schedule[end]" value="<?php echo esc_attr( $schedule['end'] ?? '' ); ?>"></p>
	<p><label><input type="checkbox" name="caverna_sponsor_schedule[paused]" value="1" <?php checked( ! empty( $schedule['paused'] ) ); ?>>
	<?php esc_html_e( 'Pausar la rotación', 'caverna' ); ?></label></p>
	<p class="description"><?php esc_html_e( 'La fecha de fin incluye el día completo, según la hora del sitio. Dejá vacía una fecha si no querés poner ese límite.', 'caverna' ); ?></p>
	<?php
}

function caverna_save_sponsor_schedule( $post_id, $raw ) {
	$start = isset( $raw['start'] ) && is_string( $raw['start'] ) ? sanitize_text_field( $raw['start'] ) : '';
	$end   = isset( $raw['end'] ) && is_string( $raw['end'] ) ? sanitize_text_field( $raw['end'] ) : '';
	if ( ( $start && ! caverna_sponsor_date( $start ) ) || ( $end && ! caverna_sponsor_date( $end ) ) || ( $start && $end && $end < $start ) ) {
		add_filter( 'redirect_post_location', static function ( $location ) {
			return add_query_arg( 'caverna_schedule_error', '1', $location );
		} );
		return;
	}
	update_post_meta( $post_id, '_caverna_sponsor_schedule', array( 'start' => $start, 'end' => $end, 'paused' => '1' === ( $raw['paused'] ?? '' ) ) );
}

function caverna_sponsor_schedule_notice() {
	$screen = get_current_screen();
	if ( $screen && 'caverna_sponsor' === $screen->post_type && isset( $_GET['caverna_schedule_error'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'La programación anterior sigue vigente. Revisá que las fechas sean válidas y que el fin no sea anterior al inicio.', 'caverna' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'caverna_sponsor_schedule_notice' );

function caverna_sponsor_schedule_column( $columns ) {
	$columns['caverna_schedule'] = __( 'Estado de la pauta', 'caverna' );
	return $columns;
}
add_filter( 'manage_caverna_sponsor_posts_columns', 'caverna_sponsor_schedule_column' );

function caverna_sponsor_schedule_column_value( $column, $post_id ) {
	if ( 'caverna_schedule' === $column ) {
		echo esc_html( caverna_sponsor_state_label( $post_id ) );
	}
}
add_action( 'manage_caverna_sponsor_posts_custom_column', 'caverna_sponsor_schedule_column_value', 10, 2 );

function caverna_sponsor_fields_markup( $post ) {
	$creative = (array) get_post_meta( $post->ID, '_caverna_sponsor_creative', true );
	wp_nonce_field( 'caverna_save_sponsor', 'caverna_sponsor_nonce' );
	?>
	<p><?php esc_html_e( 'Elegí las imágenes de la biblioteca de medios y publicá el auspiciante para incluirlo en la rotación. Podés dejar formatos vacíos.', 'caverna' ); ?></p>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<p>
			<label for="caverna_sponsor_client"><strong><?php esc_html_e( 'Cuenta del cliente', 'caverna' ); ?></strong></label><br>
			<?php
			wp_dropdown_users(
				array(
					'name'              => 'caverna_sponsor_client',
					'id'                => 'caverna_sponsor_client',
					'role'              => 'caverna_advertiser',
					'selected'          => (int) get_post_meta( $post->ID, '_caverna_sponsor_client', true ),
					'show_option_none'  => __( 'Sin cuenta asignada', 'caverna' ),
					'option_none_value' => 0,
				)
			);
			?>
			<br><span class="description"><?php esc_html_e( 'Creá la cuenta con el perfil Auspiciante en Usuarios si todavía no existe.', 'caverna' ); ?></span>
		</p>
		<?php caverna_commercial_sponsor_field( $post->ID ); ?>
	<?php endif; ?>
	<p>
		<label for="caverna_sponsor_url"><strong><?php esc_html_e( 'Enlace del auspiciante (opcional)', 'caverna' ); ?></strong></label><br>
		<input type="url" class="large-text" id="caverna_sponsor_url" name="caverna_sponsor_url" value="<?php echo esc_attr( isset( $creative['url'] ) ? $creative['url'] : '' ); ?>" placeholder="https://">
	</p>
	<?php foreach ( caverna_sponsor_formats() as $format => $label ) : ?>
		<?php
		$field = 'caverna_sponsor_' . $format;
		$id    = isset( $creative[ $format ] ) ? (int) $creative[ $format ] : 0;
		$image = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : false;
		?>
		<fieldset>
			<legend><strong><?php echo esc_html( $label ); ?></strong></legend>
			<input type="hidden" name="caverna_sponsor_images[<?php echo esc_attr( $format ); ?>]" id="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $id ); ?>">
			<p><img id="<?php echo esc_attr( $field . '_preview' ); ?>" <?php if ( $image ) : ?>src="<?php echo esc_url( $image ); ?>"<?php else : ?>hidden<?php endif; ?> width="120" alt=""></p>
			<p>
				<button class="button" type="button" data-caverna-media-target="<?php echo esc_attr( $field ); ?>" data-caverna-media-preview="<?php echo esc_attr( $field . '_preview' ); ?>"><?php esc_html_e( 'Elegir imagen', 'caverna' ); ?></button>
				<button class="button" type="button" data-caverna-media-remove="<?php echo esc_attr( $field ); ?>" data-caverna-media-preview="<?php echo esc_attr( $field . '_preview' ); ?>" <?php disabled( ! $image ); ?>><?php esc_html_e( 'Quitar imagen', 'caverna' ); ?></button>
			</p>
		</fieldset>
	<?php endforeach;
}

function caverna_save_sponsor( $post_id ) {
	if ( ! isset( $_POST['caverna_sponsor_nonce'] ) || ! is_string( $_POST['caverna_sponsor_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['caverna_sponsor_nonce'] ) ), 'caverna_save_sponsor' ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$images   = isset( $_POST['caverna_sponsor_images'] ) && is_array( $_POST['caverna_sponsor_images'] ) ? wp_unslash( $_POST['caverna_sponsor_images'] ) : array();
	$url      = isset( $_POST['caverna_sponsor_url'] ) && is_string( $_POST['caverna_sponsor_url'] ) ? wp_unslash( $_POST['caverna_sponsor_url'] ) : '';
	$creative = array( 'url' => esc_url_raw( $url, array( 'http', 'https' ) ) );
	foreach ( caverna_sponsor_formats() as $format => $label ) {
		$id = isset( $images[ $format ] ) && is_scalar( $images[ $format ] ) ? absint( $images[ $format ] ) : 0;
		$creative[ $format ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	update_post_meta( $post_id, '_caverna_sponsor_creative', $creative );
	if ( isset( $_POST['caverna_sponsor_schedule'] ) && is_array( $_POST['caverna_sponsor_schedule'] ) ) {
		caverna_save_sponsor_schedule( $post_id, wp_unslash( $_POST['caverna_sponsor_schedule'] ) );
	}

	if ( current_user_can( 'manage_options' ) && isset( $_POST['caverna_sponsor_client'] ) && is_scalar( $_POST['caverna_sponsor_client'] ) ) {
		$client_id = absint( $_POST['caverna_sponsor_client'] );
		$client    = $client_id ? get_userdata( $client_id ) : false;
		if ( $client && in_array( 'caverna_advertiser', $client->roles, true ) ) {
			update_post_meta( $post_id, '_caverna_sponsor_client', $client_id );
		} elseif ( ! $client_id ) {
			delete_post_meta( $post_id, '_caverna_sponsor_client' );
		}
	}
	if ( current_user_can( 'manage_options' ) && isset( $_POST['caverna_sponsor_prospect'] ) && is_string( $_POST['caverna_sponsor_prospect'] ) ) {
		$id = absint( wp_unslash( $_POST['caverna_sponsor_prospect'] ) );
		if ( ! $id ) {
			delete_post_meta( $post_id, '_caverna_sponsor_prospect' );
		} elseif ( 'caverna_prospect' === get_post_type( $id ) && 'client' === get_post_meta( $id, '_caverna_commercial_stage', true ) ) {
			update_post_meta( $post_id, '_caverna_sponsor_prospect', $id );
		}
	}
}
add_action( 'save_post_caverna_sponsor', 'caverna_save_sponsor' );

function caverna_sponsor_creatives( $sponsor ) {
	$creative = (array) get_post_meta( $sponsor->ID, '_caverna_sponsor_creative', true );
	$name     = wp_strip_all_tags( $sponsor->post_title );
	$formats  = array();
	foreach ( array_keys( caverna_sponsor_formats() ) as $format ) {
		$id    = isset( $creative[ $format ] ) ? (int) $creative[ $format ] : 0;
		$asset = $id && wp_attachment_is_image( $id ) ? wp_get_attachment_image_src( $id, 'large' ) : false;
		$src   = $asset ? esc_url_raw( $asset[0], array( 'http', 'https' ) ) : '';
		if ( ! $src ) {
			continue;
		}
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$formats[ $format ] = array(
			'id'  => $sponsor->ID,
			'src' => $src,
			'url' => isset( $creative['url'] ) ? esc_url_raw( $creative['url'], array( 'http', 'https' ) ) : '',
			'alt' => $alt ? wp_strip_all_tags( $alt ) : $name,
		);
	}
	return $formats;
}

function caverna_sponsor_catalog() {
	static $catalog;
	if ( isset( $catalog ) ) {
		return $catalog;
	}

	$catalog  = array_fill_keys( array_keys( caverna_sponsor_formats() ), array() );
	$sponsors = get_posts(
		array(
			'post_type'      => 'caverna_sponsor',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		)
	);
	$today = wp_date( 'Y-m-d' );
	foreach ( $sponsors as $sponsor ) {
		if ( 'running' !== caverna_sponsor_state( $sponsor->ID, $today ) ) {
			continue;
		}
		$schedule = caverna_sponsor_schedule( $sponsor->ID );
		$end      = ! empty( $schedule['end'] ) ? caverna_sponsor_date( $schedule['end'] ) : null;
		foreach ( caverna_sponsor_creatives( $sponsor ) as $format => $creative ) {
			$creative['token'] = caverna_ad_metrics_token( $sponsor->ID, $format );
			$creative['end']   = $end ? $end->modify( '+1 day' )->getTimestamp() : null;
			$catalog[ $format ][] = $creative;
		}
	}

	return $catalog;
}

function caverna_sponsor_slot( $format, $own, $external = '', $default = '', $location = '' ) {
	$external = trim( (string) $external );
	if ( $external && wp_rand( 0, 1 ) ) {
		return $external;
	}
	$own       = trim( (string) $own );
	$fallback  = $own ?: ( $external ?: $default );
	$house_tag = $fallback && ( $own || ! $external ) && isset( caverna_house_ad_locations()[ $location ] ) ? ' data-caverna-house-ad="' . esc_attr( $location ) . '"' : '';
	return sprintf(
		'<div data-sponsor-placement%1$s><div data-sponsor-fallback%5$s>%2$s</div><div class="caverna-sponsor-slot caverna-sponsor-slot--%3$s" data-sponsor-slot="%3$s" aria-label="%4$s" role="group" hidden><a rel="sponsored"><img alt="" loading="lazy" decoding="async"></a></div></div>',
		$fallback ? '' : ' hidden',
		$fallback,
		esc_attr( $format ),
		esc_attr__( 'Publicidad', 'caverna' ),
		$house_tag
	);
}

function caverna_sponsors_ajax() {
	nocache_headers();
	$data               = caverna_sponsor_catalog();
	$data['siteToken']   = caverna_ad_metrics_token( 0, 'site' );
	$data['serverTime']  = time();
	$data['houseTokens'] = array();
	foreach ( array_keys( caverna_house_ad_locations() ) as $location ) {
		$data['houseTokens'][ $location ] = caverna_ad_metrics_token( 0, $location );
	}
	wp_send_json_success( $data );
}
add_action( 'wp_ajax_caverna_sponsors', 'caverna_sponsors_ajax' );
add_action( 'wp_ajax_nopriv_caverna_sponsors', 'caverna_sponsors_ajax' );

function caverna_sponsors_assets() {
	$path = get_template_directory();
	$uri  = get_template_directory_uri();
	wp_enqueue_style( 'caverna-sponsors', $uri . '/assets/css/sponsors.css', array( 'caverna-radio-player' ), (string) filemtime( $path . '/assets/css/sponsors.css' ) );
	wp_enqueue_script( 'caverna-sponsor-metrics', $uri . '/assets/js/sponsor-metrics.js', array(), (string) filemtime( $path . '/assets/js/sponsor-metrics.js' ), true );
	wp_enqueue_script( 'caverna-sponsors', $uri . '/assets/js/sponsors.js', array( 'caverna-radio-player', 'caverna-sponsor-metrics' ), (string) filemtime( $path . '/assets/js/sponsors.js' ), true );
	wp_localize_script(
		'caverna-sponsors',
		'cavernaSponsors',
		array(
			'endpoint'  => admin_url( 'admin-ajax.php?action=caverna_sponsors' ),
			'collector' => admin_url( 'admin-ajax.php' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'caverna_sponsors_assets', 15 );

function caverna_clear_sponsor_page_cache( $post_id, $post ) {
	if ( 'caverna_sponsor' === $post->post_type && 'auto-draft' !== $post->post_status && function_exists( 'wp_cache_clear_cache' ) ) {
		add_action( 'shutdown', 'wp_cache_clear_cache' );
	}
}
add_action( 'clean_post_cache', 'caverna_clear_sponsor_page_cache', 10, 2 );
