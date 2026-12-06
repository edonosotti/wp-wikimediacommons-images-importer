<?php
/**
 * Plugin Name: Wikimedia Commons Images Importer
 * Description: Search and insert Wikimedia Commons images directly from the WordPress media modal with proper attribution.
 * Version: 1.0.0
 * Author: Edoardo Nosotti
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Text Domain: wmc-images
 * Domain Path: /languages
 *
 * @package WMCImages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WMC_IMAGES_VERSION', '1.0.0' );
define( 'WMC_IMAGES_FILE', __FILE__ );
define( 'WMC_IMAGES_DIR', plugin_dir_path( __FILE__ ) );
define( 'WMC_IMAGES_URL', plugin_dir_url( __FILE__ ) );

require_once WMC_IMAGES_DIR . 'src/Autoloader.php';

\WMCImages\Autoloader::register();

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain(
			'wmc-images',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);

		$plugin = new \WMCImages\Plugin();
		$plugin->register();
	}
);
