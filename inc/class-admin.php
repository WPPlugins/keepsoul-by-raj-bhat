<?php
/**
 * Administrator interface and protected scan actions.
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Manage administrator-only scan requests and reports.
 *
 * @since 1.1.0
 */
class WP_KeepSoul_Admin {
	/**
	 * Register the settings page for users with manage_options.
	 *
	 * @since 1.1.0
	 */
	public static function register() {
		add_options_page( 'KeepSoul by Raj Bhat', 'KeepSoul by Raj Bhat', 'manage_options', 'wp-keep-up', array( self::class, 'page' ) );
	}
	/**
	 * Require administrator access and super admin access on multisite.
	 *
	 * @since 1.1.0
	 */
	private static function authorize() {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_super_admin() ) ) {
			wp_die( esc_html__( 'Access denied.', 'keepsoul-by-raj-bhat' ), '', array( 'response' => 403 ) );
		}
	}
	/**
	 * Process a nonce-protected scan and cache the current user’s report.
	 *
	 * @since 1.1.0
	 */
	public static function scan() {
		self::authorize();
		$type = isset( $_POST['scan_type'] ) && is_string( $_POST['scan_type'] ) ? sanitize_key( wp_unslash( $_POST['scan_type'] ) ) : '';
		if ( ! in_array( $type, array( 'quick', 'full' ), true ) ) {
			wp_die( esc_html__( 'Invalid scan type.', 'keepsoul-by-raj-bhat' ) );
		}
		// Validate the nonce for the selected form before scanning.
		check_admin_referer( 'wp_keepsoul_scan', '_wpnonce_' . $type );
		$rows = 'full' === $type ? WP_KeepSoul_Full_Scan::run() : WP_KeepSoul_Quick_Scan::run();
		if ( is_wp_error( $rows ) ) {
			wp_die( esc_html( $rows->get_error_message() ) );
		}
		// Keep reports isolated by user and expire them after one hour.
		set_transient( 'wp_keepsoul_report_' . get_current_user_id(), $rows, HOUR_IN_SECONDS );
		if ( isset( $_POST['notify'] ) ) {
			wp_keepsoul_notify( count( $rows ) );
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=wp-keep-up' ) );
		exit;
	}
	/**
	 * Render scan choices, scope information and escaped report rows.
	 *
	 * @since 1.1.0
	 */
	public static function page() {
		self::authorize();
		$rows = get_transient( 'wp_keepsoul_report_' . get_current_user_id() );
		?>
		<div class="wrap keepsoul-admin">
			<h1>KeepSoul by Raj Bhat</h1>
			<p><?php esc_html_e( 'WordPress core integrity and suspicious code inspection.', 'keepsoul-by-raj-bhat' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Read-only inspection: no files are repaired, deleted or quarantined. A report without findings does not prove that your site is malware-free.', 'keepsoul-by-raj-bhat' ); ?></p></div>
			<h2><?php esc_html_e( 'Choose a scan', 'keepsoul-by-raj-bhat' ); ?></h2>
			<div class="keepsoul-scans">
				<section class="card keepsoul-scan">
					<h2><?php esc_html_e( 'Quick scan', 'keepsoul-by-raj-bhat' ); ?></h2>
					<p><strong><?php esc_html_e( 'Lightweight, local inspection', 'keepsoul-by-raj-bhat' ); ?></strong></p>
					<p><?php esc_html_e( 'Checks seven selected WordPress root files for suspicious PHP function calls, including encoding, obfuscation and command execution indicators.', 'keepsoul-by-raj-bhat' ); ?></p>
					<details><summary><?php esc_html_e( 'Files and indicators checked', 'keepsoul-by-raj-bhat' ); ?></summary>
					<ul class="ul-disc">
					<?php foreach ( wp_keepsoul_targets() as $target ) : ?>
						<li><code><?php echo esc_html( $target ); ?></code></li>
					<?php endforeach; ?>
					</ul><p><code>eval, base64_decode, gzinflate, shell_exec, str_rot13</code></p></details>
					<p><?php esc_html_e( 'Files over 2 MiB, missing files, symlinks and unreadable files are skipped or reported. Legitimate code can trigger an indicator.', 'keepsoul-by-raj-bhat' ); ?></p>
					<?php self::scan_form( 'quick', __( 'Run quick scan', 'keepsoul-by-raj-bhat' ) ); ?>
				</section>
				<section class="card keepsoul-scan">
					<h2><?php esc_html_e( 'Full scan', 'keepsoul-by-raj-bhat' ); ?></h2>
					<p><strong><?php esc_html_e( 'WordPress core integrity verification', 'keepsoul-by-raj-bhat' ); ?></strong></p>
					<p><?php esc_html_e( 'Compares installed core files with official WordPress release checksums for your installed version and locale. Identifies modified, missing and unexpected files.', 'keepsoul-by-raj-bhat' ); ?></p>
					<details><summary><?php esc_html_e( 'Scope and network requirements', 'keepsoul-by-raj-bhat' ); ?></summary>
					<ul class="ul-disc"><li><?php esc_html_e( 'Checks expected core files outside wp-content.', 'keepsoul-by-raj-bhat' ); ?></li><li><?php esc_html_e( 'Looks for unexpected files in the root, wp-admin and wp-includes.', 'keepsoul-by-raj-bhat' ); ?></li><li><?php esc_html_e( 'Requires access to the WordPress.org checksum service; local file contents are not sent.', 'keepsoul-by-raj-bhat' ); ?></li></ul></details>
					<p><?php esc_html_e( 'May take longer on large installations. Stops if official checksums are unavailable. Does not include the quick scan heuristics.', 'keepsoul-by-raj-bhat' ); ?></p>
					<?php self::scan_form( 'full', __( 'Run full scan', 'keepsoul-by-raj-bhat' ) ); ?>
				</section>
			</div>
			<h2><?php esc_html_e( 'Scan limitations', 'keepsoul-by-raj-bhat' ); ?></h2>
			<p><?php esc_html_e( 'Neither scan inspects plugins, themes, uploads, database content or wp-config.php contents. Full scan also excludes common configuration files from unexpected root file reporting. Use additional security tools for wider coverage.', 'keepsoul-by-raj-bhat' ); ?></p>
			<h2><?php esc_html_e( 'Latest report', 'keepsoul-by-raj-bhat' ); ?></h2>
			<?php if ( is_array( $rows ) ) : ?>
				<?php
				$clear = 0;
				foreach ( $rows as $row ) {
					if ( in_array( $row[1], array( 'Match', 'No heuristic match' ), true ) ) {
						++$clear;
					}
				}
				?>
				<div class="keepsoul-metrics">
					<p><strong><?php echo esc_html( number_format_i18n( count( $rows ) ) ); ?></strong> <?php esc_html_e( 'Report entries', 'keepsoul-by-raj-bhat' ); ?></p>
					<p><strong><?php echo esc_html( number_format_i18n( $clear ) ); ?></strong> <?php esc_html_e( 'Matches / no indicators', 'keepsoul-by-raj-bhat' ); ?></p>
					<p><strong><?php echo esc_html( number_format_i18n( count( $rows ) - $clear ) ); ?></strong> <?php esc_html_e( 'Review / skipped', 'keepsoul-by-raj-bhat' ); ?></p>
				</div>
				<p><?php esc_html_e( 'Match means the core checksum agrees. No heuristic match means no listed function pattern was detected. Other statuses need manual review; they are not proof of compromise.', 'keepsoul-by-raj-bhat' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wp_keepsoul_download' ), 'wp_keepsoul_download' ) ); ?>"><?php esc_html_e( 'Download CSV', 'keepsoul-by-raj-bhat' ); ?></a></p>
				<table class="widefat striped"><thead><tr><th scope="col"><?php esc_html_e( 'File', 'keepsoul-by-raj-bhat' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'keepsoul-by-raj-bhat' ); ?></th></tr></thead><tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr><td><?php echo esc_html( $row[0] ); ?></td><td><?php echo esc_html( $row[1] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			<?php else : ?>
				<p><?php esc_html_e( 'No report available. Run a scan to begin.', 'keepsoul-by-raj-bhat' ); ?></p>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Reports are temporary and expire after one hour, or may be evicted earlier by the cache.', 'keepsoul-by-raj-bhat' ); ?></p>
		</div>
		<?php
	}
	/**
	 * Render an independent nonce-protected scan form.
	 *
	 * @since 1.1.2
	 *
	 * @param string $type  Scan type, either quick or full.
	 * @param string $label Submit button label.
	 */
	private static function scan_form( $type, $label ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wp_keepsoul_scan', '_wpnonce_' . $type ); ?>
			<input type="hidden" name="action" value="wp_keepsoul_scan">
			<input type="hidden" name="scan_type" value="<?php echo esc_attr( $type ); ?>">
			<label><input type="checkbox" name="notify" value="1"> <?php esc_html_e( 'Email summary to site administrator', 'keepsoul-by-raj-bhat' ); ?></label>
			<?php submit_button( $label, 'primary', 'submit_' . $type ); ?>
		</form>
		<?php
	}
	/**
	 * Load styles only on the KeepSoul settings screen.
	 *
	 * @since 1.1.2
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function styles( $hook ) {
		if ( 'settings_page_wp-keep-up' === $hook ) {
			wp_enqueue_style( 'keepsoul-admin', plugins_url( 'assets/admin.css', dirname( __DIR__ ) . '/wp-keep-up.php' ), array(), '1.1.3' );
		}
	}
	/**
	 * Stream the current user’s report with spreadsheet formula protection.
	 *
	 * @since 1.1.0
	 */
	public static function download() {
		self::authorize();
		check_admin_referer( 'wp_keepsoul_download' );
		$rows = get_transient( 'wp_keepsoul_report_' . get_current_user_id() );
		if ( ! is_array( $rows ) ) {
			wp_die( esc_html__( 'No report available.', 'keepsoul-by-raj-bhat' ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="keepsoul-report.csv"' );
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			wp_die( esc_html__( 'Unable to open report stream.', 'keepsoul-by-raj-bhat' ) );
		}
		fputcsv( $out, array( 'File', 'Status' ), ',', '"', '' );
		foreach ( $rows as $row ) {
			// Prefix potential spreadsheet formulas with an apostrophe.
			$row = array_map( static function ( $value ) {
				return preg_match( '/^[\s=+@-]/', $value ) ? "'" . $value : $value;
			}, $row );
			fputcsv( $out, $row, ',', '"', '' );
		}
		// Close the HTTP response stream, not a filesystem file. WP_Filesystem cannot close this stream.
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
