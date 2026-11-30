<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AttachmentMetadata;
use App\Tests\Functional\DatabaseWebTestCase;

final class ApiFilesResumableRestControllerTest extends DatabaseWebTestCase
{
    public function testUnauthenticatedResumableUploadReturnsUnauthorized(): void
    {
        $event = $this->createEvent(title: 'Upload Auth Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'Hello', isPublic: true, complete: false);

        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $attachment->getUuid()->toString() . '/binary',
            [],
            [],
            ['HTTP_Content-Range' => 'bytes 0-4/5'],
            'Hello'
        );

        self::assertResponseStatusCodeSame(401);
    }

    public function testResumableChunkedUploadSucceedsWithValidHash(): void
    {
        $this->createUser('uploader', 'uploadpass', ['ROLE_API']);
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
            [
                'HTTP_Content-Range' => 'bytes 0-5/12',
                'PHP_AUTH_USER' => 'uploader',
                'PHP_AUTH_PW' => 'uploadpass',
            ],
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
            [
                'HTTP_Content-Range' => 'bytes 6-11/12',
                'PHP_AUTH_USER' => 'uploader',
                'PHP_AUTH_PW' => 'uploadpass',
            ],
            ' WEC!!'
        );
        self::assertResponseStatusCodeSame(201);
        $responseBody = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($responseBody['complete']);
        self::assertSame(hash('sha512', $fullPayload), $responseBody['hash']);

        $this->em->clear();
        $reloaded = $this->em->getRepository(AttachmentMetadata::class)->findOneBy(['uuid' => $attachment->getUuid()]);
        self::assertNotNull($reloaded);
        self::assertTrue($reloaded->getComplete());
    }

    public function testResumableUploadRejectsHashMismatch(): void
    {
        $this->createUser('uploader', 'uploadpass', ['ROLE_API']);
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
            [
                'HTTP_Content-Range' => 'bytes 0-15/16',
                'PHP_AUTH_USER' => 'uploader',
                'PHP_AUTH_PW' => 'uploadpass',
            ],
            'corrupted-string'
        );

        self::assertResponseStatusCodeSame(400);
    }

    public function testRegularMemberCannotUploadBinary(): void
    {
        $this->createUser('regular_member', 'memberpass', ['ROLE_USER']);
        $event = $this->createEvent(title: 'Forbidden Upload Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'Hello', isPublic: true, complete: false);

        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $attachment->getUuid()->toString() . '/binary',
            [],
            [],
            [
                'HTTP_Content-Range' => 'bytes 0-4/5',
                'PHP_AUTH_USER' => 'regular_member',
                'PHP_AUTH_PW' => 'memberpass',
            ],
            'Hello'
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testResumableUploadRejectsCompletedAttachment(): void
    {
        $this->createUser('uploader', 'uploadpass', ['ROLE_API']);
        $event = $this->createEvent(title: 'Completed Upload Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'Hello', isPublic: true, complete: true);

        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $attachment->getUuid()->toString() . '/binary',
            [],
            [],
            [
                'HTTP_Content-Range' => 'bytes 0-4/5',
                'PHP_AUTH_USER' => 'uploader',
                'PHP_AUTH_PW' => 'uploadpass',
            ],
            'Hello'
        );

        self::assertResponseStatusCodeSame(409);
    }

    public function testResumableUploadRejectsInvalidContentRange(): void
    {
        $this->createUser('uploader', 'uploadpass', ['ROLE_API']);
        $event = $this->createEvent(title: 'Bad Range Test');
        $type = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $attachment = $this->createAttachment($event, $type, 'Hello', isPublic: true, complete: false);

        $this->client->request(
            'PUT',
            '/api/attachment_metadatas/' . $attachment->getUuid()->toString() . '/binary',
            [],
            [],
            [
                'HTTP_Content-Range' => 'bytes invalid',
                'PHP_AUTH_USER' => 'uploader',
                'PHP_AUTH_PW' => 'uploadpass',
            ],
            'Hello'
        );

        self::assertResponseStatusCodeSame(400);
    }
}
