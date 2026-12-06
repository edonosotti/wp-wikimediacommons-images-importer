<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WMCImages\ImageSize;

final class ImageSizeTest extends TestCase
{
    public function testPixelWidthsAndInvalidOptionFallback(): void
    {
        self::assertSame(320, ImageSize::THUMB->pixelWidth());
        self::assertSame(640, ImageSize::MEDIUM->pixelWidth());
        self::assertSame(1024, ImageSize::LARGE->pixelWidth());
        self::assertSame(1920, ImageSize::FULL->pixelWidth());
        self::assertSame(ImageSize::LARGE, ImageSize::fromOption('unknown'));
    }
}
