<?php
/**
 * Private listing of the MP3s used by the radio.
 *
 * @package caverna
 */

function caverna_radio_library_menu() {
	add_submenu_page(
		'caverna-radio-tools',
		__( 'Música de la radio', 'caverna' ),
		__( 'Música de la radio', 'caverna' ),
		'edit_posts',
		'caverna-radio-library',
		'caverna_radio_library_page'
	);
}
add_action( 'admin_menu', 'caverna_radio_library_menu', 20 );

function caverna_radio_library_parse( $text ) {
	$rows = array();
	$info = '';
	$text = substr( $text, 0, 3 ) === "\xef\xbb\xbf" ? substr( $text, 3 ) : $text;
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( 0 === stripos( $line, '#EXTINF:' ) ) {
			$info = trim( explode( ',', $line, 2 )[1] ?? '' );
			continue;
		}
		if ( '#' === $line[0] ) {
			continue;
		}

		$title = $info;
		$info  = '';
		$path  = str_replace( '\\', '/', $line );
		if ( preg_match( '~^(?:https?|file)://~i', $path ) ) {
			$path = rawurldecode( (string) wp_parse_url( $path, PHP_URL_PATH ) );
		}
		if ( ! preg_match( '/\.mp3$/iD', $path ) || isset( $rows[ $path ] ) ) {
			continue;
		}

		$file  = sanitize_text_field( wp_basename( $path ) );
		$title = sanitize_text_field( $title ?: substr( $file, 0, -4 ) );
		if ( '' === $file ) {
			continue;
		}
		$parts = preg_split( '/\s+(?:-|–|—)\s+/u', $title, 2 );
		$rows[ $path ] = array(
			'id'     => hash( 'sha256', $path ),
			'artist' => isset( $parts[1] ) ? $parts[0] : '',
			'title'  => $parts[1] ?? $title,
			'file'   => $file,
			'source' => preg_match( '~^/(?!/)[^\x00-\x1f\x7f]+\.mp3$~iD', $line ) ? $line : '',
		);
	}
	return array_values( $rows );
}

function caverna_radio_library_sort( $rows ) {
	usort( $rows, static function ( $left, $right ) {
		return strnatcasecmp( remove_accents( $left['artist'] ), remove_accents( $right['artist'] ) )
			?: strnatcasecmp( remove_accents( $left['title'] ), remove_accents( $right['title'] ) )
			?: strnatcasecmp( $left['file'], $right['file'] );
	} );
	return $rows;
}

function caverna_radio_library_tracks( $snapshot ) {
	$tracks = array();
	foreach ( $snapshot['tracks'] ?? array() as $position => $track ) {
		$id           = $track['id'] ?? hash( 'sha256', 'legacy:' . $position . ':' . $track['file'] );
		$track['id']  = $id;
		$tracks[ $id ] = $track;
	}
	return $tracks;
}

function caverna_radio_rotation_tracks( $snapshot ) {
	$tracks = caverna_radio_library_tracks( $snapshot );
	if ( function_exists( 'wp_prime_option_caches' ) ) {
		foreach ( array_chunk( array_keys( $tracks ), 500 ) as $ids ) {
			wp_prime_option_caches( array_map( static function ( $id ) {
				return 'caverna_radio_track_' . $id;
			}, $ids ) );
		}
	}
	foreach ( $tracks as $id => $track ) {
		$edit = (array) get_option( 'caverna_radio_track_' . $id, array() );
		$track['artist']   = $edit['artist'] ?? $track['artist'];
		$track['title']    = $edit['title'] ?? $track['title'];
		$track['excluded'] = ! empty( $edit['excluded'] );
		$tracks[ $id ]     = $track;
	}
	return $tracks;
}

function caverna_radio_library_import( $text ) {
	$rows = caverna_radio_library_parse( $text );
	if ( ! $rows ) {
		return false;
	}
	$snapshot = array( 'updated' => time(), 'tracks' => $rows );
	return update_option( 'caverna_radio_library', $snapshot, false ) || $snapshot === get_option( 'caverna_radio_library' );
}

