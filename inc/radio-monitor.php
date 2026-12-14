<?php
/**
 * Background checks for the live stream and track metadata.
 *
 * @package caverna
 */

function caverna_radio_monitor_interval( $schedules ) {
	$schedules['caverna_radio_five_minutes'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => __( 'Cada cinco minutos', 'caverna' ),
	);
	return $schedules;
}
add_filter( 'cron_schedules', 'caverna_radio_monitor_interval' );

function caverna_radio_schedule_monitor() {
	if ( ! wp_next_scheduled( 'caverna_radio_monitor_check' ) ) {
		wp_schedule_event( time(), 'caverna_radio_five_minutes', 'caverna_radio_monitor_check' );
	}
}
add_action( 'init', 'caverna_radio_schedule_monitor' );

function caverna_radio_disable_monitor() {
	wp_clear_scheduled_hook( 'caverna_radio_monitor_check' );
}
add_action( 'switch_theme', 'caverna_radio_disable_monitor' );

function caverna_radio_audio_probe( $url ) {
	if ( ! function_exists( 'curl_init' ) || ! wp_http_validate_url( $url ) ) {
		return 'unavailable';
	}
	$stream = curl_init( $url );
	if ( ! $stream ) {
		return 'unavailable';
	}

	$received = 0;
	$sample   = 4096;
	curl_setopt_array(
		$stream,
		array(
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_CONNECTTIMEOUT => 3,
			CURLOPT_TIMEOUT        => 6,
			CURLOPT_HTTPHEADER     => array( 'Icy-MetaData: 0', 'Cache-Control: no-cache' ),
			CURLOPT_WRITEFUNCTION  => static function ( $handle, $chunk ) use ( &$received, $sample ) {
				$length    = strlen( $chunk );
				$received += $length;
				// The stream has no end. Stop reading as soon as the sample is complete.
				return $received >= $sample ? 0 : $length;
			},
		)
	);
	curl_exec( $stream );
	$status = (int) curl_getinfo( $stream, CURLINFO_RESPONSE_CODE );
	$type   = strtolower( trim( explode( ';', (string) curl_getinfo( $stream, CURLINFO_CONTENT_TYPE ), 2 )[0] ) );
	$error  = curl_errno( $stream );
	unset( $stream );

	return 200 === $status && $received >= $sample && CURLE_WRITE_ERROR === $error && in_array( $type, array( 'audio/mpeg', 'audio/mp3', 'audio/aac', 'audio/aacp', 'audio/ogg', 'application/ogg' ), true ) ? 'ok' : 'failed';
}

function caverna_radio_monitor_run() {
	$now  = time();
	$lock = (int) get_option( 'caverna_radio_monitor_lock' );
	if ( $lock && $lock <= $now ) {
		delete_option( 'caverna_radio_monitor_lock' );
	}
	if ( ! add_option( 'caverna_radio_monitor_lock', $now + 30, '', false ) ) {
		return;
	}

	try {
		$previous = (array) get_option( 'caverna_radio_monitor_result', array() );
		$audio    = caverna_radio_audio_probe( caverna_radio_stream_url() );
		$track    = caverna_radio_live_track();
		$checked  = time();
		$changed  = (int) ( $previous['track_changed'] ?? 0 );
		if ( $track && $track !== ( $previous['track'] ?? '' ) ) {
			$changed = $checked;
		}

		update_option(
			'caverna_radio_monitor_result',
			array(
				'checked'       => $checked,
				'audio'         => $audio,
				'last_audio'    => 'ok' === $audio ? $checked : (int) ( $previous['last_audio'] ?? 0 ),
				'metadata'      => $track ? 'ok' : 'missing',
				'track'         => $track ?: ( $previous['track'] ?? '' ),
				'track_changed' => $changed,
				'track_seen'    => $track ? $checked : (int) ( $previous['track_seen'] ?? 0 ),
			),
			false
		);
	} finally {
		delete_option( 'caverna_radio_monitor_lock' );
	}
}
add_action( 'caverna_radio_monitor_check', 'caverna_radio_monitor_run' );

function caverna_radio_monitor_manual() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tenés permiso para probar la radio.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'caverna_radio_check_now' );
	caverna_radio_monitor_run();
	wp_safe_redirect( admin_url( 'admin.php?page=caverna-radio-tools#caverna-radio-monitor' ) );
	exit;
}
add_action( 'admin_post_caverna_radio_check_now', 'caverna_radio_monitor_manual' );

