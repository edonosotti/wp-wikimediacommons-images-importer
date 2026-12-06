<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WMCImages\ImageSize;
use WMCImages\WikimediaClient;

final class WikimediaClientTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wmc_test_transients'] = [];
        $GLOBALS['wmc_test_requests'] = [];
        $GLOBALS['wmc_test_remote_callback'] = null;
    }

    public function testEmptyQuerySkipsHttpRequest(): void
    {
        self::assertSame([], (new WikimediaClient())->searchImages(" \t ", 20, ImageSize::LARGE));
        self::assertSame([], $GLOBALS['wmc_test_requests']);
    }

    public function testSearchNormalizesResultsClampsLimitAndUsesCache(): void
    {
        $GLOBALS['wmc_test_remote_callback'] = static fn(): array => [
            'response' => ['code' => 200],
            'body' => json_encode([
                'query' => [
                    'pages' => [
                        [
                            'title' => 'File:Flower.jpg',
                            'imageinfo' => [[
                                'url' => 'https://upload.wikimedia.org/full.jpg',
                                'thumburl' => 'https://upload.wikimedia.org/thumb.jpg',
                                'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Flower.jpg',
                                'extmetadata' => [
                                    'Artist' => ['value' => '<b>Jane Doe</b>'],
                                    'ImageDescription' => ['value' => '<p>Red flower</p>'],
                                ],
                            ]],
                        ],
                        [
                            'title' => 'File:Uploader.jpg',
                            'imageinfo' => [[
                                'url' => 'https://upload.wikimedia.org/uploader.jpg',
                                'user' => '<i>Uploader</i>',
                            ]],
                        ],
                        [
                            'title' => 'File:Missing URL.jpg',
                            'imageinfo' => [['user' => 'No URL']],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        ];

        $client = new WikimediaClient();
        $results = $client->searchImages(' flowers ', 50, ImageSize::MEDIUM);
        $sameResults = $client->searchImages('flowers', 50, ImageSize::MEDIUM);

        self::assertSame($results, $sameResults);
        self::assertCount(2, $results);
        self::assertSame('Jane Doe', $results[0]['author']);
        self::assertSame('Red flower', $results[0]['description']);
        self::assertSame('https://upload.wikimedia.org/uploader.jpg', $results[1]['thumb_url']);
        self::assertSame('Uploader', $results[1]['author']);

        self::assertCount(1, $GLOBALS['wmc_test_requests']);
        parse_str((string) parse_url($GLOBALS['wmc_test_requests'][0][0], PHP_URL_QUERY), $query);
        self::assertSame('30', $query['gsrlimit']);
        self::assertSame('640', $query['iiurlwidth']);
    }

    public function testRemoteErrorsBecomeRuntimeExceptions(): void
    {
        $GLOBALS['wmc_test_remote_callback'] = static fn(): WP_Error => new WP_Error('network unavailable');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage( 'Wikimedia API request failed.' );

        (new WikimediaClient())->searchImages('flowers', 20, ImageSize::LARGE);
    }
}
