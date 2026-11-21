<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AttachmentMetadata;
use App\Tests\Functional\DatabaseWebTestCase;

final class ApiFilesResumableRestControllerTest extends DatabaseWebTestCase
{
    public function testResumableChunkedUploadSucceedsWithValidHash(): void
    {
        $event = $this->createEvent(title: 'Upload Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);

        $fullPayload = 'Hello, WEC!!'; // 12 bytes
        $attachment = $this->createAttachment(
            event: $event,
            type: $type,
            content: $fullPayload,
            isPublic: true,
            complete: false
        );
        // Reset physical file to empty before upload chunks
        file_put_contents($this->testMediaDir . DIRECTORY_SEPARATOR . $attachment->getUuid()->toString(), '');

        $uuid = $attachment->getUuid()->toString();

        // Chunk 1: bytes 0-5/12
        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $uuid . '/binary',
            [],
            [],
            ['HTTP_Content-Range' => 'bytes 0-5/12'],
            'Hello,'
        );
        self::assertResponseStatusCodeSame(308);
        self::assertSame('0-5', $this->client->getResponse()->headers->get('Content-Range'));

        // Chunk 2: bytes 6-11/12
        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $uuid . '/binary',
            [],
            [],
            ['HTTP_Content-Range' => 'bytes 6-11/12'],
            ' WEC!!'
        );
        self::assertResponseStatusCodeSame(201);

        $this->em->clear();
        $reloaded = $this->em->getRepository(AttachmentMetadata::class)->findOneBy(['uuid' => $attachment->getUuid()]);
        self::assertNotNull($reloaded);
        self::assertTrue($reloaded->getComplete());
    }

    public function testResumableUploadRejectsHashMismatch(): void
    {
        $event = $this->createEvent(title: 'Bad Hash Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment(
            event: $event,
            type: $type,
            content: 'expected-content', // 16 bytes
            isPublic: true,
            complete: false
        );
        file_put_contents($this->testMediaDir . DIRECTORY_SEPARATOR . $attachment->getUuid()->toString(), '');

        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $attachment->getUuid()->toString() . '/binary',
            [],
            [],
            ['HTTP_Content-Range' => 'bytes 0-15/16'],
            'corrupted-string'
        );

        self::assertResponseStatusCodeSame(400);
    }
}
