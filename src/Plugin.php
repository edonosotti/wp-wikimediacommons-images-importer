<?php
/**
 * Coordinates registration of the plugin's services.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

/**
 * Bootstraps plugin settings and media integrations.
 *
 * @package WMCImages
 */
final class Plugin {

	/**
	 * Plugin settings service.
	 *
	 * @var Settings
	 */
	private Settings $settings;
	/**
	 * Wikimedia Commons API client.
	 *
	 * @var WikimediaClient
	 */
	private WikimediaClient $wikimediaClient;
	/**
	 * Media-library and REST integration.
	 *
	 * @var AdminMedia
	 */
	private AdminMedia $adminMedia;

	/**
	 * Creates the plugin service objects.
	 */
	public function __construct() {
		$this->settings        = new Settings();
		$this->wikimediaClient = new WikimediaClient();
		$this->adminMedia      = new AdminMedia( $this->settings, $this->wikimediaClient );
	}

	/**
	 * Registers the plugin's WordPress hooks.
	 */
	public function register(): void {
		$this->settings->register();
		$this->adminMedia->register();
	}
}
