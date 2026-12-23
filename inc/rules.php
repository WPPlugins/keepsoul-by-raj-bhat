<?php
/**
 * Quick scan target filenames.
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Return the original seven root targets.
 *
 * @since 1.1.0
 *
 * @return string[] Relative filenames.
 */
function wp_keepsoul_targets() {
	return array( 'index.php', 'wp-links-opml.php', 'wp-trackback.php', 'xmlrpc.php', 'wp-settings.php', 'wp-mail.php', 'wp-cron.php' );
}
