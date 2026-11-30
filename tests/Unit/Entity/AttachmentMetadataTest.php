<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\AttachmentMetadata;
use App\Entity\AttachmentMetadataType;
use PHPUnit\Framework\TestCase;

final class AttachmentMetadataTest extends TestCase
{
    public function testPublicTypeAllowsPublicAttachment(): void
    {
        $type = new AttachmentMetadataType('sermon-recording', 'Sermon', 'Main recording', true);
        $attachment = new AttachmentMetadata();
        $attachment->setType($type)->setIsPublic(true);

        self::assertTrue($attachment->getIsPublic());
    }

    public function testPrivateTypeForcesAttachmentNotPublic(): void
    {
        $type = new AttachmentMetadataType('sermon-notes', 'Sermon Notes', 'Never public', false);
        $attachment = new AttachmentMetadata();
        $attachment->setType($type)->setIsPublic(true);

        self::assertFalse($attachment->getIsPublic());
    }

    public function testDefaults(): void
    {
        $attachment = new AttachmentMetadata();

        self::assertFalse($attachment->getComplete());
        self::assertFalse($attachment->getIsPublic());
        self::assertFalse($attachment->isDownloadable());
        self::assertSame('sha512', $attachment->getHashAlgo());
        self::assertSame('', $attachment->getHash());
    }
}
