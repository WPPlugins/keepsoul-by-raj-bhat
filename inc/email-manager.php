<?php
/**
 * Optional administrator notification.
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Send a summary only; never attach configuration or executable files.
 *
 * @since 1.1.0
 *
 * @param int $count Number of report rows.
 * @return bool Whether WordPress accepted the message.
 */
function wp_keepsoul_notify( $count ) {
	/* translators: %d: Number of rows in the scan report. */
	$message = sprintf( __( 'Report contains %d rows. Review Settings > KeepSoul by Raj Bhat.', 'keepsoul-by-raj-bhat' ), $count );
	return wp_mail( get_option( 'admin_email' ), __( 'KeepSoul by Raj Bhat scan completed', 'keepsoul-by-raj-bhat' ), $message );
}
