<?php
/**
 * Reusable database table editor functions.
 * 
 * Created by Hubert (as table-menu.php) - made more modular by CoPilot.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Validate and quote a database table or column identifier. */
function loopis_db_identifier( $name ) {
	if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $name ) ) {
		wp_die( 'Invalid database identifier.' );
	}

	return '`' . $name . '`';
}

/** Return the table name without the network database prefix, if present. */
function loopis_db_table_label( $table_name ) {
	global $wpdb;

	if ( 0 === strpos( $table_name, $wpdb->base_prefix ) ) {
		return substr( $table_name, strlen( $wpdb->base_prefix ) );
	}

	return $table_name;
}

/** Render the form for adding or editing a row. */
function loopis_db_add_row( $table_name, $key, $data_columns, $page_name, $save_action ) {
	global $wpdb;

	$key_name = (string) key( $key );
	$edit_id  = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
	$record   = null;

	if ( $edit_id > 0 ) {
		$table_id = loopis_db_identifier( $table_name );
		$key_id   = loopis_db_identifier( $key_name );
		$sql      = $wpdb->prepare(
			"SELECT * FROM {$table_id} WHERE {$key_id} = %d",
			$edit_id
		);
		$record   = $wpdb->get_row( $sql, ARRAY_A );
	}
	?>
	<?php if ( ! $edit_id ) : ?>
		<h2>Add record to <code><?php echo esc_html( loopis_db_table_label( $table_name ) ); ?></code></h2>
	<?php endif; ?>
	<div style="max-width: 700px; margin: 20px 0;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $save_action ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $key_name ); ?>" value="<?php echo esc_attr( $record[ $key_name ] ?? 0 ); ?>">
			<?php wp_nonce_field( $save_action, 'loopis_admin_nonce' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $data_columns as $column => $format ) : ?>
					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( 'loopis-admin-' . $column ); ?>"><?php echo esc_html( ucfirst( $column ) ); ?></label>
						</th>
						<td>
							<input type="text" id="<?php echo esc_attr( 'loopis-admin-' . $column ); ?>" name="<?php echo esc_attr( $column ); ?>" class="regular-text" value="<?php echo esc_attr( $record[ $column ] ?? '' ); ?>">
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( $edit_id ? 'Update' : 'Add' ); ?>
			<?php if ( $edit_id ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $page_name ) ); ?>" class="button">Cancel</a>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/** Render the rows and edit links for a configured table. */
function loopis_db_output_table( $table_name, $key, $data_columns, $page_name ) {
	global $wpdb;

	$key_name = (string) key( $key );
	$table_id = loopis_db_identifier( $table_name );
	$key_id   = loopis_db_identifier( $key_name );
	$rows     = $wpdb->get_results(
		"SELECT * FROM {$table_id} ORDER BY {$key_id} ASC",
		ARRAY_A
	);
	?>
	<h2>All records of <code><?php echo esc_html( loopis_db_table_label( $table_name ) ); ?></code></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php echo esc_html( ucfirst( $key_name ) ); ?></th>
				<?php foreach ( $data_columns as $column => $format ) : ?>
					<th><?php echo esc_html( ucfirst( $column ) ); ?></th>
				<?php endforeach; ?>
				<th>Actions</th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="<?php echo esc_attr( count( $data_columns ) + 2 ); ?>">No records found.</td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row[ $key_name ] ); ?></td>
						<?php foreach ( $data_columns as $column => $format ) : ?>
							<td><?php echo esc_html( $row[ $column ] ?? '' ); ?></td>
						<?php endforeach; ?>
						<td>
							<a href="<?php echo esc_url( add_query_arg( array( 'page' => $page_name, 'edit' => absint( $row[ $key_name ] ) ), admin_url( 'admin.php' ) ) ); ?>">Edit</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
	<?php
}

/** Save a submitted row after the caller has checked the user's permissions. */
function loopis_db_save_row( $table_name, $key, $data_columns, $page_name, $save_action ) {
	check_admin_referer( $save_action, 'loopis_admin_nonce' );

	global $wpdb;

	$key_name  = (string) key( $key );
	$record_id = isset( $_POST[ $key_name ] ) ? absint( $_POST[ $key_name ] ) : 0;
	$data      = array();
	$formats   = array();

	foreach ( $data_columns as $column => $format ) {
		if ( ! isset( $_POST[ $column ] ) ) {
			continue;
		}

		$value = wp_unslash( $_POST[ $column ] );
		if ( '%d' === $format ) {
			$value = absint( $value );
		} elseif ( '%f' === $format ) {
			$value = (float) $value;
		} else {
			$value = sanitize_text_field( $value );
		}
		$data[ $column ] = $value;
		$formats[]       = $format;
	}

	if ( $record_id > 0 ) {
		$result = $wpdb->update( $table_name, $data, array( $key_name => $record_id ), $formats, array( current( $key ) ) );
	} else {
		$result = $wpdb->insert( $table_name, $data, $formats );
	}

	if ( false === $result ) {
		wp_die( 'The record could not be saved.' );
	}

	$redirect_url = add_query_arg(
		array( 'page' => $page_name, 'updated' => 1 ),
		admin_url( 'admin.php' )
	);
	wp_safe_redirect( $redirect_url );
	exit;
}