function caverna_radio_library_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tenés permiso para importar la música de la radio.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'caverna_radio_library_upload' );

	$file   = $_FILES['library'] ?? array();
	$result = 'invalid';
	if ( UPLOAD_ERR_OK === ( $file['error'] ?? null )
		&& ! empty( $file['tmp_name'] )
		&& ! empty( $file['size'] )
		&& $file['size'] <= 5 * MB_IN_BYTES
		&& is_uploaded_file( $file['tmp_name'] )
		&& preg_match( '/\.(?:m3u8?|txt)$/iD', $file['name'] ?? '' ) ) {
		$text = file_get_contents( $file['tmp_name'] );
		if ( is_string( $text ) && caverna_radio_library_import( $text ) ) {
			$result = 'imported';
		}
	}

	wp_safe_redirect( add_query_arg( 'library_result', $result, admin_url( 'admin.php?page=caverna-radio-library' ) ) );
	exit;
}
add_action( 'admin_post_caverna_radio_library_upload', 'caverna_radio_library_upload' );

function caverna_radio_library_input( $data, $key ) {
	return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? sanitize_text_field( wp_unslash( $data[ $key ] ) ) : '';
}

function caverna_radio_rotation_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tenés permiso para editar la rotación.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	$id = caverna_radio_library_input( $_POST, 'track' );
	check_admin_referer( 'caverna_radio_edit_' . $id );
	$tracks = caverna_radio_library_tracks( get_option( 'caverna_radio_library', array() ) );
	if ( ! isset( $tracks[ $id ] ) ) {
		wp_die( esc_html__( 'El tema ya no está en el listado importado.', 'caverna' ), '', array( 'response' => 404 ) );
	}
	$edit   = array(
		'artist'   => caverna_radio_library_input( $_POST, 'artist' ),
		'title'    => caverna_radio_library_input( $_POST, 'title' ) ?: $tracks[ $id ]['title'],
		'excluded' => '1' === caverna_radio_library_input( $_POST, 'excluded' ),
	);
	$option = 'caverna_radio_track_' . $id;
	$saved  = update_option( $option, $edit, false ) || $edit === get_option( $option );
	wp_safe_redirect(
		add_query_arg(
			array( 'track' => $id, 'rotation_result' => $saved ? 'saved' : 'error' ),
			admin_url( 'admin.php?page=caverna-radio-library' )
		)
	);
	exit;
}
add_action( 'admin_post_caverna_radio_rotation_save', 'caverna_radio_rotation_save' );

function caverna_radio_rotation_playlist( $tracks ) {
	$lines = array();
	foreach ( $tracks as $track ) {
		if ( $track['excluded'] ) {
			continue;
		}
		if ( empty( $track['source'] ) ) {
			return '';
		}
		$label   = $track['artist'] ? $track['artist'] . ' - ' . $track['title'] : $track['title'];
		$lines[] = '#EXTINF:-1,' . $label;
		$lines[] = $track['source'];
	}
	return $lines ? "#EXTM3U\n" . implode( "\n", $lines ) . "\n" : '';
}

function caverna_radio_rotation_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tenés permiso para descargar la rotación.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'caverna_radio_rotation_export' );
	$playlist = caverna_radio_rotation_playlist( caverna_radio_rotation_tracks( get_option( 'caverna_radio_library', array() ) ) );
	if ( '' === $playlist ) {
		wp_die( esc_html__( 'Para exportar, dejá al menos un tema incluido e importá las rutas completas del servidor de todos los temas seleccionados.', 'caverna' ), '', array( 'response' => 422 ) );
	}
	nocache_headers();
	header( 'Content-Type: audio/x-mpegurl; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="caverna-rotacion.m3u"' );
	echo $playlist; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text playlist download.
	exit;
}
add_action( 'admin_post_caverna_radio_rotation_export', 'caverna_radio_rotation_export' );

