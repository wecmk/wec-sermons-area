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
        self::assertStringContainsString('.mp3', $disposition);
    }

    public function testDownloadAttachmentWithSlashesInTitleAndReadingSucceeds(): void
    {
        $user = $this->createUser('member1');
        $event = $this->createEvent(title: 'Either/Or \\ Grace', reading: 'Romans 3/4', speaker: 'Roger March');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'fake-mp3-bytes', isPublic: true, complete: true);

        $this->client->loginUser($user);
        $this->client->request('GET', '/attachment/' . $attachment->getUuid()->toString());

        self::assertResponseIsSuccessful();
        $disposition = (string) $this->client->getResponse()->headers->get('Content-Disposition');
        self::assertStringContainsString('Either-Or - Grace', $disposition);
        self::assertStringContainsString('.mp3', $disposition);
    }

    public function testDeletingAttachmentMetadataRemovesPhysicalFileAndSoftDeletedEventBlocksDownload(): void
    {
        $user = $this->createUser('member1');
        $event = $this->createEvent(title: 'Temporary Sermon');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'fake-mp3-bytes', isPublic: true, complete: true);
        $uuid = $attachment->getUuid()->toString();
        $filePath = $this->testMediaDir . DIRECTORY_SEPARATOR . $uuid;
        self::assertFileExists($filePath);

        // Soft-deleting the parent Event blocks downloads with 403 while keeping the file on disk
        $event->delete();
        $this->em->flush();
        $this->em->clear();

        $this->client->loginUser($user);
        $this->client->request('GET', '/attachment/' . $uuid);
        self::assertResponseStatusCodeSame(403);
        self::assertFileExists($filePath);

        // Removing AttachmentMetadata triggers AttachmentMetadataDeletedNotifier and removes the file
        $managedAttachment = $this->em->getRepository(\App\Entity\AttachmentMetadata::class)->findOneBy(['uuid' => $uuid]);
        self::assertNotNull($managedAttachment);
        $this->em->remove($managedAttachment);
        $this->em->flush();

        self::assertFileDoesNotExist($filePath);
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

        // Remove underlying physical file: authorization must still fail with 403 before touching disk
        @unlink($this->testMediaDir . DIRECTORY_SEPARATOR . $incompleteAttachment->getUuid()->toString());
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
