<?php
/**
 * Registers and renders plugin configuration.
 *
 * @package WMCImages
 */

declare(strict_types=1);

namespace WMCImages;

/**
 * Manages the plugin's WordPress options page.
 *
 * @package WMCImages
 */
final class Settings {

	public const OPTION_KEY = 'wmc_images_options';

	/**
	 * Registers settings-related WordPress hooks.
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'registerSettings' ) );
		add_action( 'admin_menu', array( $this, 'registerMenu' ) );
	}

	/**
	 * Checks whether Advanced Custom Fields is available.
	 *
	 * @return bool Whether the ACF update function exists.
	 */
	public function isAcfActive(): bool {
		return function_exists( 'update_field' );
	}

	/**
	 * Registers the plugin's settings, section, and fields.
	 */
	public function registerSettings(): void {
		register_setting(
			'wmc_images',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitizeOptions' ),
				'default'           => $this->defaultOptions(),
			)
		);

		add_settings_section(
			'wmc_images_general',
			__( 'General Settings', 'wmc-images' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure how Wikimedia images are inserted into content.', 'wmc-images' ) . '</p>';
			},
			'wmc_images'
		);

		add_settings_field(
			'default_size',
			__( 'Default image size', 'wmc-images' ),
			array( $this, 'renderDefaultSizeField' ),
			'wmc_images',
			'wmc_images_general'
		);

		add_settings_field(
			'include_metadata_caption',
			__( 'Include metadata in caption', 'wmc-images' ),
			array( $this, 'renderIncludeMetadataField' ),
			'wmc_images',
			'wmc_images_general'
		);

		add_settings_field(
			'append_attribution_link_post',
			__( 'Append attribution link to post', 'wmc-images' ),
			array( $this, 'renderAppendAttributionLinkToPost' ),
			'wmc_images',
			'wmc_images_general'
		);

