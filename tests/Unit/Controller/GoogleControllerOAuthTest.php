<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller;

use App\Controller\GoogleController;
use App\Services\Google\GoogleCredentials;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\Provider\GoogleClient;
use League\OAuth2\Client\Provider\GoogleUser;
use League\OAuth2\Client\Token\AccessToken;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Routing\RouterInterface;

final class GoogleControllerOAuthTest extends TestCase
{
    public function testConnectCheckAcceptsMatchingGoogleSubForBrandAccount(): void
    {
        $googleUser = new GoogleUser([
            'sub' => '108987654321012345678',
            'name' => 'Renamed Brand Account',
        ]);

        $clientRegistry = $this->createClientRegistryMock($googleUser);

        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->expects(self::once())->method('setAccessToken')->with('access-token-xyz', false);
        $credentials->expects(self::once())->method('setRefreshToken')->with('refresh-token-xyz', false);
        $credentials->expects(self::once())->method('setExpires')->with(1893456000, false);
        $credentials->expects(self::once())->method('persist');

        $controller = $this->createController();
        $response = $controller->connectCheck(
            new NullLogger(),
            $clientRegistry,
            $credentials,
            '108987654321012345678',
            null
        );

        self::assertSame('/sermons', $response->getTargetUrl());
    }

    public function testConnectCheckAcceptsMatchingVerifiedEmail(): void
    {
        $googleUser = new GoogleUser([
            'sub' => 'different-sub-999',
            'name' => 'Some Other Name',
            'email' => 'YouTube@wecmk.org',
            'email_verified' => true,
        ]);

        $clientRegistry = $this->createClientRegistryMock($googleUser);

        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->expects(self::once())->method('setAccessToken')->with('access-token-xyz', false);
        $credentials->expects(self::once())->method('setRefreshToken')->with('refresh-token-xyz', false);
        $credentials->expects(self::once())->method('setExpires')->with(1893456000, false);
        $credentials->expects(self::once())->method('persist');

        $controller = $this->createController();
        $response = $controller->connectCheck(
            new NullLogger(),
            $clientRegistry,
            $credentials,
            '108987654321012345678',
            'youtube@wecmk.org'
        );

        self::assertSame('/sermons', $response->getTargetUrl());
    }

    public function testConnectCheckRejectsUnverifiedEmailEvenWhenAddressMatches(): void
    {
        $googleUser = new GoogleUser([
            'sub' => 'wrong-sub',
            'name' => 'Wolverton Evangelical Church',
            'email' => 'youtube@wecmk.org',
            'email_verified' => false,
        ]);

        $clientRegistry = $this->createClientRegistryMock($googleUser);

        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->expects(self::never())->method('setAccessToken');
        $credentials->expects(self::never())->method('setRefreshToken');
        $credentials->expects(self::never())->method('persist');

        $controller = $this->createController();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Google Account User not expected (got sub 'wrong-sub', email 'youtube@wecmk.org')");

        $controller->connectCheck(
            new NullLogger(),
            $clientRegistry,
            $credentials,
            null,
            'youtube@wecmk.org'
        );
    }

    public function testConnectCheckRejectsDisplayNameMatchWhenSubAndEmailDoNotMatch(): void
    {
        $googleUser = new GoogleUser([
            'sub' => 'impersonator-sub-000',
            'name' => 'Wolverton Evangelical Church',
            'email' => 'attacker@example.com',
            'email_verified' => true,
        ]);

        $clientRegistry = $this->createClientRegistryMock($googleUser);

        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->expects(self::never())->method('setAccessToken');
        $credentials->expects(self::never())->method('setRefreshToken');
        $credentials->expects(self::never())->method('persist');

        $controller = $this->createController();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Google Account User not expected (got sub 'impersonator-sub-000', email 'attacker@example.com')");

        $controller->connectCheck(
            new NullLogger(),
            $clientRegistry,
            $credentials,
            '108987654321012345678',
            'youtube@wecmk.org'
        );
    }

    public function testConnectCheckFailsClosedWhenNeitherAllowedSubNorEmailIsConfigured(): void
    {
        $googleUser = new GoogleUser([
            'sub' => '108987654321012345678',
            'name' => 'Wolverton Evangelical Church',
        ]);

        $clientRegistry = $this->createClientRegistryMock($googleUser);

        $credentials = $this->createMock(GoogleCredentials::class);
        $credentials->expects(self::never())->method('persist');

        $controller = $this->createController();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Google OAuth allowed account is not configured');

        $controller->connectCheck(
            new NullLogger(),
            $clientRegistry,
            $credentials,
            '',
            ''
        );
    }

    private function createClientRegistryMock(GoogleUser $googleUser): ClientRegistry
    {
        $token = new AccessToken([
            'access_token' => 'access-token-xyz',
            'refresh_token' => 'refresh-token-xyz',
            'expires' => 1893456000,
        ]);

        $googleClient = $this->createMock(GoogleClient::class);
        $googleClient->expects(self::once())->method('getAccessToken')->willReturn($token);
        $googleClient->expects(self::once())->method('fetchUserFromToken')->willReturn($googleUser);

        $clientRegistry = $this->createMock(ClientRegistry::class);
        $clientRegistry->expects(self::once())
            ->method('getClient')
            ->with('google_main')
            ->willReturn($googleClient);

        return $clientRegistry;
    }

    private function createController(): GoogleController
    {
        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->with('sermons_home', [], self::anything())->willReturn('/sermons');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['router', true],
        ]);
        $container->method('get')->with('router')->willReturn($router);

        $controller = new GoogleController();
        $controller->setContainer($container);

        return $controller;
    }
}
