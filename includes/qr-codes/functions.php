<?php
/**
 * Configure the QR-code table editor and save handler.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../loopis-db-tools/functions.php';

/** Return the configuration shared by the QR-code editor and save handler. */
function loopis_qr_codes_table_config() {
	global $wpdb;

	return array(
		'table_name'   => $wpdb->base_prefix . 'loopis_qr_codes',
		'key'          => array( 'id' => '%d' ),
		'data_columns' => array(
			'name'     => '%s',
			'uid'      => '%s',
			'blog_id'  => '%d',
			'redirect' => '%s',
		),
		'page_name'    => 'loopis-qrs',
		'save_action'  => 'loopis_qr_codessave',
	);
}

/** Save a QR-code row. */
function loopis_qr_codes_save_row() {
	$config = loopis_qr_codes_table_config();
	loopis_db_save_row( $config['table_name'], $config['key'], $config['data_columns'], $config['page_name'], $config['save_action'] );
}

add_action( 'admin_post_loopis_qr_codessave', 'loopis_qr_codes_save_row' );

/** Return the QR codes available for download. */
function loopis_qr_codes_download_options() {
	global $wpdb;

	$config = loopis_qr_codes_table_config();
	$table  = loopis_db_identifier( $config['table_name'] );
	$rows   = $wpdb->get_results( "SELECT `id`, `name`, `uid` FROM {$table} ORDER BY `id` ASC", ARRAY_A );

	if ( null === $rows || '' !== $wpdb->last_error ) {
		wp_die( 'Could not load QR codes for download.' );
	}

	return $rows;
}

/** Render the browser-side QR generator for the download form. */
function loopis_qr_codes_download_script() {
	?>
	<script type="module">
		const form = document.getElementById('loopis-qr-download-form');
		const select = document.getElementById('loopis-qr-download-select');
		const buttons = form.querySelectorAll('button[type="submit"]');
		const message = document.getElementById('loopis-qr-download-message');

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if (!select.value) {
				message.textContent = 'Select a QR code to download.';
				return;
			}

			const selected = select.selectedOptions[0];
			const target = selected.value;
			const format = event.submitter?.value === 'png' ? 'png' : 'svg';
			const name = selected.dataset.name.trim().replace(/[<>:"/\\|?*\x00-\x1f\x7f]/g, '-').replace(/[. ]+$/, '');
			const filename = 'LOOPIS-QR-' + (name || 'ID-' + selected.dataset.id) + '.' + format;
			buttons.forEach((button) => { button.disabled = true; });
			message.textContent = '';
			try {
				const { default: QRCode } = await import('https://cdn.jsdelivr.net/npm/qrcode@1.5.4/+esm');
				let url;
				if (format === 'png') {
					url = await QRCode.toDataURL(target, { type: 'image/png', width: 1024 });
				} else {
					const svg = await QRCode.toString(target, { type: 'svg' });
					url = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
				}
				const link = document.createElement('a');
				link.href = url;
				link.download = filename;
				link.click();
				if (format === 'svg') {
					setTimeout(() => URL.revokeObjectURL(url), 1000);
				}
			} catch (error) {
				console.error('QR code generation failed:', error);
				message.textContent = 'Could not generate the QR code. Check your connection and try again.';
			} finally {
				buttons.forEach((button) => { button.disabled = false; });
			}
		});
	</script>
	<?php
}