function caverna_radio_monitor_title_stale( $result ) {
	return $result['track_changed'] && $result['checked'] - $result['track_changed'] >= 30 * MINUTE_IN_SECONDS;
}

function caverna_radio_monitor_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$result = get_option( 'caverna_radio_monitor_result', array() );
	if ( ! $result || time() - $result['checked'] > 15 * MINUTE_IN_SECONDS ) {
		$message = __( 'El monitor de la radio todavía no tiene una comprobación reciente.', 'caverna' );
	} elseif ( 'ok' !== $result['audio'] ) {
		$message = __( 'La última comprobación de la radio no confirmó la señal de audio.', 'caverna' );
	} elseif ( 'ok' !== $result['metadata'] ) {
		$message = __( 'La radio entrega audio, pero la última comprobación no recibió el título.', 'caverna' );
	} elseif ( caverna_radio_monitor_title_stale( $result ) ) {
		$message = __( 'La radio entrega audio y el título visible lleva al menos 30 minutos sin cambiar.', 'caverna' );
	} else {
		return;
	}
	?>
	<div class="notice notice-warning"><p>
		<?php echo esc_html( $message ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=caverna-radio-tools#caverna-radio-monitor' ) ); ?>"><?php esc_html_e( 'Ver monitor de la radio', 'caverna' ); ?></a>
	</p></div>
	<?php
}
add_action( 'admin_notices', 'caverna_radio_monitor_notice' );

function caverna_radio_monitor_card() {
	$result = get_option( 'caverna_radio_monitor_result', array() );
	$audio  = array(
		'ok'          => __( 'Se recibieron datos de audio', 'caverna' ),
		'failed'      => __( 'No se pudo confirmar la señal', 'caverna' ),
		'unavailable' => __( 'Comprobación no disponible', 'caverna' ),
	);
	?>
	<section class="card" style="max-width: none;" id="caverna-radio-monitor" aria-labelledby="caverna-radio-monitor-title">
		<h2 id="caverna-radio-monitor-title"><?php esc_html_e( 'Monitor de la radio', 'caverna' ); ?></h2>
		<?php if ( $result ) : ?>
			<?php
			$metadata = __( 'Título ausente en la última comprobación', 'caverna' );
			if ( 'ok' === $result['metadata'] ) {
				$metadata = caverna_radio_monitor_title_stale( $result )
					? __( 'Título disponible, sin cambios observados en al menos 30 minutos', 'caverna' )
					: __( 'Título disponible', 'caverna' );
			}
			?>
			<?php if ( time() - $result['checked'] > 15 * MINUTE_IN_SECONDS ) : ?>
				<p><strong><?php esc_html_e( 'La última comprobación tiene más de 15 minutos.', 'caverna' ); ?></strong></p>
			<?php endif; ?>
			<dl>
				<dt><strong><?php esc_html_e( 'Señal de audio', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( $audio[ $result['audio'] ] ); ?></dd>
				<dt><strong><?php esc_html_e( 'Metadatos de la canción', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( $metadata ); ?></dd>
				<?php if ( $result['track'] ) : ?>
					<dt><strong><?php esc_html_e( 'Último título observado', 'caverna' ); ?></strong></dt>
					<dd><?php echo esc_html( $result['track'] ); ?></dd>
				<?php endif; ?>
				<dt><strong><?php esc_html_e( 'Título observado desde', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( $result['track_changed'] ? wp_date( 'd/m/Y H:i', $result['track_changed'] ) : '—' ); ?></dd>
				<dt><strong><?php esc_html_e( 'Última comprobación con título', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( $result['track_seen'] ? wp_date( 'd/m/Y H:i', $result['track_seen'] ) : '—' ); ?></dd>
				<dt><strong><?php esc_html_e( 'Última comprobación con audio', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( $result['last_audio'] ? wp_date( 'd/m/Y H:i', $result['last_audio'] ) : '—' ); ?></dd>
				<dt><strong><?php esc_html_e( 'Última comprobación', 'caverna' ); ?></strong></dt>
				<dd><?php echo esc_html( wp_date( 'd/m/Y H:i', $result['checked'] ) ); ?></dd>
			</dl>
		<?php else : ?>
			<p><?php esc_html_e( 'Todavía no hay una comprobación registrada.', 'caverna' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="caverna_radio_check_now">
			<?php
			wp_nonce_field( 'caverna_radio_check_now' );
			submit_button( __( 'Comprobar ahora', 'caverna' ), 'secondary', '', false );
			?>
		</form>
	</section>
	<?php
}
