<?php
/**
 * Minimal PSR-4 autoloader for the plugin's classes.
 *
 * Composer is only used for development tooling, so the plugin ships
 * with its own tiny autoloader instead of a vendor directory.
 *
 * @package WAChatOrder
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'WAChatOrder\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
