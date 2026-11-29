<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class SecurityControllerTest extends DatabaseWebTestCase
{
    public function testUnauthenticatedRootRedirectsToLogin(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testLoginPageLoadsAndAuthenticatesValidUser(): void
    {
        $this->createUser('member1', 'secret123', ['ROLE_USER']);

        $crawler = $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form')->form([
            '_username' => 'member1',
            '_password' => 'secret123',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testLoginRejectsInvalidPassword(): void
    {
        $this->createUser('member1', 'secret123', ['ROLE_USER']);

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form')->form([
            '_username' => 'member1',
            '_password' => 'wrong-password',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.alert');
    }

    public function testLogoutEndsSession(): void
    {
        $user = $this->createUser('member1', 'secret123', ['ROLE_USER']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/logout');
        self::assertResponseRedirects();

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/login');
    }

    public function testApiLoginLinkRequiresAuthentication(): void
    {
        $this->client->request('GET', '/api/loginlink');
        self::assertResponseStatusCodeSame(401);
    }

    public function testApiLoginLinkGeneratesWorkingLoginUrl(): void
    {
        $this->createUser('apiuser', 'apipass123', ['ROLE_USER']);

        $this->client->request('GET', '/api/loginlink', [], [], [
            'PHP_AUTH_USER' => 'apiuser',
            'PHP_AUTH_PW' => 'apipass123',
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('url', $data);
        self::assertStringContainsString('/login_check', $data['url']);

        // Follow the generated login link as a fresh unauthenticated request
        $parsedUrl = parse_url($data['url']);
        $loginPath = ($parsedUrl['path'] ?? '/login_check') . (isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '');

        $this->client->request('GET', $loginPath);
        self::assertResponseRedirects('/');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }
}
