<?php
/**
 * Lightweight heuristic scanner.
 *
 * @since 1.1.0
 * @package WP_KeepSoul
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Inspect selected root files for suspicious function calls.
 *
 * @since 1.1.0
 */
class WP_KeepSoul_Quick_Scan {
	/**
	 * Scan without changing files. Indicators are not proof of malware.
	 *
	 * @since 1.1.0
	 *
	 * @return array File/status pairs with advisory heuristic results.
	 */
	public static function run() {
		$rows = array();
		foreach ( wp_keepsoul_targets() as $path ) {
			$file = ABSPATH . $path;
			if ( is_link( $file ) || ! is_file( $file ) || ! is_readable( $file ) || filesize( $file ) > 2097152 ) {
				$rows[] = array( $path, 'Missing or skipped' );
				continue;
			}
			// Bound the read independently of the earlier file size check.
			$content = file_get_contents( $file, false, null, 0, 2097153 );
			if ( false === $content || strlen( $content ) > 2097152 ) {
				$rows[] = array( $path, 'Read failed or size limit exceeded' );
				continue;
			}
			// Match function-like text, not executable PHP semantics.
			$found = array();
			foreach ( array( 'eval', 'base64_decode', 'gzinflate', 'shell_exec', 'str_rot13' ) as $indicator ) {
				if ( preg_match( '/\b' . preg_quote( $indicator, '/' ) . '\s*\(/i', $content ) ) {
					$found[] = $indicator;
				}
			}
			$rows[] = array( $path, $found ? 'Review: ' . implode( ', ', $found ) : 'No heuristic match' );
		}
		return $rows;
	}
}
