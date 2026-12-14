<?php
/**
 * Template part for the Caverna Radio online player.
 *
 * @package caverna
 */

$stream_url = caverna_radio_stream_url();
$class_name = isset( $args['class_name'] ) ? sanitize_html_class( $args['class_name'] ) : '';
$radio_page = get_page_by_path( 'radio' );
$now        = caverna_radio_now_playing_data();
$is_fixed   = false !== strpos( $class_name, 'caverna-radio-player--fixed' );
$volume_id  = wp_unique_id( $is_fixed ? 'caverna-radio-fixed-volume-' : 'caverna-radio-volume-' );
$content_id = $is_fixed ? 'caverna-radio-fixed-controls' : '';
?>

<section class="caverna-radio-player <?php echo esc_attr( $class_name ); ?>" data-stream-url="<?php echo esc_url( $stream_url ); ?>" aria-label="<?php esc_attr_e( 'Caverna Radio en vivo', 'caverna' ); ?>">
	<?php if ( $is_fixed ) : ?>
		<?php $bubble_logo = has_custom_logo() ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'thumbnail' ) : ''; ?>
		<button class="caverna-radio-player__collapse" type="button" aria-label="<?php esc_attr_e( 'Minimizar reproductor', 'caverna' ); ?>" aria-controls="<?php echo esc_attr( $content_id ); ?>" data-radio-collapse>
			<span class="caverna-radio-close-icon" aria-hidden="true"></span>
		</button>
		<button class="caverna-radio-player__bubble" type="button" aria-label="<?php esc_attr_e( 'Abrir reproductor de Caverna Radio', 'caverna' ); ?>" aria-controls="<?php echo esc_attr( $content_id ); ?>" aria-expanded="false" data-radio-expand>
			<img src="<?php echo esc_url( $bubble_logo ?: caverna_optimized_logo_url() ); ?>" width="48" height="48" alt="" decoding="async">
		</button>
	<?php endif; ?>

	<div class="caverna-radio-player__content"<?php if ( $content_id ) : ?> id="<?php echo esc_attr( $content_id ); ?>"<?php endif; ?>>
		<div class="caverna-radio-player__info">
			<div class="caverna-radio-player__artwork" data-radio-artwork <?php echo empty( $now['artwork'] ) ? 'hidden' : ''; ?>>
				<?php if ( ! empty( $now['artwork'] ) ) : ?>
					<img src="<?php echo esc_url( $now['artwork'] ); ?>" alt="" loading="lazy">
				<?php endif; ?>
			</div>
			<div class="caverna-radio-player__meta">
				<div class="caverna-radio-player__heading">
					<h2 class="caverna-radio-player__title" data-radio-title><?php echo esc_html( $now['title'] ); ?></h2>
					<span class="caverna-radio-player__badge" data-radio-category><?php echo esc_html( $now['category'] ); ?></span>
				</div>
				<div class="caverna-sponsor-anchor" data-sponsor-anchor>
					<div class="caverna-radio-player__display">
						<span class="caverna-radio-player__display-label"><?php esc_html_e( 'Sonando ahora', 'caverna' ); ?></span>
						<p class="caverna-radio-player__track" data-radio-track data-radio-track-empty="<?php esc_attr_e( 'Título no disponible', 'caverna' ); ?>" role="status" aria-live="<?php echo $is_fixed ? 'off' : 'polite'; ?>"><span class="caverna-radio-player__track-text" dir="auto"><?php esc_html_e( 'Título no disponible', 'caverna' ); ?></span></p>
					</div>
					<aside class="caverna-sponsor-popup" data-sponsor-popup aria-label="<?php esc_attr_e( 'Publicidad', 'caverna' ); ?>" hidden>
						<div class="caverna-sponsor-popup__header">
							<span><?php esc_html_e( 'Publicidad', 'caverna' ); ?></span>
							<button type="button" data-sponsor-dismiss aria-label="<?php esc_attr_e( 'Cerrar publicidad', 'caverna' ); ?>"><span class="caverna-radio-close-icon" aria-hidden="true"></span></button>
						</div>
						<a class="caverna-sponsor-popup__creative" rel="sponsored"><img alt="" decoding="async"></a>
					</aside>
				</div>
				<p class="caverna-radio-player__subtitle" data-radio-program><?php echo esc_html( $now['program'] ); ?></p>
				<p class="caverna-radio-player__status" aria-live="<?php echo $is_fixed ? 'off' : 'polite'; ?>" aria-atomic="true"><?php esc_html_e( 'Pausado', 'caverna' ); ?></p>
				<?php if ( ! $is_fixed && $radio_page instanceof WP_Post && ! is_page( 'radio' ) ) : ?>
					<a class="caverna-radio-player__link" href="<?php echo esc_url( get_permalink( $radio_page ) ); ?>"><?php esc_html_e( 'Ir a la radio', 'caverna' ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<div class="caverna-radio-player__controls">
			<button class="caverna-radio-player__button" type="button" aria-label="<?php esc_attr_e( 'Reproducir Caverna Radio', 'caverna' ); ?>">
				<span class="caverna-radio-player__icon" aria-hidden="true"></span>
			</button>

			<div class="caverna-radio-player__volume">
				<label for="<?php echo esc_attr( $volume_id ); ?>"><?php esc_html_e( 'Volumen', 'caverna' ); ?></label>
				<input id="<?php echo esc_attr( $volume_id ); ?>" class="caverna-radio-player__volume-range" type="range" min="0" max="100" step="1" value="80" aria-label="<?php esc_attr_e( 'Volumen de Caverna Radio', 'caverna' ); ?>">
				<span class="caverna-radio-player__volume-value" aria-hidden="true">80%</span>
			</div>
		</div>
	</div>

	<audio class="caverna-radio-player__audio" preload="none">
		<source src="<?php echo esc_url( $stream_url ); ?>" type="audio/mpeg">
	</audio>
</section>
