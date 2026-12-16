<?php
/**
 * Runs `php -l` on every PHP file of the plugin (vendor excluded).
 *
 * Usage: composer lint
 *
 * @package WAChatOrder
 */

$root   = dirname( __DIR__ );
$failed = 0;
$count  = 0;
$files  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

foreach ( $files as $file ) {
	$path = $file->getPathname();
	if ( 'php' !== $file->getExtension() || preg_match( '#[\\\\/](vendor|node_modules|\.git)[\\\\/]#', $path ) ) {
		continue;
	}

	++$count;
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $path ) . ' 2>&1', $output, $status );
	if ( 0 !== $status ) {
		++$failed;
		echo implode( PHP_EOL, $output ), PHP_EOL;
	}
	$output = array();
}

printf( '%d files checked, %d with syntax errors.%s', $count, $failed, PHP_EOL );
exit( $failed > 0 ? 1 : 0 );
