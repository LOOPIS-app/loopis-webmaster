<?php
/**
 * QR-code administration page.
 *
 * The reusable table functions list, add, and edit network-wide QR codes.
 * Visit counts from the network-wide QR visit log appear below them.
 *
 * TODO: Switch to using uid of QR code scans instead of the name for visit statistics.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Render the QR-code editor and visit statistics. */
function loopis_qr_codes_render_page() {
	$config  = loopis_qr_codes_table_config();
	$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
	?>
	<div class="wrap">
		<h1><?php echo esc_html( $edit_id ? 'Edit Record' : 'QR codes' ); ?></h1>
		<?php if ( isset( $_GET['updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Record saved successfully.</p></div>
		<?php endif; ?>

		<?php loopis_db_add_row( $config['table_name'], $config['key'], $config['data_columns'], $config['page_name'], $config['save_action'] ); ?>
		<hr>
		<?php loopis_db_output_table( $config['table_name'], $config['key'], $config['data_columns'], $config['page_name'] ); ?>
	</div>
	<?php
	loopis_qr_codes_render_download();
	loopis_qr_codes_render_stats();
}

/** Render the QR code selector and download buttons. */
function loopis_qr_codes_render_download() {
	$codes = loopis_qr_codes_download_options();
	?>
	<h2>Download QR code</h2>
	<?php if ( empty( $codes ) ) : ?>
		<p>No QR codes found.</p>
	<?php else : ?>
		<form id="loopis-qr-download-form">
			<label for="loopis-qr-download-select">QR code</label>
			<select id="loopis-qr-download-select" required>
				<option value="">Select a QR code</option>
				<?php foreach ( $codes as $code ) : ?>
					<?php
					$uid = (string) $code['uid'];
					$url = add_query_arg( 'x', rawurlencode( $uid ), network_site_url( '/qr/' ) );
					?>
					<option value="<?php echo esc_attr( $url ); ?>" data-id="<?php echo esc_attr( $code['id'] ); ?>" data-name="<?php echo esc_attr( $code['name'] ); ?>" <?php disabled( '' === $uid ); ?>>
						<?php echo esc_html( $code['name'] . ' (ID ' . $code['id'] . ')' . ( '' === $uid ? ' — missing UID' : '' ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<button type="submit" id="loopis-qr-download-button" class="button" value="svg">Download SVG</button>
			<button type="submit" class="button" value="png">Download PNG</button>
			<p id="loopis-qr-download-message" role="status" aria-live="polite"></p>
		</form>
		<?php loopis_qr_codes_download_script(); ?>
	<?php endif; ?>
	<?php
}

/** Render the visit statistics below the QR-code table editor. */
function loopis_qr_codes_render_stats() {
	global $wpdb;

	$codes  = $wpdb->base_prefix . 'loopis_qr_codes';
	$visits = $wpdb->base_prefix . 'loopis_qr_visits';
	$rows   = $wpdb->get_results(
		"SELECT codes.`name` AS 'name', COUNT(*) AS 'count', codes.`uid` AS 'uid' FROM {$codes} codes INNER JOIN {$visits} visit ON visit.`name`=codes.`name` GROUP BY codes.`name`;",
		ARRAY_A
	);
	?>
	<h2>Usage statistics</h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>Name</th>
				<th>Number of visits</th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr>
					<td colspan="2">No records found.</td>
				</tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['name'] ); ?></td>
						<td><?php echo esc_html( $row['count'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
	<?php
}
