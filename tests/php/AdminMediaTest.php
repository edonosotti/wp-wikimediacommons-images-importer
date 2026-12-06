<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WMCImages\AdminMedia;
use WMCImages\Settings;
use WMCImages\WikimediaClient;

final class AdminMediaTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wmc_test_capability_callback'] = null;
    }

    public function testSettingFeaturedImageRequiresUploadAndPostEditCapabilities(): void
    {
        $media = new AdminMedia(new Settings(), new WikimediaClient());
        $request = new WP_REST_Request(['post_id' => 42]);

        $GLOBALS['wmc_test_capability_callback'] = static fn(string $capability): bool => false;
        self::assertFalse($media->canSetFeaturedImage($request));

        $GLOBALS['wmc_test_capability_callback'] = static fn(string $capability): bool => $capability === 'upload_files';
        self::assertFalse($media->canSetFeaturedImage($request));

        $GLOBALS['wmc_test_capability_callback'] = static fn(): bool => true;
        self::assertTrue($media->canSetFeaturedImage($request));
    }

    public function testWikimediaUrlValidationRejectsLookalikeDomains(): void
    {
        $media  = new AdminMedia( new Settings(), new WikimediaClient() );
        $method = new ReflectionMethod( AdminMedia::class, 'sanitizeWikimediaUrl' );
        $method->setAccessible( true );

        self::assertSame(
            'https://upload.wikimedia.org/image.jpg',
            $method->invoke( $media, 'https://upload.wikimedia.org/image.jpg' )
        );
        self::assertNull( $method->invoke( $media, 'https://evilwikimedia.org/image.jpg' ) );
    }
}
