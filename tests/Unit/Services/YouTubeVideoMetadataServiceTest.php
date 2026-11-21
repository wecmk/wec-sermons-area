<?php

declare(strict_types=1);

namespace App\Tests\Unit\Services;

use App\Services\Google\GoogleCredentials;
use App\Services\Google\YouTubeVideoMetadataService;
use Google_Client;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Routing\RouterInterface;

final class YouTubeVideoMetadataServiceTest extends TestCase
{
    /**
     * @dataProvider provideYouTubeLinks
     */
    public function testExtractVideoId(?string $link, ?string $expected): void
    {
        $credentials = $this->createMock(GoogleCredentials::class);
        $router = $this->createMock(RouterInterface::class);
        $googleClient = $this->createMock(Google_Client::class);

        $service = new YouTubeVideoMetadataService(
            new NullLogger(),
            $router,
            $credentials,
            'client-id',
            'client-secret',
            $googleClient
        );

        self::assertSame($expected, $service->extractVideoId($link));
    }

    /**
     * @return iterable<string, array{0: ?string, 1: ?string}>
     */
    public static function provideYouTubeLinks(): iterable
    {
        yield 'standard watch url' => ['https://www.youtube.com/watch?v=abc123XYZ', 'abc123XYZ'];
        yield 'watch url with extra params' => ['https://www.youtube.com/watch?v=abc123XYZ&t=42s', 'abc123XYZ'];
        yield 'short youtu.be url' => ['https://youtu.be/shortId99', 'shortId99'];
        yield 'live url without query' => ['https://youtube.com/live/liveVid123', 'liveVid123'];
        yield 'live url with query string' => ['https://www.youtube.com/live/liveVid456?si=tracking', 'liveVid456'];
        yield 'null link' => [null, null];
        yield 'empty link' => ['', null];
        yield 'unrelated url' => ['https://example.com/video', null];
    }

    public function testRefreshPreservesExistingRefreshTokenWhenGoogleOmitsIt(): void
    {
        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->method('getAccessToken')->willReturn('expired-token');
        $credentials->method('isExpired')->willReturn(true);
        $credentials->method('hasRefreshToken')->willReturn(true);
        $credentials->method('getRefreshToken')->willReturn('existing-refresh-token');

        $credentials->expects(self::once())
            ->method('setAccessToken')
            ->with('new-access-token', false);
        $credentials->expects(self::never())
            ->method('setRefreshToken');
        $credentials->expects(self::once())
            ->method('setExpires')
            ->with(self::greaterThan(time() + 3000), false);
        $credentials->expects(self::once())
            ->method('persist');

        $googleClient = $this->createMock(Google_Client::class);
        $googleClient->expects(self::once())
            ->method('fetchAccessTokenWithRefreshToken')
            ->with('existing-refresh-token')
            ->willReturn([
                'access_token' => 'new-access-token',
                'expires_in' => 3600,
            ]);

        $service = new YouTubeVideoMetadataService(
            new NullLogger(),
            $this->createMock(RouterInterface::class),
            $credentials,
            'client-id',
            'client-secret',
            $googleClient
        );

        self::assertTrue($service->refreshAccessTokenIfNeeded());
    }

    public function testRefreshUpdatesRefreshTokenWhenGoogleProvidesNewOne(): void
    {
        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->method('getAccessToken')->willReturn('expired-token');
        $credentials->method('isExpired')->willReturn(true);
        $credentials->method('hasRefreshToken')->willReturn(true);
        $credentials->method('getRefreshToken')->willReturn('old-refresh-token');

        $credentials->expects(self::once())
            ->method('setAccessToken')
            ->with('new-access-token', false);
        $credentials->expects(self::once())
            ->method('setRefreshToken')
            ->with('rotated-refresh-token', false);
        $credentials->expects(self::once())
            ->method('persist');

        $googleClient = $this->createMock(Google_Client::class);
        $googleClient->expects(self::once())
            ->method('fetchAccessTokenWithRefreshToken')
            ->with('old-refresh-token')
            ->willReturn([
                'access_token' => 'new-access-token',
                'refresh_token' => 'rotated-refresh-token',
                'expires_in' => 3600,
            ]);

        $service = new YouTubeVideoMetadataService(
            new NullLogger(),
            $this->createMock(RouterInterface::class),
            $credentials,
            'client-id',
            'client-secret',
            $googleClient
        );

        self::assertTrue($service->refreshAccessTokenIfNeeded());
    }

    public function testRefreshReturnsFalseOnGoogleErrorWithoutOverwritingCredentials(): void
    {
        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->method('getAccessToken')->willReturn('expired-token');
        $credentials->method('isExpired')->willReturn(true);
        $credentials->method('hasRefreshToken')->willReturn(true);
        $credentials->method('getRefreshToken')->willReturn('revoked-refresh-token');

        $credentials->expects(self::never())->method('setAccessToken');
        $credentials->expects(self::never())->method('setRefreshToken');
        $credentials->expects(self::never())->method('persist');

        $googleClient = $this->createMock(Google_Client::class);
        $googleClient->expects(self::once())
            ->method('fetchAccessTokenWithRefreshToken')
            ->willReturn([
                'error' => 'invalid_grant',
                'error_description' => 'Token has been expired or revoked.',
            ]);

        $service = new YouTubeVideoMetadataService(
            new NullLogger(),
            $this->createMock(RouterInterface::class),
            $credentials,
            'client-id',
            'client-secret',
            $googleClient
        );

        self::assertFalse($service->refreshAccessTokenIfNeeded());
    }

    public function testRefreshSkipsNetworkCallWhenTokenIsStillValid(): void
    {
        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->method('getAccessToken')->willReturn('valid-token');
        $credentials->method('isExpired')->willReturn(false);

        $googleClient = $this->createMock(Google_Client::class);
        $googleClient->expects(self::never())->method('fetchAccessTokenWithRefreshToken');

        $service = new YouTubeVideoMetadataService(
            new NullLogger(),
            $this->createMock(RouterInterface::class),
            $credentials,
            'client-id',
            'client-secret',
            $googleClient
        );

        self::assertTrue($service->refreshAccessTokenIfNeeded());
    }
}
