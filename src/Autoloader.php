<?php
/**
 * Loads plugin classes using the PSR-4 namespace mapping.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

/**
 * Registers the plugin's namespace-based autoloader.
 *
 * @package WMCImages
 */
final class Autoloader {

	/**
	 * Registers the class loader with PHP.
	 */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'load' ) );
	}

	/**
	 * Loads a class belonging to the plugin namespace.
	 *
	 * @param string $class_name Fully qualified class name to load.
	 */
	private static function load( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strncmp( $class_name, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$file           = WMC_IMAGES_DIR . 'src/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
