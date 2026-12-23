<?php
/**
 * Plugin Name: KeepSoul by Raj Bhat
 * Description: Audit WordPress core integrity and flag suspicious root files.
 * Version: 1.1.3
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Author: Praneethraj Bhat
 * Author URI: https://raj-bhat.com/
 * Text Domain: keepsoul-by-raj-bhat
 * License: GPL-2.0-or-later
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load scan engines and administration dependencies.
require_once __DIR__ . '/inc/rules.php';
require_once __DIR__ . '/inc/class-full-scan.php';
require_once __DIR__ . '/inc/class-quick-scan.php';
require_once __DIR__ . '/inc/email-manager.php';
require_once __DIR__ . '/inc/class-admin.php';

// Register authenticated administration actions and page assets.
add_action( 'admin_menu', array( 'WP_KeepSoul_Admin', 'register' ) );
add_action( 'admin_post_wp_keepsoul_scan', array( 'WP_KeepSoul_Admin', 'scan' ) );
add_action( 'admin_post_wp_keepsoul_download', array( 'WP_KeepSoul_Admin', 'download' ) );
add_action( 'admin_enqueue_scripts', array( 'WP_KeepSoul_Admin', 'styles' ) );
