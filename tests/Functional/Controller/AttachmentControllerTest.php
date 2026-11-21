<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class AttachmentControllerTest extends DatabaseWebTestCase
{
    public function testDownloadAttachmentDefaultsToAttachmentDisposition(): void
    {
        $user = $this->createUser('member1');
        $event = $this->createEvent(title: 'Grace', reading: 'Eph 2', speaker: 'Roger March');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'fake-mp3-bytes', isPublic: true, complete: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/attachment/' . $attachment->getUuid()->toString());

        self::assertResponseIsSuccessful();
        $disposition = (string) $this->client->getResponse()->headers->get('Content-Disposition');
        self::assertStringStartsWith('attachment;', $disposition);
    }

    public function testStreamAttachmentUsesInlineDisposition(): void
    {
        $user = $this->createUser('member1');
        $event = $this->createEvent(title: 'Grace');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'fake-mp3-bytes', isPublic: true, complete: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/attachment/' . $attachment->getUuid()->toString() . '?force-dl=false');

        self::assertResponseIsSuccessful();
        $disposition = (string) $this->client->getResponse()->headers->get('Content-Disposition');
        self::assertStringStartsWith('inline;', $disposition);
    }

    public function testPrivateOrIncompleteAttachmentReturnsForbidden(): void
    {
        $user = $this->createUser('member1');
        $event = $this->createEvent(title: 'Private Notes');
        $privateType = $this->createAttachmentType('sermon-notes', 'Sermon Notes', false);
        $privateAttachment = $this->createAttachment($event, $privateType, 'secret-notes', isPublic: true, complete: true);

        $publicType = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $incompleteAttachment = $this->createAttachment($event, $publicType, 'partial', isPublic: true, complete: false);

        $this->client->loginUser($user);

        $this->client->request('GET', '/attachment/' . $privateAttachment->getUuid()->toString());
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/attachment/' . $incompleteAttachment->getUuid()->toString());
        self::assertResponseStatusCodeSame(403);
    }

    public function testUnknownAttachmentUuidReturnsNotFound(): void
    {
        $user = $this->createUser('member1');
        $this->client->loginUser($user);

        $this->client->request('GET', '/attachment/00000000-0000-4000-8000-000000000000');
        self::assertResponseStatusCodeSame(404);
    }
}
