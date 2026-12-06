<?php
/**
 * Integrates Wikimedia images with the WordPress media library.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

use RuntimeException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Registers media UI assets and image-related REST endpoints.
 *
 * @package WMCImages
 */
final class AdminMedia {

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
	 * Creates the media integration.
	 *
	 * @param Settings        $settings        Plugin settings service.
	 * @param WikimediaClient $wikimediaClient Wikimedia API client.
	 */
	public function __construct( Settings $settings, WikimediaClient $wikimediaClient ) {
		$this->settings        = $settings;
		$this->wikimediaClient = $wikimediaClient;
	}

	/**
	 * Registers the media integration's WordPress hooks.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'registerRestRoutes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueAdminAssets' ) );
	}

	/**
	 * Registers REST routes used by the media interface.
	 */
	public function registerRestRoutes(): void {
		register_rest_route(
			'wmc-images/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => array( $this, 'canUseMediaLibrary' ),
				'callback'            => array( $this, 'search' ),
				'args'                => array(
					'q'     => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => static fn( string $value ): string => sanitize_text_field( $value ),
					),
					'limit' => array(
						'type'     => 'integer',
						'required' => false,
						'default'  => 20,
					),
				),
			)
		);

		register_rest_route(
			'wmc-images/v1',
			'/set-featured',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( $this, 'canSetFeaturedImage' ),
				'callback'            => array( $this, 'setFeaturedImage' ),
				'args'                => array(
					'post_id'    => array(
						'type'     => 'integer',
						'required' => true,
					),
					'image_url'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => static fn( string $value ): string => esc_url_raw( $value ),
					),
					'title'      => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => static fn( string $value ): string => sanitize_text_field( $value ),
					),
					'author'     => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => static fn( string $value ): string => sanitize_text_field( $value ),
					),
					'source_url' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => static fn( string $value ): string => esc_url_raw( $value ),
					),
				),
			)
		);
	}

	/**
	 * Enqueues the media interface assets on supported admin pages.
	 *
	 * @param string $hookSuffix Current admin page hook suffix.
	 */
	public function enqueueAdminAssets( string $hookSuffix ): void {
		$allowedHooks = array( 'post.php', 'post-new.php', 'upload.php' );

		if ( ! in_array( $hookSuffix, $allowedHooks, true ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_script(
			'wmc-images-media-frame',
			WMC_IMAGES_URL . 'assets/js/media-frame.js',
			array( 'jquery', 'media-views' ),
			WMC_IMAGES_VERSION,
			true
		);

		wp_enqueue_style(
			'wmc-images-media-frame',
			WMC_IMAGES_URL . 'assets/css/media-frame.css',
			array(),
			WMC_IMAGES_VERSION
		);

		$options = $this->settings->getOptions();

		wp_localize_script(
			'wmc-images-media-frame',
			'wmcImagesConfig',
			array(
				'restSearchUrl'          => esc_url_raw( rest_url( 'wmc-images/v1/search' ) ),
				'restSetFeaturedUrl'     => esc_url_raw( rest_url( 'wmc-images/v1/set-featured' ) ),
				'restNonce'              => wp_create_nonce( 'wp_rest' ),
				'defaultSize'            => (string) $options['default_size'],
				'includeMetadataCaption' => ! empty( $options['include_metadata_caption'] ),
				'i18n'                   => array(
					'tabTitle'          => __( 'Wikimedia Commons', 'wmc-images' ),
					'searchPlaceholder' => __( 'Search Wikimedia Commons images...', 'wmc-images' ),
					'searchButton'      => __( 'Search', 'wmc-images' ),
					'insertButton'      => __( 'Set Featured Image', 'wmc-images' ),
					'emptyState'        => __( 'No images found for this query.', 'wmc-images' ),
					'errorState'        => __( 'Unable to load images right now. Please try again.', 'wmc-images' ),
					'missingPostId'     => __( 'Please save the post before setting a featured image.', 'wmc-images' ),
					'settingFeatured'   => __( 'Downloading image and setting featured image...', 'wmc-images' ),
					'featuredSet'       => __( 'Featured image set successfully.', 'wmc-images' ),
					'loading'           => __( 'Loading...', 'wmc-images' ),
					'unknownAuthor'     => __( 'Unknown', 'wmc-images' ),
					'setFeaturedFailed' => __( 'Unable to set the featured image.', 'wmc-images' ),
					/* translators: 1: author name, 2: source link. */
					'attributionText'   => __( 'Image author: %1$s. Source: %2$s', 'wmc-images' ),
					'commonsLabel'      => __( 'Wikimedia Commons', 'wmc-images' ),
				),
			)
		);
	}

	/**
	 * Checks whether the current user can use the media library.
	 *
	 * @return bool Whether the current user can upload files.
	 */
	public function canUseMediaLibrary(): bool {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Checks whether the current user can set a post's featured image.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return bool Whether the user can edit the requested post.
	 */
	public function canSetFeaturedImage( WP_REST_Request $request ): bool {
		if ( ! current_user_can( 'upload_files' ) ) {
			return false;
		}

		$postId = (int) $request->get_param( 'post_id' );

		return $postId > 0 && current_user_can( 'edit_post', $postId );
	}

	/**
	 * Searches Commons and returns matching images to the REST client.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response|WP_Error Search results or a REST error.
	 */
	public function search( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$query   = (string) $request->get_param( 'q' );
		$limit   = (int) $request->get_param( 'limit' );
		$options = $this->settings->getOptions();
		$size    = ImageSize::fromOption( (string) $options['default_size'] );

		try {
			$images = $this->wikimediaClient->searchImages( $query, $limit, $size );
		} catch ( RuntimeException ) {
			return new WP_Error(
				'wmc_images_search_failed',
				__( 'Unable to load images right now. Please try again.', 'wmc-images' ),
				array( 'status' => 502 )
			);
		}

		return new WP_REST_Response( array( 'items' => $images ), 200 );
	}

	/**
	 * Imports an image and sets it as the requested post's featured image.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response|WP_Error Import result or a REST error.
	 */
	public function setFeaturedImage( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$postId  = (int) $request->get_param( 'post_id' );
		$options = $this->settings->getOptions();

		if ( $postId <= 0 || get_post( $postId ) === null ) {
			return new WP_Error( 'wmc_images_invalid_post', __( 'Invalid post ID.', 'wmc-images' ), array( 'status' => 400 ) );
		}

		$imageUrl = $this->sanitizeWikimediaUrl( (string) $request->get_param( 'image_url' ) );

		if ( null === $imageUrl ) {
			return new WP_Error( 'wmc_images_invalid_url', __( 'Invalid image URL.', 'wmc-images' ), array( 'status' => 400 ) );
		}

		$title     = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$author    = sanitize_text_field( (string) $request->get_param( 'author' ) );
		$sourceUrl = esc_url_raw( (string) $request->get_param( 'source_url' ) );

		$attachmentId = $this->sideloadImageToPost( $imageUrl, $postId, $title, $author, $sourceUrl );

		if ( is_wp_error( $attachmentId ) ) {
			return $attachmentId;
		}

		if ( ! set_post_thumbnail( $postId, (int) $attachmentId ) ) {
			return new WP_Error(
				'wmc_images_thumbnail_failed',
				__( 'Unable to set the featured image.', 'wmc-images' ),
				array( 'status' => 500 )
			);
		}

		if ( $options['append_attribution_link_post'] ) {
			$this->appendAttributionToPostContent( $postId, $author, $sourceUrl );
		}
		if ( $options['append_attribution_acf'] ) {
			$this->appendAttributionToAcf( $postId, $author, $sourceUrl, $options );
		}

		return new WP_REST_Response(
			array(
				'attachment_id'  => (int) $attachmentId,
				'attachment_url' => wp_get_attachment_url( (int) $attachmentId ),
			),
			200
		);
	}

	/**
	 * Adds image attribution to the post content when enabled.
	 *
	 * @param int    $postId Post receiving the attribution.
	 * @param string $author Image author name.
	 * @param string $sourceUrl Wikimedia source page URL.
	 */
	private function appendAttributionToPostContent( int $postId, string $author, string $sourceUrl ): void {
		if ( '' === $author || '' === $sourceUrl ) {
			return;
		}

		$post = get_post( $postId );

		if ( null === $post ) {
			return;
		}

		$safeAuthor    = sanitize_text_field( $author );
		$safeSourceUrl = esc_url_raw( $sourceUrl );

		if ( '' === $safeAuthor || '' === $safeSourceUrl ) {
			return;
		}

		// Avoid appending the same source attribution repeatedly.
		if ( str_contains( (string) $post->post_content, $safeSourceUrl ) ) {
			return;
		}

		$attribution = sprintf(
			'<p class="wmc-image-attribution">%s <a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
			esc_html(
				sprintf(
					/* translators: %s: image author name. */
					__( 'Image author: %s. Source:', 'wmc-images' ),
					$safeAuthor
				)
			),
			esc_url( $safeSourceUrl ),
			esc_html__( 'Wikimedia Commons', 'wmc-images' )
		);

		$updatedContent = rtrim( (string) $post->post_content ) . "\n\n" . $attribution;

		wp_update_post(
			array(
				'ID'           => $postId,
				'post_content' => $updatedContent,
			)
		);
	}

	/**
	 * Writes image attribution to configured ACF fields.
	 *
	 * @param int    $postId Post receiving the attribution.
	 * @param string $author Image author name.
	 * @param string $sourceUrl Wikimedia source page URL.
	 * @param mixed  $options Plugin options.
	 */
	private function appendAttributionToAcf( int $postId, string $author, string $sourceUrl, mixed $options ): void {
		if ( ! $this->settings->isAcfActive() ) {
			return;
		}

		$safeAuthor    = sanitize_text_field( $author );
		$safeSourceUrl = esc_url_raw( $sourceUrl );

		if ( ! empty( $options['append_attribution_acf_link'] ) ) {
			$attribution = sprintf(
				'<p class="wmc-image-attribution">%s <a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
				esc_html(
					sprintf(
						/* translators: %s: image author name. */
						__( 'Image author: %s. Source:', 'wmc-images' ),
						$safeAuthor
					)
				),
				esc_url( $safeSourceUrl ),
				esc_html__( 'Wikimedia Commons', 'wmc-images' )
			);
			update_field( $options['append_attribution_acf_link'], $attribution, $postId );
		}

		if ( ! empty( $options['append_attribution_acf_author'] ) ) {
			update_field( $options['append_attribution_acf_author'], $author, $postId );
		}

		if ( ! empty( $options['append_attribution_acf_url'] ) ) {
			update_field( $options['append_attribution_acf_url'], $sourceUrl, $postId );
		}
	}

	/**
	 * Validates that a URL points to a Wikimedia-owned host.
	 *
	 * @param string $url URL to validate.
	 * @return string|null Sanitized URL, or null when invalid.
	 */
	private function sanitizeWikimediaUrl( string $url ): ?string {
		$sanitized = esc_url_raw( $url );

		if ( '' === $sanitized || ! wp_http_validate_url( $sanitized ) ) {
			return null;
		}

		$host = strtolower( (string) wp_parse_url( $sanitized, PHP_URL_HOST ) );

		if ( '' === $host || ( 'wikimedia.org' !== $host && ! str_ends_with( $host, '.wikimedia.org' ) ) ) {
			return null;
		}

		return $sanitized;
	}

	/**
	 * Downloads an image and creates its WordPress attachment.
	 *
	 * @param string $imageUrl Wikimedia image URL.
	 * @param int    $postId   Post to associate with the attachment.
	 * @param string $title    Image title.
	 * @param string $author   Image author.
	 * @param string $sourceUrl Wikimedia source page URL.
	 * @return int|WP_Error Attachment ID or an import error.
	 */
	private function sideloadImageToPost( string $imageUrl, int $postId, string $title, string $author, string $sourceUrl ): int|WP_Error {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmpFile = download_url( $imageUrl, 20 );

		if ( is_wp_error( $tmpFile ) ) {
			return new WP_Error(
				'wmc_images_download_failed',
				__( 'Failed to download the image from Wikimedia Commons.', 'wmc-images' ),
				array( 'status' => 502 )
			);
		}

		$path     = (string) wp_parse_url( $imageUrl, PHP_URL_PATH );
		$filename = '' !== $path ? wp_basename( $path ) : 'wmc-image-' . wp_generate_uuid4() . '.jpg';

		$fileArray = array(
			'name'     => sanitize_file_name( $filename ),
			'tmp_name' => $tmpFile,
		);

		$description  = '' !== $title ? $title : __( 'Imported from Wikimedia Commons', 'wmc-images' );
		$attachmentId = media_handle_sideload( $fileArray, $postId, $description );

		if ( is_wp_error( $attachmentId ) ) {
			wp_delete_file( $tmpFile );

			return new WP_Error(
				'wmc_images_media_error',
				__( 'Failed to import the image into the media library.', 'wmc-images' ),
				array( 'status' => 500 )
			);
		}

		$attachmentPost = array(
			'ID'         => (int) $attachmentId,
			'post_title' => '' !== $title ? $title : get_the_title( $attachmentId ),
		);

		$options = $this->settings->getOptions();
		if ( ! empty( $options['include_metadata_caption'] ) && '' !== $author && '' !== $sourceUrl ) {
			$attachmentPost['post_excerpt'] = sprintf(
				/* translators: 1: author name, 2: source URL */
				__( 'Photo by %1$s on Wikimedia Commons: %2$s', 'wmc-images' ),
				$author,
				$sourceUrl
			);
		}

		wp_update_post( $attachmentPost );

		if ( '' !== $title ) {
			update_post_meta( (int) $attachmentId, '_wp_attachment_image_alt', $title );
		}

		update_post_meta( (int) $attachmentId, '_wmc_source_url', $imageUrl );
		if ( '' !== $sourceUrl ) {
			update_post_meta( (int) $attachmentId, '_wmc_commons_page', $sourceUrl );
		}
		if ( '' !== $author ) {
			update_post_meta( (int) $attachmentId, '_wmc_author', $author );
		}

		return (int) $attachmentId;
	}
}
