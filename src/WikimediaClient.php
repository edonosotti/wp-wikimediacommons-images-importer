<?php
/**
 * Communicates with the Wikimedia Commons API.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

use RuntimeException;

/**
 * Searches Commons and normalizes API image results.
 *
 * @package WMCImages
 */
final class WikimediaClient {

	private const API_URL = 'https://commons.wikimedia.org/w/api.php';

	/**
	 * Searches Wikimedia Commons for images matching a query.
	 *
	 * @param string    $query Search terms.
	 * @param int       $limit Maximum number of results to return.
	 * @param ImageSize $size Requested thumbnail size.
	 * @return array<int, array<string, string>>
	 * @throws RuntimeException When the API request or response is invalid.
	 */
	public function searchImages( string $query, int $limit, ImageSize $size ): array {
		$query = trim( $query );

		if ( '' === $query ) {
			return array();
		}

		$cacheKey = 'wmc_images_' . md5( $query . '|' . $limit . '|' . $size->value );
		$cached   = get_transient( $cacheKey );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$url = add_query_arg(
			array(
				'action'        => 'query',
				'format'        => 'json',
				'formatversion' => '2',
				'generator'     => 'search',
				'gsrsearch'     => $query,
				'gsrnamespace'  => 6,
				'gsrlimit'      => max( 1, min( $limit, 30 ) ),
				'prop'          => 'imageinfo',
				'iiprop'        => 'url|user|extmetadata',
				'iiurlwidth'    => $size->pixelWidth(),
				'origin'        => '*',
			),
			self::API_URL
		);

		$response = wp_remote_get( $url, array( 'timeout' => 12 ) );

		if ( is_wp_error( $response ) ) {
			throw new RuntimeException( 'Wikimedia API request failed.' );
		}

		$statusCode = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $statusCode ) {
			throw new RuntimeException( 'Wikimedia API returned an unsuccessful status code.' );
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) ) {
			throw new RuntimeException( 'Invalid JSON response from Wikimedia API.' );
		}

		$images = $this->normalizeResponse( $data );
		set_transient( $cacheKey, $images, 10 * MINUTE_IN_SECONDS );

		return $images;
	}

	/**
	 * Converts API response pages into the plugin's image data shape.
	 *
	 * @param array<string, mixed> $payload API response data.
	 * @return array<int, array<string, string>>
	 */
	private function normalizeResponse( array $payload ): array {
		$pages = $payload['query']['pages'] ?? array();

		if ( ! is_array( $pages ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $pages as $page ) {
			if ( ! is_array( $page ) ) {
				continue;
			}

			$imageInfo = $page['imageinfo'][0] ?? null;

			if ( ! is_array( $imageInfo ) ) {
				continue;
			}

			$extMetadata = $imageInfo['extmetadata'] ?? array();
			$author      = '';

			if ( is_array( $extMetadata ) && isset( $extMetadata['Artist']['value'] ) ) {
				$author = wp_strip_all_tags( (string) $extMetadata['Artist']['value'] );
			}

			if ( '' === $author && isset( $imageInfo['user'] ) ) {
				$author = sanitize_text_field( (string) $imageInfo['user'] );
			}

			$title       = isset( $page['title'] ) ? sanitize_text_field( (string) $page['title'] ) : '';
			$description = '';

			if ( is_array( $extMetadata ) && isset( $extMetadata['ImageDescription']['value'] ) ) {
				$description = wp_strip_all_tags( (string) $extMetadata['ImageDescription']['value'] );
			}

			$normalized[] = array(
				'title'       => $title,
				'thumb_url'   => esc_url_raw( (string) ( $imageInfo['thumburl'] ?? $imageInfo['url'] ?? '' ) ),
				'full_url'    => esc_url_raw( (string) ( $imageInfo['url'] ?? '' ) ),
				'source_url'  => esc_url_raw( (string) ( $imageInfo['descriptionurl'] ?? '' ) ),
				'author'      => $author,
				'description' => $description,
			);
		}

		return array_values(
			array_filter(
				$normalized,
				static function ( array $item ): bool {
					return '' !== $item['full_url'];
				}
			)
		);
	}
}