function caverna_radio_rotation_form( $track ) {
	?>
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<h2><?php esc_html_e( 'Editar tema', 'caverna' ); ?></h2>
		<p><?php echo esc_html( $track['file'] ); ?></p>
		<input type="hidden" name="action" value="caverna_radio_rotation_save">
		<input type="hidden" name="track" value="<?php echo esc_attr( $track['id'] ); ?>">
		<?php wp_nonce_field( 'caverna_radio_edit_' . $track['id'] ); ?>
		<p>
			<label for="caverna-radio-artist"><?php esc_html_e( 'Artista', 'caverna' ); ?></label>
			<input type="text" id="caverna-radio-artist" name="artist" value="<?php echo esc_attr( $track['artist'] ); ?>">
		</p>
		<p>
			<label for="caverna-radio-title"><?php esc_html_e( 'Título', 'caverna' ); ?></label>
			<input type="text" id="caverna-radio-title" name="title" value="<?php echo esc_attr( $track['title'] ); ?>" required>
		</p>
		<p><label><input type="checkbox" name="excluded" value="1" <?php checked( $track['excluded'] ); ?>> <?php esc_html_e( 'Excluir de la rotación preparada', 'caverna' ); ?></label></p>
		<?php submit_button( __( 'Guardar tema', 'caverna' ) ); ?>
	</form>
	<?php
}

function caverna_radio_library_search( $rows, $query ) {
	if ( '' === $query ) {
		return $rows;
	}
	$needle = remove_accents( $query );
	return array_values(
		array_filter( $rows, static function ( $row ) use ( $needle ) {
			$text = remove_accents( $row['artist'] . ' ' . $row['title'] . ' ' . $row['file'] );
			return function_exists( 'mb_stripos' ) ? false !== mb_stripos( $text, $needle, 0, 'UTF-8' ) : false !== stripos( $text, $needle );
		} )
	);
}

