<?php
/**
 * Admin view of upcoming and overdue commercial follow-ups.
 *
 * @package caverna
 */

function caverna_commercial_agenda_menu() {
	add_submenu_page(
		'edit.php?post_type=caverna_prospect',
		__( 'Agenda de seguimientos', 'caverna' ),
		__( 'Agenda de seguimientos', 'caverna' ),
		'edit_caverna_prospects',
		'caverna-commercial-agenda',
		'caverna_commercial_agenda_page'
	);
}
add_action( 'admin_menu', 'caverna_commercial_agenda_menu' );

function caverna_commercial_agenda_rows( $owner, $today ) {
	$groups = array( 'overdue' => array(), 'today' => array(), 'upcoming' => array() );
	if ( ! current_user_can( 'edit_caverna_prospects' ) ) {
		return $groups;
	}
	if ( ! current_user_can( 'edit_others_caverna_prospects' ) ) {
		$owner = get_current_user_id();
	}
	$args = array(
		'post_type'              => 'caverna_prospect',
		'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page'         => -1,
		'update_post_term_cache' => false,
		'meta_query'             => array(
			array(
				'key'     => '_caverna_commercial',
				'compare' => 'EXISTS',
			),
		),
	);
	if ( $owner ) {
		$args['author'] = $owner;
	}

	foreach ( get_posts( $args ) as $prospect ) {
		$record = caverna_commercial_record( $prospect->ID );
		$date   = $record['date'] ?? '';
		$stage  = $record['stage'] ?? 'new';
		if ( ! $date || 'closed' === $stage || ! current_user_can( 'edit_post', $prospect->ID ) ) {
			continue;
		}
		$group              = $date < $today ? 'overdue' : ( $date === $today ? 'today' : 'upcoming' );
		$groups[ $group ][] = array(
			'id'    => $prospect->ID,
			'owner' => (int) $prospect->post_author,
			'date'  => $date,
			'stage' => $stage,
			'next'  => $record['next'] ?? '',
		);
	}

	foreach ( array_keys( $groups ) as $key ) {
		usort( $groups[ $key ], static function ( $left, $right ) {
			return ( $left['date'] <=> $right['date'] ) ?: ( $left['id'] <=> $right['id'] );
		} );
	}
	return $groups;
}

function caverna_commercial_agenda_page() {
	if ( ! current_user_can( 'edit_caverna_prospects' ) ) {
		wp_die( esc_html__( 'No tenés permiso para ver la agenda.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	$manager = current_user_can( 'edit_others_caverna_prospects' );
	$owner   = $manager ? absint( caverna_commercial_input( $_GET, 'caverna_owner' ) ) : 0;
	$group   = sanitize_key( caverna_commercial_input( $_GET, 'queue' ) );
	$labels  = array(
		'overdue'  => __( 'Vencidos', 'caverna' ),
		'today'    => __( 'Hoy', 'caverna' ),
		'upcoming' => __( 'Próximos', 'caverna' ),
	);
	$groups  = caverna_commercial_agenda_rows( $owner, wp_date( 'Y-m-d' ) );
	if ( ! isset( $labels[ $group ] ) ) {
		$group = $groups['overdue'] ? 'overdue' : ( $groups['today'] ? 'today' : 'upcoming' );
	}
	$url        = admin_url( 'edit.php?post_type=caverna_prospect&page=caverna-commercial-agenda' );
	$url        = $owner ? add_query_arg( 'caverna_owner', $owner, $url ) : $url;
	$per_page   = 25;
	$page_count = max( 1, (int) ceil( count( $groups[ $group ] ) / $per_page ) );
	$page       = max( 1, min( $page_count, absint( caverna_commercial_input( $_GET, 'agenda_page' ) ) ) );
	$stages     = caverna_commercial_stages();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Agenda de seguimientos', 'caverna' ); ?></h1>
		<p><?php esc_html_e( 'Al registrar un contacto, actualizá la próxima acción y su fecha en la ficha.', 'caverna' ); ?></p>
		<?php if ( $manager ) : ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
				<input type="hidden" name="post_type" value="caverna_prospect">
				<input type="hidden" name="page" value="caverna-commercial-agenda">
				<input type="hidden" name="queue" value="<?php echo esc_attr( $group ); ?>">
				<label for="caverna_owner"><?php esc_html_e( 'Responsable', 'caverna' ); ?></label>
				<?php
				wp_dropdown_users(
					array(
						'name'            => 'caverna_owner',
						'role__in'        => array( 'caverna_commercial', 'administrator' ),
						'selected'       => $owner,
						'show_option_all' => __( 'Todos los responsables', 'caverna' ),
						'orderby'        => 'display_name',
					)
				);
				submit_button( __( 'Filtrar', 'caverna' ), 'secondary', '', false );
				?>
			</form>
		<?php endif; ?>
		<nav aria-label="<?php esc_attr_e( 'Período del seguimiento', 'caverna' ); ?>" class="nav-tab-wrapper">
			<?php foreach ( $labels as $key => $label ) : ?>
				<a class="nav-tab<?php echo $key === $group ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'queue', $key, $url ) ); ?>"<?php echo $key === $group ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $label . ' (' . number_format_i18n( count( $groups[ $key ] ) ) . ')' ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<table class="widefat striped">
			<caption class="screen-reader-text"><?php echo esc_html( $labels[ $group ] ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Fecha', 'caverna' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Prospecto o cliente', 'caverna' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Próxima acción', 'caverna' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Etapa', 'caverna' ); ?></th>
					<?php if ( $manager ) : ?>
						<th scope="col"><?php esc_html_e( 'Responsable', 'caverna' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $groups[ $group ] ) : ?>
					<tr><td colspan="<?php echo $manager ? '5' : '4'; ?>"><?php esc_html_e( 'No hay seguimientos en esta vista.', 'caverna' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( array_slice( $groups[ $group ], ( $page - 1 ) * $per_page, $per_page ) as $row ) : ?>
					<tr>
						<td><time datetime="<?php echo esc_attr( $row['date'] ); ?>"><?php echo esc_html( mysql2date( 'd/m/Y', $row['date'] . ' 00:00:00' ) ); ?></time></td>
						<th scope="row"><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ?: __( 'Ficha sin título', 'caverna' ) ); ?></a></th>
						<td><?php echo esc_html( $row['next'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $stages[ $row['stage'] ] ?? $stages['new'] ); ?></td>
						<?php if ( $manager ) : ?>
							<?php $responsible = get_userdata( $row['owner'] ); ?>
							<td><?php echo esc_html( $responsible ? $responsible->display_name : '—' ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $page_count > 1 ) : ?>
			<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( array( 'queue' => $group, 'agenda_page' => '%#%' ), $url ),
							'format'  => '',
							'current' => $page,
							'total'   => $page_count,
						)
					)
				);
				?>
			</div></div>
		<?php endif; ?>
	</div>
	<?php
}
