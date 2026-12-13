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
}
add_action( 'add_meta_boxes_caverna_sponsor', 'caverna_sponsor_fields' );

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
	foreach ( $sponsors as $sponsor ) {
		foreach ( caverna_sponsor_creatives( $sponsor ) as $format => $creative ) {
			$creative['token'] = caverna_ad_metrics_token( $sponsor->ID, $format );
			$catalog[ $format ][] = $creative;
		}
	}

	return $catalog;
}

function caverna_sponsor_slot( $format, $fallback ) {
	$catalog = caverna_sponsor_catalog();
	if ( empty( $catalog[ $format ] ) ) {
		return $fallback;
	}

	$campaign = $catalog[ $format ][ wp_rand( 0, count( $catalog[ $format ] ) - 1 ) ];
	$link     = $campaign['url'] ? ' href="' . esc_url( $campaign['url'] ) . '"' : '';
	return sprintf(
		'<div class="caverna-sponsor-slot caverna-sponsor-slot--%1$s" data-sponsor-slot="%1$s" aria-label="%2$s" role="group"><a%3$s rel="sponsored"><img src="%4$s" alt="%5$s" loading="lazy" decoding="async"></a></div>',
		esc_attr( $format ),
		esc_attr__( 'Publicidad', 'caverna' ),
		$link,
		esc_url( $campaign['src'] ),
		esc_attr( $campaign['alt'] )
	);
}

function caverna_sponsors_ajax() {
	$data = caverna_sponsor_catalog();
	$data['siteToken'] = caverna_ad_metrics_token( 0, 'site' );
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
