<?php
/**
 * Authenticated sponsor report response.
 *
 * @package caverna
 */

$labels    = array(
	'horizontal' => __( 'Banner horizontal', 'caverna' ),
	'vertical'   => __( 'Banner vertical', 'caverna' ),
	'popup'      => __( 'Aviso del reproductor', 'caverna' ),
);
$stats     = $args['stats'];
$creatives = caverna_sponsor_creatives( $args['sponsor'] );
$views     = 0;
$clicks    = 0;
foreach ( $stats as $row ) {
	$views  += isset( $row['view'] ) ? $row['view'] : 0;
	$clicks += isset( $row['click'] ) ? $row['click'] : 0;
}
$dismissed = isset( $stats['popup']['dismiss'] ) ? $stats['popup']['dismiss'] : 0;
$rate      = $views ? number_format_i18n( 100 * $clicks / $views, 1 ) . '%' : '—';
$summary   = array(
	__( 'Impresiones', 'caverna' )     => number_format_i18n( $views ),
	__( 'Clics', 'caverna' )           => number_format_i18n( $clicks ),
	__( 'Tasa de clics', 'caverna' )   => $rate,
	__( 'Cierres del aviso', 'caverna' ) => number_format_i18n( $dismissed ),
);
$started   = get_option( 'caverna_ad_metrics_started' );
?>

<section class="sponsor-panel__section" aria-labelledby="sponsor-results-heading">
	<div>
		<h2 id="sponsor-results-heading"><?php echo esc_html( get_the_title( $args['sponsor'] ) ); ?></h2>
		<p class="sponsor-panel__period"><?php echo esc_html( mysql2date( 'd/m/Y', $args['from'] . ' 00:00:00' ) . ' – ' . mysql2date( 'd/m/Y', $args['until'] . ' 00:00:00' ) ); ?></p>
	</div>
	<dl class="sponsor-panel__metrics">
		<?php foreach ( $summary as $label => $value ) : ?>
			<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
		<?php endforeach; ?>
	</dl>
	<div class="sponsor-panel__table" role="region" aria-labelledby="sponsor-format-caption" tabindex="0">
		<table>
			<caption class="screen-reader-text" id="sponsor-format-caption"><?php esc_html_e( 'Rendimiento por formato', 'caverna' ); ?></caption>
			<thead><tr><th scope="col"><?php esc_html_e( 'Formato', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Impresiones', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Clics', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Cierres', 'caverna' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $labels as $format => $label ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( number_format_i18n( isset( $stats[ $format ]['view'] ) ? $stats[ $format ]['view'] : 0 ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( isset( $stats[ $format ]['click'] ) ? $stats[ $format ]['click'] : 0 ) ); ?></td>
						<td><?php echo esc_html( 'popup' === $format ? number_format_i18n( $dismissed ) : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="sponsor-panel__note"><?php esc_html_e( 'Una impresión cuenta cuando al menos la mitad del aviso se ve durante un segundo, o cuando alguien hace clic o lo cierra.', 'caverna' ); ?></p>
	<?php if ( $started ) : ?>
		<p class="sponsor-panel__note"><?php
			/* translators: %s: first available date. */
			echo esc_html( sprintf( __( 'Medición disponible desde el %s.', 'caverna' ), mysql2date( 'd/m/Y', $started . ' 00:00:00' ) ) );
		?></p>
	<?php endif; ?>
</section>

<section class="sponsor-panel__section" aria-labelledby="sponsor-preview-heading">
	<h2 id="sponsor-preview-heading"><?php esc_html_e( 'Vista previa de los anuncios', 'caverna' ); ?></h2>
	<div class="sponsor-panel__previews">
		<?php foreach ( $labels as $format => $label ) : ?>
			<article>
				<h3><?php echo esc_html( $label ); ?></h3>
				<?php if ( empty( $creatives[ $format ] ) ) : ?>
					<p class="sponsor-panel__note"><?php esc_html_e( 'Este formato todavía no tiene una imagen.', 'caverna' ); ?></p>
				<?php elseif ( 'popup' === $format ) : ?>
					<div class="caverna-sponsor-popup sponsor-panel__popup-preview">
						<div class="caverna-sponsor-popup__header">
							<span><?php esc_html_e( 'Publicidad', 'caverna' ); ?></span>
							<button type="button" aria-label="<?php esc_attr_e( 'Cerrar', 'caverna' ); ?>" disabled><span class="caverna-radio-close-icon" aria-hidden="true"></span></button>
						</div>
						<div class="caverna-sponsor-popup__creative"><img src="<?php echo esc_url( $creatives[ $format ]['src'] ); ?>" alt="<?php echo esc_attr( $creatives[ $format ]['alt'] ); ?>" loading="lazy"></div>
					</div>
				<?php else : ?>
					<div class="caverna-sponsor-slot caverna-sponsor-slot--<?php echo esc_attr( $format ); ?>"><img src="<?php echo esc_url( $creatives[ $format ]['src'] ); ?>" alt="<?php echo esc_attr( $creatives[ $format ]['alt'] ); ?>" loading="lazy"></div>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<section class="sponsor-panel__section" aria-labelledby="sponsor-site-heading">
	<h2 id="sponsor-site-heading"><?php esc_html_e( 'Actividad general de CavernaRadio.net', 'caverna' ); ?></h2>
	<dl class="sponsor-panel__metrics sponsor-panel__metrics--site">
		<div><dt><?php esc_html_e( 'Páginas vistas', 'caverna' ); ?></dt><dd><?php echo esc_html( number_format_i18n( isset( $args['site']['page_view'] ) ? $args['site']['page_view'] : 0 ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Reproducciones iniciadas', 'caverna' ); ?></dt><dd><?php echo esc_html( number_format_i18n( isset( $args['site']['radio_start'] ) ? $args['site']['radio_start'] : 0 ) ); ?></dd></div>
	</dl>
</section>
