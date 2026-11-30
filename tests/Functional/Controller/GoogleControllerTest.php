<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class GoogleControllerTest extends DatabaseWebTestCase
{
    public function testYouTubeUpdateRejectsGetRequests(): void
    {
        $admin = $this->createUser('admin1', 'adminpass', ['ROLE_ADMIN']);
        $event = $this->createEvent(title: 'Sunday Sermon');

        $this->client->loginUser($admin);
        $this->client->request('GET', '/youtube/' . $event->getShortId());

        self::assertResponseStatusCodeSame(405);
    }

    public function testYouTubeUpdateRequiresValidCsrfToken(): void
    {
        $admin = $this->createUser('admin1', 'adminpass', ['ROLE_ADMIN']);
        $event = $this->createEvent(title: 'Sunday Sermon');

        $this->client->loginUser($admin);
        $this->client->request('POST', '/youtube/' . $event->getShortId(), [
            '_token' => 'invalid-token',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testYouTubeUpdateForbidsRegularMember(): void
    {
        $member = $this->createUser('member1', 'memberpass', ['ROLE_USER']);
        $event = $this->createEvent(title: 'Sunday Sermon');

        $this->client->loginUser($member);
        $this->client->request('POST', '/youtube/' . $event->getShortId());

        self::assertResponseStatusCodeSame(403);
    }
}
