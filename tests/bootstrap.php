<?php
/**
 * PHPUnit bootstrap for the plugin's WordPress-independent classes.
 *
 * @package WAChatOrder
 */

// The plugin files bail out unless ABSPATH is defined.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
