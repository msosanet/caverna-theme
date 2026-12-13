<?php
/**
 * Private commercial pipeline.
 *
 * @package caverna
 */

function caverna_commercial_stages() {
	return array(
		'new'         => __( 'Nuevo', 'caverna' ),
		'contacted'   => __( 'Contactado', 'caverna' ),
		'proposal'    => __( 'Propuesta enviada', 'caverna' ),
		'negotiating' => __( 'En negociación', 'caverna' ),
		'client'      => __( 'Cliente', 'caverna' ),
		'closed'      => __( 'Cerrado sin acuerdo', 'caverna' ),
	);
}

function caverna_commercial_register() {
	$type = register_post_type(
		'caverna_prospect',
		array(
			'labels' => array(
				'name'          => __( 'Comercial', 'caverna' ),
				'singular_name' => __( 'Prospecto', 'caverna' ),
				'all_items'     => __( 'Prospectos y clientes', 'caverna' ),
				'add_new_item'  => __( 'Agregar prospecto', 'caverna' ),
				'edit_item'     => __( 'Editar ficha comercial', 'caverna' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'menu_icon'       => 'dashicons-groups',
			'capability_type' => array( 'caverna_prospect', 'caverna_prospects' ),
			'map_meta_cap'    => true,
			'supports'        => array( 'title' ),
		)
	);
	if ( '1' === get_option( 'caverna_commercial_roles_version' ) ) {
		return;
	}
	$agent_caps = array(
		'read'                            => true,
		$type->cap->edit_posts            => true,
		$type->cap->publish_posts         => true,
		$type->cap->edit_published_posts  => true,
	);
	$agent = get_role( 'caverna_commercial' ) ?: add_role( 'caverna_commercial', __( 'Comercial', 'caverna' ), $agent_caps );
	$admin = get_role( 'administrator' );
	if ( $agent && $admin ) {
		foreach ( array_keys( $agent_caps ) as $cap ) {
			$agent->add_cap( $cap );
		}
		foreach ( array_diff( (array) $type->cap, array( $type->cap->read_post, $type->cap->edit_post, $type->cap->delete_post ) ) as $cap ) {
			$admin->add_cap( $cap );
		}
		update_option( 'caverna_commercial_roles_version', '1' );
	}
}
add_action( 'init', 'caverna_commercial_register' );

function caverna_commercial_post_scope( $caps, $cap, $user_id, $args ) {
	if ( ! in_array( $cap, array( 'read_post', 'edit_post', 'delete_post', 'read_caverna_prospect', 'edit_caverna_prospect', 'delete_caverna_prospect' ), true ) || empty( $args[0] ) ) {
		return $caps;
	}
	$post = get_post( $args[0] );
	if ( $post && 'caverna_prospect' === $post->post_type && (int) $post->post_author !== (int) $user_id && ! user_can( $user_id, 'edit_others_caverna_prospects' ) ) {
		return array( 'do_not_allow' );
	}
	return $caps;
}
add_filter( 'map_meta_cap', 'caverna_commercial_post_scope', 10, 4 );

function caverna_commercial_fields() {
	return array(
		'contact' => array( 'text', __( 'Persona de contacto', 'caverna' ) ),
		'email'   => array( 'email', __( 'Correo', 'caverna' ) ),
		'phone'   => array( 'tel', __( 'Teléfono / WhatsApp', 'caverna' ) ),
		'source'  => array( 'text', __( 'Origen del prospecto', 'caverna' ) ),
		'next'    => array( 'text', __( 'Próxima acción', 'caverna' ) ),
		'date'    => array( 'date', __( 'Fecha de seguimiento', 'caverna' ) ),
	);
}

function caverna_commercial_channels() {
	return array(
		'phone'   => __( 'Llamada', 'caverna' ),
		'chat'    => __( 'WhatsApp / mensaje', 'caverna' ),
		'email'   => __( 'Correo', 'caverna' ),
		'meeting' => __( 'Reunión', 'caverna' ),
		'note'    => __( 'Nota interna', 'caverna' ),
	);
}

function caverna_commercial_record( $post_id ) {
	$record = get_post_meta( $post_id, '_caverna_commercial', true );
	return is_array( $record ) ? $record : array();
}

function caverna_commercial_select( $name, $choices, $value ) {
	printf( '<select name="%1$s" id="%1$s">', esc_attr( $name ) );
	foreach ( $choices as $key => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
}

function caverna_commercial_boxes() {
	add_meta_box( 'caverna-commercial-contact', __( 'Ficha y seguimiento', 'caverna' ), 'caverna_commercial_box', 'caverna_prospect', 'normal', 'high' );
	add_meta_box( 'caverna-commercial-history', __( 'Historial de actividad', 'caverna' ), 'caverna_commercial_history', 'caverna_prospect' );
}
add_action( 'add_meta_boxes_caverna_prospect', 'caverna_commercial_boxes' );

function caverna_commercial_box( $post ) {
	$record = caverna_commercial_record( $post->ID );
	wp_nonce_field( 'caverna_save_prospect', 'caverna_prospect_nonce' );
	?>
	<p><?php esc_html_e( 'Ficha interna. Usá el título para el nombre del comercio o la organización.', 'caverna' ); ?></p>
	<p><label for="caverna_stage"><strong><?php esc_html_e( 'Etapa', 'caverna' ); ?></strong></label><br>
	<?php caverna_commercial_select( 'caverna_stage', caverna_commercial_stages(), $record['stage'] ?? 'new' ); ?></p>
	<?php if ( current_user_can( 'edit_others_caverna_prospects' ) ) : ?>
		<p><label for="caverna_owner"><strong><?php esc_html_e( 'Responsable', 'caverna' ); ?></strong></label><br>
		<?php
		wp_dropdown_users( array( 'name' => 'caverna_owner', 'role__in' => array( 'caverna_commercial', 'administrator' ), 'selected' => $post->post_author ) );
		?>
		</p>
	<?php endif; ?>
	<?php foreach ( caverna_commercial_fields() as $field => list( $type, $label ) ) : ?>
		<p>
			<label for="caverna_field_<?php echo esc_attr( $field ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<input class="regular-text" type="<?php echo esc_attr( $type ); ?>" name="caverna_record[<?php echo esc_attr( $field ); ?>]" id="caverna_field_<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $record[ $field ] ?? '' ); ?>">
		</p>
	<?php endforeach; ?>
	<hr>
	<p><label for="caverna_channel"><strong><?php esc_html_e( 'Tipo de actividad', 'caverna' ); ?></strong></label><br>
	<?php caverna_commercial_select( 'caverna_channel', caverna_commercial_channels(), 'note' ); ?></p>
	<p><label for="caverna_note"><strong><?php esc_html_e( 'Registrar actividad', 'caverna' ); ?></strong></label><br>
	<textarea class="large-text" rows="3" id="caverna_note" name="caverna_note"></textarea></p>
	<p class="description"><?php esc_html_e( 'La actividad se agrega al historial al guardar la ficha.', 'caverna' ); ?></p>
	<?php
}

function caverna_commercial_history( $post ) {
	$events   = array_reverse( get_post_meta( $post->ID, '_caverna_commercial_event', false ) );
	$stages   = caverna_commercial_stages();
	$channels = caverna_commercial_channels();
	?>
	<?php if ( ! $events ) : ?>
		<p><?php esc_html_e( 'Todavía no hay actividad registrada.', 'caverna' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $events as $event ) : ?>
		<?php $actor = get_userdata( $event['user'] ); ?>
		<p><strong><?php echo esc_html( wp_date( 'd/m/Y H:i', $event['time'] ) ); ?></strong>
		· <?php echo esc_html( $actor ? $actor->display_name : __( 'Usuario eliminado', 'caverna' ) ); ?>
		<?php if ( isset( $event['stage'] ) ) : ?>
			· <?php echo esc_html( $stages[ $event['stage'] ] ); ?>
		<?php endif; ?>
		<?php if ( ! empty( $event['reassigned'] ) ) : ?>
			<?php $owner = get_userdata( $event['reassigned'] ); ?>
			· <?php echo esc_html( sprintf( __( 'Responsable asignado: %s', 'caverna' ), $owner ? $owner->display_name : __( 'Usuario eliminado', 'caverna' ) ) ); ?>
		<?php endif; ?>
		<?php if ( ! empty( $event['note'] ) ) : ?>
			<br><strong><?php echo esc_html( $channels[ $event['channel'] ] ); ?></strong>
			<br><?php echo nl2br( esc_html( $event['note'] ) ); ?>
		<?php endif; ?>
		<?php if ( isset( $event['followup'] ) ) : ?>
			<br><strong><?php esc_html_e( 'Próximo seguimiento', 'caverna' ); ?></strong>
			<br><?php echo esc_html( $event['followup'] ?: __( 'Sin seguimiento programado', 'caverna' ) ); ?>
		<?php endif; ?></p>
	<?php endforeach; ?>
	<?php
	$campaigns = get_posts(
		array(
			'post_type'      => 'caverna_sponsor',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'meta_key'       => '_caverna_sponsor_prospect',
			'meta_value'     => $post->ID,
		)
	);
	?>
	<hr>
	<h3><?php esc_html_e( 'Campañas de publicidad', 'caverna' ); ?></h3>
	<?php if ( ! $campaigns ) : ?>
		<p><?php esc_html_e( 'Todavía no hay campañas vinculadas.', 'caverna' ); ?></p>
	<?php endif; ?>
	<ul>
		<?php foreach ( $campaigns as $campaign ) : ?>
			<?php $edit = get_edit_post_link( $campaign->ID ); ?>
			<li><?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>"><?php endif; ?><?php echo esc_html( get_the_title( $campaign ) ); ?><?php if ( $edit ) : ?></a><?php endif; ?></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

function caverna_commercial_input( $data, $key ) {
	return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? wp_unslash( $data[ $key ] ) : '';
}

function caverna_commercial_save( $post_id, $post ) {
	$nonce = caverna_commercial_input( $_POST, 'caverna_prospect_nonce' );
	if ( ! wp_verify_nonce( $nonce, 'caverna_save_prospect' ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$prev   = caverna_commercial_record( $post_id );
	$fields = isset( $_POST['caverna_record'] ) && is_array( $_POST['caverna_record'] ) ? $_POST['caverna_record'] : array();
	$stage  = sanitize_key( caverna_commercial_input( $_POST, 'caverna_stage' ) );
	$record = array( 'stage' => isset( caverna_commercial_stages()[ $stage ] ) ? $stage : ( $prev['stage'] ?? 'new' ) );
	foreach ( caverna_commercial_fields() as $field => list( $type ) ) {
		$value = caverna_commercial_input( $fields, $field );
		$record[ $field ] = 'email' === $type ? sanitize_email( $value ) : sanitize_text_field( $value );
	}
	$date = $record['date'];
	if ( $date && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) || ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) ) ) {
		$record['date'] = $prev['date'] ?? '';
	}
	update_post_meta( $post_id, '_caverna_commercial', wp_slash( $record ) );
	update_post_meta( $post_id, '_caverna_commercial_stage', $record['stage'] );
	$event = array( 'user' => get_current_user_id(), 'time' => time() );
	if ( $record['stage'] !== ( $prev['stage'] ?? null ) ) {
		$event['stage'] = $record['stage'];
	}
	if ( $record['date'] !== ( $prev['date'] ?? '' ) || $record['next'] !== ( $prev['next'] ?? '' ) ) {
		$event['followup'] = trim( $record['date'] . ' ' . $record['next'] );
	}
	$note = sanitize_textarea_field( caverna_commercial_input( $_POST, 'caverna_note' ) );
	if ( '' !== $note ) {
		$channel          = sanitize_key( caverna_commercial_input( $_POST, 'caverna_channel' ) );
		$event['channel'] = isset( caverna_commercial_channels()[ $channel ] ) ? $channel : 'note';
		$event['note']    = $note;
	}
	$owner = absint( caverna_commercial_input( $_POST, 'caverna_owner' ) );
	if ( $owner && $owner !== (int) $post->post_author && current_user_can( 'edit_others_caverna_prospects' ) && user_can( $owner, 'edit_caverna_prospects' ) ) {
		remove_action( 'save_post_caverna_prospect', 'caverna_commercial_save', 10 );
		$result = wp_update_post( array( 'ID' => $post_id, 'post_author' => $owner ), true );
		add_action( 'save_post_caverna_prospect', 'caverna_commercial_save', 10, 2 );
		if ( ! is_wp_error( $result ) && $result ) {
			$event['reassigned'] = $owner;
		}
	}
	if ( count( $event ) > 2 ) {
		add_post_meta( $post_id, '_caverna_commercial_event', wp_slash( $event ) );
	}
}
add_action( 'save_post_caverna_prospect', 'caverna_commercial_save', 10, 2 );

function caverna_commercial_list_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'caverna_prospect' !== $query->get( 'post_type' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_others_caverna_prospects' ) ) {
		$query->set( 'author', get_current_user_id() );
	}
	$stage = sanitize_key( caverna_commercial_input( $_GET, 'caverna_stage' ) );
	if ( isset( caverna_commercial_stages()[ $stage ] ) ) {
		$query->set( 'meta_key', '_caverna_commercial_stage' );
		$query->set( 'meta_value', $stage );
	}
}
add_action( 'pre_get_posts', 'caverna_commercial_list_query' );

function caverna_commercial_list_views( $views ) {
	return current_user_can( 'edit_others_caverna_prospects' ) ? $views : array();
}
add_filter( 'views_edit-caverna_prospect', 'caverna_commercial_list_views' );

function caverna_commercial_filters( $type ) {
	if ( 'caverna_prospect' === $type ) {
		$choices = array( '' => __( 'Todas las etapas', 'caverna' ) ) + caverna_commercial_stages();
		echo '<label class="screen-reader-text" for="caverna_stage">' . esc_html__( 'Filtrar por etapa', 'caverna' ) . '</label>';
		caverna_commercial_select( 'caverna_stage', $choices, sanitize_key( caverna_commercial_input( $_GET, 'caverna_stage' ) ) );
	}
}
add_action( 'restrict_manage_posts', 'caverna_commercial_filters' );

function caverna_commercial_columns( $columns ) {
	return array(
		'cb'            => $columns['cb'],
		'title'         => __( 'Comercio u organización', 'caverna' ),
		'stage'         => __( 'Etapa', 'caverna' ),
		'responsible'   => __( 'Responsable', 'caverna' ),
		'next_action'   => __( 'Próxima acción', 'caverna' ),
		'last_activity' => __( 'Última actividad', 'caverna' ),
	);
}
add_filter( 'manage_caverna_prospect_posts_columns', 'caverna_commercial_columns' );

function caverna_commercial_column_value( $column, $post_id ) {
	$record = caverna_commercial_record( $post_id );
	switch ( $column ) {
		case 'stage':
			echo esc_html( caverna_commercial_stages()[ $record['stage'] ?? 'new' ] );
			break;
		case 'responsible':
			$user = get_userdata( (int) get_post_field( 'post_author', $post_id ) );
			echo esc_html( $user ? $user->display_name : '—' );
			break;
		case 'next_action':
			$summary = trim( ( $record['date'] ?? '' ) . ' ' . ( $record['next'] ?? '' ) );
			echo esc_html( $summary ?: '—' );
			break;
		case 'last_activity':
			$events = get_post_meta( $post_id, '_caverna_commercial_event', false );
			$event  = end( $events );
			echo esc_html( $event ? wp_date( 'd/m/Y H:i', $event['time'] ) : '—' );
			break;
	}
}
add_action( 'manage_caverna_prospect_posts_custom_column', 'caverna_commercial_column_value', 10, 2 );

function caverna_commercial_sponsor_field( $post_id ) {
	$selected = (int) get_post_meta( $post_id, '_caverna_sponsor_prospect', true );
	$clients  = get_posts(
		array(
			'post_type'      => 'caverna_prospect',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'meta_key'       => '_caverna_commercial_stage',
			'meta_value'     => 'client',
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$choices = array( 0 => __( 'Sin ficha vinculada', 'caverna' ) );
	foreach ( $clients as $client ) {
		$choices[ $client->ID ] = get_the_title( $client );
	}
	if ( $selected && ! isset( $choices[ $selected ] ) && 'caverna_prospect' === get_post_type( $selected ) ) {
		$choices[ $selected ] = get_the_title( $selected );
	}
	?>
	<p><label for="caverna_sponsor_prospect"><strong><?php esc_html_e( 'Ficha comercial', 'caverna' ); ?></strong></label><br>
	<?php caverna_commercial_select( 'caverna_sponsor_prospect', $choices, $selected ); ?>
	<br><span class="description"><?php esc_html_e( 'Vinculá la campaña a una ficha en etapa Cliente.', 'caverna' ); ?></span></p>
	<?php
}
