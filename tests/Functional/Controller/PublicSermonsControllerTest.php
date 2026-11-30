<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class PublicSermonsControllerTest extends DatabaseWebTestCase
{
    public function testPublicSermonDownloadWorksByIdAndUuidWithoutAuthentication(): void
    {
        $event = $this->createEvent(title: 'Public Sermon', reading: 'Psalm 23', speaker: 'Roger March', isPublic: true);
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'public-audio-bytes', isPublic: true, complete: true);

        // By numeric ID (unauthenticated)
        $this->client->request('GET', '/publicsermon/' . $attachment->getId() . '/download');
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('attachment;', (string) $this->client->getResponse()->headers->get('Content-Disposition'));

        // By UUID with inline streaming
        $this->client->request('GET', '/publicsermon/' . $attachment->getUuid()->toString() . '/download?force-dl=false');
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('inline;', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
    }

    public function testPublicSermonDownloadReturns404ForUnknownIdAnd403ForPrivateAttachment(): void
    {
        $event = $this->createEvent(title: 'Private Sermon');
        $privateType = $this->createAttachmentType('sermon-notes', 'Notes', false);
        $privateAttachment = $this->createAttachment($event, $privateType, 'private-notes', isPublic: true, complete: true);

        $this->client->request('GET', '/publicsermon/999999/download');
        self::assertResponseStatusCodeSame(404);

        // Anonymous request for private attachment redirects to login
        $this->client->request('GET', '/publicsermon/' . $privateAttachment->getId() . '/download');
        self::assertResponseRedirects('http://localhost/login');

        // Authenticated request for private attachment returns 403
        $user = $this->createUser('member1');
        $this->client->loginUser($user);
        $this->client->request('GET', '/publicsermon/' . $privateAttachment->getId() . '/download');
        self::assertResponseStatusCodeSame(403);

        // Even when the file does not exist on disk, authorization check runs first and returns 403
        @unlink($this->testMediaDir . DIRECTORY_SEPARATOR . $privateAttachment->getUuid()->toString());
        $this->client->request('GET', '/publicsermon/' . $privateAttachment->getId() . '/download');
        self::assertResponseStatusCodeSame(403);
    }
}