function caverna_radio_library_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tenés permiso para ver la biblioteca de música.', 'caverna' ), '', array( 'response' => 403 ) );
	}
	$current  = get_option( 'caverna_radio_library', array() );
	$all      = caverna_radio_rotation_tracks( $current );
	$query    = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$rows     = caverna_radio_library_sort( caverna_radio_library_search( $all, $query ) );
	$editable = current_user_can( 'manage_options' );
	$track_id = $editable ? caverna_radio_library_input( $_GET, 'track' ) : '';
	$size     = 50;
	$pages    = max( 1, (int) ceil( count( $rows ) / $size ) );
	$selected = isset( $_GET['library_page'] ) && is_string( $_GET['library_page'] ) ? absint( wp_unslash( $_GET['library_page'] ) ) : 1;
	$selected = max( 1, min( $selected, $pages ) );
	$result   = isset( $_GET['library_result'] ) && is_string( $_GET['library_result'] ) ? sanitize_key( wp_unslash( $_GET['library_result'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Música de la radio', 'caverna' ); ?></h1>
		<?php if ( $editable ) : ?>
			<?php if ( 'imported' === $result ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'El listado de la radio se actualizó.', 'caverna' ); ?></p></div>
			<?php elseif ( 'invalid' === $result ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'No pudimos importar el archivo. Elegí un M3U, M3U8 o TXT de hasta 5 MB con rutas o nombres de archivos MP3.', 'caverna' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( ! empty( $current['updated'] ) ) : ?>
			<p><?php
				/* translators: 1: Number of tracks. 2: Date and time the library was imported. */
				echo esc_html( sprintf( __( '%1$s temas. Listado actualizado el %2$s.', 'caverna' ), number_format_i18n( count( $all ) ), wp_date( 'd/m/Y H:i', $current['updated'] ) ) );
			?></p>
		<?php endif; ?>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data">
				<p>
					<input type="hidden" name="action" value="caverna_radio_library_upload">
					<?php wp_nonce_field( 'caverna_radio_library_upload' ); ?>
					<label for="caverna-radio-library-file"><?php esc_html_e( 'Listado exportado de la radio', 'caverna' ); ?></label>
					<input type="file" id="caverna-radio-library-file" name="library" accept=".m3u,.m3u8,.txt" required>
					<?php submit_button( __( 'Importar listado', 'caverna' ), 'secondary', '', false ); ?>
				</p>
				<p class="description"><?php esc_html_e( 'Importá un archivo M3U, M3U8 o TXT. Una importación válida reemplaza el listado anterior de WordPress.', 'caverna' ); ?></p>
			</form>
		<?php endif; ?>
		<?php if ( $editable && 'saved' === caverna_radio_library_input( $_GET, 'rotation_result' ) ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Cambios guardados en la rotación preparada.', 'caverna' ); ?></p></div>
		<?php elseif ( $editable && 'error' === caverna_radio_library_input( $_GET, 'rotation_result' ) ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'No pudimos guardar el tema. Volvé a intentar.', 'caverna' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $editable && isset( $all[ $track_id ] ) ) : ?>
			<?php caverna_radio_rotation_form( $all[ $track_id ] ); ?>
		<?php endif; ?>
		<?php if ( ! $all ) : ?>
			<p><?php esc_html_e( 'Todavía no hay un listado de música importado.', 'caverna' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'La rotación preparada se descarga como M3U para aplicarla en el servidor de la radio.', 'caverna' ); ?></p>
			<?php if ( $editable && '' !== caverna_radio_rotation_playlist( $all ) ) : ?>
				<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=caverna_radio_rotation_export' ), 'caverna_radio_rotation_export' ) ); ?>"><?php esc_html_e( 'Descargar rotación preparada', 'caverna' ); ?></a></p>
			<?php elseif ( $editable ) : ?>
				<p class="description"><?php esc_html_e( 'Para habilitar la descarga, incluí al menos un tema y usá un listado con las rutas completas del servidor.', 'caverna' ); ?></p>
			<?php endif; ?>
			<form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get">
				<p>
					<input type="hidden" name="page" value="caverna-radio-library">
					<label for="caverna-radio-library-search"><?php esc_html_e( 'Buscar por artista, tema o archivo', 'caverna' ); ?></label>
					<input type="search" id="caverna-radio-library-search" name="q" value="<?php echo esc_attr( $query ); ?>">
					<?php submit_button( __( 'Buscar', 'caverna' ), 'secondary', '', false ); ?>
				</p>
			</form>
			<table class="widefat striped">
				<caption class="screen-reader-text"><?php esc_html_e( 'Archivos MP3 del listado de la radio', 'caverna' ); ?></caption>
				<thead><tr><th scope="col"><?php esc_html_e( 'Artista', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Tema', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Archivo', 'caverna' ); ?></th><th scope="col"><?php esc_html_e( 'Rotación preparada', 'caverna' ); ?></th></tr></thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No se encontraron temas para esta búsqueda.', 'caverna' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( array_slice( $rows, ( $selected - 1 ) * $size, $size ) as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['artist'] ?: '—' ); ?></td>
							<th scope="row">
								<?php if ( $editable ) : ?><a href="<?php echo esc_url( add_query_arg( 'track', $row['id'], admin_url( 'admin.php?page=caverna-radio-library' ) ) ); ?>"><?php endif; ?>
								<?php echo esc_html( $row['title'] ); ?>
								<?php if ( $editable ) : ?></a><?php endif; ?>
							</th>
							<td><?php echo esc_html( $row['file'] ); ?></td>
							<td><?php echo esc_html( $row['excluded'] ? __( 'Excluido', 'caverna' ) : __( 'Incluido', 'caverna' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav"><div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'    => str_replace( '999999999', '%#%', add_query_arg( array( 'q' => $query, 'library_page' => 999999999 ), admin_url( 'admin.php?page=caverna-radio-library' ) ) ),
								'format'  => '',
								'current' => $selected,
								'total'   => $pages,
							)
						)
					);
					?>
				</div></div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}
