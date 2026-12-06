<?php
/**
 * Defines supported Wikimedia image sizes.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

/**
 * Represents an image size supported by the plugin.
 *
 * @package WMCImages
 */
enum ImageSize: string {

	case THUMB  = 'thumb';
	case MEDIUM = 'medium';
	case LARGE  = 'large';
	case FULL   = 'full';

	/**
	 * Returns the requested thumbnail width in pixels.
	 *
	 * @return int Thumbnail width.
	 */
	public function pixelWidth(): int {
		return match ( $this ) {
			self::THUMB => 320,
			self::MEDIUM => 640,
			self::LARGE => 1024,
			self::FULL => 1920,
		};
	}

	/**
	 * Resolves a stored option to a supported image size.
	 *
	 * @param string $option Stored image-size option.
	 * @return self Resolved size, defaulting to large.
	 */
	public static function fromOption( string $option ): self {
		return self::tryFrom( $option ) ?? self::LARGE;
	}
}
