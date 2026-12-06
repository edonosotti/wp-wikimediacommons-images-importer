<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WMCImages\ImageSize;
use WMCImages\Settings;

final class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wmc_test_options'] = [];
    }

    public function testOptionsIncludeSafeDefaultsForMissingAttributionSettings(): void
    {
        $options = (new Settings())->getOptions();

        self::assertSame(0, $options['append_attribution_link_post']);
        self::assertSame(0, $options['append_attribution_acf']);
        self::assertSame('', $options['append_attribution_acf_link']);
    }

    public function testSanitizeOptionsNormalizesSizeFlagsAndFieldNames(): void
    {
        $options = (new Settings())->sanitizeOptions([
            'default_size' => 'not-a-size',
            'include_metadata_caption' => '0',
            'append_attribution_link_post' => 'yes',
            'append_attribution_acf' => '',
            'append_attribution_acf_author' => '<b>author_field</b>',
        ]);

        self::assertSame(ImageSize::LARGE->value, $options['default_size']);
        self::assertSame(0, $options['include_metadata_caption']);
        self::assertSame(1, $options['append_attribution_link_post']);
        self::assertSame(0, $options['append_attribution_acf']);
        self::assertSame('author_field', $options['append_attribution_acf_author']);
    }

    public function testAcfFieldNamesAreEscapedWhenRenderedInAttributes(): void
    {
        $GLOBALS['wmc_test_options'][Settings::OPTION_KEY] = array(
            'append_attribution_acf_link' => '" autofocus onfocus="alert(1)',
        );

        ob_start();
        ( new Settings() )->renderAcfLinkField();
        $html = ob_get_clean();

        self::assertIsString( $html );
        self::assertStringContainsString( 'value="&quot; autofocus onfocus=&quot;alert(1)"', $html );
        self::assertStringNotContainsString( 'value="" autofocus', $html );
    }
}
