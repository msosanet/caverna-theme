<?php
/**
 * Entry point for the private sponsor dashboard.
 *
 * @package caverna
 */

get_header();
?>

<main id="primary" class="content-layout sponsor-panel" data-sponsor-panel data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-error="<?php esc_attr_e( 'No pudimos cargar las estadísticas. Volvé a intentar.', 'caverna' ); ?>" data-unassigned="<?php esc_attr_e( 'Esta cuenta todavía no tiene un auspiciante asignado.', 'caverna' ); ?>" data-updated="<?php esc_attr_e( 'Estadísticas actualizadas.', 'caverna' ); ?>">
	<header class="sponsor-panel__header">
		<h1><?php esc_html_e( 'Panel de auspiciantes', 'caverna' ); ?></h1>
		<form class="sponsor-panel__filters" data-sponsor-filters data-no-ajax hidden>
			<label data-sponsor-choice hidden>
				<?php esc_html_e( 'Auspiciante', 'caverna' ); ?>
				<select name="sponsor"></select>
			</label>
			<label>
				<?php esc_html_e( 'Período', 'caverna' ); ?>
				<select name="days">
					<option value="7"><?php esc_html_e( 'Últimos 7 días', 'caverna' ); ?></option>
					<option value="30" selected><?php esc_html_e( 'Últimos 30 días', 'caverna' ); ?></option>
					<option value="90"><?php esc_html_e( 'Últimos 90 días', 'caverna' ); ?></option>
				</select>
			</label>
		</form>
	</header>
	<p data-sponsor-status role="status" aria-atomic="true" data-loading="<?php esc_attr_e( 'Cargando estadísticas…', 'caverna' ); ?>"></p>
	<p data-sponsor-login hidden><a class="read-more-link" href="<?php echo esc_url( wp_login_url( caverna_sponsor_panel_url() ) ); ?>"><?php esc_html_e( 'Iniciar sesión', 'caverna' ); ?></a></p>
	<noscript><p><?php esc_html_e( 'Activá JavaScript en tu navegador para consultar las estadísticas del panel.', 'caverna' ); ?></p></noscript>
	<div class="sponsor-panel__report" data-sponsor-report aria-busy="false" hidden></div>
</main>

<?php
get_footer();