		if ( $this->isAcfActive() ) {
			add_settings_field(
				'append_attribution_acf',
				__( 'Append attribution information to ACF fields', 'wmc-images' ),
				array( $this, 'renderAppendAttributionLinkToAcf' ),
				'wmc_images',
				'wmc_images_general'
			);

			add_settings_field(
				'append_attribution_acf_link',
				__( 'Append attribution link to ACF field', 'wmc-images' ),
				array( $this, 'renderAcfLinkField' ),
				'wmc_images',
				'wmc_images_general'
			);

			add_settings_field(
				'append_attribution_acf_author',
				__( 'Append author name to ACF field', 'wmc-images' ),
				array( $this, 'renderAcfAuthorField' ),
				'wmc_images',
				'wmc_images_general'
			);

			add_settings_field(
				'append_attribution_acf_url',
				__( 'Append source URL to ACF field', 'wmc-images' ),
				array( $this, 'renderAcfUrlField' ),
				'wmc_images',
				'wmc_images_general'
			);
		}
	}

	/**
	 * Adds the plugin settings page to the admin menu.
	 */
	public function registerMenu(): void {
		add_options_page(
			__( 'Wikimedia Images', 'wmc-images' ),
			__( 'Wikimedia Images', 'wmc-images' ),
			'manage_options',
			'wmc-images',
			array( $this, 'renderSettingsPage' )
		);
	}

	/**
	 * Sanitizes and normalizes submitted plugin options.
	 *
	 * @param mixed $input Submitted option values.
	 * @return array<string, int|string> Sanitized option values.
	 */
	public function sanitizeOptions( mixed $input ): array {
		$input     = is_array( $input ) ? $input : array();
		$size      = isset( $input['default_size'] ) ? sanitize_text_field( (string) $input['default_size'] ) : ImageSize::LARGE->value;
		$imageSize = ImageSize::fromOption( $size );

		return array(
			'default_size'                  => $imageSize->value,
			'include_metadata_caption'      => ! empty( $input['include_metadata_caption'] ) ? 1 : 0,
			'append_attribution_link_post'  => ! empty( $input['append_attribution_link_post'] ) ? 1 : 0,
			'append_attribution_acf'        => ! empty( $input['append_attribution_acf'] ) ? 1 : 0,
			'append_attribution_acf_link'   => sanitize_text_field( (string) ( $input['append_attribution_acf_link'] ?? '' ) ),
			'append_attribution_acf_author' => sanitize_text_field( (string) ( $input['append_attribution_acf_author'] ?? '' ) ),
			'append_attribution_acf_url'    => sanitize_text_field( (string) ( $input['append_attribution_acf_url'] ?? '' ) ),
		);
	}

	/**
	 * Renders the plugin settings form.
	 */
	public function renderSettingsPage(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'WikiMedia Commons Images Importer', 'wmc-images' ) . '</h1>';
		echo '<form action="options.php" method="post">';
		settings_fields( 'wmc_images' );
		do_settings_sections( 'wmc_images' );

		if ( $this->isAcfActive() ) {
			echo '<p>' . esc_html__( 'Advanced Custom Fields (ACF) integration is enabled.', 'wmc-images' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Advanced Custom Fields (ACF) integration is not enabled. Install and activate the plugin to enable it.', 'wmc-images' ) . '</p>';
		}

		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Renders the default image-size selector.
	 */
	public function renderDefaultSizeField(): void {
		$options = $this->getOptions();
		$current = (string) ( $options['default_size'] ?? ImageSize::LARGE->value );

		echo '<select name="' . esc_attr( self::OPTION_KEY ) . '[default_size]">';

		foreach ( ImageSize::cases() as $case ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $case->value ),
				selected( $current, $case->value, false ),
				esc_html( ucfirst( $case->value ) )
			);
		}

		echo '</select>';
	}

	/**
	 * Renders the image metadata caption checkbox.
	 */
	public function renderIncludeMetadataField(): void {
		$options = $this->getOptions();
		$enabled = ! empty( $options['include_metadata_caption'] );

		printf(
			'<label><input type="checkbox" name="%1$s[include_metadata_caption]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_KEY ),
			checked( $enabled, true, false ),
			esc_html__( 'Add creator name and source link under inserted images', 'wmc-images' )
		);
	}

	/**
	 * Renders the post-content attribution checkbox.
	 */
	public function renderAppendAttributionLinkToPost(): void {
		$options = $this->getOptions();
		$enabled = ! empty( $options['append_attribution_link_post'] );

		printf(
			'<label><input type="checkbox" name="%1$s[append_attribution_link_post]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_KEY ),
			checked( $enabled, true, false ),
			esc_html__( 'Add creator name and source link under inserted posts', 'wmc-images' )
		);
	}

	/**
	 * Renders the ACF attribution checkbox.
	 */
	public function renderAppendAttributionLinkToAcf(): void {
		$options = $this->getOptions();
		$enabled = ! empty( $options['append_attribution_acf'] );

		printf(
			'<label><input type="checkbox" name="%1$s[append_attribution_acf]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_KEY ),
			checked( $enabled, true, false ),
			esc_html__( 'Add attribution information to Advanced Custom Fields (ACF)', 'wmc-images' )
		);
	}

	/**
	 * Renders the ACF link field-name input.
	 */
	public function renderAcfLinkField(): void {
		$options = $this->getOptions();
		$current = (string) ( $options['append_attribution_acf_link'] ?? ImageSize::LARGE->value );

		printf(
			'<input type="text" name="%1$s[append_attribution_acf_link]" value="%2$s" /> %3$s',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $current ),
			esc_html__( 'Custom field name', 'wmc-images' )
		);
	}

	/**
	 * Renders the ACF author field-name input.
	 */
	public function renderAcfAuthorField(): void {
		$options = $this->getOptions();
		$current = (string) ( $options['append_attribution_acf_author'] ?? ImageSize::LARGE->value );

		printf(
			'<input type="text" name="%1$s[append_attribution_acf_author]" value="%2$s" /> %3$s',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $current ),
			esc_html__( 'Custom field name', 'wmc-images' )
		);
	}

	/**
	 * Renders the ACF source URL field-name input.
	 */
	public function renderAcfUrlField(): void {
		$options = $this->getOptions();
		$current = (string) ( $options['append_attribution_acf_url'] ?? ImageSize::LARGE->value );

		printf(
			'<input type="text" name="%1$s[append_attribution_acf_url]" value="%2$s" /> %3$s',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $current ),
			esc_html__( 'Custom field name', 'wmc-images' )
		);
	}

	/**
	 * Retrieves saved options merged with their defaults.
	 *
	 * @return array<string, int|string> Current plugin options.
	 */
	public function getOptions(): array {
		$options = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $options ) ) {
			return $this->defaultOptions();
		}

		return array_merge( $this->defaultOptions(), $options );
	}

	/**
	 * Returns the default values for every plugin option.
	 *
	 * @return array<string, int|string> Default plugin options.
	 */
	private function defaultOptions(): array {
		return array(
			'default_size'                  => ImageSize::LARGE->value,
			'include_metadata_caption'      => 1,
			'append_attribution_link_post'  => 0,
			'append_attribution_acf'        => 0,
			'append_attribution_acf_link'   => '',
			'append_attribution_acf_author' => '',
			'append_attribution_acf_url'    => '',
		);
	}
}
