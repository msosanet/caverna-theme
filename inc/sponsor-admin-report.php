<?php
/**
 * Advertising and site metrics in WordPress administration.
 *
 * @package caverna
 */

function caverna_admin_ad_report_menu() {
	add_submenu_page(
		'edit.php?post_type=caverna_sponsor',
		__( 'Informe publicitario', 'caverna' ),
		__( 'Informe publicitario', 'caverna' ),
		'manage_options',
		'caverna-ad-report',
		'caverna_admin_ad_report_page'
	);
}
add_action( 'admin_menu', 'caverna_admin_ad_report_menu' );

function caverna_admin_ad_report_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tenés permiso para ver este informe.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	$days = isset( $_GET['days'] ) && is_string( $_GET['days'] ) ? absint( wp_unslash( $_GET['days'] ) ) : 30;
	list( $days, $from, $through ) = caverna_ad_metrics_period( $days );
	$sponsors = caverna_reporting_sponsors( wp_get_current_user() );
	$totals   = caverna_ad_metrics_totals( array_merge( array( 0 ), wp_list_pluck( $sponsors, 'ID' ) ), $from, $through );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Informe publicitario', 'caverna' ); ?></h1>
		<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
			<input type="hidden" name="post_type" value="caverna_sponsor">
			<input type="hidden" name="page" value="caverna-ad-report">
			<label for="caverna-days"><?php esc_html_e( 'Período', 'caverna' ); ?></label>
			<select id="caverna-days" name="days">
				<?php foreach ( array( 7, 30, 90 ) as $period ) : ?>
					<option value="<?php echo esc_attr( $period ); ?>" <?php selected( $days, $period ); ?>>
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( __( 'Últimos %d días', 'caverna' ), $period ) );
						?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Ver informe', 'caverna' ), 'secondary', '', false ); ?>
		</form>
		<p><?php echo esc_html( mysql2date( 'd/m/Y', $from . ' 00:00:00' ) . ' – ' . mysql2date( 'd/m/Y', $through . ' 00:00:00' ) ); ?></p>
		<?php if ( null === $totals ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'No pudimos consultar las estadísticas. Volvé a intentar.', 'caverna' ); ?></p></div>
		<?php else : ?>
			<?php $site = $totals[0]['site'] ?? array(); ?>
			<h2><?php esc_html_e( 'Actividad general del sitio', 'caverna' ); ?></h2>
			<table class="widefat striped">
				<caption class="screen-reader-text"><?php esc_html_e( 'Actividad general del sitio', 'caverna' ); ?></caption>
				<thead><tr><th scope="col"><?php esc_html_e( 'Páginas vistas', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Reproducciones iniciadas', 'caverna' ); ?></th></tr></thead>
				<tbody><tr><td><?php echo esc_html( number_format_i18n( $site['page_view'] ?? 0 ) ); ?></td><td><?php echo esc_html( number_format_i18n( $site['radio_start'] ?? 0 ) ); ?></td></tr></tbody>
			</table>
			<?php caverna_admin_ad_house_report( $totals[0] ?? array() ); ?>
			<?php caverna_admin_ad_campaign_report( $sponsors, $totals ); ?>
		<?php endif; ?>
	</div>
	<?php
}

function caverna_admin_ad_house_report( $stats ) {
	$started = get_option( 'caverna_house_metrics_started' );
	?>
	<h2><?php esc_html_e( 'Publicidad institucional', 'caverna' ); ?></h2>
	<?php if ( $started ) : ?>
		<p><?php
			/* translators: %s: first available date. */
			echo esc_html( sprintf( __( 'Primer registro institucional el %s.', 'caverna' ), mysql2date( 'd/m/Y', $started . ' 00:00:00' ) ) );
		?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'Todavía no se registraron impresiones ni clics de los banners institucionales.', 'caverna' ); ?></p>
	<?php endif; ?>
	<table class="widefat striped">
		<caption class="screen-reader-text"><?php esc_html_e( 'Rendimiento institucional por ubicación', 'caverna' ); ?></caption>
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Ubicación', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Impresiones', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Clics', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Tasa de clics', 'caverna' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( caverna_house_ad_locations() as $location => $label ) : ?>
				<tr><th scope="row"><?php echo esc_html( $label ); ?></th><?php caverna_admin_ad_metric_cells( $stats[ $location ] ?? array() ); ?></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function caverna_admin_ad_campaign_report( $sponsors, $totals ) {
	?>
	<h2><?php esc_html_e( 'Campañas por formato', 'caverna' ); ?></h2>
	<?php
	if ( ! $sponsors ) {
		echo '<p>' . esc_html__( 'Todavía no hay campañas de auspiciantes cargadas.', 'caverna' ) . '</p>';
		return;
	}
	$formats = array(
		'horizontal' => __( 'Horizontal', 'caverna' ),
		'vertical'   => __( 'Vertical', 'caverna' ),
		'popup'      => __( 'Aviso del reproductor', 'caverna' ),
	);
	?>
	<table class="widefat striped">
		<caption class="screen-reader-text"><?php esc_html_e( 'Rendimiento por campaña y formato', 'caverna' ); ?></caption>
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Campaña', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Formato', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Impresiones', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Clics', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Tasa de clics', 'caverna' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Cierres', 'caverna' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( $sponsors as $sponsor ) : ?>
				<?php foreach ( $formats as $format => $label ) : ?>
					<?php $metrics = $totals[ $sponsor->ID ][ $format ] ?? array(); ?>
					<tr>
						<th scope="row"><a href="<?php echo esc_url( get_edit_post_link( $sponsor->ID ) ); ?>"><?php echo esc_html( get_the_title( $sponsor ) ); ?></a></th>
						<td><?php echo esc_html( $label ); ?></td>
						<?php caverna_admin_ad_metric_cells( $metrics ); ?>
						<td><?php echo esc_html( 'popup' === $format ? number_format_i18n( $metrics['dismiss'] ?? 0 ) : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function caverna_admin_ad_metric_cells( $metrics ) {
	$views  = $metrics['view'] ?? 0;
	$clicks = $metrics['click'] ?? 0;
	?>
	<td><?php echo esc_html( number_format_i18n( $views ) ); ?></td>
	<td><?php echo esc_html( number_format_i18n( $clicks ) ); ?></td>
	<td><?php echo esc_html( $views ? number_format_i18n( 100 * $clicks / $views, 1 ) . '%' : '—' ); ?></td>
	<?php
}
