<?php
/**
 * Core integrity scanner.
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Compare installed files with official release checksums.
 *
 * @since 1.1.0
 */
class WP_KeepSoul_Full_Scan {
	/**
	 * Audit the installed release and identify unexpected core files.
	 *
	 * @since 1.1.0
	 *
	 * @global string $wp_version       Installed WordPress version.
	 * @global string $wp_local_package Release locale, if set.
	 *
	 * @return array|WP_Error File/status pairs or a checksum or traversal error.
	 */
	public static function run() {
		global $wp_version, $wp_local_package;
		require_once ABSPATH . 'wp-admin/includes/update.php';
		$locale = empty( $wp_local_package ) ? 'en_US' : $wp_local_package;
		$checksums = get_core_checksums( $wp_version, $locale );
		if ( ! is_array( $checksums ) || empty( $checksums ) ) {
			return new WP_Error( 'checksums', __( 'Official checksums unavailable. Scan aborted.', 'keepsoul-by-raj-bhat' ) );
		}
		$rows = array();
		// Exclude content files; only core integrity is within scope.
		foreach ( $checksums as $path => $checksum ) {
			if ( str_starts_with( $path, 'wp-content/' ) ) {
				continue;
			}
			$file = ABSPATH . $path;
			$status = 'Missing';
			if ( is_link( $file ) ) {
				$status = 'Symlink skipped';
			} elseif ( is_file( $file ) ) {
				$real = realpath( $file );
				$root = trailingslashit( wp_normalize_path( realpath( ABSPATH ) ) );
				$status = 'Unreadable or outside root';
				if ( $real && str_starts_with( wp_normalize_path( $real ), $root ) && is_readable( $file ) ) {
					$hash = md5_file( $file ); // Official WordPress checksums use MD5.
					$status = false === $hash ? 'Unreadable' : ( hash_equals( $checksum, $hash ) ? 'Match' : 'Modified' );
				}
			}
			$rows[] = array( $path, $status );
		}
		// Enumerate unexpected files without following directory symlinks.
		try {
			foreach ( new DirectoryIterator( ABSPATH ) as $entry ) {
				$name = $entry->getFilename();
				if ( ! $entry->isDot() && ! $entry->isDir() && ! isset( $checksums[ $name ] ) && ! in_array( $name, array( 'wp-config.php', '.htaccess', 'web.config', 'robots.txt' ), true ) ) {
					$rows[] = array( $name, 'Unexpected root file; review' );
				}
			}
			foreach ( array( 'wp-admin', 'wp-includes' ) as $dir ) {
				if ( ! is_dir( ABSPATH . $dir ) || is_link( ABSPATH . $dir ) ) {
					continue;
				}
				$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( ABSPATH . $dir, FilesystemIterator::SKIP_DOTS ) );
				foreach ( $iterator as $entry ) {
					$path = substr( wp_normalize_path( $entry->getPathname() ), strlen( wp_normalize_path( ABSPATH ) ) );
					if ( ! isset( $checksums[ $path ] ) ) {
						$rows[] = array( $path, 'Unexpected core file; review' );
					}
				}
			}
		} catch ( UnexpectedValueException $error ) {
			return new WP_Error( 'directory', __( 'Directory traversal failed. Report incomplete.', 'keepsoul-by-raj-bhat' ) );
		}
		return $rows;
	}
}
