<?php
/**
 * Advertising previews in WordPress administration.
 *
 * @package caverna
 */

function caverna_sponsor_preview_menu() {
	$screen = add_submenu_page(
		'edit.php?post_type=caverna_sponsor',
		__( 'Vista previa de anuncios', 'caverna' ),
		__( 'Vista previa de anuncios', 'caverna' ),
		'manage_options',
		'caverna-sponsor-previews',
		'caverna_sponsor_preview_page'
	);
	if ( $screen ) {
		add_action( 'admin_print_styles-' . $screen, 'caverna_sponsor_preview_styles' );
	}
}
add_action( 'admin_menu', 'caverna_sponsor_preview_menu' );

function caverna_sponsor_preview_styles() {
	$directory = get_template_directory();
	$uri       = get_template_directory_uri();
	wp_enqueue_style( 'caverna-admin-sponsor-slots', $uri . '/assets/css/sponsors.css', array(), (string) filemtime( $directory . '/assets/css/sponsors.css' ) );
	wp_enqueue_style( 'caverna-admin-sponsor-previews', $uri . '/assets/css/sponsor-admin.css', array( 'caverna-admin-sponsor-slots' ), (string) filemtime( $directory . '/assets/css/sponsor-admin.css' ) );
}

function caverna_sponsor_preview_image( $format, $label, $creative ) {
	?>
	<figure>
		<figcaption><?php echo esc_html( $label ); ?></figcaption>
		<?php if ( 'popup' === $format ) : ?>
			<div class="caverna-sponsor-popup">
				<div class="caverna-sponsor-popup__header">
					<span><?php esc_html_e( 'Publicidad', 'caverna' ); ?></span>
					<button type="button" disabled aria-label="<?php esc_attr_e( 'Cerrar aviso', 'caverna' ); ?>">×</button>
				</div>
				<div class="caverna-sponsor-popup__creative">
					<img src="<?php echo esc_url( $creative['src'] ); ?>" alt="<?php echo esc_attr( $creative['alt'] ); ?>" loading="lazy">
				</div>
			</div>
		<?php else : ?>
			<div class="caverna-sponsor-slot caverna-sponsor-slot--<?php echo esc_attr( $format ); ?>">
				<img src="<?php echo esc_url( $creative['src'] ); ?>" alt="<?php echo esc_attr( $creative['alt'] ); ?>" loading="lazy">
			</div>
		<?php endif; ?>
	</figure>
	<?php
}

function caverna_sponsor_preview_institutional() {
	$custom = array(
		'caverna_header_ad_own'            => array( 'horizontal', __( 'Encabezado', 'caverna' ) ),
		'caverna_home_leaderboard_ad_own'  => array( 'horizontal', __( 'Portada, antes de Últimas', 'caverna' ) ),
		'caverna_home_inline_ad_own'       => array( 'horizontal', __( 'Portada, dentro de Últimas', 'caverna' ) ),
		'caverna_sidebar_ad_own'           => array( 'vertical', __( 'Barra lateral', 'caverna' ) ),
	);
	foreach ( $custom as $setting => list( $format, $label ) ) {
		$html = trim( (string) get_theme_mod( $setting, '' ) );
		if ( '' === $html ) {
			continue;
		}
		// Read image attributes without running the Customizer's advertising HTML.
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'IMG' ) && ( $source = esc_url_raw( (string) $tags->get_attribute( 'src' ), array( 'http', 'https' ) ) ) ) {
			caverna_sponsor_preview_image( $format, $label, array( 'src' => $source, 'alt' => (string) $tags->get_attribute( 'alt' ) ) );
			continue;
		}
		?>
		<figure>
			<figcaption><?php echo esc_html( $label ); ?></figcaption>
			<p><?php esc_html_e( 'Hay un anuncio configurado en este espacio. Su código no incluye una imagen para previsualizar.', 'caverna' ); ?></p>
		</figure>
		<?php
	}

	$defaults = array(
		'horizontal' => __( 'Institucional horizontal', 'caverna' ),
		'vertical'   => __( 'Institucional vertical', 'caverna' ),
	);
	foreach ( $defaults as $format => $label ) {
		caverna_sponsor_preview_image(
			$format,
			$label,
			array( 'src' => caverna_default_ad_image( $format ), 'alt' => __( 'Publicitá aquí en Caverna Radio', 'caverna' ) )
		);
	}
}

function caverna_sponsor_preview_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tenés permiso para ver esta página.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	$sponsors = caverna_reporting_sponsors( wp_get_current_user() );
	?>
	<div class="wrap caverna-admin-previews">
		<h1><?php esc_html_e( 'Vista previa de anuncios', 'caverna' ); ?></h1>
		<section aria-labelledby="caverna-institutional-preview">
			<h2 id="caverna-institutional-preview"><?php esc_html_e( 'Publicidad institucional', 'caverna' ); ?></h2>
			<div class="caverna-admin-previews__grid">
				<?php caverna_sponsor_preview_institutional(); ?>
			</div>
		</section>
		<section aria-labelledby="caverna-campaign-preview">
			<h2 id="caverna-campaign-preview"><?php esc_html_e( 'Campañas de auspiciantes', 'caverna' ); ?></h2>
			<?php if ( ! $sponsors ) : ?>
				<p><?php esc_html_e( 'Todavía no hay campañas de auspiciantes cargadas.', 'caverna' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $sponsors as $sponsor ) : ?>
				<?php
				$creatives = caverna_sponsor_creatives( $sponsor );
				$status    = get_post_status_object( $sponsor->post_status );
				$edit      = get_edit_post_link( $sponsor->ID );
				?>
				<div class="caverna-admin-previews__campaign">
					<h3><?php echo esc_html( get_the_title( $sponsor ) ); ?></h3>
					<p><?php echo esc_html( $status->label ); ?><?php if ( $edit ) : ?> · <a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Editar campaña', 'caverna' ); ?></a><?php endif; ?></p>
					<?php if ( $creatives ) : ?>
						<div class="caverna-admin-previews__grid">
							<?php
							foreach ( caverna_sponsor_formats() as $format => $label ) {
								if ( isset( $creatives[ $format ] ) ) {
									caverna_sponsor_preview_image( $format, $label, $creatives[ $format ] );
								}
							}
							?>
						</div>
					<?php else : ?>
						<p><?php esc_html_e( 'Esta campaña todavía no tiene imágenes cargadas.', 'caverna' ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>
	</div>
	<?php
}
